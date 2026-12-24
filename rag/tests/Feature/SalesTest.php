<?php
use App\Models\User;
use App\Services\OnboardingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
uses(RefreshDatabase::class);

test('onboarding creates org owner templated bot trial and invoice', function () {
    $owner = User::factory()->create();
    $service = app(OnboardingService::class);
    $org = $service->createOrganization($owner, 'فروشگاه نمونه', 'shop', 'starter');
    expect($org->bots)->toHaveCount(1)
        ->and($owner->belongsToOrganization($org))->toBeTrue()
        ->and($org->trial_ends_at)->not->toBeNull()
        ->and($service->quotaExceeded($org))->toBeFalse();
    $invoiceId = $service->invoice($org);
    expect(DB::table('invoices')->find($invoiceId)->status)->toBe('pending');
});

test('data export and deletion', function () {
    $owner = User::factory()->create();
    $service = app(OnboardingService::class);
    $org = $service->createOrganization($owner, 'سازمان حذف', 'legal', 'free');
    $export = $service->exportData($org);
    expect($export['organization']['name'])->toBe('سازمان حذف')->and($export['bots'])->toHaveCount(1);
    $service->deleteData($org);
    expect(DB::table('organizations')->where('id', $org->id)->exists())->toBeFalse()
        ->and(DB::table('legal_settings')->where('organization_id', $org->id)->exists())->toBeFalse();
});
