<?php

use App\Models\LegalSetting;
use App\Models\Organization;
use App\Models\User;
use App\Services\UsageRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('existing bot is backfilled into the default organization', function () {
    $bot = LegalSetting::find(1);

    expect($bot->organization)->not->toBeNull()
        ->and($bot->organization->slug)->toBe('dadban');
});

test('bots are isolated per organization', function () {
    $other = Organization::create(['name' => 'مشتری دوم', 'slug' => 'second']);
    LegalSetting::create(['name' => 'ربات دوم', 'organization_id' => $other->id]);

    expect(LegalSetting::forOrganization($other)->pluck('name')->all())
        ->toBe(['ربات دوم'])
        ->and($other->bots)->toHaveCount(1);
});

test('membership controls organization access', function () {
    $org = Organization::create(['name' => 'سازمان', 'slug' => 'org']);
    $member = User::factory()->create();
    $outsider = User::factory()->create();
    $org->members()->attach($member, ['role' => 'operator']);

    expect($member->belongsToOrganization($org))->toBeTrue()
        ->and($outsider->belongsToOrganization($org))->toBeFalse();
});

test('usage is recorded per organization and summed', function () {
    $bot = LegalSetting::find(1);
    $recorder = app(UsageRecorder::class);

    $recorder->record($bot, 'web', 'avalai', 'model-a', 100, 50, 0, 0.25);
    $recorder->record($bot, 'voice', 'avalai', 'model-a', 200, 80, 0, 0.75);

    expect($bot->organization->usageEvents)->toHaveCount(2)
        ->and($bot->organization->usageCostSince(now()->subDay()))->toBe(1.0);
});
