<?php

namespace App\Filament\Pages;

use App\Models\LegalSetting;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

class UsageReport extends Page
{
    public static function canAccess(): bool
    {
        return auth()->user()?->hasWorkspaceRole('owner', 'supervisor') ?? false;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 5;

    public static function getNavigationLabel(): string
    {
        return __('ui.nav.usage');
    }

    public function getTitle(): string
    {
        return __('ui.nav.usage_title');
    }

    protected string $view = 'filament.pages.usage-report';

    public int $days = 30;

    public ?int $botId = null;

    public function mount(): void
    {
        $this->botId = request()->integer('bot') ?: null;
    }

    public function setDays(int $days): void
    {
        $this->days = in_array($days, [1, 7, 30], true) ? $days : 30;
    }

    private function base()
    {
        return DB::table('usage_events')->whereIn('usage_events.bot_id', LegalSetting::visibleTo(auth()->user())->select('id'))->when($this->botId, fn ($q) => $q->where('usage_events.bot_id', $this->botId))
            ->where('usage_events.created_at', '>=', $this->days === 1 ? now()->startOfDay() : now()->subDays($this->days));
    }

    public function getTotals(): array
    {
        $row = $this->base()->selectRaw('count(*) as calls, coalesce(sum(input_tokens),0) as input_tokens, coalesce(sum(output_tokens),0) as output_tokens, coalesce(sum(embedding_tokens),0) as embedding_tokens, coalesce(sum(cost),0) as cost')->first();

        return (array) $row;
    }

    public function getBreakdown()
    {
        return $this->base()
            ->leftJoin('legal_settings', 'legal_settings.id', '=', 'usage_events.bot_id')
            ->selectRaw("coalesce(legal_settings.name,'—') as bot, usage_events.channel, coalesce(usage_events.provider,'—') as provider, coalesce(usage_events.model,'—') as model, count(*) as calls, coalesce(sum(usage_events.input_tokens),0) as input_tokens, coalesce(sum(usage_events.output_tokens),0) as output_tokens, coalesce(sum(usage_events.embedding_tokens),0) as embedding_tokens, coalesce(sum(usage_events.cost),0) as cost")
            ->groupBy('legal_settings.name', 'usage_events.channel', 'usage_events.provider', 'usage_events.model')
            ->orderByDesc('calls')->get();
    }

    public function getDaily()
    {
        return $this->base()
            ->selectRaw('date(created_at) as day, count(*) as calls, coalesce(sum(input_tokens+output_tokens+embedding_tokens),0) as tokens, coalesce(sum(cost),0) as cost')
            ->groupBy('day')->orderBy('day')->get();
    }

    public function getRecent()
    {
        return $this->base()
            ->leftJoin('legal_settings', 'legal_settings.id', '=', 'usage_events.bot_id')
            ->selectRaw("usage_events.created_at, coalesce(legal_settings.name,'—') as bot, usage_events.channel, usage_events.provider, usage_events.model, usage_events.input_tokens, usage_events.output_tokens, usage_events.embedding_tokens, usage_events.cost")
            ->latest('usage_events.id')->limit(30)->get();
    }

    public function priceConfigured(?string $provider): bool
    {
        $price = config('legal.prices.'.$provider, []);

        return (bool) array_filter((array) $price);
    }

    public static function getNavigationGroup(): ?string
    {
        return __('ui.muchat.group_reports');
    }
}
