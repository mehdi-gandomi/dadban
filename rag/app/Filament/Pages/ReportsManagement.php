<?php

namespace App\Filament\Pages;

use App\Models\AppSetting;
use App\Services\AnalyticsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportsManagement extends Page
{
    public static function canAccess(): bool
    {
        return auth()->user()?->hasWorkspaceRole('owner', 'supervisor') ?? false;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.pages.reports-management';

    public int $days = 30;

    public bool $weeklyExport = false;

    public function mount(): void
    {
        $this->weeklyExport = AppSetting::get('weekly_export.'.$this->organizationId()) === '1';
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.muchat.reports');
    }

    public function getTitle(): string
    {
        return __('ui.muchat.reports_title');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('ui.muchat.group_reports');
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('usage')->label(__('ui.nav.usage'))->icon(Heroicon::OutlinedChartBar)->color('info')->url(url('/admin/usage-report'))];
    }

    public function report(): array
    {
        return app(AnalyticsService::class)->report($this->organizationId(), $this->period());
    }

    private function organizationId(): int
    {
        return auth()->user()->ensureOrganization()->id;
    }

    private function period(): int
    {
        return max(1, min(365, $this->days));
    }

    private function conversations(): Builder
    {
        return DB::table('consultations')->whereIn('bot_id', DB::table('legal_settings')
            ->where('organization_id', $this->organizationId())->select('id'));
    }

    private function recent(): Builder
    {
        return $this->conversations()->where('created_at', '>=', now()->subDays($this->period()));
    }

    public function messageCount(): int
    {
        return DB::table('legal_messages')->whereIn('consultation_id', $this->conversations()->select('id'))
            ->where('created_at', '>=', now()->subDays($this->period()))->count();
    }

    /** @return array<string, int> */
    public function topics(): array
    {
        $topics = [];
        foreach ($this->recent()->whereNotNull('tags')->pluck('tags') as $tags) {
            foreach ((array) json_decode((string) $tags, true) as $tag) {
                $topics[$tag] = ($topics[$tag] ?? 0) + 1;
            }
        }
        arsort($topics);

        return array_slice($topics, 0, 10, true);
    }

    /** @return array{positive: int, neutral: int, negative: int} */
    public function sentiment(): array
    {
        return [
            'positive' => $this->recent()->where('csat', '>=', 4)->count(),
            'neutral' => $this->recent()->where('csat', 3)->count(),
            'negative' => $this->recent()->whereNotNull('csat')->where('csat', '<=', 2)->count(),
        ];
    }

    public function saveSchedule(): void
    {
        AppSetting::put('weekly_export.'.$this->organizationId(), $this->weeklyExport ? '1' : '0');
        Notification::make()->title(__('ui.muchat.export_saved'))->success()->send();
    }

    private function weeklyPath(): string
    {
        return 'reports/'.$this->organizationId().'/weekly.json';
    }

    public function hasWeeklyReport(): bool
    {
        return Storage::disk('local')->exists($this->weeklyPath());
    }

    public function downloadWeekly(): StreamedResponse
    {
        abort_unless($this->hasWeeklyReport(), 404);

        return Storage::disk('local')->download($this->weeklyPath(), 'weekly.json');
    }

    public function export(): StreamedResponse
    {
        $report = $this->report();

        return response()->streamDownload(function () use ($report): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['metric', 'value'], escape: '');
            foreach ($report as $key => $value) {
                fputcsv($out, [$key, is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value], escape: '');
            }
            fclose($out);
        }, 'dadban-report.csv', ['Content-Type' => 'text/csv']);
    }
}
