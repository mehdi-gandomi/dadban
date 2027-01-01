<?php

namespace App\Filament\Pages;

use App\Models\AppSetting;
use App\Services\Brand;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class BrandSettings extends Page
{
    public static function canAccess(): bool
    {
        return auth()->user()?->managesInstallation() ?? false;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static ?int $navigationSort = 90;

    protected string $view = 'filament.pages.brand-settings';

    public string $nameFa = '';

    public string $nameEn = '';

    public string $logo = '';

    public string $primary = '';

    public string $secondary = '';

    public string $accent = '';

    public string $ink = '';

    public static function getNavigationLabel(): string
    {
        return __('brand.settings_title');
    }

    public function getTitle(): string
    {
        return __('brand.settings_title');
    }

    public function mount(): void
    {
        $tokens = Brand::tokens();
        $this->nameFa = Brand::name('fa');
        $this->nameEn = Brand::name('en');
        $this->logo = Brand::logo();
        $this->primary = $tokens['primary'];
        $this->secondary = $tokens['secondary'];
        $this->accent = $tokens['accent'];
        $this->ink = $tokens['ink'];
    }

    public function save(): void
    {
        abort_unless(auth()->user()->managesInstallation(), 403);
        $this->validate([
            'nameFa' => 'required|string|max:60',
            'nameEn' => 'required|string|max:60',
            'logo' => 'required|string|max:300',
            'primary' => 'required|string|regex:/^#[0-9a-fA-F]{6}$/',
            'secondary' => 'required|string|regex:/^#[0-9a-fA-F]{6}$/',
            'accent' => 'required|string|regex:/^#[0-9a-fA-F]{6}$/',
            'ink' => 'required|string|regex:/^#[0-9a-fA-F]{6}$/',
        ]);
        AppSetting::put('brand_name_fa', $this->nameFa);
        AppSetting::put('brand_name_en', $this->nameEn);
        AppSetting::put('brand_logo', $this->logo);
        AppSetting::put('brand_favicon', $this->logo);
        $tokens = Brand::tokens();
        $tokens['primary'] = $this->primary;
        $tokens['secondary'] = $this->secondary;
        $tokens['accent'] = $this->accent;
        $tokens['ink'] = $this->ink;
        $tokens['gradient_from'] = $this->secondary;
        $tokens['gradient_via'] = $this->primary;
        $tokens['gradient_to'] = $this->accent;
        AppSetting::put('brand_tokens', json_encode($tokens));
        Notification::make()->title(__('brand.saved'))->success()->send();
    }
}
