<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Driver extends Model
{
    protected $fillable = [
        'tenant_id',
        'station_id',
        'name',
        'phone',
        'cnic',
        'license_no',
        'vehicle_no',
        'default_route_from',
        'default_route_to',
        'default_allowance',
        'is_active',
    ];

    protected $casts = [
        'default_allowance' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    public function trips(): HasMany
    {
        return $this->hasMany(DriverTrip::class);
    }
}
