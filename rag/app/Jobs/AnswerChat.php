<?php

namespace App\Jobs;

use App\Models\Consultation;
use App\Models\LegalSetting;
use App\Services\ChatSocket;
use App\Services\LegalAnswer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class AnswerChat implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 70;

    public function __construct(public string $chatId, public int $messageId, public bool $external) {}

    public function handle(LegalAnswer $engine): void
    {
        $chat = Consultation::find($this->chatId);
        if (! $chat || $chat->state !== 'bot' || $chat->messages()->max('id') != $this->messageId) {
            return;
        }
        $bot = LegalSetting::where('enabled', true)->find($chat->bot_id);
        if (! $bot) {
            return;
        }
        $message = $chat->messages()->findOrFail($this->messageId);
        $this->store($engine->answer($message->body, $this->external, $bot, function ($delta) use ($chat) {
            if ($chat->fresh()?->state !== 'bot' || $chat->messages()->max('id') != $this->messageId) {
                throw new \RuntimeException('Interrupted');
            }
            ChatSocket::delta($chat, $this->messageId, $delta);
        }, $chat->id));
    }

    public function failed(?\Throwable $e): void
    {
        if ($e) {
            $botId = Consultation::whereKey($this->chatId)->value('bot_id');
            app(\App\Services\ErrorRecorder::class)->record('queue', $e, $botId ? (int) $botId : null, $this->chatId);
        }
        $this->store(['body' => 'خطایی رخ داد، دوباره تلاش کنید.']);
    }

    private function store(array $answer): void
    {
        $chat = DB::transaction(function () use ($answer) {
            $c = Consultation::lockForUpdate()->find($this->chatId);
            if (! $c || $c->state !== 'bot' || $c->messages()->max('id') != $this->messageId || ! LegalSetting::whereKey($c->bot_id)->where('enabled', true)->exists()) {
                return null;
            }
            $c->messages()->create(['role' => 'bot'] + $answer);
            $c->touch();

            return $c;
        });
        if ($chat) {
            ChatSocket::publish($chat, $this->messageId);
        }
    }
}
