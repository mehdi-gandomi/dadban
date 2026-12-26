<?php
namespace App\Filament\Pages;
use App\Models\LegalSetting;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/** Widget install + live test inside Filament (replaces old Blade embed tab). */
class EmbedManagement extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCodeBracket;
    protected static ?int $navigationSort = 3;
    public static function getNavigationLabel(): string { return __('ui.nav.embed'); }
    public function getTitle(): string { return __('ui.nav.embed_title'); }
    protected string $view = 'filament.pages.embed-management';

    public ?int $botId = null;

    public function mount(): void
    {
        $user = auth()->user();
        $orgIds = $user->organizations()->pluck('organizations.id');
        if ($orgIds->isEmpty()) {
            $orgIds = collect([$user->ensureOrganization()->id]);
        }
        $visible = LegalSetting::whereIn('organization_id', $orgIds)->orderBy('id');
        $this->botId = $visible->whereKey((int) request('bot'))->value('id') ?? $visible->value('id');
    }

    public function getBots()
    {
        return LegalSetting::orderBy('id')->get(['id', 'name', 'enabled']);
    }

    public function getBot(): ?LegalSetting
    {
        return $this->botId ? LegalSetting::find($this->botId) : null;
    }

    public function embedCode(): string
    {
        return '<script async src="'.url('/embed/'.$this->botId.'/widget.js').'"></script>';
    }

    public static function getNavigationGroup(): ?string { return __('ui.muchat.group_publish'); }
}
