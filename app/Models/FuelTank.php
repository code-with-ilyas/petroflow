<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FuelTank extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'station_id',
        'product_id',
        'name',
        'capacity',
        'current_stock',
        'minimum_stock_alert',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'decimal:2',
            'current_stock' => 'decimal:2',
            'minimum_stock_alert' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function dipReadings(): HasMany
    {
        return $this->hasMany(TankDipReading::class, 'tank_id')->latest('reading_at');
    }

    public function fillPercentage(): int
    {
        if ((float) $this->capacity <= 0) {
            return 0;
        }

        return (int) min(100, max(0, round(((float) $this->current_stock / (float) $this->capacity) * 100)));
    }

    public function isLowStock(): bool
    {
        return (float) $this->current_stock <= (float) $this->minimum_stock_alert;
    }
}
