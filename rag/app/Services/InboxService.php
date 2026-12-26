<?php
namespace App\Services;
use App\Models\Consultation;
use App\Models\LegalSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class InboxService
{
    /** Round-robin by least open assigned conversations, honoring presence and cap. */
    public function autoAssign(Consultation $chat): ?User
    {
        $bot = LegalSetting::find($chat->bot_id);
        if (! $bot?->organization_id) {
            return null;
        }
        $members = DB::table('memberships')->where('organization_id', $bot->organization_id)->pluck('user_id');
        $best = null;
        $bestLoad = PHP_INT_MAX;
        foreach (User::whereIn('id', $members)->get() as $user) {
            $presence = DB::table('operator_presence')->where('user_id', $user->id)->first();
            if ($presence && (! $presence->available || ($presence->last_seen_at && now()->diffInMinutes($presence->last_seen_at) > 15))) {
                continue;
            }
            $load = Consultation::where('operator_id', $user->id)->where('status', 'open')->count();
            $cap = $presence->max_open ?? 10;
            if ($load >= $cap || $load >= $bestLoad) {
                continue;
            }
            $best = $user;
            $bestLoad = $load;
        }
        if ($best) {
            $chat->update(['operator_id' => $best->id, 'assigned_at' => now(), 'state' => 'human']);
        }

        return $best;
    }

    public function handoffSummary(Consultation $chat, string $reason): string
    {
        $messages = $chat->messages()->latest('id')->limit(10)->get()->reverse();
        $lines = [__('ui.inbox_service.s1').$reason, __('ui.inbox_service.s2').$chat->title];
        foreach ($messages as $m) {
            $lines[] = $m->role.': '.mb_substr($m->body, 0, 200);
        }
        $lines[] = __('ui.inbox_service.s3');
        $summary = implode("\n", $lines);
        $chat->update(['summary' => $summary, 'handoff_reason' => $reason]);

        return $summary;
    }

    /** Copilot: deterministic fallback when no model is configured. */
    public function copilot(Consultation $chat, string $action, ?string $text = null): string
    {
        $lastUser = $chat->messages()->where('role', 'user')->latest('id')->value('body') ?? '';
        return match ($action) {
            'summarize' => $this->handoffSummary($chat, $chat->handoff_reason ?? __('ui.inbox_service.s4')),
            'rewrite' => trim((string) $text),
            'translate' => trim((string) $text),
            default => __('ui.inbox_service.s5').mb_substr($lastUser, 0, 120).__('ui.inbox_service.s6'),
        };
    }
}
