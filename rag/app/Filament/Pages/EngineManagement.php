<?php

namespace App\Filament\Pages;

use App\Models\LegalSetting;
use App\Services\EngineSettings;
use App\Services\PythonWorker;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Schema;

/**
 * Engine management (docs/engine-spec-fa.md §3): organization defaults
 * and per-bot overrides for processing/embedding/search, MinerU on/off
 * and tier, automatic fallback, health and connection test. Switching
 * applies on the next request — no file edit, no manual restart.
 */
class EngineManagement extends Page
{
    public static function canAccess(): bool
    {
        return auth()->user()?->managesInstallation() ?? false;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCpuChip;

    protected static ?int $navigationSort = 4;

    public static function getNavigationLabel(): string
    {
        return __('engines.nav');
    }

    public function getTitle(): string
    {
        return __('engines.title');
    }

    protected string $view = 'filament.pages.engine-management';

    public string $orgProcessing = 'auto';

    public string $orgEmbedding = 'python-provider';

    public string $orgSearch = 'python';

    public bool $orgMineruEnabled = true;

    public string $orgMineruTier = 'basic';

    public bool $orgFallback = true;

    /** @var array<int, array<string, mixed>> bot id => settings */
    public array $bots = [];

    public ?array $testResult = null;

    public function mount(): void
    {
        $this->orgProcessing = EngineSettings::processing();
        $this->orgEmbedding = EngineSettings::embedding();
        $this->orgSearch = EngineSettings::search();
        $this->orgMineruEnabled = EngineSettings::mineruEnabled();
        $this->orgMineruTier = EngineSettings::mineruTier();
        $this->orgFallback = EngineSettings::fallback();
        foreach ($this->botModels() as $bot) {
            $this->bots[$bot->id] = [
                'name' => $bot->name,
                'processing' => $bot->engine_processing ?? '',
                'embedding' => $bot->engine_embedding ?? '',
                'search' => $bot->engine_search ?? '',
                'mineru_enabled' => $bot->mineru_enabled === null ? '' : (string) (int) $bot->mineru_enabled,
                'mineru_tier' => $bot->mineru_tier ?? '',
                'fallback' => $bot->engine_fallback === null ? '' : (string) (int) $bot->engine_fallback,
                'effective' => EngineSettings::effective($bot),
            ];
        }
    }

    private function botModels()
    {
        return LegalSetting::visibleTo(auth()->user())->orderBy('id')->get();
    }

    /** Selected embedding service identity (never the key). */
    public function embeddingInfo(): ?array
    {
        $bot = $this->botModels()->first();

        return $bot ? app(PythonWorker::class)->embeddingInfo($bot) : null;
    }

    /** Instant switch is safe with the same service; local embedding or a
     *  model/dimension change needs a re-index, said plainly in the panel. */
    public function reindexWarning(): bool
    {
        foreach ($this->botModels() as $bot) {
            if (EngineSettings::embedding($bot) === 'python-local') {
                return true;
            }
        }

        return false;
    }

    public function health(): array
    {
        return app(PythonWorker::class)->health();
    }

    public function testConnection(): void
    {
        $bot = $this->botModels()->first();
        $this->testResult = $bot
            ? app(PythonWorker::class)->test($bot)
            : app(PythonWorker::class)->health() + ['message' => __('engines.test_worker_down')];
    }

    public function downloadMineru(string $tier = 'basic'): void
    {
        $result = app(PythonWorker::class)->mineruDownload($tier);
        Notification::make()
            ->title($result['ok'] ? __('engines.mineru_download_started') : __('engines.mineru_download_failed'))
            ->{$result['ok'] ? 'success' : 'danger'}()->send();
    }

    public function save(): void
    {
        $this->validate([
            'orgProcessing' => 'required|in:'.implode(',', EngineSettings::PROCESSING),
            'orgEmbedding' => 'required|in:'.implode(',', EngineSettings::EMBEDDING),
            'orgSearch' => 'required|in:'.implode(',', EngineSettings::SEARCH),
            'orgMineruTier' => 'required|in:'.implode(',', EngineSettings::TIERS),
        ]);
        EngineSettings::setOrgDefault('processing', $this->orgProcessing);
        EngineSettings::setOrgDefault('embedding', $this->orgEmbedding);
        EngineSettings::setOrgDefault('search', $this->orgSearch);
        EngineSettings::setOrgDefault('mineru_enabled', $this->orgMineruEnabled ? '1' : '0');
        EngineSettings::setOrgDefault('mineru_tier', $this->orgMineruTier);
        EngineSettings::setOrgDefault('fallback', $this->orgFallback ? '1' : '0');

        if (Schema::hasColumn('legal_settings', 'engine_processing')) {
            foreach ($this->botModels() as $bot) {
                $row = $this->bots[$bot->id] ?? [];
                $bot->update([
                    'engine_processing' => in_array($row['processing'] ?? '', EngineSettings::PROCESSING, true) ? $row['processing'] : null,
                    'engine_embedding' => in_array($row['embedding'] ?? '', EngineSettings::EMBEDDING, true) ? $row['embedding'] : null,
                    'engine_search' => in_array($row['search'] ?? '', EngineSettings::SEARCH, true) ? $row['search'] : null,
                    'mineru_enabled' => ($row['mineru_enabled'] ?? '') === '' ? null : (bool) (int) $row['mineru_enabled'],
                    'mineru_tier' => in_array($row['mineru_tier'] ?? '', EngineSettings::TIERS, true) ? $row['mineru_tier'] : null,
                    'engine_fallback' => ($row['fallback'] ?? '') === '' ? null : (bool) (int) $row['fallback'],
                ]);
                $this->bots[$bot->id]['effective'] = EngineSettings::effective($bot->fresh());
            }
        }
        Notification::make()->title(__('engines.saved'))->success()->send();
    }
}
