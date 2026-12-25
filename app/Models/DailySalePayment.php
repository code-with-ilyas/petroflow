<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailySalePayment extends Model
{
    protected $fillable = ['tenant_id', 'station_id', 'sale_date', 'shift_label', 'fuel_total', 'lub_total', 'total_amount', 'cash_amount', 'pso_card_amount', 'bank_amount', 'udhar_amount', 'customer_id', 'created_by'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    protected function casts(): array
    {
        return ['sale_date' => 'date'];
    }
}
