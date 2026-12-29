<?php

use App\Filament\Pages\InboxManagement;
use App\Filament\Pages\KnowledgeManagement;
use App\Filament\Pages\Playground;
use App\Filament\Pages\ReportsManagement;
use App\Jobs\AnswerChat;
use App\Models\CannedReply;
use App\Models\Consultation;
use App\Models\LegalSetting;
use App\Models\Organization;
use App\Models\User;
use App\Services\BotWizardService;
use App\Services\HandoffRules;
use App\Services\InboxService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('queue pages expose older conversations and reset when an operator searches', function () {
    foreach (range(1, 51) as $number) {
        Consultation::create(['bot_id' => 1, 'owner' => 'customer', 'title' => 'Thread-'.$number,
            'state' => 'waiting', 'priority' => $number === 51 ? 'low' : 'normal']);
    }
    Livewire::test(InboxManagement::class)->assertDontSee('Thread-51')
        ->call('nextQueuePage')->assertSet('queuePage', 2)->assertSee('Thread-51')
        ->call('nextQueuePage')->assertSet('queuePage', 2)
        ->set('search', 'Thread-30')->assertSet('queuePage', 1)->assertSee('Thread-30');
});

test('reopening a human chat releases the previous operator and starts a new response deadline', function () {
    Queue::fake();
    $this->withToken(str_repeat('e', 64));
    $id = $this->postJson('/api/widget/1', ['text' => 'سلام', 'external' => false, 'human' => true])->assertOk()->json('id');
    $chat = Consultation::findOrFail($id);
    $chat->update(['state' => 'human', 'operator_id' => $this->agent->id, 'status' => 'resolved',
        'resolved_at' => now(), 'first_response_at' => now(), 'csat' => 5]);
    $this->travel(1)->hour();
    $this->postJson('/api/widget/1', ['chat' => $id, 'text' => 'ادامه گفتگو', 'external' => false])->assertOk();
    expect($chat->refresh()->state)->toBe('waiting')->and($chat->operator_id)->toBeNull()
        ->and($chat->first_response_at)->toBeNull()->and($chat->csat)->toBeNull()
        ->and($chat->sla_due_at->isFuture())->toBeTrue();
    Queue::assertNotPushed(AnswerChat::class);
});

test('operators can focus on one channel and priority without carrying filters to another bot', function () {
    Consultation::create(['bot_id' => 1, 'owner' => 'a', 'channel' => 'telegram', 'priority' => 'urgent', 'title' => 'First', 'state' => 'waiting']);
    Consultation::create(['bot_id' => 1, 'owner' => 'b', 'channel' => 'web', 'priority' => 'urgent', 'title' => 'Second', 'state' => 'waiting']);
    Consultation::create(['bot_id' => 1, 'owner' => 'c', 'channel' => 'telegram', 'priority' => 'normal', 'title' => 'Third', 'state' => 'waiting']);
    $page = new InboxManagement;
    $page->mount();
    $page->filterChannel = 'telegram';
    $page->filterPriority = 'urgent';
    expect($page->threads()->pluck('title')->all())->toBe(['First']);
    $page->updatedBotId();
    expect($page->threads())->toHaveCount(3);
});

beforeEach(function () {
    $this->agent = User::factory()->create(['legal_admin' => true]);
    $this->actingAs($this->agent);
    $this->org = $this->agent->ensureOrganization();
    $this->bot = LegalSetting::findOrFail(1);
});

test('inbox defaults follow the operator and bot without saving search text', function () {
    $second = $this->org->bots()->create(['name' => 'Second']);
    Livewire::test(InboxManagement::class)
        ->set('search', 'private words')->set('filterPriority', 'urgent')
        ->set('oldestFirst', true)->call('setView', 'waiting')
        ->call('saveDefaultView')->assertHasNoErrors()
        ->set('botId', $second->id)->assertSet('filterPriority', '')->assertSet('hasDefaultView', false)
        ->set('botId', 1)->assertSet('inboxView', 'waiting')->assertSet('search', '');
    Livewire::test(InboxManagement::class)->assertSet('oldestFirst', true)->assertSet('filterPriority', 'urgent');
    $other = User::factory()->create(['legal_admin' => true]);
    $this->org->members()->attach($other, ['role' => 'operator']);
    $this->actingAs($other);
    Livewire::test(InboxManagement::class)->assertSet('hasDefaultView', false)->assertSet('filterPriority', '')
        ->set('filterChannel', 'unknown')->call('saveDefaultView')->assertHasErrors('filterChannel');
    $this->actingAs($this->agent);
    Livewire::test(InboxManagement::class)->call('forgetDefaultView')->assertSet('oldestFirst', false);
    Livewire::test(InboxManagement::class)->assertSet('hasDefaultView', false);
});

