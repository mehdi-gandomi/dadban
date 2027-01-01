<?php

namespace App\Filament\Pages;

use App\Models\AppSetting;
use App\Models\CannedReply;
use App\Models\Consultation;
use App\Models\LegalMessage;
use App\Models\LegalSetting;
use App\Services\ChatSocket;
use App\Services\KnowledgeLoop;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;

/** Team inbox inside Filament (replaces the old Blade workspace inbox tab). */
class InboxManagement extends Page
{
    public static function canAccess(): bool
    {
        return auth()->user()?->hasWorkspaceRole('owner', 'operator', 'supervisor') ?? false;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return __('ui.nav.inbox');
    }

    public function getTitle(): string
    {
        return __('ui.nav.inbox_title');
    }

    protected string $view = 'filament.pages.inbox-management';

    public ?int $botId = null;

    public ?string $chatId = null;

    public string $search = '';

    public string $filterPriority = '';

    public string $filterChannel = '';

    public bool $oldestFirst = false;

    #[Locked]
    public int $queuePage = 1;

    public function updated(string $property): void
    {
        if (in_array($property, ['filterPriority', 'filterChannel', 'oldestFirst', 'search', 'inboxView'], true)) {
            $this->queuePage = 1;
        }
    }

    public function nextQueuePage(): void
    {
        if ($this->threads()->count() > 50) {
            $this->queuePage++;
        }
    }

    public function previousQueuePage(): void
    {
        $this->queuePage = max(1, $this->queuePage - 1);
    }

    public bool $hasDefaultView = false;

    /** Per-request memo: render + poll called getBot()/chat() many times. */
    private mixed $botCache = false;

    private mixed $chatCache = false;

    private function viewKey(): string
    {
        abort_unless($this->getBot(), 404);

        return 'inbox_view.'.$this->botId.'.'.auth()->id();
    }

    public function saveDefaultView(): void
    {
        $key = $this->viewKey();
        $this->validate([
            'filterPriority' => 'in:urgent,high,normal,low',
            'filterChannel' => [Rule::in($this->channelNames())],
            'inboxView' => 'required|in:all,mine,waiting,bot,done',
        ]);
        AppSetting::put($key, json_encode($this->only(['filterPriority', 'filterChannel', 'oldestFirst', 'inboxView']), JSON_THROW_ON_ERROR));
        $this->hasDefaultView = true;
        Notification::make()->title('نمای پیش‌فرض شما برای این ربات ذخیره شد')->success()->send();
    }

    public function forgetDefaultView(): void
    {
        AppSetting::where('key', $this->viewKey())->delete();
        $this->hasDefaultView = false;
        $this->resetFilters();
    }

    private function loadDefaultView(): void
    {
        $this->hasDefaultView = false;
        if (! $this->getBot()) {
            return;
        }
        $filters = json_decode(AppSetting::get($this->viewKey(), '{}'), true);
        if (! is_array($filters) || ! $filters) {
            return;
        }
        $this->hasDefaultView = true;
        $this->setView($filters['inboxView'] ?? 'all');
        $this->filterPriority = $filters['filterPriority'] ?? '';
        $channel = $filters['filterChannel'] ?? '';
        $this->filterChannel = $channel && in_array($channel, $this->channelNames(), true) ? $channel : '';
        $this->oldestFirst = (bool) ($filters['oldestFirst'] ?? false);
    }

    public function resetFilters(): void
    {
        $this->queuePage = 1;
        $this->reset(['filterPriority', 'filterChannel', 'oldestFirst', 'search', 'inboxView']);
    }

    public function channelNames(): array
    {
        if (! $this->getBot()) {
            return [];
        }

        return Consultation::where('bot_id', $this->botId)->whereNotNull('channel')->distinct()->orderBy('channel')->pluck('channel')->all();
    }

    public string $replyText = '';

    public ?int $inspectId = null;

    public string $improveQuestion = '';

    public string $improveAnswer = '';

    public string $inboxView = 'all';

    public string $noteText = '';

    public function mount(): void
    {
        $this->botId = $this->visibleBots()->whereKey(request()->integer('bot'))->value('id')
            ?? $this->visibleBots()->value('id');
        $chat = request()->query('chat');
        $this->chatId = is_string($chat) && Str::isUuid($chat) ? $chat : null;
        $this->loadDefaultView();
    }

