<?php

namespace App\Http\Controllers;

use App\Jobs\IndexSource;
use App\Models\Consultation;
use App\Models\LegalSetting;
use App\Models\AuditLog;
use App\Models\LegalSource;
use App\Models\CannedReply;
use App\Services\ChatSocket;
use App\Services\InboxService;
use App\Services\LlmAdminService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DeskController extends Controller
{
    private function visibleBots(Request $r)
    {
        $orgIds = $r->user()->organizations()->pluck('organizations.id');
        if ($orgIds->isEmpty()) {
            $orgIds = collect([$r->user()->ensureOrganization()->id]);
        }

        return LegalSetting::whereIn('organization_id', $orgIds)->orderBy('id');
    }

    private function authorizeBot(Request $r, LegalSetting $bot): void
    {
        abort_unless($this->visibleBots($r)->whereKey($bot->id)->exists(), 404);
    }

    public function index(Request $r)
    {
        if ($r->query('tab') === 'sources') { return redirect('/admin/knowledge-management?bot='.$r->integer('bot', 1)); }
        if ($r->query('tab') === 'settings') { return redirect('/admin/legal-settings/'.$r->integer('bot', 1).'/edit'); }
        $bots = $this->visibleBots($r)->get();
        $bot = $bots->find($r->integer('bot', 1)) ?? abort(404);
        $sources = LegalSource::where('bot_id', $bot->id)->latest('updated_at')->get();
        $threads = Consultation::where('bot_id', $bot->id)->when($r->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w->where('title', 'like', "%$term%")->orWhereHas('messages', fn ($m) => $m->where('body', 'like', "%$term%"))))->when($r->query('status'), fn ($q, $s) => $q->where('status', $s))->orderByRaw("case when state='waiting' then 0 when state='human' then 1 else 2 end")->latest('updated_at')->paginate(20)->withQueryString();
        $chat = $r->query('chat') ? Consultation::where('bot_id', $bot->id)->findOrFail($r->query('chat')) : null;
        $messages = $chat?->messages()->get();
        if ($r->expectsJson()) {
            return ['threads' => $threads->getCollection()->map->only(['id', 'title', 'state']), 'messages' => $messages, 'state' => $chat?->state];
        }

        return view('desk', compact('bots', 'bot', 'sources', 'threads', 'chat', 'messages'));
    }

    public function create(Request $r)
    {
        $org = $r->user()->ensureOrganization();
        $bot = LegalSetting::create($r->validate(['name' => 'required|string|max:60']) + ['dadras' => false, 'welcome' => 'سلام، من ربات پاسخگوی دادبان هستم. سؤالتان را بپرسید.', 'organization_id' => $org->id]);
        AuditLog::record('bot.created', $org->id, $bot);

        return redirect('/admin/workspace?bot='.$bot->id);
    }

    public function settings(Request $r, LegalSetting $bot)
    {
        $this->authorizeBot($r, $bot);
        $data = $r->validate(['name' => 'required|string|max:60', 'color' => ['required', 'regex:/^#[a-f0-9]{6}$/i'], 'welcome' => 'required|string|max:250', 'origins' => 'nullable|string|max:2000', 'instructions' => 'nullable|string|max:3000', 'provider' => ['required', Rule::in(array_keys(config('legal.providers')))], 'model' => 'nullable|string|max:120']);
        foreach (preg_split('/\s+/', trim($data['origins'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $origin) {
            if (! preg_match('~^https?://[a-z0-9.-]+(:\d{1,5})?$~iD', $origin)) {
                throw ValidationException::withMessages(['origins' => 'هر دامنه را با https و بدون مسیر وارد کنید.']);
            }
        }
        $data += $r->validate(['embedding_provider' => 'sometimes|required|in:avalai,openai,custom,ollama', 'embedding_model' => 'nullable|string|max:120']);
        $data['stream'] = $r->boolean('stream');
        $bot->update($data + ['dadras' => $r->boolean('dadras'), 'enabled' => $r->boolean('enabled')]);

        AuditLog::record('bot.settings', $bot->organization_id, $bot);

        return back()->with('ok', 'تنظیمات ذخیره شد.');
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
        $data = $r->validate(['title' => 'required|string|max:200', 'url' => 'required|url:http,https|max:2000', 'body' => 'nullable|required_without:file|string|max:500000', 'file' => 'nullable|file|mimes:txt,md,csv,pdf,docx,xlsx|max:10240', 'auto_sync' => 'sometimes|boolean']);
        if ($r->hasFile('file')) {
            try {
                $extracted = app(\App\Services\DocumentExtractor::class)->extract($r->file('file'));
            } catch (\Throwable $e) {
                throw ValidationException::withMessages(['file' => $e->getMessage()]);
            }
            $data['body'] = $extracted['body'];
            $data['source_type'] = $extracted['type'];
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

        return back()->with('ok', 'منبع ذخیره شد.');
    }

    public function remove(Request $r, LegalSetting $bot, LegalSource $source)
    {
        $this->authorizeBot($r, $bot);
        abort_unless($source->bot_id == $bot->id, 404);
        AuditLog::record('source.deleted', $bot->organization_id, $source);
        $source->delete();

        return back()->with('ok', 'منبع حذف شد.');
    }


    public function playground(Request $r, LegalSetting $bot)
    {
        $this->authorizeBot($r, $bot);
        $data = $r->validate(['q' => 'required|string|max:500']);
        $refs = app(\App\Services\LawSearch::class)->local($data['q'], $bot->id);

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

        return back()->with('ok', 'نسخهٔ قبلی برگردانده شد.');
    }

    public function unanswered(Request $r, LegalSetting $bot)
    {
        $this->authorizeBot($r, $bot);

        return \App\Models\LegalMessage::where('role', 'bot')
            ->whereHas('consultation', fn ($q) => $q->where('bot_id', $bot->id))
            ->where(fn ($q) => $q->whereNull('refs')->orWhere('refs', '[]'))
            ->latest()->limit(50)->get(['id', 'consultation_id', 'body', 'created_at']);
    }

    public function analytics(Request $r)
    {
        $org = $r->user()->ensureOrganization();

        return response()->json(app(\App\Services\AnalyticsService::class)->report($org->id, $r->integer('days', 7)));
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
            $chat->update(['operator_id' => $data['assign_to'], 'assigned_at' => $data['assign_to'] ? now() : null]);
        }
        $chat->fill(array_intersect_key($data, array_flip(['status', 'priority', 'tags'])));
        if (($data['status'] ?? null) === 'resolved') {
            $chat->resolved_at = now();
        }
        $chat->save();
        if (! empty($data['note'])) {
            $chat->notes()->create(['user_id' => $r->user()->id, 'body' => $data['note']]);
        }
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
            $c->update(['state' => $resume ? 'bot' : 'human', 'operator_id' => $resume ? null : auth()->id(), 'first_response_at' => $c->first_response_at ?? now()]);
            $message = $c->messages()->create(['role' => $resume ? 'system' : 'human', 'body' => $resume ? 'پاسخ‌گویی به ربات برگشت.' : $data['text']]);

            return [$c, $message->id];
        });
        ChatSocket::publish($updated, $id - 1);

        return $r->expectsJson() ? response()->json(['ok' => true]) : back();
    }
}
