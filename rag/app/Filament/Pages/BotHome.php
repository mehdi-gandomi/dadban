<?php

namespace App\Filament\Pages;

use App\Models\LegalSetting;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BotHome extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?int $navigationSort = -10;

    protected string $view = 'filament.pages.bot-home';

    public static function getNavigationLabel(): string
    {
        return __('ui.muchat.home');
    }

    public function getTitle(): string
    {
        return __('ui.muchat.home_title');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('ui.muchat.group_bot');
    }

    /** @return array<int, array<string, mixed>> */
    public function getBots(): array
    {
        return LegalSetting::query()->orderBy('id')->get()->map(function (LegalSetting $bot): array {
            $activity = array_fill(0, 7, 0);
            if (Schema::hasTable('consultations')) {
                $rows = DB::table('consultations')->where('bot_id', $bot->id)
                    ->where('created_at', '>=', now()->subDays(6)->startOfDay())
                    ->selectRaw('date(created_at) as day, count(*) as total')->groupBy('day')->pluck('total', 'day');
                for ($i = 0; $i < 7; $i++) {
                    $activity[$i] = (int) ($rows[now()->subDays(6 - $i)->toDateString()] ?? 0);
                }
            }

            return [
                'id' => $bot->id,
                'name' => $bot->name,
                'color' => $bot->color ?: '#145DEE',
                'enabled' => (bool) $bot->enabled,
                'conversations' => Schema::hasTable('consultations') ? DB::table('consultations')->where('bot_id', $bot->id)->count() : 0,
                'sources' => $bot->sources()->count(),
                'activity' => $activity,
                'max' => max(1, max($activity)),
            ];
        })->all();
    }
}
