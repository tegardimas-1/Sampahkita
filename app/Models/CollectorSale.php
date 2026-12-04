<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollectorSale extends Model
{
    protected $fillable = [
        'waste_category_id',
        'buyer_name',
        'weight_kg',
        'price_per_kg',
        'sale_date',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'weight_kg' => 'decimal:2',
            'price_per_kg' => 'decimal:2',
            'sale_date' => 'date',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(WasteCategory::class, 'waste_category_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function getTotalValueAttribute(): float
    {
        return (float) $this->weight_kg * (float) $this->price_per_kg;
    }
}
