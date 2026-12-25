<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Station extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'name',
        'code',
        'city',
        'address',
        'phone',
        'is_active',
        'has_petrol',
        'has_diesel',
        'has_cng',
        'has_lubricants',
        'has_hobc',
        'nozzle_entry_mode',
        'closing_lock_enabled',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'has_petrol' => 'boolean',
            'has_diesel' => 'boolean',
            'has_cng' => 'boolean',
            'has_lubricants' => 'boolean',
            'has_hobc' => 'boolean',
            'closing_lock_enabled' => 'boolean',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'station_user')
            ->withPivot('is_primary')
            ->withTimestamps();
    }
}
