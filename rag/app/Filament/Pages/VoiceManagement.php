<?php

namespace App\Filament\Pages;

use App\Services\VoiceAdminService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class VoiceManagement extends Page
{
    public static function canAccess(): bool
    {
        return auth()->user()?->managesInstallation() ?? false;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMicrophone;

    protected static ?int $navigationSort = 3;

    public static function getNavigationLabel(): string
    {
        return __('ui.nav.voice');
    }

    public function getTitle(): string
    {
        return __('ui.nav.voice_title');
    }

    protected string $view = 'filament.pages.voice-management';

    /** @var array<string, array{ok: bool, message: string, latency_ms: int}> */
    public array $testResults = [];

    public function getProviders(): array
    {
        return app(VoiceAdminService::class)->providers();
    }

    public function testProvider(string $key): void
    {
        $result = app(VoiceAdminService::class)->testConnection($key);
        $this->testResults[$key] = $result;
        Notification::make()
            ->title($result['message'].' ('.$result['latency_ms'].' '.__('ui.voice_management.ms').')')
            ->{$result['ok'] ? 'success' : 'danger'}()
            ->send();
    }

    public function activateProvider(string $key): void
    {
        $ok = app(VoiceAdminService::class)->setActiveProvider($key);
        Notification::make()
            ->title($ok ? __('ui.voice_management.s2') : __('ui.voice_management.s3'))
            ->{$ok ? 'success' : 'danger'}()
            ->send();
    }

    public function getTinyAsrModel(): array
    {
        return app(VoiceAdminService::class)->tinyAsrModelStatus();
    }

    public function downloadTinyAsrModel(): void
    {
        $result = app(VoiceAdminService::class)->downloadTinyAsrModel();
        Notification::make()
            ->title($result['message'])
            ->{$result['ok'] ? 'success' : 'danger'}()
            ->send();
    }

    public function getUsage(): array
    {
        return app(VoiceAdminService::class)->usageByProvider();
    }

    public function getTts(): array
    {
        return app(VoiceAdminService::class)->ttsStatus();
    }

    public static function getNavigationGroup(): ?string
    {
        return __('ui.muchat.group_system');
    }
}
