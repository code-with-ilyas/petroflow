<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'current_station_id',
        'name',
        'email',
        'phone',
        'profile_photo',
        'password',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function currentStation(): BelongsTo
    {
        return $this->belongsTo(Station::class, 'current_station_id');
    }

    public function stations(): BelongsToMany
    {
        return $this->belongsToMany(Station::class, 'station_user')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('Super Admin');
    }

    public function isBusinessOwner(): bool
    {
        return $this->hasRole('Business Owner');
    }

    /**
     * Return all stations this user is authorized to access.
     */
    public function accessibleStations(): Collection
    {
        if ($this->isSuperAdmin()) {
            return Station::query()->where('is_active', true)->get();
        }

        if (! $this->tenant_id) {
            return new Collection();
        }

        if ($this->isBusinessOwner()) {
            return Station::query()
                ->where('tenant_id', $this->tenant_id)
                ->where('is_active', true)
                ->get();
        }

        return $this->stations()
            ->where('stations.tenant_id', $this->tenant_id)
            ->where('stations.is_active', true)
            ->get();
    }

    /**
     * Backend enforcement check for station-level authorization.
     */
    public function hasStationAccess(int|Station $station): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $stationModel = $station instanceof Station
            ? $station
            : Station::query()->find($station);

        if (! $stationModel || ! $stationModel->is_active) {
            return false;
        }

        if ((int) $stationModel->tenant_id !== (int) $this->tenant_id) {
            return false;
        }

        if ($this->isBusinessOwner()) {
            return true;
        }

        return $this->stations()
            ->where('stations.id', $stationModel->id)
            ->exists();
    }
}
