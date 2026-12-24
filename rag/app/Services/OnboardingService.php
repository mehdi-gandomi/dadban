<?php
namespace App\Services;
use App\Models\LegalSetting;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OnboardingService
{
    public const TEMPLATES = [
        'legal' => ['name' => 'دستیار حقوقی', 'welcome' => 'سلام، دربارهٔ کدام قانون سؤال دارید؟',
            'instructions' => 'فقط با استناد به منبع پاسخ بده و حکم قطعی نده.'],
        'shop' => ['name' => 'پشتیبان فروشگاه', 'welcome' => 'سلام، چطور می‌توانم کمکتان کنم؟',
            'instructions' => 'دربارهٔ سفارش، ارسال و مرجوعی فقط از منابع فروشگاه پاسخ بده.'],
        'clinic' => ['name' => 'پشتیبان کلینیک', 'welcome' => 'سلام، برای نوبت و خدمات در خدمتم.',
            'instructions' => 'تشخیص پزشکی نده؛ برای علائم urgent به انسان ارجاع بده.'],
    ];

    public const PLANS = [
        'free' => ['monthly_conversation_quota' => 100, 'monthly_cost_cap' => 5, 'price' => 0],
        'starter' => ['monthly_conversation_quota' => 1000, 'monthly_cost_cap' => 50, 'price' => 490000],
        'growth' => ['monthly_conversation_quota' => 10000, 'monthly_cost_cap' => 300, 'price' => 1490000],
    ];

    /** Step-by-step organization onboarding: org, owner, templated bot, trial. */
    public function createOrganization(User $owner, string $name, string $template = 'shop', string $plan = 'free'): Organization
    {
        return DB::transaction(function () use ($owner, $name, $template, $plan) {
            $limits = self::PLANS[$plan] ?? self::PLANS['free'];
            $org = Organization::create([
                'name' => $name,
                'slug' => Str::slug($name) ?: 'org-'.Str::random(6),
                'plan' => $plan,
                'monthly_conversation_quota' => $limits['monthly_conversation_quota'],
                'monthly_cost_cap' => $limits['monthly_cost_cap'],
            ]);
            $org->forceFill(['trial_ends_at' => now()->addDays(14), 'plan_renews_at' => now()->addMonth()])->save();
            $org->members()->attach($owner, ['role' => 'owner']);
            $tpl = self::TEMPLATES[$template] ?? self::TEMPLATES['shop'];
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
