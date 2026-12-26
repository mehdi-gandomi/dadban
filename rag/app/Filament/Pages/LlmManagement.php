<?php

namespace App\Filament\Pages;

use App\Services\LlmAdminService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class LlmManagement extends Page
{
    protected static ?string $navigationLabel = 'مدیریت LLM';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'مدیریت LLM و مدل‌ها';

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
        $actions = [];
        foreach (LlmAdminService::PROVIDERS as $key => $label) {
            $actions[] = Action::make('test_'.$key)
                ->label('تست '.$label)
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
}
