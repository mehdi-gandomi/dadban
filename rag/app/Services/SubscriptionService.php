<?php

namespace App\Services;

use App\Models\AiService;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SubscriptionService
{
    public function startTrial(Organization $org, string $planCode = 'trial'): Subscription
    {
        $plan = Plan::where('code', $planCode)->first() ?? Plan::where('code', 'trial')->firstOrFail();

        return DB::transaction(function () use ($org, $plan) {
            $existing = $org->subscription()->whereIn('status', ['trialing', 'active', 'past_due'])->first();
            if ($existing) {
                return $existing;
            } // idempotent provisioning
            $sub = Subscription::create(['organization_id' => $org->id, 'plan_id' => $plan->id, 'status' => 'trialing',
                'trial_ends_at' => now()->addDays($plan->trial_days ?: config('danagoo.trial_days', 14)),
                'current_period_start' => now(), 'current_period_end' => now()->addDays($plan->trial_days ?: 14)]);
            $this->applyPlan($org, $plan, 'trialing');

            return $sub;
        });
    }

    public function activate(Subscription $sub, ?Plan $plan = null): Subscription
    {
        $plan ??= $sub->plan;
        $sub->forceFill(['status' => 'active', 'plan_id' => $plan?->id, 'current_period_start' => now(),
            'current_period_end' => now()->addMonth(), 'grace_ends_at' => null, 'cancel_at_period_end' => false, 'canceled_at' => null])->save();
        if ($plan) {
            $this->applyPlan($sub->organization, $plan, 'active');
        }

        return $sub;
    }

    public function cancel(Subscription $sub, bool $immediate = false): Subscription
    {
        $sub->forceFill($immediate
            ? ['status' => 'canceled', 'canceled_at' => now(), 'current_period_end' => now()]
            : ['cancel_at_period_end' => true, 'canceled_at' => now()])->save();
        if ($immediate) {
            $sub->organization->forceFill(['subscription_status' => 'canceled'])->save();
        }

        return $sub;
    }

    /** Expire trials/periods, move to grace then expired. Never deletes data. */
    public function sweep(): int
    {
        if (! Schema::hasTable('subscriptions')) {
            return 0;
        }
        $changed = 0;
        Subscription::whereIn('status', ['trialing', 'active', 'past_due'])->with('organization')->chunkById(100, function ($subs) use (&$changed) {
            foreach ($subs as $sub) {
                $end = $sub->status === 'trialing' ? $sub->trial_ends_at : $sub->current_period_end;
                if ($sub->status !== 'past_due' && $end && $end->isPast()) {
                    if ($sub->cancel_at_period_end) {
                        $sub->forceFill(['status' => 'expired'])->save();
                        $sub->organization->forceFill(['subscription_status' => 'expired'])->save();
                    } else {
                        $sub->forceFill(['status' => 'past_due', 'grace_ends_at' => now()->addDays(config('danagoo.grace_days', 3))])->save();
                        $sub->organization->forceFill(['subscription_status' => 'past_due'])->save();
                    }
                    $changed++;
                } elseif ($sub->status === 'past_due' && $sub->grace_ends_at?->isPast()) {
                    $sub->forceFill(['status' => 'expired'])->save();
                    $sub->organization->forceFill(['subscription_status' => 'expired'])->save();
                    $changed++;
                }
            }
        });

        return $changed;
    }

    public function usable(Organization $org): bool
    {
        if (! $org->billing_enforced && ! config('danagoo.enforce_subscription')) {
            return true;
        }
        $sub = $org->subscription()->with('plan')->first();
        if (! $sub || ! $sub->isUsable()) {
            return false;
        }
        // BYOK plan: customer key required, platform credit is not spent.
        if ($sub->plan?->isByok()) {
            return AiService::where('organization_id', $org->id)
                ->where('key_owner', 'customer')->where('enabled', true)
                ->whereNotNull('api_key')->exists();
        }

        return true;
    }

    private function applyPlan(Organization $org, Plan $plan, string $status): void
    {
        $org->forceFill(['plan' => $plan->code, 'subscription_status' => $status,
            'monthly_conversation_quota' => $plan->limit('conversations') ?: $org->monthly_conversation_quota,
            'monthly_cost_cap' => $plan->limit('cost_cap') ?? $org->monthly_cost_cap,
            'plan_renews_at' => now()->addMonth()])->save();
    }

    /** Usage warnings at configured percents; returns newly crossed percents. */
    public function checkWarnings(Organization $org): array
    {
        $ent = app(Entitlements::class);
        $usage = $ent->usage($org);
        $crossed = [];
        $state = $org->onboarding_state ?? [];
        $sent = $state['usage_warnings'] ?? [];
        foreach (['conversations', 'platform_cost'] as $key) {
            $limit = $key === 'conversations' ? ($org->monthly_conversation_quota ?: $ent->limit($org, $key)) : $org->monthly_cost_cap;
            if (! $limit) {
                continue;
            }
            $pct = (int) floor(($usage[$key] / $limit) * 100);
            foreach (config('danagoo.usage_warning_percents', [70, 90, 100]) as $threshold) {
                $id = $key.':'.$threshold.':'.now()->format('Y-m');
                if ($pct >= $threshold && ! in_array($id, $sent, true)) {
                    $crossed[] = ['key' => $key, 'percent' => $threshold];
                    $sent[] = $id;
                }
            }
        }
        if ($crossed) {
            $state['usage_warnings'] = $sent;
            $org->forceFill(['onboarding_state' => $state])->save();
        }

        return $crossed;
    }
}
