<?php

namespace App\Models;

use App\Enums\BatchStatus;
use App\Models\Concerns\Stockable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Batch extends Model
{
    use HasFactory, SoftDeletes, Stockable;

    protected $fillable = [
        'code', 'product_id', 'vendor_id', 'harvest_date', 'received_date',
        'truck_no', 'quantity', 'current_quantity', 'status', 'reconciled', 'legacy_id',
    ];

    protected $casts = [
        'harvest_date' => 'date',
        'received_date' => 'date',
        'quantity' => 'decimal:2',
        'current_quantity' => 'decimal:2',
        'status' => BatchStatus::class,
        'reconciled' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function processes(): HasMany
    {
        return $this->hasMany(Process::class);
    }
}
