<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverTrip extends Model
{
    protected $fillable = [
        'tenant_id',
        'station_id',
        'driver_id',
        'customer_id',
        'product_id',
        'sale_id',
        'trip_no',
        'driver_name',
        'driver_phone',
        'vehicle_no',
        'route_from',
        'route_to',
        'trip_date',
        'litres_issued',
        'unit_price',
        'fuel_amount',
        'trip_allowance',
        'payment_method',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'trip_date' => 'date',
        'litres_issued' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'fuel_amount' => 'decimal:2',
        'trip_allowance' => 'decimal:2',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
