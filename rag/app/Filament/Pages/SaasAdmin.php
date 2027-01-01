<?php

namespace App\Filament\Pages;

use App\Models\Organization;
use App\Models\Payment;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

class SaasAdmin extends Page
{
    public static function canAccess(): bool
    {
        return auth()->user()?->managesInstallation() ?? false;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 95;

    protected static ?string $slug = 'saas-admin';

    protected string $view = 'filament.pages.saas-admin';

    public static function getNavigationLabel(): string
    {
        return __('saas.saas_admin');
    }

    public function getTitle(): string
    {
        return __('saas.saas_admin');
    }

    protected function getViewData(): array
    {
        // Operator view: billing/usage metadata only, no customer content.
        return ['organizations' => Organization::withCount(['bots', 'members'])->latest()->limit(100)->get(),
            'payments' => Payment::latest()->limit(30)->get(),
            'health' => ['database' => 'ok', 'failed_jobs' => DB::table('failed_jobs')->count(), 'pending_jobs' => DB::table('jobs')->count()]];
    }
}
