<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyClosing extends Model
{
    protected $fillable = [
        'tenant_id',
        'station_id',
        'closing_date',
        'opening_cash',
        'cash_sales',
        'card_sales',
        'bank_sales',
        'credit_sales',
        'expenses_total',
        'supplier_payments_total',
        'expected_cash',
        'actual_cash',
        'cash_difference',
        'status',
        'approved_by',
        'approved_at',
        'created_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'closing_date' => 'date',
            'opening_cash' => 'decimal:2',
            'cash_sales' => 'decimal:2',
            'card_sales' => 'decimal:2',
            'bank_sales' => 'decimal:2',
            'credit_sales' => 'decimal:2',
            'expenses_total' => 'decimal:2',
            'supplier_payments_total' => 'decimal:2',
            'expected_cash' => 'decimal:2',
            'actual_cash' => 'decimal:2',
            'cash_difference' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
