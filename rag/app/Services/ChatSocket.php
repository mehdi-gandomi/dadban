<?php

namespace App\Services;

use App\Models\Consultation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Throwable;

class ChatSocket
{
    public static function authorize(Request $request, string $channel)
    {
        $data = $request->validate(['socket_id' => ['required', 'regex:/^\d+\.\d+$/D'], 'channel_name' => 'required|string']);
        abort_unless(hash_equals($channel, $data['channel_name']), 403);

        return response(Broadcast::connection('reverb')->getPusher()->authorizeChannel($channel, $data['socket_id']), 200, ['Content-Type' => 'application/json', 'Cache-Control' => 'no-store']);
    }

    public static function delta(Consultation $chat, int $turn, string $delta): void
    {
        if (config('broadcasting.default') !== 'reverb') {
            return;
        }
        foreach (mb_str_split($delta, 550) as $text) {
            try {
                Broadcast::connection('reverb')->broadcast(['private-widget.'.$chat->owner], 'chat.delta', ['id' => $chat->id, 'turn' => $turn, 'text' => $text]);
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }

    public static function refreshDesk(Consultation $chat): void
    {
        if (config('broadcasting.default') !== 'reverb') {
            return;
        }
        try {
            Broadcast::connection('reverb')->broadcast(['private-desk.'.$chat->bot_id], 'chat.updated', [
                'chat' => $chat->only('id'),
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    public static function publish(Consultation $chat, int $after): void
    {
        if (config('broadcasting.default') !== 'reverb') {
            return;
        }
        self::refreshDesk($chat);
        $payload = ['chat' => $chat->only('id', 'title', 'state', 'status', 'csat'), 'messages' => $chat->messages()->where('id', '>', $after)->get(['id', 'role', 'body', 'refs'])->all()];
        if (strlen(json_encode($payload)) > 7800) {
            unset($payload['messages']);
        }
        try {
            Broadcast::connection('reverb')->broadcast(['private-widget.'.$chat->owner], 'chat.updated', $payload);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
