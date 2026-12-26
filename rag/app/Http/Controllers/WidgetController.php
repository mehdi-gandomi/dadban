<?php

namespace App\Http\Controllers;

use App\Jobs\AnswerChat;
use App\Models\Consultation;
use App\Models\LegalSetting;
use App\Services\ChatSocket;
use App\Services\InboxService;
use App\Services\SpeechToText;
use App\Services\SpeechToTextException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WidgetController extends Controller
{
    public function script(LegalSetting $bot)
    {
        abort_unless($bot->enabled, 404);

        return response()->view('embed', compact('bot'))->header('Content-Type', 'application/javascript')->header('Cache-Control', 'no-store');
    }

    public function show(LegalSetting $bot)
    {
        abort_unless($bot->enabled, 404);

        return response()->view('widget', compact('bot'))->header('Content-Security-Policy', "frame-ancestors 'self' ".implode(' ', preg_split('/\s+/', trim($bot->origins ?? ''))));
    }

    private function owner(Request $request, LegalSetting $bot): string
    {
        abort_unless($bot->enabled, 404);
        $key = $request->bearerToken();
        abort_unless(is_string($key) && preg_match('/^[a-f0-9]{64}$/D', $key), 401);

        return hash('sha256', $bot->id.':'.$key);
    }

    public function history(Request $request, LegalSetting $bot)
    {
        $owner = $this->owner($request, $bot);
        $threads = Consultation::where('bot_id', $bot->id)->where('owner', $owner)->latest('updated_at')->limit(30)->get(['id', 'title', 'state']);
        $chat = $request->query('chat') ? $threads->firstWhere('id', $request->query('chat')) : $threads->first();

        return response()->json(['threads' => $threads, 'chat' => $chat, 'messages' => $chat?->messages()->reorder('id', 'desc')->limit(100)->get(['id', 'role', 'body', 'refs'])->reverse()->values() ?? []])->header('Cache-Control', 'no-store');
    }

    public function send(Request $request, LegalSetting $bot)
    {
        $owner = $this->owner($request, $bot);
        $data = $request->validate(['chat' => 'nullable|uuid', 'text' => 'required|string|min:2|max:200', 'external' => 'required|boolean', 'human' => 'boolean']);

        return $this->storeMessage($owner, $bot, $data['text'], $data['chat'] ?? null, (bool) $data['external'], (bool) ($data['human'] ?? false));
    }

    public function voice(Request $request, LegalSetting $bot, SpeechToText $speechToText)
    {
        $owner = $this->owner($request, $bot);
        $data = $request->validate(['chat' => 'nullable|uuid', 'external' => 'required|boolean', 'audio' => 'required|file|max:10240']);

        try {
            $result = $speechToText->transcribe((string) file_get_contents($data['audio']->getRealPath()), $bot);
        } catch (SpeechToTextException $exception) {
            app(\App\Services\ErrorRecorder::class)->record('widget', $exception);
            return response()->json(['message' => 'خطایی رخ داد، دوباره تلاش کنید.'], $exception->status);
        }

        // Voice transcripts may be longer than typed messages (body is text);
        // cap them so one recording cannot flood the conversation.
        $transcript = Str::limit($result['text'], 1000, '');
        $stored = $this->storeMessage($owner, $bot, $transcript, $data['chat'] ?? null, (bool) $data['external'], false);

        return [...$stored, 'transcript' => $transcript, 'provider' => $result['provider']];
    }

    /**
     * Shared message-creation path for typed and voice messages.
     *
     * @return array{id: string, pending: int|null}
     */
    private function storeMessage(string $owner, LegalSetting $bot, string $q, ?string $chatId, bool $external, bool $humanRequested): array
    {
        $human = $humanRequested || preg_match('/^(?:پشتیبان|اپراتور|انسان)(?: انسانی)?(?: می[‌ ]?خوا[هم]+| میخوام| لطفا)?[.!؟]?$/u', $q);
        [$chat,$last] = DB::transaction(function () use ($owner, $bot, $chatId, $human, $q) {
            $c = empty($chatId) ? Consultation::create(['owner' => $owner, 'bot_id' => $bot->id, 'title' => Str::limit($q, 45), 'state' => 'bot']) : Consultation::where('owner', $owner)->where('bot_id', $bot->id)->lockForUpdate()->findOrFail($chatId);
            $message = $c->messages()->create(['role' => 'user', 'body' => $q]);
            if ($human && $c->state === 'bot') {
                $c->state = 'waiting';
                $c->handoff_reason = 'درخواست مشتری';
                $c->sla_due_at = now()->addMinutes(15);
                $c->messages()->create(['role' => 'system', 'body' => 'درخواست ثبت شد. پاسخ پشتیبان در همین گفتگو نمایش داده می‌شود.']);
            }
            $c->touch();

            return [$c, $message->id];
        });
        if ($human) {
            app(InboxService::class)->handoffSummary($chat, 'درخواست مشتری');
            app(InboxService::class)->autoAssign($chat->fresh());
            $chat->refresh();
        }
        ChatSocket::publish($chat, $last - 1);
        if (! $human && $chat->state === 'bot') {
            AnswerChat::dispatch($chat->id, $last, $external);
        }

        return ['id' => $chat->id, 'pending' => ! $human && $chat->state === 'bot' ? $last : null];
    }

    public function feedback(Request $request, LegalSetting $bot)
    {
        $owner = $this->owner($request, $bot);
        $data = $request->validate(['message' => 'required|integer', 'helpful' => 'required|boolean', 'note' => 'nullable|string|max:500']);
        $message = \App\Models\LegalMessage::whereKey($data['message'])
            ->whereHas('consultation', fn ($q) => $q->where('bot_id', $bot->id)->where('owner', $owner))
            ->firstOrFail();
        DB::table('answer_feedback')->insert([
            'message_id' => $message->id, 'helpful' => $data['helpful'], 'note' => $data['note'] ?? null,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return response()->json(['ok' => true]);
    }

    public function csat(Request $request, LegalSetting $bot)
    {
        $owner = $this->owner($request, $bot);
        $data = $request->validate(['chat' => 'required|uuid', 'score' => 'required|integer|min:1|max:5']);
        $chat = Consultation::where('owner', $owner)->where('bot_id', $bot->id)->findOrFail($data['chat']);
        $chat->update(['csat' => $data['score'], 'status' => 'resolved', 'resolved_at' => now()]);

        return response()->json(['ok' => true]);
    }

    public function socket(Request $request, LegalSetting $bot)
    {
        return ChatSocket::authorize($request, 'private-widget.'.$this->owner($request, $bot));
    }
}
