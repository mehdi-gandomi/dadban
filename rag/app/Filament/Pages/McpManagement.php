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
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedServerStack;

    protected static ?string $navigationLabel = 'سرورهای MCP';

    protected static ?string $title = 'سرورهای MCP و ابزارهای ربات';

    protected static ?int $navigationSort = 4;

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
            return 'بدون کلید';
        }

        return $name.': '.($client->keyConfigured($server) ? 'تنظیم شده' : 'تنظیم نشده');
    }

    public function getBots()
    {
        return LegalSetting::orderBy('id')->get(['id', 'name']);
    }

    public function add(): void
    {
        $this->validate([
            'name' => 'required|string|max:80',
            'url' => 'nullable|required_without:command|url:http,https|max:2000',
            'command' => 'nullable|required_without:url|string|max:2000',
            'botId' => 'nullable|exists:legal_settings,id',
        ], [], ['name' => 'نام', 'url' => 'آدرس', 'command' => 'دستور', 'botId' => 'ربات']);
        McpServer::create(['name' => $this->name, 'url' => $this->url ?: null,
            'command' => $this->command ?: null, 'bot_id' => $this->botId, 'enabled' => true]);
        $this->reset(['name', 'url', 'command', 'botId']);
        Notification::make()->title('سرور MCP اضافه شد؛ حالا تست اتصال بگیر.')->success()->send();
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
        Notification::make()->title('سرور MCP حذف شد.')->success()->send();
    }
}
