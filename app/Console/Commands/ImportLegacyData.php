<?php

namespace App\Console\Commands;

use App\Enums\BatchStatus;
use App\Enums\ProductSpecies;
use App\Enums\Role;
use App\Models\Batch;
use App\Models\Customer;
use App\Models\Export;
use App\Models\ExportLine;
use App\Models\Process;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Services\StockService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ImportLegacyData extends Command
{
    protected $signature = 'tracer:import {--connection=legacy : The DB connection holding the legacy dump}';

    protected $description = 'Import the legacy CodeIgniter Tracer data and rebuild the stock ledger.';

    private string $conn;

    private StockService $stock;

    /** @var array<int,Vendor> */
    private array $vendorMap = [];

    /** @var array<int,Product> */
    private array $productMap = [];

    /** @var array<int,Customer> */
    private array $customerMap = [];

    /** @var array<int,Batch> */
    private array $batchMap = [];

    /** @var array<int,Process> */
    private array $processMap = [];

    public function handle(StockService $stock): int
    {
        $this->stock = $stock;
        $this->conn = $this->option('connection');

        $this->info("Importing legacy data from connection [{$this->conn}] ...");

        DB::transaction(function () {
            $this->truncateTarget();
            $this->importProducts();
            $this->importVendors();
            $this->importCustomers();
            $this->importUsers();
            $this->importBatches();
            $this->importProcesses();
            $this->importExports();
            $this->rebuildBatchAndProcessStock();
            $this->importExportLines();
        });

        $this->newLine();
        $this->reconcile();
        $this->summary();

        // Clamp the flagged negative balances to zero (audited adjustment + flag).
        $this->newLine();
        $this->call('tracer:reconcile-negatives');

        return self::SUCCESS;
    }

    private function legacy(string $table)
    {
        return DB::connection($this->conn)->table($table);
    }

    private function truncateTarget(): void
    {
        // DELETE (not TRUNCATE) so we stay inside the wrapping transaction —
        // TRUNCATE is DDL and would implicitly commit on MySQL.
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        foreach (['stock_movements', 'export_lines', 'exports', 'processes', 'batches', 'products', 'vendors', 'customers'] as $t) {
            DB::table($t)->delete();
        }
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        // Remove previously imported users but keep app-created accounts (e.g. admin).
        User::whereNotNull('legacy_id')->forceDelete();
    }

    private function importProducts(): void
    {
        foreach ($this->legacy('products')->get() as $row) {
            $this->productMap[$row->ID] = Product::create([
                'name' => $row->name,
                'code' => $row->code,
                'species' => $this->speciesFromName($row->name),
                'grade' => $this->gradeFromName($row->name),
                'legacy_id' => $row->ID,
            ]);
        }
        $this->line('  products: '.count($this->productMap));
    }

    private function importVendors(): void
    {
        foreach ($this->legacy('vendors')->get() as $row) {
            $this->vendorMap[$row->ID] = Vendor::create([
                'name' => $row->name,
                'origin' => $row->origins ?: null,
                'legacy_id' => $row->ID,
            ]);
        }
        // Legacy batches with vendor_id = 0 are orphans — give them a home.
        $this->vendorMap[0] = Vendor::create(['name' => 'Unknown Vendor', 'origin' => null]);
        $this->line('  vendors: '.count($this->vendorMap).' (incl. Unknown Vendor)');
    }

    private function importCustomers(): void
    {
        foreach ($this->legacy('customers')->get() as $row) {
            $this->customerMap[$row->ID] = Customer::create([
                'name' => $row->name,
                'location' => $row->location ?: null,
                'legacy_id' => $row->ID,
            ]);
        }
        // Some legacy exports reference customer_id = 0 (orphan).
        $this->customerMap[0] = Customer::create(['name' => 'Unknown Customer', 'location' => null]);
        $this->line('  customers: '.count($this->customerMap).' (incl. Unknown Customer)');
    }

    private function importUsers(): void
    {
        $count = 0;
        foreach ($this->legacy('user')->get() as $row) {
            // Legacy passwords were plaintext; never reuse them. Assign a random
            // hash and force a reset on first login.
            User::create([
                'name' => $row->name,
                'username' => $row->userName,
                'email' => Str::slug($row->userName, '.').'@tracer.local',
                'password' => Hash::make(Str::random(32)),
                'role' => ($row->type === 'S_Admin') ? Role::Admin : Role::Operator,
                'is_active' => true,
                'must_reset_password' => true,
                'legacy_id' => $row->ID,
            ]);
            $count++;
        }
        $this->line("  users: {$count} (passwords reset required)");
    }

    private function importBatches(): void
    {
        foreach ($this->legacy('batches')->get() as $row) {
            $batch = Batch::create([
                'code' => $row->code,
                'product_id' => $this->productMap[$row->product_id]->id,
                'vendor_id' => ($this->vendorMap[$row->vendor_id] ?? $this->vendorMap[0])->id,
                'harvest_date' => $this->date($row->harvest),
                'received_date' => $this->date($row->date) ?? now()->toDateString(),
                'truck_no' => $row->truckNo ?: null,
                'quantity' => $row->qty,
                'current_quantity' => 0,
                'status' => $row->status === 'output' ? BatchStatus::Ready->value : BatchStatus::Raw->value,
                'legacy_id' => $row->ID,
            ]);

            if ($row->status === 'removed') {
                $batch->delete(); // soft delete
            }

            $this->batchMap[$row->ID] = $batch;
        }
        $this->line('  batches: '.count($this->batchMap));
    }

    private function importProcesses(): void
    {
        foreach ($this->legacy('pbatches')->get() as $row) {
            if (! isset($this->batchMap[$row->batch_id])) {
                continue; // skip processes whose source batch is missing
            }

            $this->processMap[$row->ID] = Process::create([
                'code' => $row->code,
                'batch_id' => $this->batchMap[$row->batch_id]->id,
                'product_id' => $this->productMap[$row->product_id]->id,
                'started_on' => $this->date($row->start) ?? now()->toDateString(),
                'ended_on' => $this->date($row->end),
                'quantity' => $row->qty,
                'current_quantity' => 0,
                'legacy_id' => $row->ID,
            ]);
        }
        $this->line('  processes: '.count($this->processMap));
    }

    private function importExports(): void
    {
        $count = 0;
        foreach ($this->legacy('exports')->get() as $row) {
            $export = Export::create([
                'customer_id' => ($this->customerMap[$row->customer_id] ?? $this->customerMap[0])->id,
                'ordered_on' => $this->date($row->date) ?? now()->toDateString(),
                'shipped_on' => $this->date($row->shipment),
                'po_number' => $row->po ?: null,
                'coa_number' => $row->coa ?: null,
                'bol_number' => $row->bol ?: null,
                'legacy_id' => $row->ID,
            ]);

            if ($row->status === 'removed') {
                // Soft-delete without firing the stock-release observer (the
                // ledger is rebuilt from scratch below).
                Export::withoutEvents(fn () => $export->delete());
            }

            $count++;
        }
        $this->line("  exports: {$count}");
    }

    /**
     * Rebuild the ledger: intake per batch, then process consumption/production.
     * Export allocations are added afterwards in importExportLines().
     */
    private function rebuildBatchAndProcessStock(): void
    {
        foreach ($this->batchMap as $batch) {
            $this->stock->intake($batch, $batch->quantity, 'Legacy intake');
        }

        foreach ($this->legacy('pbatches')->get() as $row) {
            if (! isset($this->processMap[$row->ID])) {
                continue;
            }
            // guard:false so historical over-processing is recorded, not blocked.
            $this->stock->apply(
                $this->batchMap[$row->batch_id],
                \App\Enums\StockMovementType::ProcessOut,
                bcmul((string) $row->qty, '-1', 2),
                $this->processMap[$row->ID],
                'Legacy processing',
                guard: false,
            );
            $this->stock->apply(
                $this->processMap[$row->ID],
                \App\Enums\StockMovementType::ProcessIn,
                bcadd((string) $row->qty, '0', 2),
                $this->processMap[$row->ID],
                'Legacy processing',
                guard: false,
            );
        }
        $this->line('  stock: intake + processing movements rebuilt');
    }

    private function importExportLines(): void
    {
        $count = 0;
        $skipped = 0;
        foreach ($this->legacy('export_batches')->get() as $row) {
            $source = $row->type === 'pbatch'
                ? ($this->processMap[$row->batch_id] ?? null)
                : ($this->batchMap[$row->batch_id] ?? null);

            if (! $source) {
                $skipped++;
                continue;
            }

            $line = new ExportLine([
                'export_id' => $this->exportNewId($row->export_id),
                'serial' => $row->serial ?: null,
                'quantity' => $row->qty,
                'container_no' => $row->container ?: null,
                'seal_no' => $row->seal ?: null,
                'legacy_id' => $row->ID,
            ]);
            $line->sourceable()->associate($source);
            $line->save();

            $this->stock->apply(
                $source,
                \App\Enums\StockMovementType::ExportOut,
                bcmul((string) $row->qty, '-1', 2),
                $line,
                'Legacy export',
                guard: false,
            );
            $count++;
        }
        $this->line("  export lines: {$count}".($skipped ? " ({$skipped} skipped: missing source/order)" : ''));
    }

    private function exportNewId(int $legacyId): ?int
    {
        return Export::withTrashed()->where('legacy_id', $legacyId)->value('id');
    }

    /**
     * Compare the rebuilt balances against the legacy currentQty values and
     * flag anything that reconciles negative or differs materially.
     */
    private function reconcile(): void
    {
        $rows = [];
        $negatives = 0;
        $mismatches = 0;

        foreach (['batches' => Batch::class, 'pbatches' => Process::class] as $legacyTable => $model) {
            $map = $legacyTable === 'batches' ? $this->batchMap : $this->processMap;
            $legacyQty = $this->legacy($legacyTable)->pluck('currentQty', 'ID');

            foreach ($map as $legacyId => $record) {
                $rebuilt = (float) $record->fresh()->current_quantity;
                $legacy = (float) ($legacyQty[$legacyId] ?? 0);
                $isNeg = $rebuilt < -0.01;
                $diff = abs($rebuilt - $legacy);

                if ($isNeg) {
                    $negatives++;
                }
                if ($diff > 0.01) {
                    $mismatches++;
                }
                if ($isNeg || $diff > 0.01) {
                    $rows[] = [
                        $legacyTable === 'batches' ? 'batch' : 'process',
                        $record->code,
                        number_format($legacy, 2),
                        number_format($rebuilt, 2),
                        $isNeg ? 'NEGATIVE' : 'differs',
                    ];
                }
            }
        }

        $path = storage_path('app/tracer-import-report.csv');
        $fh = fopen($path, 'w');
        fputcsv($fh, ['type', 'code', 'legacy_current_qty', 'rebuilt_current_qty', 'flag']);
        foreach ($rows as $r) {
            fputcsv($fh, $r);
        }
        fclose($fh);

        $this->warn("Reconciliation: {$negatives} record(s) reconcile NEGATIVE, {$mismatches} differ from legacy currentQty.");
        $this->line('  Full report: '.$path);
        if ($rows) {
            $this->table(['Type', 'Code', 'Legacy qty', 'Rebuilt qty', 'Flag'], array_slice($rows, 0, 12));
            if (count($rows) > 12) {
                $this->line('  ... '.(count($rows) - 12).' more in the CSV.');
            }
        }
    }

    private function summary(): void
    {
        $this->newLine();
        $this->info('Import complete:');
        $this->table(
            ['Entity', 'Imported'],
            [
                ['Products', Product::count()],
                ['Vendors', Vendor::count()],
                ['Customers', Customer::count()],
                ['Users', User::whereNotNull('legacy_id')->count()],
                ['Batches', Batch::withTrashed()->count()],
                ['Processes', Process::withTrashed()->count()],
                ['Exports', Export::withTrashed()->count()],
                ['Export lines', ExportLine::count()],
                ['Stock movements', DB::table('stock_movements')->count()],
            ],
        );
    }

    private function date($value): ?string
    {
        if (empty($value) || str_starts_with((string) $value, '0000-00-00')) {
            return null;
        }
        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function speciesFromName(string $name): ?string
    {
        $n = strtolower($name);
        if (str_contains($n, 'hashab')) {
            return ProductSpecies::Hashab->value;
        }
        if (str_contains($n, 'talha')) {
            return ProductSpecies::Talha->value;
        }

        return null;
    }

    private function gradeFromName(string $name): ?string
    {
        $n = strtolower($name);
        foreach (['kibbled', 'dust', 'lost', 'clean', 'raw'] as $grade) {
            if (str_contains($n, $grade)) {
                return $grade;
            }
        }

        return null;
    }
}
