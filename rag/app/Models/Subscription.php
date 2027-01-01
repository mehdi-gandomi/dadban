<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['trial_ends_at' => 'datetime', 'current_period_start' => 'datetime', 'current_period_end' => 'datetime', 'grace_ends_at' => 'datetime', 'canceled_at' => 'datetime', 'cancel_at_period_end' => 'boolean'];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function isUsable(): bool
    {
        return match ($this->status) {
            'trialing' => ! $this->trial_ends_at || $this->trial_ends_at->isFuture(),
            'active' => ! $this->current_period_end || $this->current_period_end->isFuture(),
            'past_due' => $this->grace_ends_at && $this->grace_ends_at->isFuture(),
            default => false,
        };
    }
}
