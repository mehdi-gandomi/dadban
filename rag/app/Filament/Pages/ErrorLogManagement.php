<?php

namespace App\Filament\Pages;

use App\Models\ErrorLog;
use BackedEnum;
use Carbon\CarbonInterface;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class ErrorLogManagement extends Page
{
    public static function canAccess(): bool
    {
        return auth()->user()?->managesInstallation() ?? false;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static ?int $navigationSort = 6;

    public static function getNavigationLabel(): string
    {
        return __('ui.nav.error_log');
    }

    public function getTitle(): string
    {
        return __('ui.nav.error_log_title');
    }

    protected string $view = 'filament.pages.error-log-management';

    public string $search = '';

    public string $area = '';

    public ?int $selectedLogId = null;

    public static function areas(): array
    {
        return [
            'app' => __('ui.error_log.area_app'), 'queue' => __('ui.error_log.area_queue'),
            'embedding' => __('ui.error_log.area_embedding'), 'llm' => __('ui.error_log.area_llm'),
            'mcp' => __('ui.error_log.area_mcp'), 'widget' => __('ui.error_log.area_widget'),
        ];
    }

    public static function levels(): array
    {
        return [
            'error' => __('ui.error_log.level_error'), 'warning' => __('ui.error_log.level_warning'),
            'critical' => __('ui.error_log.level_critical'), 'info' => __('ui.error_log.level_info'),
        ];
    }

    public function getLogs()
    {
        return ErrorLog::with('bot')->when($this->area, fn ($q) => $q->where('area', $this->area))
            ->when($this->search, fn ($q) => $q->where(fn ($w) => $w->where('message', 'like', "%{$this->search}%")->orWhere('detail', 'like', "%{$this->search}%")))
            ->latest()->limit(200)->get();
    }

    public function openDetail(int $id): void
    {
        $this->selectedLogId = $id;
    }

    public function closeDetail(): void
    {
        $this->selectedLogId = null;
    }

    public function getSelectedLog(): ?ErrorLog
    {
        return $this->selectedLogId ? ErrorLog::with('bot')->find($this->selectedLogId) : null;
    }

    public function areaLabel(?string $area): string
    {
        return self::areas()[$area ?? ''] ?? ($area ?: __('ui.common.unknown'));
    }

    public function levelLabel(?string $level): string
    {
        return self::levels()[$level ?? ''] ?? ($level ?: __('ui.error_log.level_error'));
    }

    /** Jalali date + time with Persian digits, e.g. ۱۴۰۵/۱۰/۰۶ - ۱۷:۱۳:۴۹. */
    public function jalali(?CarbonInterface $time): string
    {
        if (! $time) {
            return '—';
        }
        $time = $time->copy()->setTimezone(config('app.timezone', 'Asia/Tehran'));
        [$jy, $jm, $jd] = self::gregorianToJalali((int) $time->format('Y'), (int) $time->format('n'), (int) $time->format('j'));
        $text = sprintf('%04d/%02d/%02d - %s', $jy, $jm, $jd, $time->format('H:i:s'));

        return strtr($text, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
    }

    /** @return array{0:int,1:int,2:int} */
    private static function gregorianToJalali(int $gy, int $gm, int $gd): array
    {
        $gDays = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $gy2 = $gm > 2 ? $gy + 1 : $gy;
        $days = 355666 + (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) + $gd + $gDays[$gm - 1];
        $jy = -1595 + (33 * intdiv($days, 12053));
        $days %= 12053;
        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;
        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }
        if ($days < 186) {
            return [$jy, 1 + intdiv($days, 31), 1 + ($days % 31)];
        }
        $days -= 186;

        return [$jy, 7 + intdiv($days, 30), 1 + ($days % 30)];
    }

    public static function getNavigationGroup(): ?string
    {
        return __('ui.muchat.group_system');
    }
}