    private function visibleBots()
    {
        return LegalSetting::visibleTo(auth()->user())->orderBy('id');
    }

    public function getBots()
    {
        return $this->visibleBots()->get(['id', 'name', 'enabled']);
    }

    public function getBot(): ?LegalSetting
    {
        if ($this->botCache === false) {
            $this->botCache = $this->visibleBots()->find($this->botId);
        }

        return $this->botCache;
    }

    public function isAvailable(): bool
    {
        return DB::table('operator_presence')->where('user_id', auth()->id())
            ->where('available', true)->where('last_seen_at', '>=', now()->subSeconds(150))->exists();
    }

    public function setAvailability(bool $available): void
    {
        DB::table('operator_presence')->upsert([
            'user_id' => auth()->id(), 'available' => $available, 'last_seen_at' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ], ['user_id'], ['available', 'last_seen_at', 'updated_at']);
    }

    public function threads()
    {
        if (! $this->getBot()) {
            return collect();
        }

        return Consultation::where('bot_id', $this->botId)
            ->when($this->filterPriority !== '', fn ($q) => $q->where('priority', $this->filterPriority))
            ->when($this->filterChannel !== '', fn ($q) => $q->where('channel', $this->filterChannel))
            ->when(! in_array($this->inboxView, ['all', 'done'], true), fn ($q) => $q->where('status', '!=', 'resolved'))
            ->when($this->inboxView === 'mine', fn ($q) => $q->where('operator_id', auth()->id()))
            ->when($this->inboxView === 'waiting', fn ($q) => $q->where('state', 'waiting'))
            ->when($this->inboxView === 'bot', fn ($q) => $q->where('state', 'bot'))
            ->when($this->inboxView === 'done', fn ($q) => $q->where('status', 'resolved'))
            ->when($this->search, fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$this->search}%")
                ->orWhereHas('messages', fn ($m) => $m->where('body', 'like', "%{$this->search}%"))))
            ->orderByRaw("case when status='resolved' then 1 else 0 end")
            ->orderByRaw("case priority when 'urgent' then 0 when 'high' then 1 when 'low' then 3 else 2 end")
            ->orderByRaw("case when state='waiting' then 0 when state='human' then 1 else 2 end")
            ->orderBy('updated_at', $this->oldestFirst ? 'asc' : 'desc')->orderBy('id')
            ->offset(($this->queuePage - 1) * 50)->limit(51)->get();
    }

    public function chat(): ?Consultation
    {
        if ($this->chatCache === false) {
            $this->chatCache = $this->chatId && Str::isUuid($this->chatId) && $this->getBot()
                ? Consultation::where('bot_id', $this->botId)->find($this->chatId)
                : null;
        }

        return $this->chatCache;
    }

    public function messages()
    {
        return $this->chat()?->messages()->get() ?? collect();
    }

    public function selectChat(string $id): void
    {
        $this->reset(['inspectId', 'replyText', 'improveAnswer', 'improveQuestion', 'noteText']);
        $this->chatId = $id;
        $this->chatCache = false;
    }

    public function updatedBotId(): void
    {
        $this->botCache = false;
        $this->chatCache = false;
        $this->resetFilters();
        $this->loadDefaultView();
        $this->reset(['chatId', 'inspectId', 'replyText', 'improveAnswer', 'improveQuestion', 'noteText', 'search']);
    }

    private function answer(int $id): ?LegalMessage
    {
        if (! $this->getBot()) {
            return null;
        }

        return LegalMessage::where('role', 'bot')
            ->whereHas('consultation', fn ($q) => $q->where('bot_id', $this->botId)
                ->when($this->chatId, fn ($q) => $q->whereKey($this->chatId)))
            ->find($id);
    }

    public function sendReply(): void
    {
        $this->validate(['replyText' => 'required|string|max:3000']);
        $this->applyReply(false);
        $this->replyText = '';
    }

    public function resumeBot(): void
    {
        $this->applyReply(true);
    }

    private function applyReply(bool $resume): void
    {
        $chat = $this->chat();
        abort_unless($chat, 404);
        [$updated, $id] = DB::transaction(function () use ($chat, $resume) {
            $c = Consultation::lockForUpdate()->findOrFail($chat->id);
            abort_if($c->operator_id && $c->operator_id != auth()->id(), 409);
            $c->update(['state' => $resume ? 'bot' : 'human', 'operator_id' => $resume ? null : auth()->id(),
                'status' => 'open', 'resolved_at' => null, 'first_response_at' => $c->first_response_at ?? ($resume ? null : now())]);
            $message = $c->messages()->create(['role' => $resume ? 'system' : 'human',
                'body' => $resume ? __('ui.desk_controller.s7') : $this->replyText]);

            return [$c, $message->id];
        });
        ChatSocket::publish($updated, $id - 1);
        Notification::make()->title(__('ui.nav.inbox_sent'))->success()->send();
    }

    public function inspectMessage(int $id): void
    {
        $this->inspectId = $this->inspectId === $id ? null : $id;
    }

    public function inspectedRefs(): array
    {
        if (! $this->inspectId) {
            return [];
        }
        $message = $this->answer($this->inspectId);

        return is_array($message?->refs) ? $message->refs : [];
    }

    public function startImprove(int $id): void
    {
        $message = $this->answer($id);
        abort_unless($message, 404);
        $previous = LegalMessage::where('consultation_id', $message?->consultation_id)->where('id', '<', $id)->where('role', 'user')->latest('id')->first();
        $this->improveQuestion = $previous?->body ?? '';
        $this->improveAnswer = $message?->body ?? '';
    }

    public function saveImprove(): void
    {
        abort_unless(auth()->user()->hasWorkspaceRole('owner', 'supervisor'), 403);
        Validator::make(['improveQuestion' => $this->improveQuestion, 'improveAnswer' => $this->improveAnswer], ['improveQuestion' => 'required|string|max:2000', 'improveAnswer' => 'required|string|max:10000'])->validate();
        abort_unless($this->getBot(), 404);
        // Operator corrected answer becomes a real prepared Q&A
        // (owner recorded, indexed like any qa), not a raw source.
        app(KnowledgeLoop::class)->saveOperatorAnswer(
            $this->getBot(), $this->improveQuestion, $this->improveAnswer, auth()->user());
        $this->improveQuestion = $this->improveAnswer = '';
        Notification::make()->title(__('ui.muchat.improve_done'))->success()->send();
    }

    public function setView(string $view): void
    {
        $this->queuePage = 1;
        $this->inboxView = in_array($view, ['all', 'mine', 'waiting', 'bot', 'done'], true) ? $view : 'all';
    }

    public function assignMe(): void
    {
        $this->triage(['operator_id' => auth()->id(), 'state' => 'human', 'assigned_at' => now(), 'status' => 'open', 'resolved_at' => null]);
    }

    public function setPriority(string $priority): void
    {
        abort_unless(in_array($priority, ['low', 'normal', 'high', 'urgent'], true), 422);
        $this->triage(['priority' => $priority]);
    }

    public function setStatus(string $status): void
    {
        abort_unless(in_array($status, ['open', 'pending', 'resolved'], true), 422);
        $this->triage(['status' => $status, 'resolved_at' => $status === 'resolved' ? now() : null]);
    }

    private function triage(array $changes): void
    {
        $chat = $this->chat();
        abort_unless($chat, 404);
        $updated = DB::transaction(function () use ($chat, $changes) {
            $locked = Consultation::lockForUpdate()->findOrFail($chat->id);
            abort_if($locked->operator_id && $locked->operator_id != auth()->id(), 409);
            $locked->update($changes);

            return $locked;
        });
        ChatSocket::publish($updated, (int) $updated->messages()->max('id'));
    }

    public function addNote(): void
    {
        $this->validate(['noteText' => 'required|string|max:3000']);
        $chat = $this->chat();
        abort_unless($chat, 404);
        $chat->notes()->create(['user_id' => auth()->id(), 'body' => $this->noteText]);
        ChatSocket::refreshDesk($chat);
        $this->noteText = '';
        Notification::make()->title(__('ui.muchat.note_saved'))->success()->send();
    }

    public function cannedReplies()
    {
        $bot = $this->getBot();
        if (! $bot) {
            return collect();
        }

        return CannedReply::where('organization_id', $bot->organization_id)->orderBy('title')->get();
    }

    public function useCanned(int $id): void
    {
        $canned = $this->cannedReplies()->firstWhere('id', $id);
        $this->replyText = (string) $canned?->body;
        if ($canned && $this->getBot()) {
            app(KnowledgeLoop::class)->recordCannedHit($this->getBot(), $canned);
        }
    }

    public static function getNavigationGroup(): ?string
    {
        return __('ui.muchat.group_bot');
    }
}
