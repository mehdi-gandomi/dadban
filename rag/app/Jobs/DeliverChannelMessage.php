<?php

namespace App\Jobs;

use App\Models\LegalMessage;
use App\Models\LegalSetting;
use App\Services\ChannelGateway;
use App\Services\ChatSocket;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class DeliverChannelMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 25;

    public function __construct(public int $messageId) {}

    public function handle(ChannelGateway $gateway): void
    {
        $message = LegalMessage::find($this->messageId);
        $chat = $message?->consultation;
        if (! $chat?->channel_identity_id || ! in_array($message->role, ['bot', 'human'], true)) {
            return;
        }
        $claimed = LegalMessage::whereKey($message->id)->where('delivery_state', 'pending')->update(['delivery_state' => 'sending']);
        if (! $claimed) {
            return;
        }
        try {
            $bot = LegalSetting::where('enabled', true)->findOrFail($chat->bot_id);
            $identity = DB::table('customer_identities')->where('organization_id', $bot->organization_id)
                ->where('channel', $chat->channel)->where('id', $chat->channel_identity_id)->firstOrFail();
            $gateway->send($chat->channel, $identity->external_id, $message->body, $bot);
            $message->forceFill(['delivery_state' => 'sent'])->save();
        } catch (Throwable) {
            $message->forceFill(['delivery_state' => 'failed'])->save();
            // Provider exceptions can include a token in the request URL.
            throw new RuntimeException('Channel delivery failed for message '.$this->messageId);
        } finally {
            ChatSocket::refreshDesk($chat);
        }
    }
}
