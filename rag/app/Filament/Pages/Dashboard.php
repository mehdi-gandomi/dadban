<?php
namespace App\Filament\Pages;
use App\Models\CatalogItem;
use App\Models\Consultation;
use App\Models\ErrorLog;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeTutorial;
use App\Models\LegalMessage;
use App\Models\LegalSource;
use App\Models\UsageEvent;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Schema;

class Dashboard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;
    protected static ?int $navigationSort = -20;
    protected static ?string $slug = 'dashboard';
    protected string $view = 'filament.pages.dashboard';

    public static function getNavigationLabel(): string { return __('dashboard.title'); }
    public function getTitle(): string { return __('dashboard.title'); }

    /** Real counts from the database; missing tables report null, never a fake zero. */
    public function stats(): array
    {
        $has = fn (string $t): bool => Schema::hasTable($t);
        $usage = $has('usage_events') ? UsageEvent::query() : null;
        return [
            ['key' => 'conversations', 'value' => $has('consultations') ? Consultation::count() : null, 'hint' => $has('consultations') ? __('dashboard.today', ['count' => Consultation::whereDate('created_at', today())->count()]) : null],
            ['key' => 'user_messages', 'value' => $has('legal_messages') ? LegalMessage::where('role', 'user')->count() : null],
            ['key' => 'bot_answers', 'value' => $has('legal_messages') ? LegalMessage::where('role', 'bot')->count() : null],
            ['key' => 'human_answers', 'value' => $has('legal_messages') ? LegalMessage::where('role', 'human')->count() : null],
            ['key' => 'waiting', 'value' => $has('consultations') ? Consultation::where('state', 'waiting')->count() : null],
            ['key' => 'users', 'value' => $has('users') ? User::count() : null],
            ['key' => 'sources', 'value' => $has('legal_sources') ? LegalSource::count() : null],
            ['key' => 'articles', 'value' => $has('knowledge_articles') ? KnowledgeArticle::count() : null],
            ['key' => 'tutorials', 'value' => $has('knowledge_tutorials') ? KnowledgeTutorial::count() : null],
            ['key' => 'catalog', 'value' => $has('catalog_items') && class_exists(CatalogItem::class) ? CatalogItem::count() : null],
            ['key' => 'tokens', 'value' => $usage ? (int) $usage->sum('input_tokens') + (int) UsageEvent::sum('output_tokens') + (int) UsageEvent::sum('embedding_tokens') : null],
            ['key' => 'cost', 'value' => $usage ? number_format((float) UsageEvent::sum('cost'), 4) : null],
            ['key' => 'errors', 'value' => $has('error_logs') ? ErrorLog::count() : null, 'hint' => $has('error_logs') ? __('dashboard.today', ['count' => ErrorLog::whereDate('created_at', today())->count()]) : null],
        ];
    }

    /** Last 14 days: conversations and user messages per day. */
    public function trend(): array
    {
        $days = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = today()->subDays($i);
            $days[] = [
                'label' => $day->format('m/d'),
                'conversations' => Schema::hasTable('consultations') ? Consultation::whereDate('created_at', $day)->count() : 0,
                'messages' => Schema::hasTable('legal_messages') ? LegalMessage::where('role', 'user')->whereDate('created_at', $day)->count() : 0,
            ];
        }
        $max = max(1, ...array_map(fn ($d) => max($d['conversations'], $d['messages']), $days));
        foreach ($days as &$d) {
            $d['c_height'] = (int) round($d['conversations'] / $max * 100);
            $d['m_height'] = (int) round($d['messages'] / $max * 100);
        }
        return $days;
    }

    public function channels(): array
    {
        if (! Schema::hasTable('consultations') || ! Schema::hasColumn('consultations', 'channel')) { return []; }
        return Consultation::query()->selectRaw("coalesce(nullif(channel, ''), 'widget') as channel, count(*) as total")
            ->groupBy('channel')->orderByDesc('total')->get()
            ->map(fn ($r) => ['label' => __('dashboard.channel_'.$r->channel) !== 'dashboard.channel_'.$r->channel ? __('dashboard.channel_'.$r->channel) : $r->channel, 'total' => (int) $r->total])->all();
    }

    public function states(): array
    {
        if (! Schema::hasTable('consultations')) { return []; }
        return Consultation::query()->selectRaw('state, count(*) as total')->groupBy('state')->orderByDesc('total')->get()
            ->map(fn ($r) => ['label' => __('dashboard.state_'.($r->state ?: 'bot')), 'total' => (int) $r->total])->all();
    }

    public function latestConversations()
    {
        return Schema::hasTable('consultations')
            ? Consultation::latest()->limit(8)->get(['id', 'title', 'state', 'channel', 'created_at'])
            : collect();
    }

    public function latestErrors()
    {
        return Schema::hasTable('error_logs')
            ? ErrorLog::latest()->limit(8)->get()
            : collect();
    }
}
