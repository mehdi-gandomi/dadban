<?php

namespace App\Http\Controllers;

use App\Models\LegalSetting;
use App\Services\ChannelGateway;
use Illuminate\Http\Request;

class ChannelController extends Controller
{
    public function webhook(Request $request, string $channel, LegalSetting $bot)
    {
        abort_unless(in_array($channel, ChannelGateway::CHANNELS, true) && $bot->enabled, 404);
        $gateway = app(ChannelGateway::class);
        $secret = $gateway->settings($bot, $channel)['webhook_secret'] ?? '';
        $provided = $request->header('X-Webhook-Secret') ?? ($channel === 'telegram' ? $request->header('X-Telegram-Bot-Api-Secret-Token') : null);
        abort_unless(is_string($secret) && $secret !== '' && hash_equals($secret, (string) $provided), 403);
        $chat = $gateway->ingest($bot, $channel, $request->json()->all(), $request->header('X-Event-Id'));

        return response()->json(['ok' => true, 'chat' => $chat?->id]);
    }
}
