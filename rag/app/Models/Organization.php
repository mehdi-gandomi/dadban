<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    protected $fillable = ['name', 'slug', 'monthly_cost_cap', 'usage_alert_percent', 'plan', 'monthly_conversation_quota'];

    public function bots(): HasMany
    {
        return $this->hasMany(LegalSetting::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'memberships')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function usageEvents(): HasMany
    {
        return $this->hasMany(UsageEvent::class);
    }

    public function monthCost(): float
    {
        return $this->usageCostSince(now()->startOfMonth());
    }

    public function capExceeded(): bool
    {
        return $this->monthly_cost_cap !== null && $this->monthCost() >= (float) $this->monthly_cost_cap;
    }

    public function usageAlert(): bool
    {
        if ($this->monthly_cost_cap === null || (float) $this->monthly_cost_cap <= 0) {
            return false;
        }

        return $this->monthCost() >= (float) $this->monthly_cost_cap * ($this->usage_alert_percent / 100);
    }

    public function usageCostSince($since): float
    {
        return (float) $this->usageEvents()
            ->where('created_at', '>=', $since)
            ->sum('cost');
    }
}
