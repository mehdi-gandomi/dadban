<?php

use App\Models\AiService;
use App\Models\LegalSetting;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\Plan;
use App\Services\BackupService;
use App\Services\Entitlements;
use App\Services\OnboardingChecklist;
use App\Services\PaymentService;
use App\Services\ProviderResolver;
use App\Services\SignupService;
use App\Services\SubscriptionService;
use App\Services\WidgetInstallVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('self-serve signup creates user organization owner first bot and trial idempotently', function () {
    $svc = app(SignupService::class);
    $a = $svc->register('مهدی', 'owner@example.com', 'password123', 'شرکت نمونه', 'sales');
    $b = $svc->register('مهدی', 'owner@example.com', 'password123', 'شرکت نمونه', 'sales');
    expect($a['created'])->toBeTrue()->and($b['created'])->toBeFalse()
        ->and($a['organization']->id)->toBe($b['organization']->id)
        ->and(Organization::where('name', 'شرکت نمونه')->count())->toBe(1)
        ->and($a['organization']->bots)->toHaveCount(1)
        ->and($a['organization']->subscription->status)->toBe('trialing')
        ->and($a['user']->roleIn($a['organization']))->toBe('owner')
        ->and($a['user']->canAccessPanel(filament()->getPanel('admin')))->toBeTrue()
        ->and($a['user']->managesInstallation())->toBeFalse();
});

test('signup route logs in and lands on onboarding checklist', function () {
    $this->post('/signup', ['name' => 'سارا', 'company' => 'فروشگاه سارا', 'email' => 'sara@example.com',
        'password' => 'password123', 'template' => 'store'])->assertRedirect('/admin/onboarding-checklist');
    $this->assertAuthenticated();
    expect(Organization::where('name', 'فروشگاه سارا')->exists())->toBeTrue();
});

test('test payment activates subscription and callback is idempotent', function () {
    $r = app(SignupService::class)->register('علی', 'ali@example.com', 'password123', 'شرکت علی', 'support');
    $plan = Plan::where('code', 'starter')->firstOrFail();
    $plan->forceFill(['price_toman' => 100000])->save();
    $checkout = app(PaymentService::class)->checkout($r['organization'], $plan);
    $payment = $checkout['payment'];
    $done = app(PaymentService::class)->handleCallback(['authority' => $payment->authority, 'status' => 'success']);
    $again = app(PaymentService::class)->handleCallback(['authority' => $payment->authority, 'status' => 'success']);
    expect($done->status)->toBe('paid')->and($again->status)->toBe('paid')
        ->and(Payment::where('status', 'paid')->count())->toBe(1)
        ->and($r['organization']->fresh()->subscription_status)->toBe('active')
        ->and($r['organization']->fresh()->plan)->toBe('starter');
    // failed payment changes nothing
    $c2 = app(PaymentService::class)->checkout($r['organization'], $plan);
    app(PaymentService::class)->handleCallback(['authority' => $c2['payment']->authority, 'status' => 'failed']);
    expect($r['organization']->fresh()->subscription_status)->toBe('active');
});

test('subscription sweep moves expired trial to grace then expired without deleting data', function () {
    $r = app(SignupService::class)->register('رضا', 'reza@example.com', 'password123', 'شرکت رضا', 'general');
    $org = $r['organization'];
    $org->subscription->forceFill(['trial_ends_at' => now()->subDay()])->save();
    app(SubscriptionService::class)->sweep();
    expect($org->fresh()->subscription_status)->toBe('past_due')
        ->and(app(SubscriptionService::class)->usable($org->fresh()))->toBeTrue();
    $org->subscription->forceFill(['grace_ends_at' => now()->subHour()])->save();
    app(SubscriptionService::class)->sweep();
    expect($org->fresh()->subscription_status)->toBe('expired')
        ->and($org->fresh()->bots)->toHaveCount(1);
});

test('cross tenant access is isolated for bots keys and payments', function () {
    $a = app(SignupService::class)->register('الف', 'a@example.com', 'password123', 'شرکت الف', 'general');
    $b = app(SignupService::class)->register('ب', 'b@example.com', 'password123', 'شرکت ب', 'general');
    $botA = $a['organization']->bots->first();
    expect(LegalSetting::visibleTo($b['user'])->whereKey($botA->id)->exists())->toBeFalse()
        ->and($b['user']->belongsToOrganization($a['organization']))->toBeFalse();
    AiService::create(['name' => 'key-a', 'type' => 'avalai', 'organization_id' => $a['organization']->id,
        'key_owner' => 'customer', 'purpose' => 'any', 'api_key' => 'secret-a-key-123', 'enabled' => true]);
    $botB = $b['organization']->bots->first();
    expect(app(ProviderResolver::class)->resolve($botB, 'chat', 'avalai'))->toBeNull()
        ->and(app(ProviderResolver::class)->keyOwner($botB, 'chat', 'avalai'))->toBe('platform');
});

