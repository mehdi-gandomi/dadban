<x-filament-panels::page>
    <label>ربات<select class="dadban-input" wire:model.live="botId">
        @foreach($this->bots() as $bot)<option value="{{ $bot->id }}">{{ $bot->name }}</option>@endforeach
    </select></label>
    <div class="dadban-rtl" style="display:grid;gap:16px">
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:12px">
            @foreach($this->channels() as $channel)
                <div class="dadban-card"><strong>{{ $channel['name'] }}</strong>
                    <span class="dadban-badge">{{ $channel['connected'] ? 'تنظیمات ثبت شده' : __('ui.muchat.channel_setup') }}</span>
                    <input aria-label="نشانی وب‌هوک {{ $channel['name'] }}" readonly dir="ltr" class="dadban-input" onclick="this.select()" value="{{ $channel['webhook'] }}">
                </div>
            @endforeach
            <div class="dadban-card"><strong>WordPress / WooCommerce</strong>
                <span class="dadban-badge">{{ __('ui.muchat.wp_sync') }}</span>
            </div>
        </div>
        <form wire:submit="syncWordPress" class="dadban-card">
            <strong>{{ __('ui.muchat.wp_sync') }} / {{ __('ui.muchat.woo_sync') }}</strong>
            <label>{{ __('ui.muchat.wp_url') }}
                <input class="dadban-input" dir="ltr" wire:model="wordpressUrl" placeholder="https://example.com">
            </label>
            <button class="dadban-btn" type="submit">{{ __('ui.muchat.wp_sync') }}</button>
        </form>
    </div>
</x-filament-panels::page>
