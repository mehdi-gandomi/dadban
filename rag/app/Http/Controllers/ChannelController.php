<?php

namespace App\Http\Controllers;

use App\Models\LegalSetting;
use App\Services\ChannelGateway;
use Illuminate\Http\Request;

class ChannelController extends Controller
{
    public function webhook(Request $request, string $channel, LegalSetting $bot, ?string $secret = null, ?string $action = null)
    {
        abort_unless(in_array($channel, ChannelGateway::CHANNELS, true) && $bot->enabled, 404);
        $gateway = app(ChannelGateway::class);
        $config = $gateway->settings($bot, $channel);

        // Meta (WhatsApp/Instagram) verification handshake.
        if ($request->isMethod('get')) {
            abort_unless(in_array($channel, ['whatsapp', 'instagram'], true), 404);
            $query = $request->query();
            $verifyToken = $config['verify_token'] ?? $config['webhook_secret'] ?? '';
            $provided = $query['hub.verify_token'] ?? $query['hub_verify_token'] ?? '';
            abort_unless(($query['hub.mode'] ?? $query['hub_mode'] ?? '') === 'subscribe'
                && $verifyToken !== '' && hash_equals((string) $verifyToken, (string) $provided), 403);

            return response((string) ($query['hub.challenge'] ?? $query['hub_challenge'] ?? ''), 200)
                ->header('Content-Type', 'text/plain');
        }

        if (in_array($channel, ['whatsapp', 'instagram'], true)) {
            // Meta signs the raw body with the app secret.
            $appSecret = (string) ($config['app_secret'] ?? '');
            $signature = (string) $request->header('X-Hub-Signature-256', '');
            $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $appSecret);
            abort_unless($appSecret !== '' && hash_equals($expected, $signature), 403);
        } elseif ($channel === 'telegram') {
            $expected = (string) ($config['webhook_secret'] ?? '');
            abort_unless($expected !== '' && hash_equals($expected, (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '')), 403);
        } else {
            // Bale/Rubika document no secret header: secret path segment or header.
            // whatsapp_qr Go core and email inbound send X-Webhook-Secret (or Bearer).
            $expected = (string) ($config['webhook_secret'] ?? '');
            $provided = $secret ?? $request->header('X-Webhook-Secret') ?? $request->bearerToken() ?? '';
            abort_unless($expected !== '' && hash_equals($expected, (string) $provided), 403);
        }

        $chat = $gateway->ingest($bot, $channel, $request->json()->all(), $request->header('X-Event-Id'));

        return response()->json(['ok' => true, 'chat' => $chat?->id]);
    }
}
