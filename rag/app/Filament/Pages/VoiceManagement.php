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

    protected static ?string $navigationLabel = 'مدیریت ویس';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'مدیریت ویس و تبدیل صدا به متن';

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
        foreach (VoiceAdminService::PROVIDERS as $key => $info) {
            $actions[] = Action::make('activate_'.$key)
                ->label('فعال‌کردن '.$info['label'])
                ->action(function () use ($key) {
                    $ok = app(VoiceAdminService::class)->setActiveProvider($key);
                    Notification::make()
                        ->title($ok ? 'ارائه‌دهندهٔ فعال ویس تغییر کرد' : 'تغییر ناموفق بود')
                        ->{$ok ? 'success' : 'danger'}()
                        ->send();
                });
            $actions[] = Action::make('test_'.$key)
                ->label('تست '.$info['label'])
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
}
