<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'plan_name',
        'billing_type',
        'amount',
        'starts_at',
        'expires_at',
        'grace_ends_at',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'grace_ends_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    public function isLifetime(): bool
    {
        return $this->billing_type === 'lifetime';
    }

    public function inGracePeriod(): bool
    {
        if ($this->isLifetime() || $this->status === 'suspended' || ! $this->expires_at) {
            return false;
        }

        $graceEnd = $this->grace_ends_at ?? $this->expires_at->copy()->addDays(7);

        return now()->gt($this->expires_at) && now()->lte($graceEnd);
    }

    public function isAccessible(): bool
    {
        if ($this->status === 'suspended' || $this->status === 'expired') {
            return false;
        }

        if ($this->isLifetime()) {
            return $this->status === 'active';
        }

        if (! $this->expires_at) {
            return $this->status === 'active';
        }

        $graceEnd = $this->grace_ends_at ?? $this->expires_at->copy()->addDays(7);

        return now()->lte($graceEnd);
    }
}
