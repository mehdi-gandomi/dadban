<?php

namespace App\Filament\Pages;

use App\Models\LegalSetting;
use App\Services\OnboardingService;
use App\Services\SewingBotTemplate;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BotHome extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?int $navigationSort = -10;

    protected string $view = 'filament.pages.bot-home';

    public string $workspaceName = '';

    public string $template = 'general';

    public function switchWorkspace(int $id): void
    {
        abort_unless(auth()->user()->belongsToOrganization($id), 403);
        session()->put('workspace_id', $id);
        $this->redirect('/admin/bot-home');
    }

    public function createSewingBot(): void
    {
        $org = auth()->user()->ensureOrganization();
        app(SewingBotTemplate::class)->create($org);
        Notification::make()->title(__('media.sewing_created'))->success()->send();
    }

    public function createWorkspace(): void
    {
        abort_unless(auth()->user()->managesInstallation(), 403);
        $this->validate([
            'workspaceName' => 'required|string|max:90',
            'template' => 'required|in:general,shop,clinic,legal',
        ]);
        $workspace = app(OnboardingService::class)->createOrganization(auth()->user(), trim($this->workspaceName), $this->template);
        $this->switchWorkspace($workspace->id);
    }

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
        return LegalSetting::visibleTo(auth()->user())->orderBy('id')->get()->map(function (LegalSetting $bot): array {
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
