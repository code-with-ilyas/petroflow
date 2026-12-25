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

    /**
     * Fuel/product types selected for this client (Super Admin picks
     * Petrol / Diesel / CNG / Lubricants at account creation; stored
     * on stations). A type counts when any station has it. Only
     * selected types may appear anywhere in the client's software.
     *
     * @return array<int, string> subset of petrol, diesel, hobc, cng, lubricants
     */
    public function fuelTypes(): array
    {
        $stations = $this->relationLoaded('stations') ? $this->stations : $this->stations()->get();
        $types = [];
        foreach (['petrol', 'diesel', 'hobc', 'cng', 'lubricants'] as $type) {
            if ($stations->contains(fn ($s) => (bool) $s->{'has_'.$type})) {
                $types[] = $type;
            }
        }

        return $types;
    }

    public function hasFuelType(string $type): bool
    {
        return in_array($type, $this->fuelTypes(), true);
    }

    /** Product categories this client may see/use. */
    public function allowedProductCategories(): array
    {
        $cats = ['other'];
        foreach (['petrol', 'diesel', 'hobc', 'cng'] as $type) {
            if ($this->hasFuelType($type)) {
                $cats[] = $type;
            }
        }
        if ($this->hasFuelType('lubricants')) {
            $cats[] = 'lubricant';
            $cats[] = 'engine_oil';
        }

        return $cats;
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