test('inbox checks membership on every lookup including direct message and canned reply ids', function () {
    $other = Organization::create(['slug' => 'another', 'name' => 'Another']);
    $bot = $other->bots()->create(['name' => 'Private']);
    $chat = Consultation::create(['bot_id' => $bot->id, 'title' => 'secret', 'state' => 'bot', 'owner' => 'x', 'csat' => 5, 'tags' => ['private']]);
    $msg = $chat->messages()->create(['role' => 'bot', 'body' => 'private', 'refs' => [['text' => 'private']]]);
    $reply = CannedReply::create(['organization_id' => $other->id, 'title' => 'private', 'body' => 'secret']);
    $inbox = new InboxManagement;
    $inbox->mount();
    $inbox->inspectMessage($msg->id);
    $inbox->useCanned($reply->id);
    expect($inbox->inspectedRefs())->toBeEmpty()->and($inbox->replyText)->toBe('');
    $inbox->botId = $bot->id;
    $inbox->chatId = $chat->id;
    expect($inbox->chat())->toBeNull()->and($inbox->messages())->toBeEmpty();
    $reports = new ReportsManagement;
    expect($reports->messageCount())->toBe(0)->and($reports->sentiment()['positive'])->toBe(0)->and($reports->topics())->toBeEmpty();
    Livewire::test(KnowledgeManagement::class)->set('botId', $bot->id)->call('addText')->assertNotFound();
    $this->postJson("/admin/{$bot->id}/socket", [])->assertNotFound();
});

test('assigned conversation cannot be claimed by another agent and resolved chats leave the queue', function () {
    $other = User::factory()->create(['legal_admin' => true]);
    $this->org->members()->attach($other, ['role' => 'operator']);
    $chat = Consultation::create(['bot_id' => 1, 'owner' => 'x', 'title' => 'Support', 'state' => 'waiting']);
    $inbox = new InboxManagement;
    $inbox->mount();
    $inbox->selectChat($chat->id);
    $inbox->setPriority('urgent');
    $inbox->setStatus('resolved');
    $inbox->setView('waiting');
    expect($inbox->threads())->toBeEmpty();
    $inbox->setStatus('open');
    $inbox->assignMe();
    expect($chat->fresh()->resolved_at)->toBeNull()->and($chat->fresh()->priority)->toBe('urgent');
    Livewire::actingAs($other)->test(InboxManagement::class)->call('selectChat', $chat->id)->call('assignMe')->assertStatus(409);
    expect($chat->fresh()->operator_id)->toBe($this->agent->id);
    $this->get('/admin/inbox-management?bot=1')->assertOk()->assertSee('dadban-inbox')->assertDontSee('wire:poll.5s');
});

test('handoff uses the latest ten messages', function () {
    $chat = Consultation::create(['bot_id' => 1, 'owner' => 'x', 'title' => 'Support', 'state' => 'waiting']);
    foreach (range(1, 11) as $i) {
        $chat->messages()->create(['role' => 'user', 'body' => "message {$i}!"]);
    }
    expect(app(InboxService::class)->handoffSummary($chat, 'question'))->toContain('message 11!')->not->toContain('message 1!');
});

test('a shop bot uses its own sources and the preview sends draft settings only when enabled', function () {
    config(['legal.providers.avalai.key' => 'fake']);
    Http::preventStrayRequests();
    Http::fake(['api.avalai.ir/*' => Http::response(['choices' => [['message' => ['content' => 'ارسال فردا [1]']]]])]);
    $bot = app(BotWizardService::class)->create([
        'name' => 'فروشگاه سپید', 'tone' => 'دوستانه', 'industry' => 'فروشگاه',
        'audience' => 'مشتری', 'org' => 'سپید', 'org_desc' => '', 'color' => '#18564c',
    ], null)->fresh();
    expect((bool) $bot->dadras)->toBeFalse()->and($bot->welcome)->toContain('سپید')->not->toContain('قانون')
        ->and($bot->organization_id)->toBe($this->org->id);
    $bot->update(['provider' => 'avalai', 'model' => 'sample', 'stream' => false]);
    $bot->sources()->create(['title' => 'ارسال', 'body' => 'ارسال سفارش فردا', 'url' => '', 'active' => true]);
    $page = new Playground;
    $page->mount();
    $page->botId = $bot->id;
    $page->updatedBotId();
    $page->draftInstructions = 'آزمایش پیش‌نویس';
    $page->question = 'زمان ارسال سفارش';
    $page->temperature = 0.3;
    $page->ask();
    Http::assertNothingSent();
    $page->useModel = true;
    // ask() clears the composer like a chat UI, so type the question again.
    $page->question = 'زمان ارسال سفارش';
    $page->ask();
    Http::assertSentCount(1);
    Http::assertSent(fn ($req) => $req['temperature'] === 0.3 && str_contains($req['messages'][0]['content'], 'پیش‌نویس') && ! str_contains($req['messages'][0]['content'], 'پرونده'));
    expect($bot->fresh()->temperature)->toBeNull()->and($page->answer)->toContain('فردا');
    $page->saveFinal();
    expect((float) $bot->fresh()->temperature)->toBe(0.3);
});

