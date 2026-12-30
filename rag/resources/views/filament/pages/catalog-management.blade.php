<x-filament-panels::page>
    <div class="dadban-rtl" style="display:grid;gap:16px">
        <p>{{ __('catalog.desc') }}</p>
        <div class="dadban-card" style="display:grid;gap:12px">
            <label>{{ __('catalog.bot') }}
                <select wire:model.live="botId" class="dadban-input">
                    @foreach($this->bots() as $bot)
                        <option value="{{ $bot->id }}">{{ $bot->name }}</option>
                    @endforeach
                </select>
            </label>
            <label><input type="checkbox" wire:model="enabled"> {{ __('catalog.enabled') }}</label>
            <label>{{ __('catalog.woo_url') }}<input type="url" dir="ltr" wire:model="wooUrl" class="dadban-input" placeholder="https://shop.example"></label>
            <label>{{ __('catalog.woo_key') }}<input type="password" dir="ltr" wire:model="wooKey" class="dadban-input" autocomplete="off"></label>
            <label>{{ __('catalog.woo_secret') }}<input type="password" dir="ltr" wire:model="wooSecret" class="dadban-input" autocomplete="off"></label>
            <small>{{ __('catalog.woo_help') }}</small>
            <label>{{ __('catalog.cap_label') }}<input type="number" min="0" step="any" wire:model="cap" class="dadban-input"></label>
            <small>{{ __('catalog.cap_help') }} {{ __('catalog.usage_now', ['cost' => number_format($this->usageNow(), 2)]) }}</small>
            <div class="dadban-actions">
                <button type="button" class="dadban-btn" wire:click="save">{{ __('catalog.save') }}</button>
                <button type="button" class="dadban-btn" wire:click="syncWoo">{{ __('catalog.woo_sync') }}</button>
            </div>
        </div>

        <div class="dadban-card" style="display:grid;gap:12px">
            <strong>{{ __('catalog.import_title') }}</strong>
            <small>{{ __('catalog.import_help') }}</small>
            <input type="file" wire:model="csvFile" accept=".csv,.txt">
            <div class="dadban-actions">
                <button type="button" class="dadban-btn" wire:click="importCsv">{{ __('catalog.import_button') }}</button>
            </div>
        </div>

        <div class="dadban-card" style="display:grid;gap:12px">
            <strong>{{ __('catalog.template_title') }}</strong>
            <div class="dadban-actions">
                <button type="button" class="dadban-btn" wire:click="applyTemplate('clothing')">{{ __('catalog.template_clothing') }}</button>
                <button type="button" class="dadban-btn" wire:click="applyTemplate('service')">{{ __('catalog.template_service') }}</button>
            </div>
        </div>

        <div class="dadban-card">
            <strong>{{ __('catalog.products_title', ['count' => $this->products()->count()]) }}</strong>
            @foreach($this->products() as $product)
                <div>{{ $product->name }} ({{ $product->sku }}) — {{ $product->price_toman !== null ? number_format($product->price_toman).' '.__('catalog.toman') : '—' }} · {{ __('catalog.stock_label') }}: {{ $product->stock ?? '—' }}</div>
            @endforeach
        </div>

        <div class="dadban-card">
            <strong>{{ __('catalog.unanswered_title') }}</strong>
            @forelse($this->unanswered() as $row)
                <div>{{ $row->question }} — {{ __('catalog.hits', ['count' => $row->hits]) }}</div>
            @empty
                <div>{{ __('catalog.unanswered_empty') }}</div>
            @endforelse
        </div>
    </div>
</x-filament-panels::page>
