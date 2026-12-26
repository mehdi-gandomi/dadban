<?php

namespace App\Filament\Pages;

use App\Services\LlmAdminService;
use Filament\Actions\Action;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class LlmManagement extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCpuChip;

    protected static ?int $navigationSort = 2;


    public static function getNavigationLabel(): string { return __('ui.nav.llm'); }
    public function getTitle(): string { return __('ui.nav.llm_title'); }
    protected string $view = 'filament.pages.llm-management';

    public function getProviders(): array
    {
        return app(LlmAdminService::class)->providers();
    }

    public function getUsage(): array
    {
        return app(LlmAdminService::class)->usageByModel();
    }

    protected function getHeaderActions(): array
    {
        $actions = [Action::make('refresh_models')->label(__('ui.llm_management.s1'))->action(function () {
            foreach (array_keys(LlmAdminService::providersList()) as $key) {
                app(LlmAdminService::class)->models($key, true);
            }
            Notification::make()->title(__('ui.llm_management.s2'))->success()->send();
        })];
        foreach (LlmAdminService::providersList() as $key => $label) {
            $actions[] = Action::make('test_'.$key)
                ->label(__('ui.llm_management.s3').$label)
                ->action(function () use ($key) {
                    $result = app(LlmAdminService::class)->testConnection($key);
                    Notification::make()
                        ->title($result['message'].' ('.$result['latency_ms'].'ms)')
                        ->{$result['ok'] ? 'success' : 'danger'}()
                        ->send();
                });
        }

        return $actions;
    }

    public static function getNavigationGroup(): ?string { return __('ui.muchat.group_system'); }
}