test('weekly export runs only for subscribed organizations on private storage', function () {
    Storage::fake('local');
    $other = Organization::create(['slug' => 'second', 'name' => 'Second']);
    $reports = new ReportsManagement;
    $reports->weeklyExport = true;
    $reports->saveSchedule();
    $this->artisan('dadban:weekly-exports')->assertSuccessful();
    expect($reports->hasWeeklyReport())->toBeTrue();
    Storage::disk('local')->assertMissing('reports/'.$other->id.'/weekly.json');
    $reports->weeklyExport = false;
    $reports->saveSchedule();
    $reports->mount();
    expect($reports->weeklyExport)->toBeFalse();
});

test('a resolved chat reopens when its visitor sends another message', function () {
    $this->withToken(str_repeat('e', 64));
    $response = $this->postJson('/api/widget/1', ['text' => 'سلام', 'external' => false])->assertOk();
    $chat = Consultation::findOrFail($response->json('id'));
    $chat->update(['status' => 'resolved', 'resolved_at' => now(), 'csat' => 5]);
    $this->postJson('/api/widget/1', ['text' => 'درود', 'external' => false, 'chat' => $chat->id])->assertOk();
    expect($chat->refresh()->status)->toBe('open')->and($chat->resolved_at)->toBeNull()->and($chat->csat)->toBeNull();
});

test('a second unassigned administrator cannot claim a previous workspace or its infrastructure', function () {
    $another = User::factory()->create(['legal_admin' => true]);
    $this->actingAs($another);
    expect($another->ensureOrganization()->id)->not->toBe($this->org->id)
        ->and($another->managesInstallation())->toBeFalse()
        ->and(LegalSetting::visibleTo($another)->count())->toBe(0);
    $this->get('/admin/error-log-management')->assertForbidden();
    $this->get('/admin/ai-services')->assertForbidden();
    $this->get('/admin/inbox-management')->assertOk();
});

test('offline, paused and expired agents are not assigned automatically', function () {
    $inbox = new InboxManagement;
    $chat = Consultation::create(['bot_id' => 1, 'owner' => 'x', 'title' => 'Support', 'state' => 'waiting']);
    $service = app(InboxService::class);
    expect($service->autoAssign($chat))->toBeNull();
    $inbox->setAvailability(true);
    $this->postJson('/admin/presence', ['heartbeat' => true])->assertJsonPath('ok', true);
    $inbox->setAvailability(false);
    $this->postJson('/admin/presence', ['heartbeat' => true])->assertJsonPath('ok', false);
    expect($service->autoAssign($chat))->toBeNull();
    $inbox->setAvailability(true);
    $this->travel(3)->minutes();
    expect($service->autoAssign($chat))->toBeNull();
    $inbox->setAvailability(true);
    expect($service->autoAssign($chat)?->id)->toBe($this->agent->id);
});

test('only the visitor can rate a resolved conversation and rating does not end live chats', function () {
    $this->withToken(str_repeat('b', 64));
    $id = $this->postJson('/api/widget/1', ['text' => 'سلام', 'external' => false])->json('id');
    $payload = ['chat' => $id, 'score' => 4];
    $this->postJson('/api/widget/1/csat', $payload)->assertConflict();
    $inbox = new InboxManagement;
    $inbox->mount();
    $inbox->selectChat($id);
    $inbox->setStatus('resolved');
    $this->withToken(str_repeat('d', 64))->postJson('/api/widget/1/csat', $payload)->assertNotFound();
    $this->withToken(str_repeat('b', 64))->postJson('/api/widget/1/csat', $payload)->assertOk();
    $this->getJson('/api/widget/1')->assertJsonPath('chat.csat', 4);
});

test('resending after a disconnect stores exactly one visitor turn for the same request', function () {
    Queue::fake();
    $data = ['request_id' => (string) Str::uuid(), 'text' => 'سلام', 'external' => false];
    $this->withToken(str_repeat('c', 64));
    $first = $this->postJson('/api/widget/1', $data)->assertOk()->json();
    $this->postJson('/api/widget/1', $data)->assertExactJson($first);
    $this->postJson('/api/widget/1', array_merge($data, ['text' => 'دیگر']))->assertConflict();
    $this->assertDatabaseCount('legal_messages', 1);
    Queue::assertPushed(AnswerChat::class, 1);
    $this->withToken(str_repeat('d', 64))->postJson('/api/widget/1', $data)->assertOk();
    $this->assertDatabaseCount('legal_messages', 2);
});

test('Persian positive and negative handoff requests take different paths', function () {
    $rules = app(HandoffRules::class);
    expect($rules->wantsOperator('به آدم وصل کن'))->toBeTrue()
        ->and($rules->wantsOperator('میخوام با پشتیبان انسانی صحبت کنم'))->toBeTrue()
        ->and($rules->wantsOperator('اپراتور نمیخوام'))->toBeFalse()
        ->and($rules->wantsOperator('به پشتیبان وصل نکن'))->toBeFalse();
});
