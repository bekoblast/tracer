<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ExportLine extends Model
{
    use HasFactory;

    protected $fillable = [
        'export_id', 'sourceable_type', 'sourceable_id',
        'serial', 'quantity', 'container_no', 'seal_no', 'legacy_id',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
    ];

    public function export(): BelongsTo
    {
        return $this->belongsTo(Export::class);
    }

    /** The Batch or Process this container line draws from. */
    public function sourceable(): MorphTo
    {
        return $this->morphTo();
    }

    /** Ledger movements caused by this line (the export_out, and any reversal). */
    public function stockMovements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'reference');
    }
}
