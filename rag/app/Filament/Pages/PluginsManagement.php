<?php
namespace App\Filament\Pages;
use App\Models\LegalSetting;
use App\Services\PluginManager;
use App\Services\PluginRegistry;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
class PluginsManagement extends Page
{
    public static function canAccess(): bool { return auth()->user()?->hasWorkspaceRole('owner') ?? false; }
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;
    protected static ?int $navigationSort = 5;
    protected string $view = 'filament.pages.plugins-management';
    public ?int $botId = null;
    public function mount(): void { $this->botId = LegalSetting::visibleTo(auth()->user())->orderBy('id')->value('id'); }
    public static function getNavigationLabel(): string { return __('plugins.title'); }
    public function getTitle(): string { return __('plugins.title'); }
    public function plugins(): array
    {
        $bot = LegalSetting::visibleTo(auth()->user())->find($this->botId);
        if (!$bot) return [];
        return collect(app(PluginRegistry::class)->publicCatalogue())->map(fn($m)=>
            $m + app(PluginManager::class)->status($bot->organization, $m['key'], $bot))->values()->all();
    }
    public function toggle(string $key): void
    {
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        $manager = app(PluginManager::class);
        try {
            $manager->setEnabled($bot->organization, $key, !$manager->isEnabled($bot->organization,$key,$bot), $bot);
        } catch (\Throwable $e) { Notification::make()->danger()->title($e->getMessage())->send(); }
    }
}
