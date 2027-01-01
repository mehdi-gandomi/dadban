<?php

namespace App\Services;

use App\Models\LegalSetting;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OnboardingService
{
    public static function templates(): array
    {
        return [
            'general' => ['name' => 'پشتیبانی', 'welcome' => 'سلام، چطور می‌توانم کمک کنم؟',
                'instructions' => 'از منابع کسب‌وکار پاسخ بده. برای موارد نامشخص سؤال تکمیلی بپرس یا گفتگو را به همکار انسانی ارجاع بده.'],
            'legal' => ['name' => __('ui.onboarding_service.s1'), 'welcome' => __('ui.onboarding_service.s2'),
                'instructions' => __('ui.onboarding_service.s3')],
            'shop' => ['name' => __('ui.onboarding_service.s4'), 'welcome' => __('ui.onboarding_service.s5'),
                'instructions' => __('ui.onboarding_service.s6')],
            'clinic' => ['name' => __('ui.onboarding_service.s7'), 'welcome' => __('ui.onboarding_service.s8'),
                'instructions' => __('ui.onboarding_service.s9')],
            'sales' => ['name' => __('saas.templates.sales'), 'welcome' => __('saas.templates.sales_welcome'),
                'instructions' => __('saas.templates.sales_instructions')],
            'support' => ['name' => __('saas.templates.support'), 'welcome' => __('saas.templates.support_welcome'),
                'instructions' => __('saas.templates.support_instructions')],
            'after_sales' => ['name' => __('saas.templates.after_sales'), 'welcome' => __('saas.templates.after_sales_welcome'),
                'instructions' => __('saas.templates.after_sales_instructions')],
            'store' => ['name' => __('ui.onboarding_service.s4'), 'welcome' => __('ui.onboarding_service.s5'),
                'instructions' => __('ui.onboarding_service.s6')],
        ];
    }

    public const PLANS = [
        'free' => ['monthly_conversation_quota' => 100, 'monthly_cost_cap' => 5, 'price' => 0],
        'starter' => ['monthly_conversation_quota' => 1000, 'monthly_cost_cap' => 50, 'price' => 490000],
        'growth' => ['monthly_conversation_quota' => 10000, 'monthly_cost_cap' => 300, 'price' => 1490000],
    ];

    /** Step-by-step organization onboarding: org, owner, templated bot, trial. */
    public function createOrganization(User $owner, string $name, string $template = 'shop', string $plan = 'free'): Organization
    {
        return DB::transaction(function () use ($owner, $name, $template, $plan) {
            $existing = $owner->organizations()->where('organizations.name', $name)->first();
            if ($existing) {
                return $existing;
            } // double submit must not duplicate the workspace
            $limits = self::PLANS[$plan] ?? self::PLANS['free'];
            $org = Organization::create([
                'name' => $name,
                'slug' => (Str::slug($name) ?: 'org').'-'.Str::lower(Str::random(10)),
                'plan' => $plan,
                'monthly_conversation_quota' => $limits['monthly_conversation_quota'],
                'monthly_cost_cap' => $limits['monthly_cost_cap'],
            ]);
            $org->forceFill(['trial_ends_at' => now()->addDays(14), 'plan_renews_at' => now()->addMonth()])->save();
            $org->members()->attach($owner, ['role' => 'owner']);
            $tpl = self::templates()[$template] ?? self::templates()['shop'];
            LegalSetting::create([
                'name' => $tpl['name'], 'welcome' => $tpl['welcome'],
                'instructions' => $tpl['instructions'], 'dadras' => $template === 'legal',
                'organization_id' => $org->id,
            ]);

            return $org;
        });
    }

    public function quotaExceeded(Organization $org): bool
    {
        if (! $org->monthly_conversation_quota) {
            return false;
        }
        $used = DB::table('consultations')
            ->join('legal_settings', 'legal_settings.id', '=', 'consultations.bot_id')
            ->where('legal_settings.organization_id', $org->id)
            ->where('consultations.created_at', '>=', now()->startOfMonth())->count();

        return $used >= $org->monthly_conversation_quota;
    }

    /** Create a renewal invoice. Payment gateway wiring is operator-side. */
    public function invoice(Organization $org): int
    {
        $price = self::PLANS[$org->plan]['price'] ?? 0;

        return DB::table('invoices')->insertGetId([
            'organization_id' => $org->id, 'plan' => $org->plan, 'amount' => $price,
            'status' => $price === 0 ? 'paid' : 'pending',
            'period_start' => now(), 'period_end' => now()->addMonth(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function exportData(Organization $org): array
    {
        $botIds = $org->bots()->pluck('id');

        return [
            'organization' => $org->only(['id', 'name', 'slug', 'plan']),
            'bots' => $org->bots()->get()->toArray(),
            'sources' => DB::table('legal_sources')->whereIn('bot_id', $botIds)->get()->toArray(),
            'conversations' => DB::table('consultations')->whereIn('bot_id', $botIds)->get()->toArray(),
            'usage' => DB::table('usage_events')->where('organization_id', $org->id)->get()->toArray(),
        ];
    }

    /** Delete organization data (bots, sources, conversations, usage, memberships). */
    public function deleteData(Organization $org): void
    {
        DB::transaction(function () use ($org) {
            $botIds = $org->bots()->pluck('id');
            DB::table('legal_messages')->whereIn('consultation_id',
                DB::table('consultations')->whereIn('bot_id', $botIds)->pluck('id'))->delete();
            DB::table('consultations')->whereIn('bot_id', $botIds)->delete();
            DB::table('legal_sources')->whereIn('bot_id', $botIds)->delete();
            DB::table('usage_events')->where('organization_id', $org->id)->delete();
            DB::table('invoices')->where('organization_id', $org->id)->delete();
            $org->bots()->delete();
            DB::table('memberships')->where('organization_id', $org->id)->delete();
            $org->delete();
        });
    }
}
