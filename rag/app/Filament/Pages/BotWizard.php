<?php

namespace App\Filament\Pages;

use App\Services\BotWizardService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class BotWizard extends Page
{
    public static function canAccess(): bool
    {
        return auth()->user()?->hasWorkspaceRole('owner') ?? false;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = -9;

    protected string $view = 'filament.pages.bot-wizard';

    public string $url = '';

    public bool $noSite = false;

    public string $name = '';

    public string $tone = '';

    public string $industry = '';

    public string $audience = '';

    public string $org = '';

    public string $orgDesc = '';

    public string $color = '#145DEE';

    public static function getNavigationLabel(): string
    {
        return __('ui.muchat.wizard');
    }

    public function getTitle(): string
    {
        return __('ui.muchat.wizard_title');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('ui.muchat.group_bot');
    }

    public function create(): void
    {
        $this->validate([
            'name' => 'required|string|max:120',
            'url' => 'nullable|url|max:500',
            'color' => 'nullable|string|max:20',
        ]);
        $bot = app(BotWizardService::class)->create([
            'name' => $this->name, 'tone' => $this->tone, 'industry' => $this->industry,
            'audience' => $this->audience, 'org' => $this->org, 'org_desc' => $this->orgDesc,
            'color' => $this->color,
        ], $this->noSite ? null : ($this->url ?: null));
        Notification::make()->title(__('ui.muchat.wizard_done'))->success()->send();
        $this->redirect('/admin/legal-settings/'.$bot->id.'/edit');
    }
}
