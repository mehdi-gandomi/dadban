<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Plan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Entitlements
{
    public function planFor(Organization $org): ?Plan
    {
        if (! Schema::hasTable('plans')) {
            return null;
        }
        $sub = Schema::hasTable('subscriptions') ? $org->subscription()->with('plan')->first() : null;

        return $sub?->plan ?? Plan::where('code', $org->plan ?: 'trial')->first() ?? Plan::where('code', 'trial')->first();
    }

    public function allows(Organization $org, string $feature): bool
    {
        if (! $org->billing_enforced && ! config('danagoo.enforce_subscription')) {
            return true;
        } // legacy installs unchanged

        return $this->planFor($org)?->allows($feature) ?? false;
    }

    public function limit(Organization $org, string $key): ?int
    {
        $v = $this->planFor($org)?->limit($key);

        return $v === null ? null : (int) $v;
    }

    public function usage(Organization $org): array
    {
        $botIds = $org->bots()->pluck('id');

        return [
            'bots' => $botIds->count(),
            'operators' => $org->members()->count(),
            'sources' => DB::table('legal_sources')->whereIn('bot_id', $botIds)->count(),
            'conversations' => DB::table('consultations')->whereIn('bot_id', $botIds)
                ->where('created_at', '>=', now()->startOfMonth())->count(),
            'platform_cost' => $org->monthCost(),
            'customer_cost' => (float) $org->usageEvents()->where('created_at', '>=', now()->startOfMonth())
                ->where('meta->key_owner', 'customer')->sum('cost'),
        ];
    }

    public function exceeded(Organization $org, string $key): bool
    {
        $limit = $key === 'conversations' ? ($org->monthly_conversation_quota ?: $this->limit($org, $key)) : $this->limit($org, $key);
        if (! $limit) {
            return false;
        }

        return ($this->usage($org)[$key] ?? 0) >= $limit;
    }
}
