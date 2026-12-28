<?php

namespace App\Filament\Pages;

use App\Models\LegalSetting;
use App\Models\McpServer;
use App\Services\McpClient;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class McpManagement extends Page
{
    public static function canAccess(): bool
    {
        return auth()->user()?->managesInstallation() ?? false;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedServerStack;

    protected static ?int $navigationSort = 4;

    public static function getNavigationLabel(): string
    {
        return __('ui.nav.mcp');
    }

    public function getTitle(): string
    {
        return __('ui.nav.mcp_title');
    }

    protected string $view = 'filament.pages.mcp-management';

    public string $name = '';

    public string $url = '';

    public string $command = '';

    public ?int $botId = null;

    public function getServers()
    {
        return McpServer::with('bot')->latest()->get();
    }

    public function keyStatus(McpServer $server): string
    {
        $client = app(McpClient::class);
        $name = $client->keyName($server);
        if (! $name) {
            return __('ui.mcp_management.s1');
        }

        return $name.': '.($client->keyConfigured($server) ? __('ui.mcp_management.s2') : __('ui.mcp_management.s3'));
    }

    public function getBots()
    {
        return LegalSetting::visibleTo(auth()->user())->orderBy('id')->get(['id', 'name']);
    }

    public function add(): void
    {
        if ($this->botId) {
            LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        }
        $this->validate([
            'name' => 'required|string|max:80',
            'url' => 'nullable|required_without:command|url:http,https|max:2000',
            'command' => 'nullable|required_without:url|string|max:2000',
            'botId' => 'nullable|exists:legal_settings,id',
        ], [], ['name' => __('ui.mcp_management.s4'), 'url' => __('ui.mcp_management.s5'), 'command' => __('ui.mcp_management.s6'), 'botId' => __('ui.mcp_management.s7')]);
        McpServer::create(['name' => $this->name, 'url' => $this->url ?: null,
            'command' => $this->command ?: null, 'bot_id' => $this->botId, 'enabled' => true]);
        $this->reset(['name', 'url', 'command', 'botId']);
        Notification::make()->title(__('ui.mcp_management.s8'))->success()->send();
    }

    public function test(int $id): void
    {
        $result = app(McpClient::class)->testConnection(McpServer::findOrFail($id));
        Notification::make()->title($result['message'])->{$result['ok'] ? 'success' : 'danger'}()->send();
    }

    public function toggle(int $id): void
    {
        $server = McpServer::findOrFail($id);
        $server->update(['enabled' => ! $server->enabled]);
    }

    public function deleteServer(int $id): void
    {
        McpServer::findOrFail($id)->delete();
        Notification::make()->title(__('ui.mcp_management.s9'))->success()->send();
    }

    public static function getNavigationGroup(): ?string
    {
        return __('ui.muchat.group_system');
    }
}
