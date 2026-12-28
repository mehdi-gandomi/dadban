<?php

use App\Jobs\DeliverChannelMessage;
use App\Models\Consultation;
use App\Models\LegalMessage;
use App\Models\LegalSetting;
use App\Models\Organization;
use App\Models\User;
use App\Services\ChannelGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

test('all channels normalize into one inbox', function () {
    Queue::fake();
    $payloads = [
        'telegram' => ['message' => ['chat' => ['id' => 11], 'text' => 'سلام تلگرام', 'from' => ['first_name' => 'مهدی']]],
        'bale' => ['message' => ['chat' => ['id' => 12], 'text' => 'سلام بله']],
        'eitaa' => ['message' => ['chat' => ['id' => 13], 'text' => 'سلام ایتا']],
        'rubika' => ['message' => ['chat' => ['id' => 14], 'text' => 'سلام روبیکا']],
        'whatsapp' => ['entry' => [['changes' => [['value' => ['messages' => [['from' => '989120000000', 'type' => 'text', 'text' => ['body' => 'سلام واتساپ']]]]]]]]],
        'instagram' => ['entry' => [['messaging' => [['sender' => ['id' => '99'], 'message' => ['text' => 'سلام اینستا']]]]]],
        'email' => ['from' => 'a@example.org', 'text' => 'سلام ایمیل'],
    ];
    foreach ($payloads as $channel => $payload) {
        config(["legal.channels.$channel.webhook_secret" => 'test-secret']);
        $this->withHeader('X-Webhook-Secret', 'test-secret')->postJson("/api/channels/$channel/1", $payload)->assertOk()->assertJsonPath('ok', true);
    }
    expect(DB::table('consultations')->count())->toBeGreaterThanOrEqual(6)
        ->and(DB::table('customers')->count())->toBeGreaterThanOrEqual(6);
    $gateway = app(ChannelGateway::class);
    $customerId = DB::table('customer_identities')->where('channel', 'telegram')->value('customer_id');
    $gateway->linkIdentity($customerId, 'bale', '999');
    expect(DB::table('customer_identities')->where('customer_id', $customerId)->count())->toBe(2);
});

test('outbound send uses platform api and requires token', function () {
    config(['legal.channels.telegram.token' => 'test-token']);
    Http::fake(['*api.telegram.org*' => Http::response(['ok' => true])]);
    app(ChannelGateway::class)->send('telegram', '11', 'پاسخ');
    Http::assertSent(fn ($r) => str_contains($r->url(), 'sendMessage'));
    config(['legal.channels.bale.token' => null]);
    expect(fn () => app(ChannelGateway::class)->send('bale', '12', 'x'))->toThrow(RuntimeException::class);
});

test('channel rejects missing secrets, deduplicates retries, and returns bot and human replies once', function () {
    Http::preventStrayRequests();
    $payload = ['update_id' => 42, 'message' => ['chat' => ['id' => 35], 'text' => 'سلام']];
    $endpoint = '/api/channels/telegram/1';
    config(['legal.channels.telegram' => ['token' => 'fake']]);
    $this->postJson($endpoint, $payload)->assertForbidden();
    config(['legal.channels.telegram.webhook_secret' => 'secret']);
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
    $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'secret');
    $id = $this->postJson($endpoint, $payload)->assertOk()->json('chat');
    $this->postJson($endpoint, $payload)->assertOk()->assertJsonPath('chat', null);
    $this->assertDatabaseCount('legal_messages', 2);
    $msg = LegalMessage::where('role', 'bot')->sole();
    expect($msg->delivery_state)->toBe('sent');
    app()->call([new DeliverChannelMessage($msg->id), 'handle']);
    Http::assertSentCount(1);
    $payload['update_id'] = 43;
    $payload['message']['text'] = 'پشتیبان انسانی';
    $this->postJson($endpoint, $payload)->assertOk();
    expect(Consultation::find($id)->state)->toBe('waiting');
    $this->actingAs(User::factory()->create(['legal_admin' => true]))->postJson('/admin/desk/'.$id, ['text' => 'پاسخ انسانی'])->assertOk();
    Http::assertSentCount(2);
    Http::assertSent(fn ($r) => $r['text'] === 'پاسخ انسانی' && $r['chat_id'] === '35');
});

test('the same remote sender has a separate contact in each organization', function () {
    Queue::fake();
    $org = Organization::create(['name' => 'Store', 'slug' => 'other']);
    $bot = $org->bots()->create(['name' => 'Shop', 'enabled' => true]);
    $gateway = app(ChannelGateway::class);
    $payload = ['update_id' => 12, 'message' => ['chat' => ['id' => 55], 'text' => 'سلام']];
    $gateway->ingest(LegalSetting::find(1), 'telegram', $payload);
    $gateway->ingest($bot, 'telegram', $payload);
    expect(DB::table('customer_identities')->distinct()->count('customer_id'))->toBe(2);
    expect($gateway->settings($bot, 'telegram'))->toBeEmpty();
});
