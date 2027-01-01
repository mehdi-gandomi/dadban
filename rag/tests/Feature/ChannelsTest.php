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
        'rubika' => ['update' => ['type' => 'NewMessage', 'chat_id' => 'b014', 'new_message' => ['message_id' => 'm1', 'text' => 'سلام روبیکا', 'sender_id' => 'u14']]],
        'email' => ['from' => 'a@example.org', 'text' => 'سلام ایمیل'],
    ];
    foreach ($payloads as $channel => $payload) {
        config(["legal.channels.$channel.webhook_secret" => 'test-secret']);
        $request = $channel === 'telegram'
            ? $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'test-secret')->postJson("/api/channels/$channel/1", $payload)
            : $this->postJson("/api/channels/$channel/1/test-secret", $payload);
        $request->assertOk()->assertJsonPath('ok', true);
    }
    // Eitaa is send-only: no inbound conversation is created.
    config(['legal.channels.eitaa.webhook_secret' => 'test-secret']);
    $this->postJson('/api/channels/eitaa/1/test-secret', ['message' => ['chat' => ['id' => 13], 'text' => 'سلام ایتا']])
        ->assertOk()->assertJsonPath('chat', null);
    expect(DB::table('consultations')->count())->toBeGreaterThanOrEqual(4)
        ->and(DB::table('customers')->count())->toBeGreaterThanOrEqual(4);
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


test('meta webhook verify handshake and signature', function () {
    Queue::fake();
    config(['legal.channels.whatsapp' => ['token' => 't', 'phone_id' => '1', 'app_secret' => 'app-secret', 'verify_token' => 'verify-me']]);
    $this->get('/api/channels/whatsapp/1?hub.mode=subscribe&hub.verify_token=verify-me&hub.challenge=4242')
        ->assertOk()->assertSee('4242');
    $this->get('/api/channels/whatsapp/1?hub.mode=subscribe&hub.verify_token=wrong&hub.challenge=4242')->assertForbidden();
    $payload = json_decode('{"entry":[{"changes":[{"value":{"messages":[{"id":"w1","from":"989120000000","type":"text","text":{"body":"hello"}}]}}]}]}', true);
    $body = json_encode($payload);
    $this->call('POST', '/api/channels/whatsapp/1', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256=bad'], $body)->assertForbidden();
    $signature = 'sha256='.hash_hmac('sha256', $body, 'app-secret');
    $this->call('POST', '/api/channels/whatsapp/1', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => $signature], $body)
        ->assertOk()->assertJsonPath('ok', true);
});

test('panel registers telegram bale and rubika webhooks with each security shape', function () {
    config([
        'legal.channels.telegram' => ['token' => 'tg', 'webhook_secret' => 's1'],
        'legal.channels.bale' => ['token' => 'bl', 'webhook_secret' => 's2'],
        'legal.channels.rubika' => ['token' => 'rb', 'webhook_secret' => 's3'],
    ]);
    Http::fake(['*' => Http::response(['ok' => true, 'status' => 'OK'])]);
    $bot = LegalSetting::find(1);
    $gateway = app(ChannelGateway::class);
    $gateway->registerWebhook($bot, 'telegram', 'https://example.com/api/channels/telegram/1');
    $gateway->registerWebhook($bot, 'bale', 'https://example.com/api/channels/bale/1');
    $gateway->registerWebhook($bot, 'rubika', 'https://example.com/api/channels/rubika/1');
    Http::assertSent(fn ($r) => str_contains($r->url(), 'api.telegram.org') && $r['secret_token'] === 's1');
    Http::assertSent(fn ($r) => str_contains($r->url(), 'tapi.bale.ai') && str_ends_with($r['url'], '/s2'));
    Http::assertSent(fn ($r) => str_contains($r->url(), 'updateBotEndpoints') && $r['type'] === 'ReceiveUpdate' && str_ends_with($r['url'], '/s3'));
});

test('rubika delivery error status is detected', function () {
    config(['legal.channels.rubika.token' => 'rb']);
    Http::fake(['*botapi.rubika.ir*' => Http::response(['status' => 'ERROR', 'status_det' => 'bad chat'])]);
    expect(fn () => app(ChannelGateway::class)->send('rubika', 'b01', 'x'))
        ->toThrow(RuntimeException::class, 'bad chat');
});

