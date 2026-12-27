<?php

namespace App\Filament\Pages;

use App\Models\AppSetting;
use App\Services\AnalyticsService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportsManagement extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.pages.reports-management';

    public int $days = 30;

    public bool $weeklyExport = false;

    public function mount(): void
    {
        $this->weeklyExport = (bool) AppSetting::get('weekly_export') === '1';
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
        return [\Filament\Actions\Action::make('usage')->label(__('ui.nav.usage'))->icon(Heroicon::OutlinedChartBar)->color('info')->url(url('/admin/usage-report'))];
    }

    public function report(): array
    {
        $orgId = auth()->user()->organizations()->value('organizations.id')
            ?? auth()->user()->ensureOrganization()->id;

        return app(AnalyticsService::class)->report((int) $orgId, $this->days);
    }

    public function messageCount(): int
    {
        return DB::table('legal_messages')->where('created_at', '>=', now()->subDays($this->days))->count();
    }

    /** @return array<string, int> */
    public function topics(): array
    {
        $topics = [];
        foreach (DB::table('consultations')->whereNotNull('tags')->pluck('tags') as $tags) {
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
            'positive' => DB::table('consultations')->where('csat', '>=', 4)->count(),
            'neutral' => DB::table('consultations')->where('csat', 3)->count(),
            'negative' => DB::table('consultations')->whereNotNull('csat')->where('csat', '<=', 2)->count(),
        ];
    }

    public function saveSchedule(): void
    {
        AppSetting::put('weekly_export', $this->weeklyExport ? '1' : '0');
        Notification::make()->title(__('ui.muchat.export_saved'))->success()->send();
    }

    public function export(): StreamedResponse
    {
        $report = $this->report();

        return response()->streamDownload(function () use ($report): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['metric', 'value']);
            foreach ($report as $key => $value) {
                fputcsv($out, [$key, is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value]);
            }
            fclose($out);
        }, 'dadban-report.csv', ['Content-Type' => 'text/csv']);
    }
}
