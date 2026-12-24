<?php
namespace App\Http\Controllers;
use App\Jobs\AnswerChat;
use App\Models\LegalSetting;
use App\Services\ChannelGateway;
use Illuminate\Http\Request;

class ChannelController extends Controller
{
    public function webhook(Request $request, string $channel, LegalSetting $bot)
    {
        abort_unless(in_array($channel, ChannelGateway::CHANNELS, true) && $bot->enabled, 404);
        $secret = config('legal.channels.'.$channel.'.webhook_secret');
        if ($secret && ! hash_equals($secret, (string) $request->header('X-Webhook-Secret'))) {
            abort(403);
        }
        $chat = app(ChannelGateway::class)->ingest($bot, $channel, $request->all());
        if ($chat && $chat->state === 'bot') {
            AnswerChat::dispatch($chat->id, $chat->messages()->max('id'), true);
        }

        return response()->json(['ok' => true, 'chat' => $chat?->id]);
    }
}
