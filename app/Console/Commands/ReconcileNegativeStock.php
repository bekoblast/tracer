<?php

namespace App\Console\Commands;

use App\Models\Batch;
use App\Models\Process;
use App\Services\StockService;
use Illuminate\Console\Command;

class ReconcileNegativeStock extends Command
{
    protected $signature = 'tracer:reconcile-negatives';

    protected $description = 'Clamp any negative batch/process stock to zero via an audited adjustment, and flag the record as reconciled.';

    public function handle(StockService $stock): int
    {
        $total = 0;

        foreach (['batch' => Batch::class, 'process' => Process::class] as $label => $model) {
            foreach ($model::where('current_quantity', '<', 0)->get() as $record) {
                // Positive top-up that brings the balance to exactly zero.
                $amount = bcmul((string) $record->current_quantity, '-1', 2);

                $stock->adjust($record, $amount, 'Legacy reconciliation: negative balance clamped to zero');

                $record->reconciled = true;
                $record->saveQuietly();

                $this->line("  {$label} {$record->code}: clamped to 0 (adjustment +{$amount})");
                $total++;
            }
        }

        $this->info("Reconciled {$total} record(s) with negative stock.");

        return self::SUCCESS;
    }
}
