<?php

namespace App\Services;

use App\Models\Organization;
use Illuminate\Support\Facades\DB;

class ValueReportService
{
    public function report(Organization $org, int $days = 30): array
    {
        $base = app(AnalyticsService::class)->report($org->id, $days);
        $botIds = $org->bots()->pluck('id');
        $since = now()->subDays($days);
        $base['handoffs'] = DB::table('consultations')->whereIn('bot_id', $botIds)
            ->where('created_at', '>=', $since)->whereNotNull('handoff_reason')->count();
        $base['unanswered'] = DB::table('unanswered_questions')->whereIn('bot_id', $botIds)
            ->where('created_at', '>=', $since)->count();
        $base['product_clicks'] = DB::table('usage_events')->where('organization_id', $org->id)
            ->where('created_at', '>=', $since)->where('channel', 'product_click')->count();
        $usage = app(Entitlements::class)->usage($org);
        $base['platform_cost'] = $usage['platform_cost'];
        $base['customer_key_cost'] = $usage['customer_cost'];
        $base['plan'] = $org->plan;
        $base['subscription_status'] = $org->subscription_status;

        return $base;
    }
}
