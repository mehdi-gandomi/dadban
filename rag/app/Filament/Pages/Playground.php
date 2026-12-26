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
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static ?int $navigationSort = -8;

    protected string $view = 'filament.pages.playground';

    public ?int $botId = null;

    public string $model = 'auto';

    public float $temperature = 0.0;

    public string $draftInstructions = '';

    public string $question = '';

    public string $answer = '';

    /** @var array<int, array<string, mixed>> */
    public array $refs = [];

    public function mount(): void
    {
        $bot = LegalSetting::orderBy('id')->first();
        $this->botId = $bot?->id;
        $this->draftInstructions = (string) $bot?->instructions;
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
        return LegalSetting::orderBy('id')->get(['id', 'name', 'model']);
    }

    public function ask(): void
    {
        $this->validate(['question' => 'required|string|max:2000']);
        $bot = LegalSetting::findOrFail($this->botId);
        $draft = clone $bot;
        $draft->instructions = $this->draftInstructions;
        if ($this->model !== 'auto' && $this->model !== '') {
            $draft->model = $this->model;
        }
        $result = app(LegalAnswer::class)->answer($this->question, false, $draft, null, 'playground');
        $this->answer = $result['body'] ?? '';
        $this->refs = $result['refs'] ?? [];
    }

    public function saveFinal(): void
    {
        $bot = LegalSetting::findOrFail($this->botId);
        $bot->update([
            'instructions' => $this->draftInstructions,
            'model' => $this->model === 'auto' ? $bot->model : $this->model,
        ]);
        Notification::make()->title(__('ui.muchat.pg_saved'))->success()->send();
    }
}
