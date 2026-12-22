<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseReturn extends Model
{
    protected $fillable = [
        'tenant_id', 'station_id', 'purchase_id', 'supplier_id', 'product_id',
        'return_no', 'quantity', 'rate', 'total_amount', 'reason',
        'returned_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'rate' => 'decimal:4',
            'total_amount' => 'decimal:2',
            'returned_at' => 'datetime',
        ];
    }

    public function purchase(): BelongsTo { return $this->belongsTo(Purchase::class); }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function station(): BelongsTo { return $this->belongsTo(Station::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
