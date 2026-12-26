<?php

use App\Filament\Pages\InboxManagement;
use App\Models\CannedReply;
use App\Models\Consultation;
use App\Models\LegalSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('inbox views assign private notes canned replies and source toggle', function () {
    $user = User::factory()->create(['legal_admin' => true]);
    $this->actingAs($user);
    $bot = LegalSetting::find(1);
    expect((bool) $bot->show_sources)->toBeTrue();
    $chat = Consultation::create(['bot_id' => $bot->id, 'owner' => 'u1', 'title' => 'تست', 'state' => 'waiting']);
    $canned = CannedReply::create(['organization_id' => $bot->organization_id ?? 1, 'title' => 'سلام', 'body' => 'سلام، در خدمتم.']);
    $page = new InboxManagement;
    $page->botId = $bot->id;
    $page->chatId = $chat->id;
    $page->setView('waiting');
    expect($page->threads())->toHaveCount(1);
    $page->assignMe();
    expect($chat->fresh()->operator_id)->toBe($user->id);
    $page->noteText = 'یادداشت داخلی';
    $page->addNote();
    expect($chat->notes()->count())->toBe(1);
    $page->useCanned($canned->id);
    expect($page->replyText)->toContain('در خدمتم');
    $widget = file_get_contents(resource_path('views/widget.blade.php'));
    expect($widget)->toContain('show_sources');
    $form = file_get_contents(app_path('Filament/Resources/LegalSettings/LegalSettingResource.php'));
    expect($form)->toContain("Toggle::make('show_sources')");
});
