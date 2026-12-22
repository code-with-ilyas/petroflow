<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'station_id',
        'name',
        'category',
        'unit',
        'purchase_price',
        'average_cost',
        'selling_price',
        'current_stock',
        'minimum_stock_alert',
        'is_active',
        'image_path',
    ];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:2',
            'average_cost' => 'decimal:4',
            'selling_price' => 'decimal:2',
            'current_stock' => 'decimal:2',
            'minimum_stock_alert' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    public function priceHistories(): HasMany
    {
        return $this->hasMany(ProductPriceHistory::class)->latest();
    }

    public function tanks(): HasMany
    {
        return $this->hasMany(FuelTank::class);
    }

    public function imageUrl(): ?string { return $this->image_path ? asset($this->image_path) : null; }

    public function profitMargin(): float
    {
        return (float) $this->selling_price - (float) $this->purchase_price;
    }

    public function isLowStock(): bool
    {
        return (float) $this->current_stock <= (float) $this->minimum_stock_alert;
    }
}
