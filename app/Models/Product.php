<?php

namespace App\Models;

use App\Enums\ProductGrade;
use App\Enums\ProductSpecies;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'code', 'species', 'grade', 'legacy_id',
    ];

    protected $casts = [
        'species' => ProductSpecies::class,
        'grade' => ProductGrade::class,
    ];

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    public function processes(): HasMany
    {
        return $this->hasMany(Process::class);
    }
}
