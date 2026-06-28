<?php

namespace Tests\Feature;

use App\Exceptions\InsufficientStockException;
use App\Models\Batch;
use App\Models\Export;
use App\Models\ExportLine;
use App\Models\Process;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockServiceTest extends TestCase
{
    use RefreshDatabase;

    private StockService $stock;

    protected function setUp(): void
    {
        parent::setUp();
        $this->stock = app(StockService::class);
    }

    /** A batch that starts empty so its balance is driven purely by the ledger. */
    private function emptyBatch(): Batch
    {
        return Batch::factory()->create(['quantity' => '0', 'current_quantity' => '0.00']);
    }

    private function exportLineFrom(Batch|Process $source, string $qty): ExportLine
    {
        $line = new ExportLine([
            'export_id' => Export::factory()->create()->id,
            'quantity' => $qty,
            'serial' => '01',
            'container_no' => 'CONT-1',
            'seal_no' => 'SEAL-1',
        ]);
        $line->sourceable()->associate($source);
        $line->save();

        return $line;
    }

    public function test_intake_adds_stock_and_records_a_movement(): void
    {
        $batch = $this->emptyBatch();

        $this->stock->intake($batch, '1000');

        $this->assertSame('1000.00', $batch->fresh()->current_quantity);
        $this->assertSame(1, $batch->stockMovements()->count());
    }

    public function test_processing_consumes_the_source_batch_and_creates_processed_stock(): void
    {
        $batch = $this->emptyBatch();
        $this->stock->intake($batch, '1000');

        $process = Process::factory()->create([
            'batch_id' => $batch->id,
            'quantity' => '300',
            'current_quantity' => '0.00',
        ]);

        $this->stock->applyProcess($process);

        $this->assertSame('700.00', $batch->fresh()->current_quantity);
        $this->assertSame('300.00', $process->fresh()->current_quantity);
    }

    public function test_over_allocating_a_process_is_rejected_and_leaves_stock_untouched(): void
    {
        $batch = $this->emptyBatch();
        $this->stock->intake($batch, '100');

        $process = Process::factory()->create([
            'batch_id' => $batch->id,
            'quantity' => '500',
            'current_quantity' => '0.00',
        ]);

        $threw = false;
        try {
            $this->stock->applyProcess($process);
        } catch (InsufficientStockException) {
            $threw = true;
        }

        $this->assertTrue($threw, 'Expected InsufficientStockException');
        $this->assertSame('100.00', $batch->fresh()->current_quantity, 'Batch balance must be unchanged');
        $this->assertSame(0, $process->fresh()->stockMovements()->count(), 'Process must have no stock');
    }

    public function test_export_allocation_reduces_stock_and_reversal_restores_it(): void
    {
        $batch = $this->emptyBatch();
        $this->stock->intake($batch, '1000');

        $line = $this->exportLineFrom($batch, '250');
        $this->stock->applyExportLine($line);

        $this->assertSame('750.00', $batch->fresh()->current_quantity);

        $this->stock->reverseReference($line);

        $this->assertSame('1000.00', $batch->fresh()->current_quantity);
    }

    public function test_over_allocating_an_export_line_is_rejected(): void
    {
        $batch = $this->emptyBatch();
        $this->stock->intake($batch, '100');

        $line = $this->exportLineFrom($batch, '500');

        $threw = false;
        try {
            $this->stock->applyExportLine($line);
        } catch (InsufficientStockException) {
            $threw = true;
        }

        $this->assertTrue($threw, 'Expected InsufficientStockException');
        $this->assertSame('100.00', $batch->fresh()->current_quantity);
    }

    public function test_cached_balance_always_equals_the_signed_sum_of_movements(): void
    {
        $batch = $this->emptyBatch();
        $this->stock->intake($batch, '1000');            // +1000

        $process = Process::factory()->create([
            'batch_id' => $batch->id,
            'quantity' => '300',
            'current_quantity' => '0.00',
        ]);
        $this->stock->applyProcess($process);            // -300 on batch

        $this->stock->applyExportLine($this->exportLineFrom($batch, '200')); // -200 on batch

        $batch->refresh();
        $ledgerSum = bcadd((string) $batch->stockMovements()->sum('quantity'), '0', 2);

        $this->assertSame('500.00', $batch->current_quantity);
        $this->assertSame($batch->current_quantity, $ledgerSum);
    }
}
