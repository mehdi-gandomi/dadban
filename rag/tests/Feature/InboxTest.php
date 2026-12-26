<?php
use App\Models\Consultation;
use App\Models\LegalSetting;
use App\Models\Organization;
use App\Models\User;
use App\Services\InboxService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
uses(RefreshDatabase::class);

test('triage, notes, canned replies, presence and copilot', function () {
    $admin = User::factory()->create(['legal_admin' => true]);
    $chat = Consultation::create(['owner' => 'o1', 'bot_id' => 1, 'title' => 'سفارش من', 'state' => 'waiting']);
    $chat->messages()->create(['role' => 'user', 'body' => 'سفارشم کجاست؟']);

    $this->actingAs($admin)->postJson("/admin/desk/{$chat->id}/triage", [
        'status' => 'pending', 'priority' => 'high', 'tags' => ['سفارش'], 'note' => 'پیگیری شود',
    ])->assertOk()->assertJsonPath('chat.priority', 'high');
    $this->assertDatabaseHas('internal_notes', ['body' => 'پیگیری شود']);

    $this->postJson('/admin/canned', ['title' => 'ارسال', 'body' => 'ارسال دو روزه است.'])->assertCreated();
    $this->getJson('/admin/canned?q=ارسال')->assertOk()->assertJsonCount(1);
    $this->postJson('/admin/presence', ['available' => true, 'max_open' => 5])->assertOk();
    $this->postJson("/admin/desk/{$chat->id}/copilot", ['action' => 'summarize'])
        ->assertOk()->assertJsonPath('text', fn ($v) => str_contains($v, 'علت ارجاع'));
    $this->get('/admin/inbox-management?bot=1')->assertOk()->assertSee('سفارش من');
});

test('round robin respects cap and presence', function () {
    $org = LegalSetting::find(1)->organization;
    $a = User::factory()->create(['legal_admin' => true]);
    $b = User::factory()->create(['legal_admin' => true]);
    $org->members()->attach([$a->id => ['role' => 'operator'], $b->id => ['role' => 'operator']]);
    DB::table('operator_presence')->insert([
        ['user_id' => $a->id, 'available' => true, 'max_open' => 1, 'last_seen_at' => now()],
        ['user_id' => $b->id, 'available' => true, 'max_open' => 5, 'last_seen_at' => now()],
    ]);
    Consultation::create(['owner' => 'x', 'bot_id' => 1, 'title' => 't', 'state' => 'human', 'operator_id' => $a->id]);
    $chat = Consultation::create(['owner' => 'y', 'bot_id' => 1, 'title' => 't2', 'state' => 'waiting']);
    $assigned = app(InboxService::class)->autoAssign($chat);
    expect($assigned->id)->toBe($b->id);
});
