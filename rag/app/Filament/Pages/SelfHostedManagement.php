<?php
namespace App\Filament\Pages;
use App\Services\SelfHostedService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
class SelfHostedManagement extends Page
{
    public static function canAccess(): bool
    {
        return app(SelfHostedService::class)->isSelfHosted()
            && (auth()->user()?->hasWorkspaceRole('owner') ?? false);
    }
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedServerStack;
    protected static ?int $navigationSort = 9;
    protected string $view = 'filament.pages.self-hosted-management';
    public string $licenseKey = '';
    public static function getNavigationLabel(): string { return __('selfhosted.title'); }
    public function getTitle(): string { return __('selfhosted.title'); }
    public function health(): array { return app(SelfHostedService::class)->health(); }
    public function licenseStatus(): array
    {
        return app(SelfHostedService::class)->licenseStatus(auth()->user()?->ensureOrganization());
    }
    public function pricing(): array { return app(SelfHostedService::class)->pricingStructure(); }
    public function sla(): array { return app(SelfHostedService::class)->slaStructure(); }
    public function activate(): void
    {
        try {
            app(SelfHostedService::class)->activateLicense($this->licenseKey, auth()->user()->ensureOrganization());
            $this->licenseKey = '';
            Notification::make()->success()->title(__('selfhosted.license_active'))->send();
        } catch (\Throwable $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }
}
