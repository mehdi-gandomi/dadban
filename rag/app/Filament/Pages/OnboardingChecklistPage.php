<?php

namespace App\Filament\Pages;

use App\Services\OnboardingChecklist;
use App\Services\WidgetInstallVerifier;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class OnboardingChecklistPage extends Page
{
    public static function canAccess(): bool
    {
        return auth()->user()?->hasWorkspaceRole('owner', 'supervisor') ?? false;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'onboarding-checklist';

    protected string $view = 'filament.pages.onboarding-checklist';

    public string $widgetUrl = '';

    public static function getNavigationLabel(): string
    {
        return __('saas.checklist');
    }

    public function getTitle(): string
    {
        return __('saas.checklist');
    }

    public function mark(string $key): void
    {
        app(OnboardingChecklist::class)->mark(auth()->user()->ensureOrganization(), $key);
    }

    public function verifyWidget(): void
    {
        $org = auth()->user()->ensureOrganization();
        $result = app(WidgetInstallVerifier::class)->verify($org, trim($this->widgetUrl));
        Notification::make()->title(__($result['ok'] ? 'saas.widget_ok' : 'saas.widget_fail'))
            ->{$result['ok'] ? 'success' : 'danger'}()->send();
    }

    protected function getViewData(): array
    {
        $org = auth()->user()->ensureOrganization();
        $bot = $org->bots()->orderBy('id')->first();

        return ['org' => $org, 'steps' => app(OnboardingChecklist::class)->steps($org),
            'percent' => app(OnboardingChecklist::class)->percent($org),
            'embedCode' => $bot ? app(WidgetInstallVerifier::class)->embedCode($bot) : ''];
    }
}
