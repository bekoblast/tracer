<?php

namespace App\Observers;

use App\Models\Process;
use App\Services\StockService;

class ProcessObserver
{
    public function __construct(private StockService $stock) {}

    /**
     * When a processed lot is removed, return the consumed raw material to its
     * source batch and zero out the lot's own produced stock (compensating
     * reversal entries in the ledger).
     */
    public function deleting(Process $process): void
    {
        $this->stock->reverseReference($process);
    }
}
