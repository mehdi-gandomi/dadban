<?php

namespace App\Filament\Pages;

use App\Models\LegalSetting;
use App\Services\LegalAnswer;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class Playground extends Page
{
    public static function canAccess(): bool
    {
        return auth()->user()?->hasWorkspaceRole('owner', 'knowledge_admin', 'supervisor') ?? false;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static ?int $navigationSort = -8;

    protected string $view = 'filament.pages.playground';

    public ?int $botId = null;

    public string $model = 'auto';

    public ?float $temperature = null;

    public bool $useModel = false;

    public bool $supportsTemperature = true;

    public string $draftInstructions = '';

    public string $question = '';

    public string $answer = '';

    /** @var array<int, array<string, mixed>> */
    public array $refs = [];

    /** @var array<int, array{role: string, body: string, refs: array<int, array<string, mixed>>}> */
    public array $history = [];

    public function mount(): void
    {
        $bot = LegalSetting::visibleTo(auth()->user())->orderBy('id')->first();
        $this->botId = $bot?->id;
        if ($bot) {
            $this->updatedBotId();
        }
    }

    public function updatedBotId(): void
    {
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        $this->reset(['question', 'answer', 'refs', 'history', 'model', 'temperature']);
        $this->draftInstructions = (string) $bot->instructions;
        $this->supportsTemperature = $bot->provider !== 'dify';
        $this->temperature = $bot->temperature === null ? null : (float) $bot->temperature;
        $this->useModel = false;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.muchat.playground');
    }

    public function getTitle(): string
    {
        return __('ui.muchat.playground_title');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('ui.muchat.group_bot');
    }

    public function getBots()
    {
        return LegalSetting::visibleTo(auth()->user())->orderBy('id')->get(['id', 'name', 'model', 'provider', 'enabled', 'color']);
    }

    public function getCurrentBot(): ?LegalSetting
    {
        if (! $this->botId) {
            return null;
        }

        return LegalSetting::visibleTo(auth()->user())
            ->with(['chatService:id,name,type', 'sources:id,bot_id,index_state'])
            ->find($this->botId);
    }

    /** @return array<int, string> */
    public function getSuggestedQuestions(): array
    {
        return [
            __('ui.muchat.pg_suggest_1'),
            __('ui.muchat.pg_suggest_2'),
            __('ui.muchat.pg_suggest_3'),
        ];
    }

    public function askSuggested(string $question): void
    {
        $this->question = $question;
        $this->ask();
    }

    public function clearChat(): void
    {
        $this->reset(['question', 'answer', 'refs', 'history']);
    }

    private function draft(): LegalSetting
    {
        $this->validate(['temperature' => 'nullable|numeric|between:0,1', 'draftInstructions' => 'nullable|string|max:10000', 'model' => 'required|string|max:120']);
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        $bot->instructions = $this->draftInstructions;
        if ($bot->provider !== 'dify') {
            $bot->temperature = $this->temperature;
        }
        if ($this->model !== 'auto') {
            $bot->model = $this->model;
        }

        return $bot;
    }

    public function ask(): void
    {
        $this->validate(['question' => 'required|string|max:2000']);
        $draft = $this->draft();
        $result = app(LegalAnswer::class)->answer($this->question, $this->useModel, $draft, null, 'playground');
        $this->answer = $result['body'] ?? '';
        $this->refs = $result['refs'] ?? [];
        $this->history[] = ['role' => 'user', 'body' => $this->question, 'refs' => []];
        $this->history[] = ['role' => 'bot', 'body' => $this->answer, 'refs' => $this->refs];
        $this->question = '';
    }

    public function saveFinal(): void
    {
        $this->draft()->save();
        Notification::make()->title(__('ui.muchat.pg_saved'))->success()->send();
    }
}
