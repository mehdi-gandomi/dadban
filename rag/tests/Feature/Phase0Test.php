<?php
use App\Models\AuditLog;
use App\Models\LegalSetting;
use App\Models\Organization;
use App\Models\User;
use App\Services\UsageRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;
uses(RefreshDatabase::class);

test('second organization cannot see or touch first organization bots', function () {
    $orgB = Organization::create(['name' => 'دوم', 'slug' => 'second']);
    $botB = LegalSetting::create(['name' => 'ربات دوم', 'organization_id' => $orgB->id, 'dadras' => false]);
    $userB = User::factory()->create(['legal_admin' => true]);
    $orgB->members()->attach($userB, ['role' => 'owner']);

    $this->actingAs($userB)->get('/admin/inbox-management?bot=1')->assertOk()->assertSee('ربات دوم');
    $this->get('/admin/inbox-management?bot='.$botB->id)->assertOk()->assertSee('ربات دوم');
    $this->post('/admin/1/sources', ['title' => 'x', 'body' => 'y', 'url' => 'https://example.org'])->assertNotFound();
    $this->post('/admin/bots', ['name' => 'ربات تازه'])->assertRedirect();
    expect(LegalSetting::where('name', 'ربات تازه')->value('organization_id'))->toBe($orgB->id);
    expect(AuditLog::where('action', 'bot.created')->where('organization_id', $orgB->id)->exists())->toBeTrue();
});

test('cost cap and alert follow monthly usage', function () {
    $bot = LegalSetting::find(1);
    $org = $bot->organization;
    $org->update(['monthly_cost_cap' => 10, 'usage_alert_percent' => 80]);
    $rec = app(UsageRecorder::class);
    $rec->record($bot, 'web', 'avalai', 'm', 10, 10, 0, 7.0);
    expect($org->fresh()->usageAlert())->toBeFalse()->and($org->fresh()->capExceeded())->toBeFalse();
    $rec->record($bot, 'web', 'avalai', 'm', 10, 10, 0, 2.0);
    expect($org->fresh()->usageAlert())->toBeTrue()->and($org->fresh()->capExceeded())->toBeFalse();
    $rec->record($bot, 'voice', 'avalai', 'm', 10, 10, 0, 1.5);
    expect($org->fresh()->capExceeded())->toBeTrue();
});

test('health command reports database ok', function () {
    $this->artisan('dadban:health')->assertExitCode(0);
});
