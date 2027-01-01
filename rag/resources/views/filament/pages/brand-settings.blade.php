<x-filament-panels::page>
    <div class="km-wrap" dir="rtl">
        <section class="km-panel space-y-4">
            <div class="km-panel-head"><h3>{{ __('brand.settings_title') }}</h3></div>
            <p class="km-hint">{{ __('brand.settings_hint') }}</p>
            <div style="display:flex;align-items:center;gap:14px">
                <img src="{{ $logo }}" alt="{{ $nameFa }}" style="width:64px;height:64px;border-radius:18px">
                <div>
                    <strong style="font-size:22px">{{ $nameFa }}</strong>
                    <div class="km-hint">{{ $nameEn }} · {{ __('brand.preview') }}</div>
                    <div style="display:flex;gap:8px;margin-top:8px">
                        <span style="width:28px;height:28px;border-radius:9px;background:{{ $primary }}"></span>
                        <span style="width:28px;height:28px;border-radius:9px;background:{{ $secondary }}"></span>
                        <span style="width:28px;height:28px;border-radius:9px;background:{{ $accent }}"></span>
                        <span style="width:28px;height:28px;border-radius:9px;background:{{ $ink }}"></span>
                    </div>
                </div>
            </div>
            <form wire:submit="save" class="km-form space-y-4">
                <label>{{ __('brand.name_fa') }}<input type="text" wire:model="nameFa" class="dadban-input"></label>
                <label>{{ __('brand.name_en') }}<input type="text" wire:model="nameEn" class="dadban-input" dir="ltr"></label>
                <label>{{ __('brand.logo') }}<input type="text" wire:model="logo" class="dadban-input" dir="ltr"></label>
                <p class="km-hint">{{ __('brand.logo_hint') }}</p>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px">
                    <label>{{ __('brand.primary') }}<input type="color" wire:model="primary" class="dadban-input"></label>
                    <label>{{ __('brand.secondary') }}<input type="color" wire:model="secondary" class="dadban-input"></label>
                    <label>{{ __('brand.accent') }}<input type="color" wire:model="accent" class="dadban-input"></label>
                    <label>{{ __('brand.ink') }}<input type="color" wire:model="ink" class="dadban-input"></label>
                </div>
                @error('nameFa') <p class="dadban-error">{{ $message }}</p> @enderror
                @error('logo') <p class="dadban-error">{{ $message }}</p> @enderror
                <button type="submit" class="dadban-btn km-submit" wire:loading.attr="disabled">{{ __('brand.save') }}</button>
            </form>
        </section>
    </div>
</x-filament-panels::page>
