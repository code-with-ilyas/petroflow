<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CngReading extends Model
{
    protected $fillable = [
        'tenant_id',
        'station_id',
        'product_id',
        'compressor_name',
        'previous_meter',
        'current_meter',
        'kg_sold',
        'rate',
        'total_amount',
        'pressure_bar',
        'reading_date',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'previous_meter' => 'decimal:2',
            'current_meter' => 'decimal:2',
            'kg_sold' => 'decimal:2',
            'rate' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'pressure_bar' => 'decimal:2',
            'reading_date' => 'date',
        ];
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
