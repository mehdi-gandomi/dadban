<?php

namespace App\Http\Controllers;

use App\Jobs\IndexSource;
use App\Models\Consultation;
use App\Models\LegalSetting;
use App\Models\AuditLog;
use App\Models\LegalSource;
use App\Services\ChatSocket;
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
        $bots = $this->visibleBots($r)->get();
        $bot = $bots->find($r->integer('bot', 1)) ?? abort(404);
        $sources = LegalSource::where('bot_id', $bot->id)->latest('updated_at')->get();
        $threads = Consultation::where('bot_id', $bot->id)->orderByRaw("case when state='waiting' then 0 when state='human' then 1 else 2 end")->latest('updated_at')->paginate(20)->withQueryString();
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
        $bot = LegalSetting::create($r->validate(['name' => 'required|string|max:60']) + ['dadras' => false, 'welcome' => 'سلام، چطور می‌توانم کمکتان کنم؟', 'organization_id' => $org->id]);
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
        $data += $r->validate(['embedding_provider' => 'sometimes|required|in:avalai,openai,custom', 'embedding_model' => 'nullable|string|max:120']);
        $data['stream'] = $r->boolean('stream');
        $bot->update($data + ['dadras' => $r->boolean('dadras'), 'enabled' => $r->boolean('enabled')]);

        AuditLog::record('bot.settings', $bot->organization_id, $bot);

        return back()->with('ok', 'تنظیمات ذخیره شد.');
    }

    public function save(Request $r, LegalSetting $bot, ?LegalSource $source = null)
    {
        $this->authorizeBot($r, $bot);
        $source ??= new LegalSource;
        abort_if($source->exists && $source->bot_id != $bot->id, 404);
        $data = $r->validate(['title' => 'required|string|max:200', 'url' => 'required|url:http,https|max:2000', 'body' => 'nullable|required_without:file|string|max:500000', 'file' => 'nullable|file|mimes:txt,md|max:480']);
        if ($r->hasFile('file')) {
            $data['body'] = $r->file('file')->get();
            if (! mb_check_encoding($data['body'], 'UTF-8') || ! trim($data['body'])) {
                throw ValidationException::withMessages(['file' => 'فایل UTF-8 معتبر لازم است.']);
            }
        }
        unset($data['file']);
        $source->bot_id = $bot->id;
        DB::transaction(function () use ($source, $data, $r) {
            $source->fill($data + ['active' => $r->boolean('active')])->save();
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

    public function socket(Request $r, LegalSetting $bot)
    {
        $this->authorizeBot($r, $bot);

        return ChatSocket::authorize($r, 'private-desk.'.$bot->id);
    }

    public function reply(Request $r, Consultation $chat)
    {
        $this->authorizeBot($r, LegalSetting::findOrFail($chat->bot_id));
        $data = $r->validate(['text' => 'required_without:resume|nullable|string|max:3000', 'resume' => 'sometimes|accepted']);
        [$updated,$id] = DB::transaction(function () use ($chat, $data) {
            $c = Consultation::lockForUpdate()->findOrFail($chat->id);
            abort_if($c->operator_id && $c->operator_id != auth()->id(), 409);
            $resume = isset($data['resume']);
            $c->update(['state' => $resume ? 'bot' : 'human', 'operator_id' => $resume ? null : auth()->id()]);
            $message = $c->messages()->create(['role' => $resume ? 'system' : 'human', 'body' => $resume ? 'پاسخ‌گویی به ربات برگشت.' : $data['text']]);

            return [$c, $message->id];
        });
        ChatSocket::publish($updated, $id - 1);

        return $r->expectsJson() ? response()->json(['ok' => true]) : back();
    }
}
