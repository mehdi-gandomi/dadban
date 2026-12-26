<?php

use App\Filament\Pages\InboxManagement;
use App\Models\Consultation;
use App\Models\LegalSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('chunk inspector shows retrieved refs and improve answer saves qa source', function () {
    $this->actingAs(User::factory()->create(['legal_admin' => true]));
    $bot = LegalSetting::find(1);
    $chat = Consultation::create(['bot_id' => $bot->id, 'owner' => 'u1', 'title' => 'تست', 'state' => 'bot']);
    $chat->messages()->create(['role' => 'user', 'body' => 'مهلت تخلیه چقدر است؟']);
    $answer = $chat->messages()->create(['role' => 'bot', 'body' => 'یک هفته',
        'refs' => [['title' => 'ماده ۳', 'text' => 'تخلیه ظرف یک هفته انجام می‌شود.']]]);
    $page = new InboxManagement;
    $page->botId = $bot->id;
    $page->inspectMessage($answer->id);
    expect($page->inspectedRefs()[0]['text'])->toContain('یک هفته');
    $page->startImprove($answer->id);
    expect($page->improveQuestion)->toContain('مهلت تخلیه');
    $page->improveAnswer = 'ظرف یک هفته با دستور مقام قضایی';
    $page->saveImprove();
    expect($bot->sources()->where('source_type', 'qa')->exists())->toBeTrue();
    $this->get('/admin/knowledge-management')->assertOk()->assertSee(__('ui.muchat.src_wordpress'));
});

test('widget citations show name article clickable link and chunk popup', function () {
    $widget = file_get_contents(resource_path('views/widget.blade.php'));
    expect($widget)->toContain('cite_sources')->toContain('cite_open')->toContain('cite_chunk')
        ->toContain('showModal')->toContain("target='_blank'");
});
