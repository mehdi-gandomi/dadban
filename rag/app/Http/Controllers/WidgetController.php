<?php

namespace App\Http\Controllers;

use App\Jobs\AnswerChat;
use App\Models\Consultation;
use App\Models\LegalSetting;
use App\Services\ChatSocket;
use App\Services\InboxService;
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
        $q = $data['text'];
        $human = ($data['human'] ?? false) || preg_match('/^(?:پشتیبان|اپراتور|انسان)(?: انسانی)?(?: می[‌ ]?خوا[هم]+| میخوام| لطفا)?[.!؟]?$/u', $q);
        [$chat,$last] = DB::transaction(function () use ($owner, $bot, $data, $human, $q) {
            $c = empty($data['chat']) ? Consultation::create(['owner' => $owner, 'bot_id' => $bot->id, 'title' => Str::limit($q, 45), 'state' => 'bot']) : Consultation::where('owner', $owner)->where('bot_id', $bot->id)->lockForUpdate()->findOrFail($data['chat']);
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
            AnswerChat::dispatch($chat->id, $last, $data['external']);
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
