<?php

namespace App\Http\Controllers;

use App\Jobs\IndexSource;
use App\Models\AuditLog;
use App\Models\CannedReply;
use App\Models\Consultation;
use App\Models\LegalMessage;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Services\AnalyticsService;
use App\Services\ChatSocket;
use App\Services\DocumentExtractor;
use App\Services\InboxService;
use App\Services\LawSearch;
use App\Services\LlmAdminService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DeskController extends Controller
{
    private function visibleBots(Request $r)
    {
        return LegalSetting::visibleTo($r->user())->orderBy('id');
    }

    private function authorizeBot(Request $r, LegalSetting $bot): void
    {
        abort_unless($this->visibleBots($r)->whereKey($bot->id)->exists(), 404);
    }

    /** Old Blade workspace is gone: every tab redirects to its Filament page. */
    public function index(Request $r)
    {
        $bot = $r->integer('bot', 1);
        $chat = $r->query('chat') ? '&chat='.$r->query('chat') : '';

        return redirect(match ($r->query('tab', 'settings')) {
            'sources' => '/admin/knowledge-management?bot='.$bot,
            'inbox' => '/admin/inbox-management?bot='.$bot.$chat,
            'embed' => '/admin/embed-management?bot='.$bot,
            default => '/admin/legal-settings/'.$bot.'/edit',
        });
    }

    public function create(Request $r)
    {
        $org = $r->user()->ensureOrganization();
        $bot = LegalSetting::create($r->validate(['name' => 'required|string|max:60']) + ['dadras' => false, 'welcome' => __('ui.desk_controller.s1'), 'organization_id' => $org->id]);
        AuditLog::record('bot.created', $org->id, $bot);

        return redirect('/admin/legal-settings/'.$bot->id.'/edit');
    }

    public function settings(Request $r, LegalSetting $bot)
    {
        $this->authorizeBot($r, $bot);
        $data = $r->validate(['name' => 'required|string|max:60', 'color' => ['required', 'regex:/^#[a-f0-9]{6}$/i'], 'welcome' => 'required|string|max:250', 'origins' => 'nullable|string|max:2000', 'instructions' => 'nullable|string|max:3000', 'provider' => ['required', Rule::in(array_keys(config('legal.providers')))], 'model' => 'nullable|string|max:120']);
        foreach (preg_split('/\s+/', trim($data['origins'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $origin) {
            if (! preg_match('~^https?://[a-z0-9.-]+(:\d{1,5})?$~iD', $origin)) {
                throw ValidationException::withMessages(['origins' => __('ui.desk_controller.s2')]);
            }
        }
        $data += $r->validate(['embedding_provider' => 'sometimes|required|in:avalai,openai,custom,ollama', 'embedding_model' => 'nullable|string|max:120']);
        $data['stream'] = $r->boolean('stream');
        $bot->update($data + ['dadras' => $r->boolean('dadras'), 'enabled' => $r->boolean('enabled')]);

        AuditLog::record('bot.settings', $bot->organization_id, $bot);

        return back()->with('ok', __('ui.desk_controller.s3'));
    }

    public function models(Request $r, string $provider)
    {
        return app(LlmAdminService::class)->models($provider, $r->boolean('refresh'));
    }

    public function save(Request $r, LegalSetting $bot, ?LegalSource $source = null)
    {
        $this->authorizeBot($r, $bot);
        $source ??= new LegalSource;
        abort_if($source->exists && $source->bot_id != $bot->id, 404);
        $data = $r->validate(['title' => 'required|string|max:200', 'url' => 'required|url:http,https|max:2000', 'body' => 'nullable|required_without:file|string|max:500000', 'file' => 'nullable|file|mimes:txt,md,csv,pdf,docx,xlsx,pptx|max:10240', 'auto_sync' => 'sometimes|boolean']);
        if ($r->hasFile('file')) {
            try {
                $extracted = app(DocumentExtractor::class)->extractForBot($r->file('file'), $bot);
            } catch (\Throwable $e) {
                throw ValidationException::withMessages(['file' => $e->getMessage()]);
            }
            $data['body'] = $extracted['body'];
            $data['source_type'] = $extracted['type'];
            $data['extraction_engine'] = $extracted['engine_used'] ?? null;
            $data['extraction_reason'] = $extracted['extraction_reason'] ?? null;
        }
        unset($data['file']);
        $source->bot_id = $bot->id;
        DB::transaction(function () use ($source, $data, $r) {
            if ($source->exists && ($data['body'] ?? $source->body) !== $source->body) {
                $source->versions()->create(['title' => $source->title, 'body' => $source->body,
                    'content_hash' => hash('sha256', $source->body), 'user_id' => $r->user()->id]);
            }
            $source->fill($data + ['active' => $r->boolean('active'), 'content_hash' => hash('sha256', $data['body'] ?? $source->body)])->save();
            IndexSource::schedule($source);
        });

        AuditLog::record('source.saved', $bot->organization_id, $source);

        return back()->with('ok', __('ui.desk_controller.s4'));
    }

    public function remove(Request $r, LegalSetting $bot, LegalSource $source)
    {
        $this->authorizeBot($r, $bot);
        abort_unless($source->bot_id == $bot->id, 404);
        AuditLog::record('source.deleted', $bot->organization_id, $source);
        $source->delete();

        return back()->with('ok', __('ui.desk_controller.s5'));
    }

    public function playground(Request $r, LegalSetting $bot)
    {
        $this->authorizeBot($r, $bot);
        $data = $r->validate(['q' => 'required|string|max:500']);
        $refs = app(LawSearch::class)->local($data['q'], $bot->id);

        return response()->json(['refs' => $refs, 'would_answer' => (bool) $refs]);
    }

    public function rollback(Request $r, LegalSetting $bot, LegalSource $source, int $version)
    {
        $this->authorizeBot($r, $bot);
        abort_unless($source->bot_id == $bot->id, 404);
        $snapshot = $source->versions()->findOrFail($version);
        $source->versions()->create(['title' => $source->title, 'body' => $source->body,
            'content_hash' => hash('sha256', $source->body), 'user_id' => $r->user()->id]);
        $source->update(['title' => $snapshot->title, 'body' => $snapshot->body,
            'content_hash' => $snapshot->content_hash]);
        IndexSource::schedule($source->fresh());
        AuditLog::record('source.rollback', $bot->organization_id, $source);

        return back()->with('ok', __('ui.desk_controller.s6'));
    }

    public function unanswered(Request $r, LegalSetting $bot)
    {
        $this->authorizeBot($r, $bot);

        return LegalMessage::where('role', 'bot')
            ->whereHas('consultation', fn ($q) => $q->where('bot_id', $bot->id))
            ->where(fn ($q) => $q->whereNull('refs')->orWhereJsonLength('refs', 0))
            ->latest()->limit(50)->get(['id', 'consultation_id', 'body', 'created_at']);
    }

    public function analytics(Request $r)
    {
        $org = $r->user()->ensureOrganization();

        return response()->json(app(AnalyticsService::class)->report($org->id, $r->integer('days', 7)));
    }

    public function socket(Request $r, LegalSetting $bot)
    {
        $this->authorizeBot($r, $bot);

        return ChatSocket::authorize($r, 'private-desk.'.$bot->id);
    }

    public function triage(Request $r, Consultation $chat)
    {
        $this->authorizeBot($r, LegalSetting::findOrFail($chat->bot_id));
        $data = $r->validate([
            'status' => 'sometimes|in:open,pending,resolved',
            'priority' => 'sometimes|in:low,normal,high,urgent',
            'tags' => 'sometimes|array|max:10',
            'tags.*' => 'string|max:40',
            'note' => 'sometimes|string|max:2000',
            'assign_to' => 'sometimes|nullable|integer',
            'auto_assign' => 'sometimes|boolean',
        ]);
        if (! empty($data['auto_assign'])) {
            app(InboxService::class)->autoAssign($chat);
        } elseif (array_key_exists('assign_to', $data)) {
            if ($data['assign_to'] !== null) {
                abort_unless(DB::table('memberships')->where('organization_id', LegalSetting::findOrFail($chat->bot_id)->organization_id)
                    ->where('user_id', $data['assign_to'])->exists(), 422);
            }
            $chat->update(['operator_id' => $data['assign_to'], 'assigned_at' => $data['assign_to'] ? now() : null]);
        }
        $chat->fill(array_intersect_key($data, array_flip(['status', 'priority', 'tags'])));
        if (isset($data['status'])) {
            $chat->resolved_at = $data['status'] === 'resolved' ? now() : null;
        }
        $chat->save();
        if (! empty($data['note'])) {
            $chat->notes()->create(['user_id' => $r->user()->id, 'body' => $data['note']]);
        }
        ChatSocket::publish($chat, (int) $chat->messages()->max('id'));
        AuditLog::record('chat.triage', LegalSetting::find($chat->bot_id)?->organization_id, $chat);

        return response()->json(['ok' => true, 'chat' => $chat->only(['id', 'status', 'priority', 'tags', 'operator_id'])]);
    }

    public function canned(Request $r)
    {
        $org = $r->user()->ensureOrganization();
        if ($r->isMethod('post')) {
            $data = $r->validate(['title' => 'required|string|max:80', 'body' => 'required|string|max:2000']);
            $reply = CannedReply::create($data + ['organization_id' => $org->id]);

            return response()->json($reply, 201);
        }

        return CannedReply::where('organization_id', $org->id)
            ->when($r->query('q'), fn ($q, $term) => $q->where('title', 'like', "%$term%"))
            ->orderBy('title')->get();
    }

    public function presence(Request $r)
    {
        if ($r->boolean('heartbeat')) {
            $updated = DB::table('operator_presence')->where('user_id', $r->user()->id)
                ->where('available', true)->where('last_seen_at', '>=', now()->subSeconds(150))
                ->update(['last_seen_at' => now(), 'updated_at' => now()]);

            return response()->json(['ok' => (bool) $updated]);
        }
        $data = $r->validate(['available' => 'required|boolean', 'max_open' => 'sometimes|integer|min:1|max:100']);
        DB::table('operator_presence')->updateOrInsert(
            ['user_id' => $r->user()->id],
            $data + ['last_seen_at' => now(), 'updated_at' => now(), 'created_at' => now()]
        );

        return response()->json(['ok' => true]);
    }

    public function copilot(Request $r, Consultation $chat)
    {
        $this->authorizeBot($r, LegalSetting::findOrFail($chat->bot_id));
        $data = $r->validate(['action' => 'required|in:draft,rewrite,summarize,translate', 'text' => 'nullable|string|max:3000']);

        return response()->json(['text' => app(InboxService::class)->copilot($chat, $data['action'], $data['text'] ?? null)]);
    }

    public function reply(Request $r, Consultation $chat)
    {
        $this->authorizeBot($r, LegalSetting::findOrFail($chat->bot_id));
        $data = $r->validate(['text' => 'required_without:resume|nullable|string|max:3000', 'resume' => 'sometimes|accepted']);
        [$updated,$id] = DB::transaction(function () use ($chat, $data) {
            $c = Consultation::lockForUpdate()->findOrFail($chat->id);
            abort_if($c->operator_id && $c->operator_id != auth()->id(), 409);
            $resume = isset($data['resume']);
            $c->update(['state' => $resume ? 'bot' : 'human', 'operator_id' => $resume ? null : auth()->id(), 'status' => 'open', 'resolved_at' => null, 'first_response_at' => $c->first_response_at ?? ($resume ? null : now())]);
            $message = $c->messages()->create(['role' => $resume ? 'system' : 'human', 'body' => $resume ? __('ui.desk_controller.s7') : $data['text']]);

            return [$c, $message->id];
        });
        ChatSocket::publish($updated, $id - 1);

        return $r->expectsJson() ? response()->json(['ok' => true]) : back();
    }
}
