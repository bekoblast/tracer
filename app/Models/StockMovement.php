<?php

namespace App\Models;

use App\Enums\StockMovementType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Immutable stock ledger. One row per change to a Batch/Process balance.
 */
class StockMovement extends Model
{
    protected $fillable = [
        'sourceable_type', 'sourceable_id', 'type', 'quantity',
        'balance_after', 'reference_type', 'reference_id', 'note', 'user_id',
    ];

    protected $casts = [
        'type' => StockMovementType::class,
        'quantity' => 'decimal:2',
        'balance_after' => 'decimal:2',
    ];

    /** The Batch or Process whose balance changed. */
    public function sourceable(): MorphTo
    {
        return $this->morphTo();
    }

    /** What caused the movement: a Process or an ExportLine (nullable). */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
