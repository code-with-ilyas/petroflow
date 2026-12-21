<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Nozzle extends Model
{
    protected $fillable = [
        'tenant_id',
        'station_id',
        'dispenser_id',
        'tank_id',
        'product_id',
        'name',
        'nozzle_number',
        'current_reading',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'current_reading' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function dispenser(): BelongsTo
    {
        return $this->belongsTo(Dispenser::class);
    }

    public function tank(): BelongsTo
    {
        return $this->belongsTo(FuelTank::class, 'tank_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    public function readings(): HasMany
    {
        return $this->hasMany(MeterReading::class)->latest('reading_date');
    }
}
