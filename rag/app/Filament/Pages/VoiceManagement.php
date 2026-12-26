<?php

namespace App\Filament\Pages;

use App\Services\VoiceAdminService;
use Filament\Actions\Action;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class VoiceManagement extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMicrophone;

    protected static ?int $navigationSort = 3;


    public static function getNavigationLabel(): string { return __('ui.nav.voice'); }
    public function getTitle(): string { return __('ui.nav.voice_title'); }
    protected string $view = 'filament.pages.voice-management';

    public function getProviders(): array
    {
        return app(VoiceAdminService::class)->providers();
    }

    public function getUsage(): array
    {
        return app(VoiceAdminService::class)->usageByProvider();
    }

    public function getTts(): array
    {
        return app(VoiceAdminService::class)->ttsStatus();
    }

    protected function getHeaderActions(): array
    {
        $actions = [];
        foreach (VoiceAdminService::providersList() as $key => $info) {
            $actions[] = Action::make('activate_'.$key)
                ->label(__('ui.voice_management.s1').$info['label'])
                ->action(function () use ($key) {
                    $ok = app(VoiceAdminService::class)->setActiveProvider($key);
                    Notification::make()
                        ->title($ok ? __('ui.voice_management.s2') : __('ui.voice_management.s3'))
                        ->{$ok ? 'success' : 'danger'}()
                        ->send();
                });
            $actions[] = Action::make('test_'.$key)
                ->label(__('ui.voice_management.s4').$info['label'])
                ->action(function () use ($key) {
                    $result = app(VoiceAdminService::class)->testConnection($key);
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
