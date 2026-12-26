<?php

use App\Filament\Pages\InboxManagement;
use App\Models\Consultation;
use App\Models\LegalSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('chunk inspector shows retrieved refs and improve answer saves qa source', function () {
    $this->actingAs(User::factory()->create(['legal_admin' => true]));
    $bot = LegalSetting::find(1);
    $chat = Consultation::create(['bot_id' => $bot->id, 'owner' => 'u1', 'title' => 'تست', 'state' => 'bot']);
    $chat->messages()->create(['role' => 'user', 'body' => 'مهلت تخلیه چقدر است؟']);
    $answer = $chat->messages()->create(['role' => 'bot', 'body' => 'یک هفته',
        'refs' => [['title' => 'ماده ۳', 'text' => 'تخلیه ظرف یک هفته انجام می‌شود.']]]);
    Livewire::test(InboxManagement::class)
        ->set('botId', $bot->id)
        ->call('selectChat', $chat->id)
        ->call('inspectMessage', $answer->id)
        ->assertSee('تخلیه ظرف یک هفته')
        ->call('startImprove', $answer->id)
        ->set('improveAnswer', 'ظرف یک هفته با دستور مقام قضایی')
        ->call('saveImprove');
    expect($bot->sources()->where('source_type', 'qa')->exists())->toBeTrue();
    $this->get('/admin/knowledge-management')->assertOk()->assertSee(__('ui.muchat.src_wordpress'));
});
