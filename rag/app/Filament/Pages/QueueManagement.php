<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class QueueManagement extends Page
{
    public static function canAccess(): bool
    {
        return auth()->user()?->managesInstallation() ?? false;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static ?int $navigationSort = 7;

    public static function getNavigationLabel(): string
    {
        return __('ui.nav.queue');
    }

    public function getTitle(): string
    {
        return __('ui.nav.queue_title');
    }

    protected string $view = 'filament.pages.queue-management';

    public function jobName(?string $payload): string
    {
        $data = json_decode((string) $payload, true);
        $class = $data['displayName'] ?? ($data['job'] ?? '');

        return match (true) {
            str_contains($class, 'IndexSource') => __('ui.queue.job_index'),
            str_contains($class, 'AnswerChat') => __('ui.queue.job_answer'),
            default => $class ?: __('ui.common.unknown'),
        };
    }

    public function pendingJobs()
    {
        return Schema::hasTable('jobs') ? DB::table('jobs')->orderByDesc('id')->limit(100)->get() : collect();
    }

    public function failedJobs()
    {
        return Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->orderByDesc('id')->limit(100)->get() : collect();
    }

    public function events()
    {
        return Schema::hasTable('job_events') ? DB::table('job_events')->orderByDesc('id')->limit(100)->get() : collect();
    }

    public function counts(): array
    {
        return [
            'pending' => Schema::hasTable('jobs') ? DB::table('jobs')->whereNull('reserved_at')->count() : 0,
            'running' => Schema::hasTable('jobs') ? DB::table('jobs')->whereNotNull('reserved_at')->count() : 0,
            'done' => Schema::hasTable('job_events') ? DB::table('job_events')->where('status', 'done')->count() : 0,
            'failed' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0,
        ];
    }

    public function retry(string $uuid): void
    {
        Artisan::call('queue:retry', ['id' => [$uuid]]);
        Notification::make()->title(__('ui.queue.retried'))->success()->send();
    }

    public function retryAll(): void
    {
        Artisan::call('queue:retry', ['id' => ['all']]);
        Notification::make()->title(__('ui.queue.retried_all'))->success()->send();
    }

    public static function getNavigationGroup(): ?string
    {
        return __('ui.muchat.group_system');
    }
}
