<?php

namespace App\Http\Controllers;

use App\Models\LegalSetting;
use App\Services\ChannelGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Callbacks from the separate Go WhatsApp core into Laravel.
 * The core was given site_url = {app}/api at account creation, so it calls
 * /api/whatsapp/link/{success|unlink}, /api/whatsapp/received,
 * /api/whatsapp/messages and /api/whatsapp/sent with system_token.
 */
class WhatsAppQrController extends Controller
{
    private function bot(Request $request): LegalSetting
    {
        $bot = LegalSetting::findOrFail((int) $request->input('uid'));
        $config = app(ChannelGateway::class)->settings($bot, 'whatsapp_qr');
        $expected = (string) ($config['system_token'] ?? $config['webhook_secret'] ?? '');
        abort_unless($expected !== '' && hash_equals($expected, (string) $request->input('system_token', '')), 403);

        return $bot;
    }

    public function link(Request $request, string $type)
    {
        $bot = $this->bot($request);
        if ($type === 'success') {
            Cache::forever("whatsapp_qr:{$bot->id}:wid", (string) $request->input('wid'));
            Cache::forever("whatsapp_qr:{$bot->id}:status", 'connected');
        } else {
            Cache::forget("whatsapp_qr:{$bot->id}:wid");
            Cache::forever("whatsapp_qr:{$bot->id}:status", 'disconnected');
        }

        return response()->json(['ok' => true]);
    }

    public function received(Request $request)
    {
        $bot = $this->bot($request);
        $phone = ltrim((string) $request->input('phone'), '+');
        abort_unless($phone !== '' && $request->filled('message'), 422);
        $chat = app(ChannelGateway::class)->ingest($bot, 'whatsapp_qr', [
            'from' => $phone,
            'text' => (string) $request->input('message'),
            'message_id' => $request->input('timestamp') ? $phone.':'.$request->input('timestamp') : null,
        ]);

        return response()->json(['ok' => true, 'chat' => $chat?->id]);
    }

    /** Pending outbound queue for the core; replies are sent directly, so usually empty. */
    public function messages(Request $request)
    {
        $this->bot($request);

        return response()->json(['messages' => []]);
    }

    public function sent(Request $request)
    {
        $this->bot($request);

        return response()->json(['ok' => true]);
    }
}
