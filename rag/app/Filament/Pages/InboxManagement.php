<?php
namespace App\Filament\Pages;
use App\Models\Consultation;
use App\Models\LegalMessage;
use App\Models\LegalSetting;
use App\Models\CannedReply;
use App\Models\LegalSource;
use App\Services\ChatSocket;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

/** Team inbox inside Filament (replaces the old Blade workspace inbox tab). */
class InboxManagement extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;
    protected static ?int $navigationSort = 2;
    public static function getNavigationLabel(): string { return __('ui.nav.inbox'); }
    public function getTitle(): string { return __('ui.nav.inbox_title'); }
    protected string $view = 'filament.pages.inbox-management';

    public ?int $botId = null;
    public ?string $chatId = null;
    public string $search = '';
    public string $replyText = '';
    public ?int $inspectId = null;
    public string $improveQuestion = '';
    public string $improveAnswer = '';
    public string $inboxView = 'all';
    public string $noteText = '';

    public function mount(): void
    {
        $this->botId = $this->visibleBots()->whereKey((int) request('bot'))->value('id')
            ?? $this->visibleBots()->value('id');
        $this->chatId = request('chat') ?: null;
    }

    private function visibleBots()
    {
        $user = auth()->user();
        $orgIds = $user->organizations()->pluck('organizations.id');
        if ($orgIds->isEmpty()) {
            $orgIds = collect([$user->ensureOrganization()->id]);
        }

        return LegalSetting::whereIn('organization_id', $orgIds)->orderBy('id');
    }

    public function getBots()
    {
        return $this->visibleBots()->get(['id', 'name', 'enabled']);
    }

    public function getBot(): ?LegalSetting
    {
        return $this->visibleBots()->find($this->botId);
    }

    public function threads()
    {
        if (! $this->getBot()) {
            return collect();
        }

        return Consultation::where('bot_id', $this->botId)
            ->when($this->inboxView === 'mine', fn ($q) => $q->where('operator_id', auth()->id()))
            ->when($this->inboxView === 'waiting', fn ($q) => $q->where('state', 'waiting'))
            ->when($this->inboxView === 'bot', fn ($q) => $q->where('state', 'bot'))
            ->when($this->inboxView === 'done', fn ($q) => $q->whereNotNull('resolved_at'))
            ->when($this->search, fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$this->search}%")
                ->orWhereHas('messages', fn ($m) => $m->where('body', 'like', "%{$this->search}%"))))
            ->orderByRaw("case when state='waiting' then 0 when state='human' then 1 else 2 end")
            ->latest('updated_at')->limit(50)->get();
    }

    public function chat(): ?Consultation
    {
        return $this->chatId
            ? Consultation::where('bot_id', $this->botId)->find($this->chatId)
            : null;
    }

    public function messages()
    {
        return $this->chat()?->messages()->get() ?? collect();
    }

    public function selectChat(string $id): void
    {
        $this->chatId = $id;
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
                'first_response_at' => $c->first_response_at ?? now()]);
            $message = $c->messages()->create(['role' => $resume ? 'system' : 'human',
                'body' => $resume ? __('ui.desk_controller.s7') : $this->replyText]);

            return [$c, $message->id];
        });
        ChatSocket::publish($updated, $id - 1);
        Notification::make()->title(__('ui.nav.inbox_sent'))->success()->send();
    }


    public function inspectMessage(int $id): void { $this->inspectId = $this->inspectId === $id ? null : $id; }

    public function inspectedRefs(): array
    {
        if (! $this->inspectId) { return []; }
        $message = LegalMessage::find($this->inspectId);
        return is_array($message?->refs) ? $message->refs : [];
    }

    public function startImprove(int $id): void
    {
        $message = LegalMessage::find($id);
        $previous = LegalMessage::where('consultation_id', $message?->consultation_id)->where('id', '<', $id)->where('role', 'user')->latest('id')->first();
        $this->improveQuestion = $previous?->body ?? '';
        $this->improveAnswer = $message?->body ?? '';
    }

    public function saveImprove(): void
    {
        \Illuminate\Support\Facades\Validator::make(['improveQuestion'=>$this->improveQuestion,'improveAnswer'=>$this->improveAnswer], ['improveQuestion' => 'required|string|max:2000', 'improveAnswer' => 'required|string|max:10000'])->validate();
        LegalSource::create(['bot_id' => $this->botId, 'title' => mb_substr($this->improveQuestion, 0, 180),
            'body' => $this->improveQuestion."\n".$this->improveAnswer, 'url' => '', 'active' => true, 'source_type' => 'qa']);
        $this->improveQuestion = $this->improveAnswer = '';
        Notification::make()->title(__('ui.muchat.improve_done'))->success()->send();
    }


    public function setView(string $view): void { $this->inboxView = in_array($view, ['all','mine','waiting','bot','done'], true) ? $view : 'all'; }

    public function assignMe(): void
    {
        $this->chat()?->update(['operator_id' => auth()->id(), 'state' => 'human', 'assigned_at' => now()]);
    }

    public function addNote(): void
    {
        $this->validate(['noteText' => 'required|string|max:3000']);
        $this->chat()?->notes()->create(['user_id' => auth()->id(), 'body' => $this->noteText]);
        $this->noteText = '';
        Notification::make()->title(__('ui.muchat.note_saved'))->success()->send();
    }

    public function cannedReplies()
    {
        return CannedReply::orderBy('title')->get();
    }

    public function useCanned(int $id): void
    {
        $this->replyText = (string) CannedReply::find($id)?->body;
    }

    public static function getNavigationGroup(): ?string { return __('ui.muchat.group_bot'); }
}
