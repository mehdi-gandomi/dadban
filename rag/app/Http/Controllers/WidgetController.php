<?php

namespace App\Http\Controllers;

use App\Jobs\AnswerChat;
use App\Models\Consultation;
use App\Models\LegalMessage;
use App\Models\LegalSetting;
use App\Models\User;
use App\Services\ChatSocket;
use App\Services\ErrorRecorder;
use App\Services\HandoffRules;
use App\Services\InboxService;
use App\Services\OnboardingService;
use App\Services\SpeechToText;
use App\Services\SpeechToTextException;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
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

        $operators = User::where('legal_admin', true)->orderBy('name')->limit(5)->get()->map(fn (User $u) => ['name' => $u->display_name ?: $u->name, 'avatar' => $u->avatarUrl(), 'status' => $u->operatorPresenceStatus(), 'hours' => trim(($u->working_days ? $u->working_days.' ' : '').($u->working_hours ?? ''))])->all();

        return response()->view('widget', compact('bot', 'operators'))->header('Content-Security-Policy', "frame-ancestors 'self' ".implode(' ', preg_split('/\s+/', trim($bot->origins ?? ''))));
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
        $threads = Consultation::where('bot_id', $bot->id)->where('owner', $owner)->latest('updated_at')->limit(30)->get(['id', 'title', 'state', 'status', 'csat']);
        $chat = $request->query('chat') ? $threads->firstWhere('id', $request->query('chat')) : $threads->first();

        return response()->json(['threads' => $threads, 'chat' => $chat, 'messages' => $chat?->messages()->reorder('id', 'desc')->limit(100)->get(['id', 'role', 'body', 'refs'])->reverse()->values() ?? []])->header('Cache-Control', 'no-store');
    }

    public function send(Request $request, LegalSetting $bot)
    {
        $owner = $this->owner($request, $bot);
        $data = $request->validate(['chat' => 'nullable|uuid', 'text' => 'required|string|min:2|max:1000', 'external' => 'nullable|boolean', 'human' => 'boolean', 'request_id' => 'nullable|uuid']);

        $requestKey = isset($data['request_id']) ? hash('sha256', $owner.':'.$data['request_id']) : null;
        $send = function () use ($owner, $bot, $data, $requestKey) {
            if ($requestKey && ($prior = LegalMessage::where('request_key', $requestKey)->first())) {
                abort_unless($prior->body === $data['text'] && (empty($data['chat']) || $data['chat'] === $prior->consultation_id), 409);
                $chat = $prior->consultation;

                return ['id' => $chat->id, 'pending' => $chat->state === 'bot' && $chat->messages()->max('id') === $prior->id ? $prior->id : null];
            }

            return $this->storeMessage($owner, $bot, $data['text'], $data['chat'] ?? null, (bool) ($bot->external_search ?? true), (bool) ($data['human'] ?? false), $requestKey);
        };

        return $requestKey ? Cache::lock('widget-send:'.$requestKey, 90)->block(3, $send) : $send();
    }

    public function voice(Request $request, LegalSetting $bot, SpeechToText $speechToText)
    {
        $owner = $this->owner($request, $bot);
        $data = $request->validate(['audio' => 'required|file|max:10240', 'chat' => 'nullable|uuid']);

        try {
            // Owner + chat let transcription use this conversation's recent
            // messages as context; foreign chats yield no context.
            $result = $speechToText->transcribe((string) file_get_contents($data['audio']->getRealPath()), $bot, $owner, $data['chat'] ?? null);
        } catch (SpeechToTextException $exception) {
            if ($exception->status === 422) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }
            app(ErrorRecorder::class)->record('widget', $exception);

            return response()->json(['message' => $exception->getMessage()], $exception->status);
        }

        // Dictation only: the transcript goes back to the composer for the
        // visitor to review/edit; no message is stored and no answer is
        // dispatched until they press send themselves. Audio is not stored.
        $transcript = Str::limit($result['text'], 1000, '');

        return ['transcript' => $transcript, 'provider' => $result['provider']];
    }

    /**
     * Shared message-creation path for typed and voice messages.
     *
     * @return array{id: string, pending: int|null}
     */
    private function storeMessage(string $owner, LegalSetting $bot, string $q, ?string $chatId, bool $external, bool $humanRequested, ?string $requestKey = null): array
    {
        $human = $humanRequested || app(HandoffRules::class)->wantsOperator($q);
        [$chat,$last] = DB::transaction(function () use ($owner, $bot, $chatId, &$human, $q, $requestKey) {
            if (! $chatId && ! $human && $bot->organization_id) {
                $org = $bot->organization()->lockForUpdate()->firstOrFail();
                $human = app(OnboardingService::class)->quotaExceeded($org) || ! app(SubscriptionService::class)->usable($org);
            }
            $c = empty($chatId) ? Consultation::create(['owner' => $owner, 'bot_id' => $bot->id, 'title' => Str::limit($q, 45), 'state' => 'bot']) : Consultation::where('owner', $owner)->where('bot_id', $bot->id)->lockForUpdate()->findOrFail($chatId);
            if ($c->status === 'resolved' && in_array($c->state, ['human', 'waiting'], true)) {
                $c->fill(['state' => 'waiting', 'operator_id' => null, 'assigned_at' => null,
                    'first_response_at' => null, 'sla_due_at' => now()->addMinutes(15)]);
                $human = true;
            }
            if ($c->status !== 'open') {
                $c->fill(['status' => 'open', 'resolved_at' => null, 'csat' => null]);
            }
            $message = $c->messages()->make(['role' => 'user', 'body' => $q]);
            $message->request_key = $requestKey;
            $message->save();
            if ($human && $c->state === 'bot') {
                $c->state = 'waiting';
                $c->first_response_at = null;
                $c->handoff_reason = __('ui.widget_controller.s2');
                $c->sla_due_at = now()->addMinutes(15);
                $c->messages()->create(['role' => 'system', 'body' => __('ui.widget_controller.s3')]);
            }
            $c->touch();

            return [$c, $message->id];
        });
        if ($human && $chat->state === 'waiting' && ! $chat->operator_id) {
            app(InboxService::class)->handoffSummary($chat, __('ui.widget_controller.s2'));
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
        $message = LegalMessage::whereKey($data['message'])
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
        $chat = DB::transaction(function () use ($owner, $bot, $data) {
            $chat = Consultation::where('owner', $owner)->where('bot_id', $bot->id)->lockForUpdate()->findOrFail($data['chat']);
            abort_unless($chat->status === 'resolved', 409);
            $chat->update(['csat' => $data['score']]);

            return $chat;
        });
        ChatSocket::publish($chat, (int) $chat->messages()->max('id'));

        return response()->json(['ok' => true]);
    }

    public function socket(Request $request, LegalSetting $bot)
    {
        return ChatSocket::authorize($request, 'private-widget.'.$this->owner($request, $bot));
    }
}
