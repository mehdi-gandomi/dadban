<?php

namespace App\Filament\Pages;

use App\Models\LegalSetting;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/** Widget install + live test inside Filament (replaces old Blade embed tab). */
class EmbedManagement extends Page
{
    public static function canAccess(): bool
    {
        return auth()->user()?->hasWorkspaceRole('owner') ?? false;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCodeBracket;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 3;

    public static function getNavigationLabel(): string
    {
        return __('ui.nav.embed');
    }

    public function getTitle(): string
    {
        return __('ui.nav.embed_title');
    }

    protected string $view = 'filament.pages.embed-management';

    public ?int $botId = null;

    public string $widgetName = '';

    public string $widgetColor = '#145DEE';

    public string $widgetWelcome = '';

    public string $codeTab = 'html';

    public function mount(): void
    {
        $visible = LegalSetting::visibleTo(auth()->user())->orderBy('id');
        $this->botId = (clone $visible)->whereKey(request()->integer('bot'))->value('id') ?? $visible->value('id');
        $this->loadWidget();
    }

    public function getBots()
    {
        return LegalSetting::visibleTo(auth()->user())->orderBy('id')->get(['id', 'name', 'enabled']);
    }

    public function getBot(): ?LegalSetting
    {
        return $this->botId ? LegalSetting::visibleTo(auth()->user())->find($this->botId) : null;
    }

    public function embedCode(): string
    {
        return '<script async src="'.url('/embed/'.$this->botId.'/widget.js').'"></script>';
    }

    public function updatedBotId(): void
    {
        $this->loadWidget();
    }

    private function loadWidget(): void
    {
        $bot = $this->getBot();
        $this->widgetName = (string) $bot?->name;
        $this->widgetColor = (string) ($bot?->color ?: '#145DEE');
        $this->widgetWelcome = (string) $bot?->welcome;
    }

    public function saveWidget(): void
    {
        $this->validate(['widgetName' => 'required|string|max:120', 'widgetColor' => 'required|string|max:20', 'widgetWelcome' => 'nullable|string|max:500']);
        $this->getBot()?->update(['name' => $this->widgetName, 'color' => $this->widgetColor, 'welcome' => $this->widgetWelcome]);
        Notification::make()->title(__('ui.muchat.widget_saved'))->success()->send();
    }

    public function installCode(): string
    {
        $src = url('/embed/'.$this->botId.'/widget.js');

        return match ($this->codeTab) {
            'react' => "useEffect(() => { const s = document.createElement('script'); s.src = '{$src}'; s.async = true; document.body.appendChild(s); }, []);",
            'next' => "<Script src=\"{$src}\" strategy=\"lazyOnload\" />",
            default => $this->embedCode(),
        };
    }

    public static function getNavigationGroup(): ?string
    {
        return __('ui.muchat.group_publish');
    }
}
