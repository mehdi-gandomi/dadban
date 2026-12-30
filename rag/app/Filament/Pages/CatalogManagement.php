<?php

namespace App\Filament\Pages;

use App\Models\CatalogProduct;
use App\Models\LegalSetting;
use App\Models\UnansweredQuestion;
use App\Services\CatalogSales;
use App\Services\CatalogTemplate;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\WithFileUploads;

class CatalogManagement extends Page
{
    use WithFileUploads;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasWorkspaceRole('owner', 'knowledge_admin', 'supervisor') ?? false;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.catalog-management';

    public ?int $botId = null;

    public bool $enabled = false;

    public string $wooUrl = '';

    public string $wooKey = '';

    public string $wooSecret = '';

    public string $cap = '';

    public $csvFile = null;

    public static function getNavigationLabel(): string
    {
        return __('catalog.nav');
    }

    public function getTitle(): string
    {
        return __('catalog.title');
    }

    public function mount(): void
    {
        $this->botId = $this->bots()->first()?->id;
        $this->loadBot();
    }

    public function updatedBotId(): void
    {
        $this->loadBot();
    }

    private function loadBot(): void
    {
        $bot = $this->bot();
        $this->enabled = (bool) ($bot?->access_catalog ?? false);
        $this->wooUrl = (string) ($bot?->catalog_woo_url ?? '');
        $this->cap = $bot?->llm_monthly_cap !== null ? (string) $bot->llm_monthly_cap : '';
        $this->wooKey = '';
        $this->wooSecret = '';
    }

    public function bots()
    {
        return LegalSetting::visibleTo(auth()->user())->orderBy('id')->get();
    }

    public function bot(): ?LegalSetting
    {
        return $this->botId ? LegalSetting::visibleTo(auth()->user())->find($this->botId) : null;
    }

    public function save(): void
    {
        $bot = $this->bot();
        if (! $bot) {
            return;
        }
        $data = [
            'access_catalog' => $this->enabled,
            'catalog_woo_url' => trim($this->wooUrl) ?: null,
            'llm_monthly_cap' => $this->cap === '' ? null : (float) $this->cap,
        ];
        if (trim($this->wooKey) !== '') {
            $data['catalog_woo_key'] = encrypt(trim($this->wooKey));
        }
        if (trim($this->wooSecret) !== '') {
            $data['catalog_woo_secret'] = encrypt(trim($this->wooSecret));
        }
        $bot->forceFill($data)->save();
        $this->wooKey = '';
        $this->wooSecret = '';
        Notification::make()->title(__('catalog.saved'))->success()->send();
    }

    public function importCsv(): void
    {
        $bot = $this->bot();
        if (! $bot || ! $this->csvFile) {
            return;
        }
        $result = app(CatalogSales::class)->importCsv($bot, (string) file_get_contents($this->csvFile->getRealPath()));
        $this->csvFile = null;
        Notification::make()
            ->title(__('catalog.import_done', ['count' => $result['imported']]))
            ->body(implode("\n", $result['errors']))
            ->{$result['ok'] ? 'success' : 'danger'}()->send();
    }

    public function syncWoo(): void
    {
        $bot = $this->bot();
        if (! $bot) {
            return;
        }
        $this->save();
        $result = app(CatalogSales::class)->syncWooCommerce($bot->fresh());
        Notification::make()
            ->title(__('catalog.import_done', ['count' => $result['imported']]))
            ->body(implode("\n", $result['errors']))
            ->{$result['ok'] ? 'success' : 'danger'}()->send();
    }

    public function applyTemplate(string $template): void
    {
        $bot = $this->bot();
        if (! $bot) {
            return;
        }
        app(CatalogTemplate::class)->apply($bot, $template);
        $this->loadBot();
        Notification::make()->title(__('catalog.template_done'))->success()->send();
    }

    public function products()
    {
        return $this->botId ? CatalogProduct::where('bot_id', $this->botId)->orderBy('name')->limit(100)->get() : collect();
    }

    public function unanswered()
    {
        return $this->botId
            ? UnansweredQuestion::where('bot_id', $this->botId)->orderByDesc('hits')->orderByDesc('last_asked_at')->limit(50)->get()
            : collect();
    }

    public function usageNow(): float
    {
        $bot = $this->bot();

        return $bot ? app(CatalogSales::class)->botMonthCost($bot) : 0.0;
    }
}
