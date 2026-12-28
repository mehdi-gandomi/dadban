<?php

namespace App\Filament\Pages;

use App\Models\LegalSetting;
use App\Services\ChannelGateway;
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

            return ['name' => $channel, 'connected' => ! empty($settings['token']) && ! empty($settings['webhook_secret']),
                'webhook' => url('/api/channels/'.$channel.'/'.$bot->id)];
        })->all();
    }

    public function bots()
    {
        return LegalSetting::visibleTo(auth()->user())->orderBy('id')->get(['id', 'name']);
    }

    public function syncWordPress(): void
    {
        $this->validate(['wordpressUrl' => 'required|url|max:500']);
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        app(WordPressSync::class)->sync($bot, $this->wordpressUrl);
        Notification::make()->title(__('ui.muchat.wp_done'))->success()->send();
    }
}
