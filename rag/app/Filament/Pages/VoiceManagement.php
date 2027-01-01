<?php

namespace App\Filament\Pages;

use App\Models\LegalSetting;
use App\Services\VoiceAdminService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class VoiceManagement extends Page
{
    public static function canAccess(): bool
    {
        return auth()->user()?->managesInstallation() ?? false;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMicrophone;

    protected static ?int $navigationSort = 3;

    public static function getNavigationLabel(): string
    {
        return __('ui.nav.voice');
    }

    public function getTitle(): string
    {
        return __('ui.nav.voice_title');
    }

    protected string $view = 'filament.pages.voice-management';

    /** @var array<string, array{ok: bool, message: string, latency_ms: int}> */
    public array $testResults = [];

    public ?int $glossaryBotId = null;

    public string $glossaryText = '';

    public function mount(): void
    {
        $this->glossaryBotId = LegalSetting::visibleTo(auth()->user())->orderBy('id')->value('id');
        $this->loadGlossary();
    }

    public function updatedGlossaryBotId(): void
    {
        $this->loadGlossary();
    }

    private function loadGlossary(): void
    {
        $bot = $this->glossaryBotId
            ? LegalSetting::visibleTo(auth()->user())->find($this->glossaryBotId)
            : null;
        $this->glossaryText = (string) ($bot->voice_glossary ?? '');
    }

    /** @return \Illuminate\Support\Collection<int, LegalSetting> */
    public function getGlossaryBots()
    {
        return LegalSetting::visibleTo(auth()->user())->orderBy('id')->get(['id', 'name']);
    }

    public function saveGlossary(): void
    {
        // Tenant isolation: only bots visible to this user can be edited.
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->glossaryBotId);
        $this->validate(['glossaryText' => 'nullable|string|max:8000']);
        $bot->update(['voice_glossary' => trim($this->glossaryText) ?: null]);
        Notification::make()
            ->title(__('ui.voice_management.glossary_saved'))
            ->success()
            ->send();
    }

    public function getProviders(): array
    {
        return app(VoiceAdminService::class)->providers();
    }

    public function testProvider(string $key): void
    {
        $result = app(VoiceAdminService::class)->testConnection($key);
        $this->testResults[$key] = $result;
        Notification::make()
            ->title($result['message'].' ('.$result['latency_ms'].' '.__('ui.voice_management.ms').')')
            ->{$result['ok'] ? 'success' : 'danger'}()
            ->send();
    }

    public function activateProvider(string $key): void
    {
        $ok = app(VoiceAdminService::class)->setActiveProvider($key);
        Notification::make()
            ->title($ok ? __('ui.voice_management.s2') : __('ui.voice_management.s3'))
            ->{$ok ? 'success' : 'danger'}()
            ->send();
    }

    public function getTinyAsrModel(): array
    {
        return app(VoiceAdminService::class)->tinyAsrModelStatus();
    }

    public function downloadTinyAsrModel(): void
    {
        $result = app(VoiceAdminService::class)->downloadTinyAsrModel();
        Notification::make()
            ->title($result['message'])
            ->{$result['ok'] ? 'success' : 'danger'}()
            ->send();
    }

    public function getUsage(): array
    {
        return app(VoiceAdminService::class)->usageByProvider();
    }

    public function getTts(): array
    {
        return app(VoiceAdminService::class)->ttsStatus();
    }

    public static function getNavigationGroup(): ?string
    {
        return __('ui.muchat.group_system');
    }
}
