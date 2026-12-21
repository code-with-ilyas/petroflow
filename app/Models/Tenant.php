<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'owner_name',
        'email',
        'phone',
        'address',
        'pump_mode',
        'station_limit',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'station_limit' => 'integer',
        ];
    }

    public function stations(): HasMany
    {
        return $this->hasMany(Station::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function latestSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->latestOfMany();
    }

    public function isSinglePump(): bool
    {
        return $this->pump_mode === 'single';
    }

    public function isMultiPump(): bool
    {
        return $this->pump_mode === 'multiple';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Enforce station creation limit configured by Super Admin.
     */
    public function canAddStation(): bool
    {
        $currentCount = $this->stations()->count();

        if ($this->isSinglePump()) {
            return $currentCount < 1;
        }

        if ($this->station_limit === null) {
            return true;
        }

        return $currentCount < $this->station_limit;
    }

    public function hasValidSubscription(): bool
    {
        $subscription = $this->latestSubscription;

        if (! $subscription) {
            return false;
        }

        return $subscription->isAccessible();
    }
}
