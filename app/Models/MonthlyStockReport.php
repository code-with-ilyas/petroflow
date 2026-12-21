<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonthlyStockReport extends Model
{
    protected $fillable = [
        'tenant_id',
        'station_id',
        'report_month',
        'total_products',
        'total_stock_qty',
        'total_cost_value',
        'total_retail_value',
        'snapshot_data',
        'generated_at',
    ];

    protected $casts = [
        'total_stock_qty' => 'decimal:2',
        'total_cost_value' => 'decimal:2',
        'total_retail_value' => 'decimal:2',
        'snapshot_data' => 'array',
        'generated_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }
}
