<?php

namespace App\Models;

use App\Observers\ExportObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy(ExportObserver::class)]
class Export extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_id', 'ordered_on', 'shipped_on',
        'po_number', 'coa_number', 'bol_number', 'legacy_id',
    ];

    protected $casts = [
        'ordered_on' => 'date',
        'shipped_on' => 'date',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(ExportLine::class);
    }
}
