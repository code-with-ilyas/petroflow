<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeterReading extends Model
{
    protected $fillable = [
        'tenant_id',
        'station_id',
        'nozzle_id',
        'product_id',
        'previous_reading',
        'current_reading',
        'quantity_sold',
        'gross_quantity',
        'test_quantity',
        'rate',
        'total_amount',
        'reading_date',
        'shift_label',
        'is_rollover',
        'is_replacement',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'previous_reading' => 'decimal:2',
            'current_reading' => 'decimal:2',
            'quantity_sold' => 'decimal:2',
            'gross_quantity' => 'decimal:2',
            'test_quantity' => 'decimal:2',
            'rate' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'reading_date' => 'date',
            'is_rollover' => 'boolean',
            'is_replacement' => 'boolean',
        ];
    }

    public function nozzle(): BelongsTo
    {
        return $this->belongsTo(Nozzle::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }
}
