<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sale extends Model
{
    protected $fillable = [
        'tenant_id',
        'station_id',
        'invoice_no',
        'sale_type',
        'product_id',
        'customer_id',
        'quantity',
        'unit_price',
        'total_amount',
        'payment_method',
        'customer_name',
        'status',
        'reversed_by',
        'reversal_reason',
        'sold_at',
        'created_by',
        'discount_amount',
        'received_amount',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'sold_at' => 'datetime',
            'discount_amount' => 'decimal:2',
            'received_amount' => 'decimal:2',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
