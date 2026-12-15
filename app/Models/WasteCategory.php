<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WasteCategory extends Model
{
    protected $fillable = [
        'name',
        'unit',
        'price_per_kg',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_per_kg' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WasteTransaction::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(CollectorSale::class);
    }

    public function priceHistories(): HasMany
    {
        return $this->hasMany(WasteCategoryPriceHistory::class);
    }
}
