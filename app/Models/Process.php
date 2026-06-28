<?php

namespace App\Models;

use App\Models\Concerns\Stockable;
use App\Observers\ProcessObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy(ProcessObserver::class)]
class Process extends Model
{
    use HasFactory, SoftDeletes, Stockable;

    protected $fillable = [
        'code', 'batch_id', 'product_id', 'started_on', 'ended_on',
        'quantity', 'current_quantity', 'reconciled', 'legacy_id',
    ];

    protected $casts = [
        'started_on' => 'date',
        'ended_on' => 'date',
        'quantity' => 'decimal:2',
        'current_quantity' => 'decimal:2',
        'reconciled' => 'boolean',
    ];

    /** The source raw batch this lot was processed from. */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    /** The output product/grade. */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
