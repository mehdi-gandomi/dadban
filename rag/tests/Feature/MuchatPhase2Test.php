<?php

use App\Models\User;
use App\Services\BotWizardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('bot wizard creates bot with generated instructions and auto trains from website', function () {
    Http::fake(['example.com/*' => Http::response('<html><head><title>سایت نمونه</title></head><body><main>'.str_repeat('متن آموزش ربات نمونه برای تست. ', 20).'</main></body></html>')]);
    $bot = app(BotWizardService::class)->create([
        'name' => 'ربات نمونه', 'tone' => 'صمیمی', 'industry' => 'حقوقی',
        'audience' => 'مستأجران', 'org' => 'دفتر نمونه', 'org_desc' => 'مشاوره ملکی', 'color' => '#145DEE',
    ], 'https://example.com/');
    expect($bot->instructions)->toContain('دفتر نمونه')->toContain('صمیمی')
        ->and($bot->sources()->count())->toBe(1)
        ->and(app(BotWizardService::class)->domainChangedWarning($bot, 'قانون کار'))->not->toBeNull();
    $this->actingAs(User::factory()->create(['legal_admin' => true]));
    $this->get('/admin/bot-wizard')->assertOk()->assertSee(__('ui.muchat.wizard_no_site'));
});
