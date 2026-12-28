<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    public function report(int $organizationId, int $days = 7): array
    {
        $since = now()->subDays($days);
        $botIds = DB::table('legal_settings')->where('organization_id', $organizationId)->pluck('id');
        $chats = DB::table('consultations')->whereIn('bot_id', $botIds)->where('created_at', '>=', $since);
        $total = (clone $chats)->count();
        $resolved = (clone $chats)->where('status', 'resolved')->count();
        $autoResolved = (clone $chats)->where('status', 'resolved')->whereNull('operator_id')->whereNull('first_response_at')->whereNull('handoff_reason')->count();
        $handoffReasons = (clone $chats)->whereNotNull('handoff_reason')
            ->selectRaw('handoff_reason, count(*) as c')->groupBy('handoff_reason')
            ->pluck('c', 'handoff_reason')->all();
        $csat = (clone $chats)->whereNotNull('csat')->avg('csat');
        $cost = (float) DB::table('usage_events')->where('organization_id', $organizationId)
            ->where('created_at', '>=', $since)->sum('cost');
        $gaps = DB::table('legal_messages')
            ->join('consultations', 'consultations.id', '=', 'legal_messages.consultation_id')
            ->whereIn('consultations.bot_id', $botIds)
            ->where('legal_messages.role', 'bot')
            ->where(fn ($q) => $q->whereNull('legal_messages.refs')->orWhereJsonLength('legal_messages.refs', 0))
            ->where('legal_messages.created_at', '>=', $since)
            ->selectRaw('consultations.title, count(*) as c')->groupBy('consultations.title')
            ->orderByDesc('c')->limit(10)->get()
            ->map(fn ($r) => ['topic' => $r->title, 'count' => (int) $r->c])->all();

        return [
            'days' => $days,
            'total_conversations' => $total,
            'resolved' => $resolved,
            'auto_resolution_rate' => $total ? round($autoResolved / $total, 3) : 0,
            'handoff_reasons' => $handoffReasons,
            'csat_average' => $csat ? round((float) $csat, 2) : null,
            'cost' => $cost,
            'cost_per_resolution' => $resolved ? round($cost / $resolved, 4) : null,
            'knowledge_gaps' => $gaps,
        ];
    }

    /** Rule-based auto tags for a conversation title/first message. */
    public function autoTags(string $text): array
    {
        $rules = [
            __('ui.analytics_service.s1') => '/سفارش|ارسال|تحویل/u',
            __('ui.analytics_service.s2') => '/مرجوع|برگشت|تعویض/u',
            __('ui.analytics_service.s3') => '/پرداخت|قیمت|هزینه|فاکتور/u',
            __('ui.analytics_service.s4') => '/قانون|ماده|دادگاه|قرارداد/u',
            __('ui.analytics_service.s5') => '/شکایت|ناراضی/u',
        ];
        $tags = [];
        foreach ($rules as $tag => $pattern) {
            if (preg_match($pattern, $text)) {
                $tags[] = $tag;
            }
        }

        return $tags ?: [__('ui.analytics_service.s6')];
    }

    public function weeklyReportText(int $organizationId): string
    {
        $r = $this->report($organizationId, 7);
        $lines = [
            __('ui.analytics_service.s7'),
            __('ui.analytics_service.s8').$r['total_conversations'],
            __('ui.analytics_service.s9').round($r['auto_resolution_rate'] * 100).__('ui.analytics_service.s10'),
            __('ui.analytics_service.s11').($r['cost_per_resolution'] ?? '—'),
            __('ui.analytics_service.s12').($r['csat_average'] ?? '—'),
        ];
        foreach ($r['knowledge_gaps'] as $gap) {
            $lines[] = __('ui.analytics_service.s13').$gap['topic'].' ('.$gap['count'].')';
        }

        return implode("\n", $lines);
    }
}
