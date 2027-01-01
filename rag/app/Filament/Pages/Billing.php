<?php

namespace App\Filament\Pages;

use App\Models\Plan;
use App\Services\Entitlements;
use App\Services\PaymentService;
use App\Services\SubscriptionService;
use App\Services\ValueReportService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class Billing extends Page
{
    public static function canAccess(): bool
    {
        return auth()->user()?->hasWorkspaceRole('owner') ?? false;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?int $navigationSort = 80;

    protected string $view = 'filament.pages.billing';

    public static function getNavigationLabel(): string
    {
        return __('saas.billing');
    }

    public function getTitle(): string
    {
        return __('saas.billing');
    }

    public function checkout(int $planId)
    {
        $org = auth()->user()->ensureOrganization();
        $plan = Plan::where('is_active', true)->findOrFail($planId);
        $result = app(PaymentService::class)->checkout($org, $plan);

        return redirect($result['redirect_url']);
    }

    public function cancel(): void
    {
        $org = auth()->user()->ensureOrganization();
        if ($sub = $org->subscription()->first()) {
            app(SubscriptionService::class)->cancel($sub);
        }
        Notification::make()->title(__('saas.canceled'))->success()->send();
    }

    protected function getViewData(): array
    {
        $org = auth()->user()->ensureOrganization();

        return ['org' => $org, 'plans' => Plan::where('is_active', true)->orderBy('sort')->get(),
            'usage' => app(Entitlements::class)->usage($org),
            'report' => app(ValueReportService::class)->report($org, 30),
            'payments' => $org->payments()->latest()->limit(10)->get()];
    }
}