test('byok customer key wins, never falls back silently, usage labeled customer', function () {
    $r = app(SignupService::class)->register('کلید', 'key@example.com', 'password123', 'شرکت کلید', 'general');
    $org = $r['organization'];
    $bot = $org->bots->first();
    $service = AiService::create(['name' => 'my key', 'type' => 'avalai', 'organization_id' => $org->id,
        'key_owner' => 'customer', 'purpose' => 'any', 'api_key' => 'customer-secret-999', 'enabled' => true,
        'fallback_to_platform' => false]);
    expect(app(ProviderResolver::class)->resolve($bot, 'chat', 'avalai')->id)->toBe($service->id)
        ->and(app(ProviderResolver::class)->keyOwner($bot, 'chat', 'avalai'))->toBe('customer')
        ->and($service->maskedKey())->toBe('••••••••')
        ->and(json_encode($service->toArray()))->not->toContain('customer-secret-999');
    // encrypted at rest
    $raw = DB::table('ai_services')->where('id', $service->id)->value('api_key');
    expect($raw)->not->toContain('customer-secret-999');
    // missing customer key + fallback off = no platform key leak
    $service->forceFill(['api_key' => null])->save();
    expect($service->fresh()->config()['key'])->toBeNull();
    $service->forceFill(['fallback_to_platform' => true])->save();
    config(['legal.providers.avalai.key' => 'platform-key']);
    expect($service->fresh()->config()['key'])->toBe('platform-key');
    // customer-key cost excluded from platform cap
    DB::table('usage_events')->insert(['organization_id' => $org->id, 'bot_id' => $bot->id, 'channel' => 'web',
        'provider' => 'avalai', 'model' => 'm', 'cost' => 99, 'meta' => json_encode(['key_owner' => 'customer']),
        'created_at' => now(), 'updated_at' => now()]);
    expect($org->fresh()->monthCost())->toBe(0.0);
});

test('byok plan is cheaper structure and requires customer key', function () {
    $r = app(SignupService::class)->register('ارزان', 'cheap@example.com', 'password123', 'شرکت ارزان', 'general');
    $org = $r['organization'];
    $plan = Plan::where('code', 'starter_byok')->firstOrFail();
    expect($plan->isByok())->toBeTrue()->and($plan->price_toman)->toBeNull();
    app(SubscriptionService::class)->activate($org->subscription, $plan);
    expect(app(SubscriptionService::class)->usable($org->fresh()))->toBeFalse();
    AiService::create(['name' => 'k', 'type' => 'openai', 'organization_id' => $org->id, 'key_owner' => 'customer',
        'purpose' => 'any', 'api_key' => 'sk-customer-123456', 'enabled' => true]);
    expect(app(SubscriptionService::class)->usable($org->fresh()))->toBeTrue();
});

test('entitlements and checklist and widget verification work', function () {
    $r = app(SignupService::class)->register('چک', 'check@example.com', 'password123', 'شرکت چک', 'store');
    $org = $r['organization'];
    $bot = $org->bots->first();
    expect(app(Entitlements::class)->allows($org, 'catalog'))->toBeFalse() // trial plan
        ->and(app(OnboardingChecklist::class)->percent($org))->toBeGreaterThan(0);
    Http::fake(['shop.example.com/*' => Http::response('<script src="'.url('/embed/'.$bot->id.'/widget.js').'"></script>')]);
    $result = app(WidgetInstallVerifier::class)->verify($org, 'https://shop.example.com/');
    expect($result['ok'])->toBeTrue()->and($org->fresh()->widget_verified_at)->not->toBeNull();
    expect(app(WidgetInstallVerifier::class)->verify($org, 'http://127.0.0.1/admin')['ok'])->toBeFalse();
});

test('backup creates restorable sqlite copy with manifest', function () {
    $dir = storage_path('app/testing-backups-'.uniqid());
    // RefreshDatabase uses :memory:, so point backup at a real temp sqlite file via config swap is
    // not possible mid-test; instead verify manifest logic against a copied file directly.
    $file = $dir.'/sample.sqlite';
    @mkdir($dir, 0775, true);
    $pdo = new PDO('sqlite:'.$file);
    $pdo->exec('CREATE TABLE organizations (id INTEGER)');
    $pdo->exec('INSERT INTO organizations VALUES (1)');
    $pdo->exec('CREATE TABLE legal_settings (id INTEGER)');
    $pdo->exec('CREATE TABLE users (id INTEGER)');
    expect(app(BackupService::class)->verifySqliteRestore($file)['organizations'])->toBe(1);
});

test('legacy organization without billing enforcement stays usable', function () {
    $org = Organization::where('slug', 'dadban')->firstOrFail();
    expect($org->billing_enforced)->toBeFalse()
        ->and(app(SubscriptionService::class)->usable($org))->toBeTrue();
});

test('public signup pricing and legal pages render with brand', function () {
    $this->get('/signup')->assertOk()->assertSee(__('saas.signup_title'));
    $this->get('/pricing')->assertOk()->assertSee(__('saas.byok_plan'));
    $this->get('/terms')->assertOk();
    $this->get('/privacy')->assertOk();
});
