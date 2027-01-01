<?php

namespace App\Services;

use App\Jobs\AnswerChat;
use App\Models\Consultation;
use App\Models\LegalSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

/**
 * Unified channel adapters. Tokens come from env (config/legal.php channels).
 * Inbound webhooks are normalized into the same inbox; outbound sends use
 * each platform's Bot API shape. WhatsApp/Instagram use Meta Graph API.
 */
class ChannelGateway
{
    public const CHANNELS = ['telegram', 'bale', 'eitaa', 'rubika', 'whatsapp', 'whatsapp_qr', 'instagram', 'email'];

    /** Channels whose webhook can be registered from the panel. */
    public const REGISTERABLE = ['telegram', 'bale', 'rubika'];

    public function settings(LegalSetting $bot, string $channel): array
    {
        $config = config('legal.bot_channels.'.$bot->id.'.'.$channel);
        if (is_array($config)) {
            return (int) ($config['organization_id'] ?? 0) === $bot->organization_id ? $config : [];
        }

        return $bot->id === 1 && $bot->organization?->slug === 'dadban' ? config('legal.channels.'.$channel, []) : [];
    }

    public function normalize(string $channel, array $payload): ?array
    {
        return match ($channel) {
            'telegram', 'bale' => $this->botApiMessage($payload),
            'rubika' => $this->rubikaMessage($payload),
            // Eitaa (Eitaayar) has no inbound user messages: send-only to channel/group.
            'eitaa' => null,
            'whatsapp' => $this->whatsappMessage($payload),
            'whatsapp_qr' => isset($payload['from'], $payload['text'])
                ? ['external_id' => ! empty($payload['is_group']) && ! empty($payload['chat_id']) ? (string) $payload['chat_id'] : (string) $payload['from'],
                    'text' => $payload['text'], 'name' => $payload['name'] ?? null,
                    'is_group' => ! empty($payload['is_group']), 'chat_id' => $payload['chat_id'] ?? null,
                    'media' => $payload['media'] ?? null]
                : null,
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

    private function rubikaMessage(array $payload): ?array
    {
        $update = $payload['update'] ?? $payload;
        $message = $update['new_message'] ?? $payload['inline_message'] ?? null;
        $chatId = $update['chat_id'] ?? $message['chat_id'] ?? null;
        if (! $message || ! $chatId || ! isset($message['text'])) {
            return null;
        }
        if (isset($update['type']) && $update['type'] !== 'NewMessage' && ! isset($payload['inline_message'])) {
            return null;
        }

        return ['external_id' => (string) $chatId, 'text' => $message['text'], 'name' => null];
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
        if (! $event || ! empty($event['message']['is_echo']) || ! isset($event['sender']['id'], $event['message']['text'])) {
            return null;
        }

        return ['external_id' => (string) $event['sender']['id'], 'text' => $event['message']['text'], 'name' => null];
    }

    /** Store inbound message in the unified inbox and resolve the customer across channels. */
    public function ingest(LegalSetting $bot, string $channel, array $payload, ?string $eventId = null): ?Consultation
    {
        $normalized = $this->normalize($channel, $payload);
        if (! $normalized) {
            return null;
        }
        abort_unless(is_string($normalized['text']) && mb_strlen($normalized['text']) <= 4000 && is_string($normalized['external_id']) && mb_strlen($normalized['external_id']) <= 190, 422);
        if ($channel === 'email') {
            abort_unless(filter_var($normalized['external_id'], FILTER_VALIDATE_EMAIL), 422);
        }
        $owner = hash('sha256', $channel.':'.$normalized['external_id']);
        $eventId ??= $payload['update_id'] ?? $payload['message_id'] ?? ($payload['update']['new_message']['message_id'] ?? null) ?? ($payload['new_message']['message_id'] ?? null) ?? $payload['entry'][0]['changes'][0]['value']['messages'][0]['id'] ?? $payload['entry'][0]['messaging'][0]['message']['mid'] ?? null;
        $fingerprint = hash('sha256', $bot->id.':'.$owner.':'.($eventId ?? json_encode($payload, JSON_THROW_ON_ERROR)));

        return DB::transaction(function () use ($bot, $channel, $normalized, $owner, $fingerprint) {
            if (! DB::table('channel_receipts')->insertOrIgnore(['fingerprint' => $fingerprint, 'created_at' => now()])) {
                return null;
            }
            DB::table('organizations')->where('id', $bot->organization_id)->lockForUpdate()->firstOrFail();
            $customerId = $this->resolveCustomer($bot, $channel, $normalized);
            $identity = DB::table('customer_identities')->where('customer_id', $customerId)->where('channel', $channel)->where('external_id', $normalized['external_id'])->firstOrFail();
            $chat = Consultation::where('bot_id', $bot->id)->where('owner', $owner)
                ->where('status', '!=', 'resolved')->latest('updated_at')->lockForUpdate()->first()
                ?? Consultation::create([
                    'owner' => $owner, 'bot_id' => $bot->id, 'channel' => $channel,
                    'title' => mb_substr($normalized['text'], 0, 45), 'state' => 'bot',
                ]);
            $overQuota = $chat->wasRecentlyCreated && $bot->organization->monthly_conversation_quota
                && Consultation::whereIn('bot_id', $bot->organization->bots()->select('id'))
                    ->where('created_at', '>=', now()->startOfMonth())->count() > $bot->organization->monthly_conversation_quota;
            $chat->channel_identity_id = $identity->id;
            $chat->status = 'open';
            $refs = array_filter(['is_group' => $normalized['is_group'] ?? null, 'chat_id' => $normalized['chat_id'] ?? null,
                'media' => $normalized['media'] ?? null, 'sender_name' => $normalized['name'] ?? null]);
            $message = $chat->messages()->create(['role' => 'user', 'body' => $normalized['text'], 'refs' => $refs ?: null]);
            $reason = $overQuota ? 'سهمیهٔ ماهانه' : app(HandoffRules::class)->reason($normalized['text'], 1, true);
            if ($reason && $chat->state === 'bot') {
                $chat->state = 'waiting';
                $chat->first_response_at = null;
                $chat->handoff_reason = $reason;
                $chat->sla_due_at = now()->addMinutes(15);
            }
            $chat->touch();
            if ($reason && $chat->state === 'waiting') {
                app(InboxService::class)->handoffSummary($chat, $reason);
                app(InboxService::class)->autoAssign($chat);
                $chat->refresh();
            }
            DB::afterCommit(function () use ($chat, $message) {
                ChatSocket::refreshDesk($chat);
                if ($chat->state === 'bot') {
                    AnswerChat::dispatch($chat->id, $message->id, true);
                }
            });

            return $chat;
        });
    }

    public function resolveCustomer(LegalSetting $bot, string $channel, array $normalized): int
    {
        $existing = DB::table('customer_identities')
            ->where('organization_id', $bot->organization_id)->where('channel', $channel)->where('external_id', $normalized['external_id'])->value('customer_id');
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
            'organization_id' => DB::table('customers')->where('id', $customerId)->value('organization_id'), 'customer_id' => $customerId, 'channel' => $channel,
            'external_id' => $normalized['external_id'],
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return $customerId;
    }

    /** Link another channel identity to the same customer (unified history). */
    public function linkIdentity(int $customerId, string $channel, string $externalId): void
    {
        DB::table('customer_identities')->insertOrIgnore([
            'organization_id' => DB::table('customers')->where('id', $customerId)->value('organization_id'), 'customer_id' => $customerId, 'channel' => $channel, 'external_id' => $externalId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function send(string $channel, string $externalId, string $text, ?LegalSetting $bot = null): void
    {
        $config = $bot ? $this->settings($bot, $channel) : config('legal.channels.'.$channel);
        if ($channel === 'email') {
            Mail::raw($text, fn ($m) => $m->to($externalId)->subject(__('ui.channel_gateway.s1')));

            return;
        }
        if (empty($config['token'])) {
            throw new RuntimeException("Channel $channel is not configured");
        }
        $token = $config['token'];
        $response = match ($channel) {
            'telegram' => Http::withoutRedirecting()->timeout(10)->post("https://api.telegram.org/bot$token/sendMessage",
                ['chat_id' => $externalId, 'text' => $text])->throw(),
            'bale' => Http::withoutRedirecting()->timeout(10)->post("https://tapi.bale.ai/bot$token/sendMessage",
                ['chat_id' => $externalId, 'text' => $text])->throw(),
            'eitaa' => Http::withoutRedirecting()->timeout(10)->post("https://eitaayar.ir/api/$token/sendMessage",
                ['chat_id' => $externalId, 'text' => $text])->throw(),
            'rubika' => Http::withoutRedirecting()->timeout(10)->post("https://botapi.rubika.ir/v3/$token/sendMessage",
                ['chat_id' => $externalId, 'text' => $text])->throw(),
            'whatsapp' => Http::withoutRedirecting()->withToken($token)->timeout(10)->post(
                'https://graph.facebook.com/v21.0/'.($config['phone_id'] ?? '').'/messages',
                ['messaging_product' => 'whatsapp', 'to' => $externalId, 'type' => 'text', 'text' => ['body' => $text]])->throw(),
            'instagram' => Http::withoutRedirecting()->withToken($token)->timeout(10)->post('https://graph.facebook.com/v21.0/me/messages',
                ['recipient' => ['id' => $externalId], 'message' => ['text' => $text]])->throw(),
            'whatsapp_qr' => $this->sendViaQrCore($bot, $externalId, $text),
            default => throw new RuntimeException('Unknown channel'),
        };
        if ($response && (! $response->successful() || $response->json('ok') === false)) {
            throw new RuntimeException('Delivery rejected');
        }
        // Rubika answers HTTP 200 with status/status_det even on failure.
        if ($channel === 'rubika' && $response && $response->json('status') !== null && $response->json('status') !== 'OK') {
            throw new RuntimeException('Rubika delivery rejected: '.($response->json('status_det') ?? $response->json('status')));
        }
    }

    /** Register the webhook with the platform (panel button). $url is the public base webhook URL. */
    public function registerWebhook(LegalSetting $bot, string $channel, string $url): void
    {
        $config = $this->settings($bot, $channel);
        if (empty($config['token']) || empty($config['webhook_secret'])) {
            throw new RuntimeException("Channel $channel is not configured");
        }
        $token = $config['token'];
        $secret = $config['webhook_secret'];
        $response = match ($channel) {
            // Telegram: secret travels in the X-Telegram-Bot-Api-Secret-Token header.
            'telegram' => Http::withoutRedirecting()->timeout(15)->post("https://api.telegram.org/bot$token/setWebhook",
                ['url' => $url, 'secret_token' => $secret, 'allowed_updates' => ['message']])->throw(),
            // Bale documents no secret header: the secret is the last path segment.
            'bale' => Http::withoutRedirecting()->timeout(15)->post("https://tapi.bale.ai/bot$token/setWebhook",
                ['url' => rtrim($url, '/').'/'.$secret])->throw(),
            // Rubika posts to {url}/receiveUpdate; secret segment guards the endpoint.
            'rubika' => Http::withoutRedirecting()->timeout(15)->post("https://botapi.rubika.ir/v3/$token/updateBotEndpoints",
                ['url' => rtrim($url, '/').'/'.$secret, 'type' => 'ReceiveUpdate'])->throw(),
            default => throw new RuntimeException('Channel webhook is registered on the provider side'),
        };
        if ($response->json('ok') === false || ($channel === 'rubika' && $response->json('status') !== null && $response->json('status') !== 'OK')) {
            throw new RuntimeException('Webhook registration rejected: '.($response->json('description') ?? $response->json('status_det') ?? 'unknown'));
        }
    }

    /** Panel connection test. Returns a short status string; throws with the provider error. */
    public function testConnection(LegalSetting $bot, string $channel): string
    {
        $config = $this->settings($bot, $channel);
        if ($channel === 'email') {
            return config('mail.default') ? 'configured' : throw new RuntimeException('Mail is not configured');
        }
        if (empty($config['token'])) {
            throw new RuntimeException("Channel $channel is not configured");
        }
        $token = $config['token'];
        $response = match ($channel) {
            'telegram' => Http::withoutRedirecting()->timeout(10)->get("https://api.telegram.org/bot$token/getMe")->throw(),
            'bale' => Http::withoutRedirecting()->timeout(10)->get("https://tapi.bale.ai/bot$token/getMe")->throw(),
            'rubika' => Http::withoutRedirecting()->timeout(10)->post("https://botapi.rubika.ir/v3/$token/getMe")->throw(),
            // Eitaayar has no getMe-style probe we rely on; token presence is the check.
            'eitaa' => null,
            'whatsapp' => Http::withoutRedirecting()->withToken($token)->timeout(10)
                ->get('https://graph.facebook.com/v21.0/'.($config['phone_id'] ?? ''), ['fields' => 'display_phone_number'])->throw(),
            'instagram' => Http::withoutRedirecting()->withToken($token)->timeout(10)
                ->get('https://graph.facebook.com/v21.0/me', ['fields' => 'id,username'])->throw(),
            'whatsapp_qr' => null,
            default => throw new RuntimeException('Unknown channel'),
        };
        if ($channel === 'whatsapp_qr') {
            app(WhatsAppQrGateway::class)->check($bot);
        }
        if ($response && ($response->json('ok') === false || ($channel === 'rubika' && $response->json('status') !== null && $response->json('status') !== 'OK'))) {
            throw new RuntimeException('Connection rejected: '.($response->json('description') ?? $response->json('status_det') ?? 'unknown'));
        }

        return 'ok';
    }

    private function sendViaQrCore(?LegalSetting $bot, string $externalId, string $text): mixed
    {
        $bot ??= LegalSetting::findOrFail(1);
        app(WhatsAppQrGateway::class)->send($bot, $externalId, $text);

        return null;
    }

    /** Whether every setting the channel needs is present (panel status). */
    public function isConfigured(LegalSetting $bot, string $channel): bool
    {
        $config = $this->settings($bot, $channel);

        return match ($channel) {
            'email' => ! empty($config['webhook_secret']),
            'eitaa' => ! empty($config['token']),
            'whatsapp' => ! empty($config['token']) && ! empty($config['phone_id']) && ! empty($config['app_secret']),
            'instagram' => ! empty($config['token']) && ! empty($config['app_secret']),
            'whatsapp_qr' => ! empty($config['token']) && ! empty($config['gateway_url']) && (! empty($config['system_token']) || ! empty($config['webhook_secret'])),
            default => ! empty($config['token']) && ! empty($config['webhook_secret']),
        };
    }
}
