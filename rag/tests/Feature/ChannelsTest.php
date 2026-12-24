<?php
use App\Models\LegalSetting;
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
        'whatsapp' => ['entry' => [['changes' => [['value' => ['messages' => [['from' => '989120000000', 'type' => 'text', 'text' => ['body' => 'سلام واتساپ']]]]]]]]]],
        'instagram' => ['entry' => [['messaging' => [['sender' => ['id' => '99'], 'message' => ['text' => 'سلام اینستا']]]]]],
        'email' => ['from' => 'a@example.org', 'text' => 'سلام ایمیل'],
    ];
    foreach ($payloads as $channel => $payload) {
        $this->postJson("/api/channels/$channel/1", $payload)->assertOk()->assertJsonPath('ok', true);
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