test('whatsapp qr go core contract create status send disconnect and callbacks', function () {
    Queue::fake();
    config(['legal.channels.whatsapp_qr' => [
        'token' => 'core-secret', 'gateway_url' => 'http://127.0.0.1:9999',
        'system_token' => 'sys-token', 'wsid' => 1, 'unique' => 'bot1-test', 'webhook_secret' => 'hook',
    ]]);
    Http::fake([
        '*accounts/create/*' => Http::response(['status' => 200, 'data' => ['qr' => 'qr-string']]),
        '*accounts/status/*' => Http::response(['status' => 200, 'data' => ['wid' => '989120000000:1']]),
        '*accounts/delete/*' => Http::response(['status' => 200]),
        '*chats/send/*' => Http::response(['status' => 200]),
        '127.0.0.1:9999' => Http::response(['data' => ['version' => '1.0']]),
    ]);
    $bot = LegalSetting::find(1);
    $core = app(\App\Services\WhatsAppQrGateway::class);
    expect($core->createQr($bot))->toBe('qr-string')
        ->and($core->check($bot))->toBe('1.0');
    Http::assertSent(fn ($r) => str_contains($r->url(), '/accounts/create/core-secret')
        && $r['unique'] === 'bot1-test' && $r['uid'] == 1 && str_ends_with($r['site_url'], '/api'));
    $this->get('/api/whatsapp/link/success?system_token=sys-token&uid=1&wid=989120000000:1&unique=bot1-test&wsid=1&api_token=hook')->assertOk();
    expect($core->account($bot)['status'])->toBe('connected');
    $this->post('/api/whatsapp/received', ['system_token' => 'sys-token', 'uid' => 1, 'hash' => 'h', 'unique' => 'bot1-test',
        'phone' => '989121111111', 'message' => 'سلام از واتساپ', 'timestamp' => 123])->assertOk()->assertJsonPath('ok', true);
    expect(DB::table('consultations')->where('channel', 'whatsapp_qr')->exists())->toBeTrue();
    $this->post('/api/whatsapp/received', ['system_token' => 'wrong', 'uid' => 1, 'phone' => '1', 'message' => 'x'])->assertForbidden();
    app(ChannelGateway::class)->send('whatsapp_qr', '989121111111', 'پاسخ', $bot);
    Http::assertSent(fn ($r) => str_contains($r->url(), '/chats/send/') && $r['recipient'] === '989121111111' && $r['message'] === 'پاسخ');
    $core->disconnect($bot);
    expect($core->account($bot)['status'])->toBe('disconnected');
});

test('whatsapp qr servers can be added probed and chosen per account', function () {
    $server = \App\Models\WhatsAppServer::create([
        'name' => 'سرور دوم', 'url' => 'https://wa.example.com', 'port' => 8092,
        'secret' => 'server-secret', 'capacity' => 25, 'active' => true,
    ]);
    expect($server->baseUrl())->toBe('https://wa.example.com:8092')
        ->and($server->fresh()->secret)->toBe('server-secret');
    Http::fake([
        'wa.example.com:8092/accounts/total/*' => Http::response(['status' => 200, 'data' => ['total' => 3]]),
        'wa.example.com:8092' => Http::response(['status' => 200, 'data' => ['version' => '1.0.0']]),
    ]);
    $core = app(\App\Services\WhatsAppQrGateway::class);
    expect($core->probeServer($server))->toBe(['version' => '1.0.0', 'accounts' => 3]);
    $bot = LegalSetting::find(1);
    $core->selectServer($bot, $server->id);
    expect($core->config($bot)['gateway_url'])->toBe('https://wa.example.com:8092')
        ->and($core->config($bot)['token'])->toBe('server-secret')
        ->and($core->config($bot)['wsid'])->toBe($server->id);
});

test('whatsapp qr groups contacts proxy tunnel group media inbound', function () {
    config(['legal.channels.whatsapp_qr' => [
        'token' => 'core-secret', 'gateway_url' => 'http://127.0.0.1:9999',
        'system_token' => 'sys-token', 'webhook_secret' => 'hook', 'unique' => 'bot1-test',
        'proxy' => 'socks5://127.0.0.1:1080', 'tunnel_url' => 'https://tunnel.example.com',
    ]]);
    Http::fake([
        '*/accounts/create/*' => Http::response(['status' => 200, 'data' => ['qr' => 'qr-string']]),
        '*/groups/*' => Http::response(['status' => 200, 'data' => ['groups' => [['id' => '123@g.us', 'name' => 'گروه فروش', 'participants' => 5]]]]),
        '*/contacts/*' => Http::response(['status' => 200, 'data' => ['contacts' => [['id' => '98912@s.whatsapp.net', 'phone' => '98912', 'name' => 'مشتری']]]]),
        '*/files/download/*' => Http::response('fake-image-bytes', 200),
        '*/chats/send/*' => Http::response(['status' => 200]),
    ]);
    $bot = LegalSetting::find(1);
    $core = app(\App\Services\WhatsAppQrGateway::class);
    expect($core->createQr($bot))->toBe('qr-string')
        ->and($core->groups($bot)[0]['name'])->toBe('گروه فروش')
        ->and($core->contacts($bot)[0]['phone'])->toBe('98912');
    Http::assertSent(fn ($r) => str_contains($r->url(), '/accounts/create/')
        && $r['proxy'] === 'socks5://127.0.0.1:1080' && $r['tunnel_url'] === 'https://tunnel.example.com');
    \Illuminate\Support\Facades\Storage::fake('public');
    $this->post('/api/whatsapp/received', ['system_token' => 'sys-token', 'uid' => 1, 'phone' => '989121111111',
        'sender_name' => 'علی', 'message' => 'عکس رسید', 'timestamp' => 456, 'is_group' => 'true',
        'chat_id' => '123@g.us', 'file' => 'msg1.jpg', 'file_type' => 'image'])->assertOk();
    $message = DB::table('legal_messages')->where('role', 'user')->latest('id')->first();
    $refs = json_decode($message->refs, true);
    expect($refs['is_group'])->toBeTrue()
        ->and($refs['media']['type'])->toBe('image')
        ->and($refs['sender_name'])->toBe('علی');
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists('whatsapp-inbound/1/msg1.jpg');
});
