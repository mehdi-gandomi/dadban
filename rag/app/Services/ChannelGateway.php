<?php
namespace App\Services;
use App\Models\Consultation;
use App\Models\LegalSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Unified channel adapters. Tokens come from env (config/legal.php channels).
 * Inbound webhooks are normalized into the same inbox; outbound sends use
 * each platform's Bot API shape. WhatsApp/Instagram use Meta Graph API.
 */
class ChannelGateway
{
    public const CHANNELS = ['telegram', 'bale', 'eitaa', 'rubika', 'whatsapp', 'instagram', 'email'];

    public function normalize(string $channel, array $payload): ?array
    {
        return match ($channel) {
            'telegram', 'bale', 'eitaa', 'rubika' => $this->botApiMessage($payload),
            'whatsapp' => $this->whatsappMessage($payload),
            'instagram' => $this->instagramMessage($payload),
            'email' => isset($payload['from'], $payload['text'])
                ? ['external_id' => $payload['from'], 'text' => $payload['text'], 'name' => $payload['name'] ?? null]
                : null,
            default => throw new RuntimeException('Unknown channel'),
        };
    }

    private function botApiMessage(array $payload): ?array
    {
        $message = $payload['message'] ?? $payload['edited_message'] ?? null;
        if (! $message || ! isset($message['chat']['id'], $message['text'])) {
            return null;
        }

        return [
            'external_id' => (string) $message['chat']['id'],
            'text' => $message['text'],
            'name' => trim(($message['from']['first_name'] ?? '').' '.($message['from']['last_name'] ?? '')) ?: null,
        ];
    }

    private function whatsappMessage(array $payload): ?array
    {
        $message = $payload['entry'][0]['changes'][0]['value']['messages'][0] ?? null;
        if (! $message || ($message['type'] ?? '') !== 'text') {
            return null;
        }

        return ['external_id' => $message['from'], 'text' => $message['text']['body'], 'name' => null];
    }

    private function instagramMessage(array $payload): ?array
    {
        $event = $payload['entry'][0]['messaging'][0] ?? null;
        if (! $event || ! isset($event['sender']['id'], $event['message']['text'])) {
            return null;
        }

        return ['external_id' => (string) $event['sender']['id'], 'text' => $event['message']['text'], 'name' => null];
    }

    /** Store inbound message in the unified inbox and resolve the customer across channels. */
    public function ingest(LegalSetting $bot, string $channel, array $payload): ?Consultation
    {
        $normalized = $this->normalize($channel, $payload);
        if (! $normalized) {
            return null;
        }
        $customerId = $this->resolveCustomer($bot, $channel, $normalized);
        $owner = hash('sha256', $channel.':'.$normalized['external_id']);
        $chat = Consultation::where('bot_id', $bot->id)->where('owner', $owner)
            ->where('status', 'open')->latest('updated_at')->first()
            ?? Consultation::create([
                'owner' => $owner, 'bot_id' => $bot->id, 'channel' => $channel,
                'title' => mb_substr($normalized['text'], 0, 45), 'state' => 'bot',
            ]);
        $chat->messages()->create(['role' => 'user', 'body' => $normalized['text']]);
        $chat->touch();

        return $chat;
    }

    public function resolveCustomer(LegalSetting $bot, string $channel, array $normalized): int
    {
        $existing = DB::table('customer_identities')
            ->where('channel', $channel)->where('external_id', $normalized['external_id'])->value('customer_id');
        if ($existing) {
            return (int) $existing;
        }
        $customerId = DB::table('customers')->insertGetId([
            'organization_id' => $bot->organization_id,
            'name' => $normalized['name'] ?? null,
            'phone' => $channel === 'whatsapp' ? $normalized['external_id'] : null,
            'email' => $channel === 'email' ? $normalized['external_id'] : null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('customer_identities')->insert([
            'customer_id' => $customerId, 'channel' => $channel,
            'external_id' => $normalized['external_id'],
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return $customerId;
    }

    /** Link another channel identity to the same customer (unified history). */
    public function linkIdentity(int $customerId, string $channel, string $externalId): void
    {
        DB::table('customer_identities')->insertOrIgnore([
            'customer_id' => $customerId, 'channel' => $channel, 'external_id' => $externalId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function send(string $channel, string $externalId, string $text): void
    {
        $config = config('legal.channels.'.$channel);
        if (empty($config['token'])) {
            throw new RuntimeException("Channel $channel is not configured");
        }
        $token = $config['token'];
        match ($channel) {
            'telegram' => Http::timeout(10)->post("https://api.telegram.org/bot$token/sendMessage",
                ['chat_id' => $externalId, 'text' => $text])->throw(),
            'bale' => Http::timeout(10)->post("https://tapi.bale.ai/bot$token/sendMessage",
                ['chat_id' => $externalId, 'text' => $text])->throw(),
            'eitaa' => Http::timeout(10)->post("https://eitaayar.ir/api/$token/sendMessage",
                ['chat_id' => $externalId, 'text' => $text])->throw(),
            'rubika' => Http::timeout(10)->post("https://botapi.rubika.ir/v3/$token/sendMessage",
                ['chat_id' => $externalId, 'text' => $text])->throw(),
            'whatsapp' => Http::withToken($token)->timeout(10)->post(
                'https://graph.facebook.com/v21.0/'.($config['phone_id'] ?? '').'/messages',
                ['messaging_product' => 'whatsapp', 'to' => $externalId, 'type' => 'text', 'text' => ['body' => $text]])->throw(),
            'instagram' => Http::withToken($token)->timeout(10)->post('https://graph.facebook.com/v21.0/me/messages',
                ['recipient' => ['id' => $externalId], 'message' => ['text' => $text]])->throw(),
            'email' => \Illuminate\Support\Facades\Mail::raw($text, fn ($m) => $m->to($externalId)->subject(__('ui.channel_gateway.s1'))),
            default => throw new RuntimeException('Unknown channel'),
        };
    }
}
