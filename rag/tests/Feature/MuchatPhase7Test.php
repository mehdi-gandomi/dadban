<?php

use App\Filament\Pages\ReportsManagement;
use App\Models\AppSetting;
use App\Models\Consultation;
use App\Models\LegalSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('reports show kpis topics sentiment and scheduled export setting', function () {
    $this->actingAs(User::factory()->create(['legal_admin' => true]));
    $bot = LegalSetting::find(1);
    Consultation::create(['bot_id' => $bot->id, 'owner' => 'u1', 'title' => 'اجاره', 'state' => 'bot',
        'status' => 'resolved', 'csat' => 5, 'tags' => ['اجاره', 'تخلیه']]);
    $page = new ReportsManagement;
    $page->mount();
    expect($page->topics())->toHaveKey('اجاره')
        ->and($page->sentiment()['positive'])->toBe(1);
    $page->weeklyExport = true;
    $page->saveSchedule();
    expect(AppSetting::get('weekly_export.'.$bot->organization_id))->toBe('1');
    $this->get('/admin/reports-management')->assertOk()->assertSee(__('ui.muchat.topics'));
});
