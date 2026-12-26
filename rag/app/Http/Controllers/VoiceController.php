<?php
namespace App\Http\Controllers;
use App\Models\Consultation;
use App\Models\LegalSetting;
use App\Services\HandoffRules;
use App\Services\InboxService;
use App\Services\LegalAnswer;
use Illuminate\Http\Request;

class VoiceController extends Controller
{
    private function authorize(Request $request): void
    {
        $key = config('legal.voice_key');
        abort_unless($key && hash_equals($key, (string) $request->bearerToken()), 403);
    }

    public function answer(Request $request, LegalSetting $bot)
    {
        $this->authorize($request);
        $data = $request->validate(['question' => 'required|string|max:500', 'call_id' => 'nullable|string|max:80']);
        $result = app(LegalAnswer::class)->answer($data['question'], true, $bot);
        $hasSource = ! empty($result['refs']);
        $confidence = $hasSource ? 0.9 : 0.2;
        $reason = app(HandoffRules::class)->reason($data['question'], $confidence, $hasSource);

        return response()->json([
            'text' => $result['body'],
            'confidence' => $confidence,
            'handoff' => $reason !== null,
            'reason' => $reason,
            'refs' => $result['refs'],
        ]);
    }

    public function handoff(Request $request, LegalSetting $bot)
    {
        $this->authorize($request);
        $data = $request->validate([
            'call_id' => 'required|string|max:80',
            'transcript' => 'required|array|max:50',
            'transcript.*.question' => 'nullable|string|max:1000',
            'transcript.*.answer' => 'nullable|string|max:2000',
            'reason' => 'nullable|string|max:120',
        ]);
        $chat = Consultation::create([
            'owner' => hash('sha256', 'voice:'.$data['call_id']),
            'bot_id' => $bot->id, 'channel' => 'voice',
            'title' => __('ui.voice_controller.s1'), 'state' => 'waiting',
            'handoff_reason' => $data['reason'] ?? __('ui.voice_controller.s2'),
            'sla_due_at' => now()->addMinutes(15),
        ]);
        foreach ($data['transcript'] as $turn) {
            if (! empty($turn['question'])) {
                $chat->messages()->create(['role' => 'user', 'body' => $turn['question']]);
            }
            if (! empty($turn['answer'])) {
                $chat->messages()->create(['role' => 'bot', 'body' => $turn['answer']]);
            }
        }
        app(InboxService::class)->handoffSummary($chat, $chat->handoff_reason);
        app(InboxService::class)->autoAssign($chat->fresh());

        return response()->json(['ok' => true, 'chat' => $chat->id]);
    }
}
