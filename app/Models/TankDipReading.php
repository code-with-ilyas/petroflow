<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TankDipReading extends Model
{
    protected $fillable = [
        'tenant_id',
        'station_id',
        'tank_id',
        'dip_mm',
        'book_stock',
        'measured_stock',
        'variance',
        'recorded_by',
        'notes',
        'reading_at',
    ];

    protected function casts(): array
    {
        return [
            'dip_mm' => 'decimal:2',
            'book_stock' => 'decimal:2',
            'measured_stock' => 'decimal:2',
            'variance' => 'decimal:2',
            'reading_at' => 'datetime',
        ];
    }

    public function tank(): BelongsTo
    {
        return $this->belongsTo(FuelTank::class, 'tank_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
