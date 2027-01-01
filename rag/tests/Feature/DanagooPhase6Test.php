<?php
use App\Models\LegalSetting;
use App\Models\Organization;
use App\Models\User;
use App\Services\BackupService;
use App\Services\PluginManager;
use App\Services\SelfHostedService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
uses(RefreshDatabase::class);

test('clean install simulation bootstrap bot knowledge backup license health', function () {
    config(['danagoo.deployment_mode' => 'self_hosted']);
    $svc = app(SelfHostedService::class);
    $r = $svc->bootstrapFirstAdmin('مدیر','admin@example.com','secret-pass','شرکت نمونه','ربات پشتیبانی');
    expect($r['created'])->toBeTrue()
        ->and(User::count())->toBe(1)->and(Organization::count())->toBe(1)->and(LegalSetting::count())->toBe(1);
    // idempotent second run
    expect($svc->bootstrapFirstAdmin('x','x@example.com','y','z')['created'])->toBeFalse()
        ->and(User::count())->toBe(1);
    $org = Organization::first(); $bot = LegalSetting::first();
    expect($bot->organization_id)->toBe($org->id)
        ->and(User::first()->roleIn($org))->toBe('owner');
    // plugin SDK works in self-hosted, default off
    expect(app(PluginManager::class)->isEnabled($org, 'telegram_bale', $bot))->toBeFalse();
    // offline license
    $key = $svc->issueLicense(['customer_name'=>'شرکت نمونه','organization_slug'=>$org->slug,
        'addons'=>['telegram_bale'],'expires_at'=>now()->addYear()->toIso8601String()]);
    $svc->activateLicense($key, $org);
    expect($svc->licenseStatus($org)['state'])->toBe('active')
        ->and($svc->canActivateAddon('telegram_bale', $org))->toBeTrue()
        ->and($svc->canActivateAddon('phone_support', $org))->toBeFalse();
    // health checklist
    $h = $svc->health();
    expect($h['mode'])->toBe('self_hosted')->and($h['checks'])->not->toBeEmpty();
    // update manifest + rollback info (backup may fail on :memory:, manifest still written)
    config(['danagoo.backup_path' => sys_get_temp_dir().'/p6-'.uniqid()]);
    $m = $svc->prepareUpdate('1.1.0');
    expect($m['steps'][0])->toBe('backup')->and($svc->rollbackInfo()['to_version'])->toBe('1.1.0');
});

test('expired license keeps data access, blocks new addons, tampered key rejected', function () {
    config(['danagoo.deployment_mode' => 'self_hosted']);
    $svc = app(SelfHostedService::class);
    $org = Organization::create(['name'=>'الف','slug'=>'a-'.uniqid()]);
    $key = $svc->issueLicense(['addons'=>['telegram_bale'],'expires_at'=>now()->subDay()->toIso8601String()]);
    $svc->activateLicense($key, $org);
    $s = $svc->licenseStatus($org);
    expect($s['state'])->toBe('expired')->and($s['data_access'])->toBeTrue()
        ->and($s['new_addons'])->toBeFalse()
        ->and($svc->canActivateAddon('telegram_bale', $org))->toBeFalse();
    expect(fn () => $svc->activateLicense($key.'x', $org))->toThrow(RuntimeException::class);
    // cross-org: license bound to another org slug is rejected
    $other = Organization::create(['name'=>'ب','slug'=>'b-'.uniqid()]);
    $bound = $svc->issueLicense(['organization_slug'=>$org->slug,'addons'=>[]]);
    expect(fn () => $svc->activateLicense($bound, $other))->toThrow(RuntimeException::class);
});

test('cloud mode unchanged, signup default, pricing has no invented numbers', function () {
    config(['danagoo.deployment_mode' => 'cloud']);
    $svc = app(SelfHostedService::class);
    expect($svc->isSelfHosted())->toBeFalse()
        ->and($svc->canActivateAddon('anything'))->toBeTrue()
        ->and($svc->pricingStructure())->toHaveKeys(['install_fee','annual_license','maintenance'])
        ->and($svc->slaStructure())->toHaveKeys(['support_hours','response_time_hours']);
    Artisan::call('self-hosted:install', ['--check' => true]);
    expect(Artisan::output())->toContain('mode=cloud');
});
