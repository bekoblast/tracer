<?php

namespace Database\Seeders;

use App\Enums\BatchStatus;
use App\Enums\ProductGrade;
use App\Enums\ProductSpecies;
use App\Enums\Role;
use App\Filament\Resources\ExportResource;
use App\Models\Batch;
use App\Models\Customer;
use App\Models\Export;
use App\Models\Process;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Services\StockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Generates realistic but entirely fictional demo data so the app can be
 * explored (or screenshotted) without any real customer/vendor information.
 *
 *   php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $stock = app(StockService::class);

        User::updateOrCreate(
            ['email' => 'demo@tracer.local'],
            ['name' => 'Demo Admin', 'username' => 'demo', 'password' => 'password', 'role' => Role::Admin, 'is_active' => true],
        );

        $hashabRaw = Product::create(['name' => 'Hashab - Raw', 'code' => 'HR', 'species' => ProductSpecies::Hashab, 'grade' => ProductGrade::Raw]);
        $hashabClean = Product::create(['name' => 'Hashab - Clean', 'code' => 'HC', 'species' => ProductSpecies::Hashab, 'grade' => ProductGrade::Clean]);
        $hashabKibbled = Product::create(['name' => 'Hashab - Kibbled', 'code' => 'HK', 'species' => ProductSpecies::Hashab, 'grade' => ProductGrade::Kibbled]);
        $talhaRaw = Product::create(['name' => 'Talha - Raw', 'code' => 'TR', 'species' => ProductSpecies::Talha, 'grade' => ProductGrade::Raw]);
        $talhaClean = Product::create(['name' => 'Talha - Clean', 'code' => 'TC', 'species' => ProductSpecies::Talha, 'grade' => ProductGrade::Clean]);

        $vendors = collect([
            ['name' => 'Kordofan Gum Traders', 'origin' => 'El Obeid'],
            ['name' => 'Nuhud Acacia Co.', 'origin' => 'Nuhood'],
            ['name' => 'Blue Nile Gums', 'origin' => 'Omdurman'],
            ['name' => 'Rahad Valley Suppliers', 'origin' => 'Al Rahad'],
        ])->map(fn ($v) => Vendor::create($v));

        $customers = collect([
            ['name' => 'Continental Ingredients GmbH', 'location' => 'Germany - Hamburg'],
            ['name' => 'EuroGum B.V.', 'location' => 'Netherlands - Rotterdam'],
            ['name' => 'Pacific Food Additives', 'location' => 'South Korea - Busan'],
        ])->map(fn ($c) => Customer::create($c));

        // Raw intake batches
        $batches = collect();
        $rawProducts = [$hashabRaw, $talhaRaw];
        for ($i = 1; $i <= 9; $i++) {
            $product = $rawProducts[$i % 2];
            $qty = (string) (rand(28, 50) * 1000);
            $batch = Batch::create([
                'code' => sprintf('%s%03d/26', $product->code, $i),
                'product_id' => $product->id,
                'vendor_id' => $vendors->random()->id,
                'harvest_date' => Carbon::create(2025, rand(10, 12), rand(1, 28)),
                'received_date' => Carbon::create(2026, rand(1, 5), rand(1, 28)),
                'truck_no' => (string) rand(1000, 9999),
                'quantity' => $qty,
                'current_quantity' => 0,
                'status' => BatchStatus::Raw,
            ]);
            $stock->intake($batch, $qty, 'Demo intake');
            $batches->push($batch);
        }

        // Processing: clean/kibble part of some raw batches
        $processes = collect();
        $outputs = [$hashabClean, $hashabKibbled, $talhaClean];
        foreach ($batches->take(4) as $i => $batch) {
            $qty = (string) (rand(10, 20) * 1000);
            $process = Process::create([
                'code' => sprintf('PC%03d/26', $i + 1),
                'batch_id' => $batch->id,
                'product_id' => $outputs[$i % 3]->id,
                'started_on' => Carbon::create(2026, rand(2, 4), rand(1, 20)),
                'ended_on' => Carbon::create(2026, rand(4, 5), rand(1, 28)),
                'quantity' => $qty,
                'current_quantity' => 0,
            ]);
            $stock->applyProcess($process);
            $processes->push($process);
        }

        // Mark a couple of raw batches ready to export as-is
        $batches->skip(6)->each(fn ($b) => $b->update(['status' => BatchStatus::Ready]));

        // Export orders with sealed-container lines. Each export draws from its
        // own distinct sources, and each line takes a safe fraction of what's
        // available so allocation never exceeds stock.
        $containerPrefix = ['MSKU', 'TCLU', 'CMAU', 'HLBU', 'APZU'];
        $plan = [
            [$customers->values()[0], $processes->slice(0, 2)->values()],
            [$customers->values()[1], $processes->slice(2, 2)->values()],
            [$customers->values()[2], $batches->slice(6, 2)->values()],
        ];

        foreach ($plan as $ci => [$customer, $sources]) {
            $export = Export::create([
                'customer_id' => $customer->id,
                'ordered_on' => Carbon::create(2026, 4 + $ci, rand(1, 10)),
                'shipped_on' => Carbon::create(2026, 5 + $ci, rand(11, 25)),
                'po_number' => sprintf('PO-2026-%03d', $ci + 1),
                'coa_number' => sprintf('COA-%04d', rand(1000, 9999)),
                'bol_number' => sprintf('BOL-%04d', rand(1000, 9999)),
            ]);

            foreach ($sources as $li => $source) {
                $qty = max(1000, (int) (floor((float) $source->current_quantity * 0.4 / 1000) * 1000));
                ExportResource::saveLine($export, [
                    'source_type' => $source instanceof Process ? 'process' : 'batch',
                    'source_id' => $source->id,
                    'quantity' => (string) $qty,
                    'serial' => sprintf('%02d', $li + 1),
                    'container_no' => $containerPrefix[($ci + $li) % 5].rand(1000000, 9999999),
                    'seal_no' => 'SL'.rand(1000000, 9999999),
                ]);
            }
        }
    }
}
