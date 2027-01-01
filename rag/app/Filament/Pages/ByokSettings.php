<?php

namespace App\Filament\Pages;

use App\Models\AiService;
use App\Services\LlmAdminService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class ByokSettings extends Page
{
    public static function canAccess(): bool
    {
        return auth()->user()?->hasWorkspaceRole('owner') ?? false;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?int $navigationSort = 81;

    protected static ?string $slug = 'byok-settings';

    protected string $view = 'filament.pages.byok-settings';

    public string $provider = 'avalai';

    public string $purpose = 'any';

    public string $baseUrl = '';

    public string $apiKey = '';

    public bool $fallback = false;

    public ?int $botId = null;

    public static function getNavigationLabel(): string
    {
        return __('saas.byok');
    }

    public function getTitle(): string
    {
        return __('saas.byok');
    }

    public function save(): void
    {
        $this->validate(['provider' => 'required|in:avalai,openai,custom,hormouz,ollama,openwebui',
            'purpose' => 'required|in:chat,embedding,any', 'apiKey' => 'required|string|min:8|max:500',
            'baseUrl' => 'nullable|url|max:300']);
        $org = auth()->user()->ensureOrganization();
        if ($this->botId && ! $org->bots()->whereKey($this->botId)->exists()) {
            abort(403);
        }
        AiService::updateOrCreate(
            ['organization_id' => $org->id, 'bot_id' => $this->botId, 'purpose' => $this->purpose, 'key_owner' => 'customer', 'type' => $this->provider],
            ['name' => __('saas.byok').' '.$this->provider, 'base_url' => $this->baseUrl ?: null,
                'api_key' => $this->apiKey, 'enabled' => true, 'fallback_to_platform' => $this->fallback]);
        $this->apiKey = '';
        Notification::make()->title(__('saas.key_saved'))->success()->send();
    }

    public function test(int $id): void
    {
        $org = auth()->user()->ensureOrganization();
        $service = AiService::where('organization_id', $org->id)->where('key_owner', 'customer')->findOrFail($id);
        try {
            $result = app(LlmAdminService::class)->testConnection($service->type, $service);
            $ok = (bool) ($result['ok'] ?? $result['success'] ?? false);
        } catch (\Throwable) {
            $ok = false;
        }
        $service->forceFill(['last_tested_at' => now(), 'last_test_ok' => $ok])->save();
        Notification::make()->title(__($ok ? 'saas.test_ok' : 'saas.test_failed'))->{$ok ? 'success' : 'danger'}()->send();
    }

    public function remove(int $id): void
    {
        $org = auth()->user()->ensureOrganization();
        AiService::where('organization_id', $org->id)->where('key_owner', 'customer')->whereKey($id)->delete();
        Notification::make()->title(__('saas.key_removed'))->success()->send();
    }

    protected function getViewData(): array
    {
        $org = auth()->user()->ensureOrganization();

        return ['org' => $org, 'bots' => $org->bots()->get(['id', 'name']),
            'services' => AiService::where('organization_id', $org->id)->where('key_owner', 'customer')->latest()->get()];
    }
}
