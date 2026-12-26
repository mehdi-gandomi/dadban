<?php

use App\Filament\Pages\BotHome;
use App\Models\LegalSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('bot home shows bot cards with activity and ctrl k search exists', function () {
    $this->actingAs(User::factory()->create(['legal_admin' => true]));
    $bot = LegalSetting::find(1);
    $page = new BotHome;
    $bots = $page->getBots();
    expect($bots)->not->toBeEmpty()
        ->and($bots[0]['activity'])->toHaveCount(7)
        ->and($bots[0]['name'])->toBe($bot->name);
    $this->get('/admin/bot-home')->assertOk()->assertSee(__('ui.muchat.create_bot'));
    $provider = file_get_contents(app_path('Providers/Filament/AdminPanelProvider.php'));
    expect($provider)->toContain('BODY_END')->toContain("key.toLowerCase()==='k'");
    expect(BotHome::getNavigationGroup())->toBe(__('ui.muchat.group_bot'));
});
