<?php

namespace App\Filament\Pages;

use App\Models\LegalSetting;
use App\Services\ChannelGateway;
use App\Services\WhatsAppQrGateway;
use App\Services\WordPressSync;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class ChannelsManagement extends Page
{
    public static function canAccess(): bool
    {
        return auth()->user()?->hasWorkspaceRole('owner') ?? false;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShare;

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.channels-management';

    public ?int $botId = null;

    public string $wordpressUrl = '';

    public ?string $qrSvg = null;

    public ?string $qrAccountStatus = null;

    public ?string $qrWid = null;

    public array $qrGroups = [];

    public array $qrContacts = [];

    public string $qrProxy = '';

    public string $qrTunnelUrl = '';

    public function mount(): void
    {
        $this->botId = LegalSetting::visibleTo(auth()->user())->orderBy('id')->value('id');
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.muchat.channels');
    }

    public function getTitle(): string
    {
        return __('ui.muchat.channels_title');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('ui.muchat.group_publish');
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('embed')->label(__('ui.nav.embed'))->icon(Heroicon::OutlinedCodeBracket)->color('info')->url(url('/admin/embed-management'))];
    }

    /** @return array<int, array{name: string, connected: bool}> */
    public function channels(): array
    {
        $bot = LegalSetting::visibleTo(auth()->user())->find($this->botId);
        if (! $bot) {
            return [];
        }

        return collect(ChannelGateway::CHANNELS)->map(function (string $channel) use ($bot) {
            $settings = app(ChannelGateway::class)->settings($bot, $channel);

            return ['name' => $channel,
                'connected' => app(ChannelGateway::class)->isConfigured($bot, $channel),
                'registerable' => in_array($channel, ChannelGateway::REGISTERABLE, true),
                'webhook' => url('/api/channels/'.$channel.'/'.$bot->id)];
        })->all();
    }

    public function bots()
    {
        return LegalSetting::visibleTo(auth()->user())->orderBy('id')->get(['id', 'name']);
    }

    public function registerWebhook(string $channel): void
    {
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        try {
            app(ChannelGateway::class)->registerWebhook($bot, $channel, url('/api/channels/'.$channel.'/'.$bot->id));
            Notification::make()->title(__('ui.muchat.channel_registered'))->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title(__('ui.muchat.channel_register_failed'))->body($e->getMessage())->danger()->send();
        }
    }

    public function testConnection(string $channel): void
    {
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        try {
            app(ChannelGateway::class)->testConnection($bot, $channel);
            Notification::make()->title(__('ui.muchat.channel_test_ok'))->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title(__('ui.muchat.channel_test_failed'))->body($e->getMessage())->danger()->send();
        }
    }

    public function connectWhatsappQr(): void
    {
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        try {
            $gateway = app(WhatsAppQrGateway::class);
            $this->qrSvg = $gateway->qrSvg($gateway->createQr($bot));
            $this->refreshWhatsappQr();
            Notification::make()->title(__('ui.muchat.channel_qr_scan'))->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title(__('ui.muchat.channel_test_failed'))->body($e->getMessage())->danger()->send();
        }
    }

    public function refreshWhatsappQr(): void
    {
        $bot = LegalSetting::visibleTo(auth()->user())->find($this->botId);
        if (! $bot) {
            return;
        }
        $account = app(WhatsAppQrGateway::class)->account($bot);
        $this->qrAccountStatus = $account['status'];
        $this->qrWid = $account['wid'] ? explode(':', (string) $account['wid'])[0] : null;
        if ($this->qrAccountStatus === 'connected') {
            $this->qrSvg = null;
        }
    }

    public function disconnectWhatsappQr(): void
    {
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        try {
            app(WhatsAppQrGateway::class)->disconnect($bot);
            $this->qrSvg = null;
            $this->refreshWhatsappQr();
            Notification::make()->title(__('ui.muchat.channel_qr_disconnected'))->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title(__('ui.muchat.channel_test_failed'))->body($e->getMessage())->danger()->send();
        }
    }

    public function loadWhatsappGroups(): void
    {
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        try {
            $this->qrGroups = app(WhatsAppQrGateway::class)->groups($bot);
        } catch (\Throwable $e) {
            Notification::make()->title(__('ui.muchat.channel_test_failed'))->body($e->getMessage())->danger()->send();
        }
    }

    public function loadWhatsappContacts(): void
    {
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        try {
            $this->qrContacts = app(WhatsAppQrGateway::class)->contacts($bot);
        } catch (\Throwable $e) {
            Notification::make()->title(__('ui.muchat.channel_test_failed'))->body($e->getMessage())->danger()->send();
        }
    }

    public function saveWhatsappNetwork(): void
    {
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        $server = app(WhatsAppQrGateway::class)->selectedServer($bot);
        if ($server) {
            $server->forceFill(['proxy' => $this->qrProxy ?: null, 'tunnel_url' => $this->qrTunnelUrl ?: null])->save();
        }
        Notification::make()->title(__('ui.muchat.channel_qr_network_saved'))->success()->send();
    }

    public function syncWordPress(): void
    {
        $this->validate(['wordpressUrl' => 'required|url|max:500']);
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        app(WordPressSync::class)->sync($bot, $this->wordpressUrl);
        Notification::make()->title(__('ui.muchat.wp_done'))->success()->send();
    }
}
