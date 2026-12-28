<?php

namespace App\Filament\Pages;

use App\Services\LlmAdminService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class LlmManagement extends Page
{
    public static function canAccess(): bool
    {
        return auth()->user()?->managesInstallation() ?? false;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCpuChip;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return __('ui.nav.llm');
    }

    public function getTitle(): string
    {
        return __('ui.nav.llm_title');
    }

    protected string $view = 'filament.pages.llm-management';

    /** @var array<string, array{ok: bool, message: string, latency_ms: int}> */
    public array $testResults = [];

    public function getProviders(): array
    {
        return app(LlmAdminService::class)->providers();
    }

    public function testProvider(string $key): void
    {
        $result = app(LlmAdminService::class)->testConnection($key);
        $this->testResults[$key] = $result;
        Notification::make()
            ->title($result['message'].' ('.$result['latency_ms'].' '.__('ui.llm_management.ms').')')
            ->{$result['ok'] ? 'success' : 'danger'}()
            ->send();
    }

    public function getAvalaiCredit(): array
    {
        return app(LlmAdminService::class)->avalaiCredit();
    }

    public function getUsage(): array
    {
        return app(LlmAdminService::class)->usageByModel();
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('refresh_models')
            ->label(__('ui.llm_management.s1'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->action(function () {
                foreach (array_keys(LlmAdminService::providersList()) as $key) {
                    app(LlmAdminService::class)->models($key, true);
                }
                Notification::make()->title(__('ui.llm_management.s2'))->success()->send();
            })];
    }

    public static function getNavigationGroup(): ?string
    {
        return __('ui.muchat.group_system');
    }
}
