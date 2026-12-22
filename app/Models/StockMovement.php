<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    protected $fillable = [
        'tenant_id',
        'station_id',
        'product_id',
        'tank_id',
        'movement_type',
        'qty_in',
        'qty_out',
        'balance_after',
        'tank_qty_in',
        'tank_qty_out',
        'tank_balance_after',
        'unit_cost',
        'reference_type',
        'reference_id',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'qty_in' => 'decimal:2',
            'qty_out' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'tank_qty_in' => 'decimal:2',
            'tank_qty_out' => 'decimal:2',
            'tank_balance_after' => 'decimal:2',
            'unit_cost' => 'decimal:4',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function tank(): BelongsTo
    {
        return $this->belongsTo(FuelTank::class, 'tank_id');
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function typeLabel(): string
    {
        return match ($this->movement_type) {
            'opening' => 'Opening Balance',
            'purchase' => 'Purchase In',
            'sale' => 'Sale Out',
            'meter_sale' => 'Meter Sale Out',
            'cng_sale' => 'CNG Sale Out',
            'trip_sale' => 'Driver Trip Out',
            'sale_reversal' => 'Sale Reversal In',
            'dip_adjustment' => 'Dip Adjustment',
            default => ucwords(str_replace('_', ' ', $this->movement_type)),
        };
    }
}
