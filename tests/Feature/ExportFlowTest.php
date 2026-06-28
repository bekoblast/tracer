<?php

namespace Tests\Feature;

use App\Exceptions\InsufficientStockException;
use App\Filament\Resources\ExportResource;
use App\Models\Batch;
use App\Models\Export;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExportFlowTest extends TestCase
{
    use RefreshDatabase;

    private function batchWithStock(string $qty): Batch
    {
        $batch = Batch::factory()->create(['quantity' => $qty, 'current_quantity' => '0.00']);
        app(StockService::class)->intake($batch, $qty);

        return $batch;
    }

    private function lineRow(Batch $batch, string $qty): array
    {
        return [
            'source_type' => 'batch',
            'source_id' => $batch->id,
            'quantity' => $qty,
            'serial' => '01',
            'container_no' => 'CONT-1',
            'seal_no' => 'SEAL-1',
        ];
    }

    public function test_creating_an_export_allocates_stock_from_sources(): void
    {
        $batch = $this->batchWithStock('1000');

        DB::transaction(function () use ($batch) {
            $export = Export::factory()->create();
            ExportResource::saveLine($export, $this->lineRow($batch, '250'));
        });

        $this->assertSame('750.00', $batch->fresh()->current_quantity);
        $this->assertSame(1, Export::count());
    }

    public function test_over_allocating_a_line_rolls_back_the_whole_order(): void
    {
        $batch = $this->batchWithStock('100');

        $threw = false;
        try {
            DB::transaction(function () use ($batch) {
                $export = Export::factory()->create();
                ExportResource::saveLine($export, $this->lineRow($batch, '500'));
            });
        } catch (InsufficientStockException) {
            $threw = true;
        }

        $this->assertTrue($threw);
        $this->assertSame('100.00', $batch->fresh()->current_quantity, 'Stock must be untouched');
        $this->assertSame(0, Export::count(), 'No export should have been created');
    }

    public function test_deleting_an_export_returns_stock_to_source(): void
    {
        $batch = $this->batchWithStock('1000');

        $export = Export::factory()->create();
        ExportResource::saveLine($export, $this->lineRow($batch, '400'));
        $this->assertSame('600.00', $batch->fresh()->current_quantity);

        $export->delete(); // soft delete -> ExportObserver releases stock

        $this->assertSame('1000.00', $batch->fresh()->current_quantity);
    }
}
