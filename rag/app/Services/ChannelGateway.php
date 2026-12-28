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
    public const CHANNELS = ['telegram', 'bale', 'eitaa', 'rubika', 'whatsapp', 'instagram', 'email'];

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
        $eventId ??= $payload['update_id'] ?? $payload['entry'][0]['changes'][0]['value']['messages'][0]['id'] ?? $payload['entry'][0]['messaging'][0]['message']['mid'] ?? null;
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
            $message = $chat->messages()->create(['role' => 'user', 'body' => $normalized['text']]);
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
            'email' => Mail::raw($text, fn ($m) => $m->to($externalId)->subject(__('ui.channel_gateway.s1'))),
            default => throw new RuntimeException('Unknown channel'),
        };
        if ($channel !== 'email' && (! $response->successful() || $response->json('ok') === false)) {
            throw new RuntimeException('Delivery rejected');
        }
    }
}
