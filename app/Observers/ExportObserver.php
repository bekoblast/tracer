<?php

namespace App\Observers;

use App\Models\Export;
use App\Services\StockService;

class ExportObserver
{
    public function __construct(private StockService $stock) {}

    /**
     * When an export order is removed, return every container line's quantity
     * back to its source batch/process.
     */
    public function deleting(Export $export): void
    {
        foreach ($export->lines()->get() as $line) {
            $this->stock->reverseReference($line);
        }
    }
}
