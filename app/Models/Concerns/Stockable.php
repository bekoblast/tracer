<?php

namespace App\Models\Concerns;

use App\Models\ExportLine;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Shared behaviour for things that hold stock (Batch, Process).
 * The `current_quantity` column is a cache; the source of truth is the
 * signed sum of related stock_movements.
 */
trait Stockable
{
    public function stockMovements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'sourceable');
    }

    public function exportLines(): MorphMany
    {
        return $this->morphMany(ExportLine::class, 'sourceable');
    }

    /**
     * Recompute the cached balance from the ledger. Returns the new balance.
     */
    public function recalculateCurrentQuantity(): float
    {
        $sum = (float) $this->stockMovements()->sum('quantity');
        $this->updateQuietly(['current_quantity' => $sum]);

        return $sum;
    }
}
