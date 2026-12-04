<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WasteTransaction extends Model
{
    protected $fillable = [
        'user_id',
        'waste_category_id',
        'deposit_group_id',
        'weight_kg',
        'price_per_kg',
        'notes',
        'photo_path',
        'rejection_reason',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'weight_kg' => 'decimal:2',
            'price_per_kg' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(WasteCategory::class, 'waste_category_id');
    }

    public function getTotalValueAttribute(): float
    {
        return (float) $this->weight_kg * (float) $this->price_per_kg;
    }
}
