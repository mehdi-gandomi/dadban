<x-filament-panels::page>
    <div dir="rtl" class="dadban-rtl space-y-6">
        <p>{{ __('ui.voice_management.s10') }} <code>rag/.env</code> {{ __('ui.voice_management.s11') }} <code>STT_PROVIDER</code> {{ __('ui.voice_management.s12') }}</p>

        @php($model = $this->getTinyAsrModel())
        <div class="dadban-table" style="padding:16px">
            <strong>{{ __('ui.voice_management.model_title') }}</strong>
            <div style="margin-top:8px">
                {{ $model['downloaded'] ? __('ui.voice_management.model_downloaded') : __('ui.voice_management.model_missing') }}
                · {{ $model['ready'] ? __('ui.voice_management.model_ready') : __('ui.voice_management.model_not_ready') }}
                · {{ __('ui.voice_management.model_size') }}: {{ number_format($model['size'] / 1048576, 1) }} MB
                @if ($model['updated_at']) · {{ __('ui.voice_management.model_updated') }}: {{ $model['updated_at'] }} @endif
            </div>
            @if ($model['missing'])
                <div dir="ltr" style="margin-top:6px;color:#dc2626">{{ implode(', ', $model['missing']) }}</div>
            @endif
            <button type="button" wire:click="downloadTinyAsrModel" wire:loading.attr="disabled" style="margin-top:10px">
                <x-filament::icon icon="heroicon-o-arrow-down-tray" class="h-4 w-4" />
                {{ $model['downloaded'] ? __('ui.voice_management.model_retry') : __('ui.voice_management.model_download') }}
            </button>
            <span wire:loading wire:target="downloadTinyAsrModel">{{ __('ui.voice_management.model_downloading') }}</span>
        </div>

        <table class="dadban-table">
            <thead><tr><th>{{ __('ui.voice_management.s13') }}</th><th>{{ __('ui.voice_management.s14') }}</th><th>{{ __('ui.voice_management.s15') }}</th><th>{{ __('ui.voice_management.s16') }}</th><th>{{ __('ui.voice_management.s17') }}</th><th>{{ __('ui.voice_management.actions') }}</th></tr></thead>
            <tbody>
            @foreach ($this->getProviders() as $provider)
                <tr>
                    <td><span style="display:inline-flex;align-items:center;gap:8px"><x-filament::icon :icon="'heroicon-o-'.(['tinyasr' => 'microphone', 'vajlabs-sync' => 'bolt', 'vajlabs-async' => 'clock'][$provider['key']] ?? 'microphone')" class="h-5 w-5" />{{ $provider['label'] }}</span></td>
                    <td dir="ltr">{{ $provider['url'] ?: '—' }}</td>
                    <td>{{ $provider['configured'] ? __('ui.voice_management.s5') : __('ui.voice_management.s6') }}</td>
                    <td>{{ $provider['price_per_minute'] === 0 ? __('ui.voice_management.s7') : number_format($provider['price_per_minute']).__('ui.voice_management.s8') }}</td>
                    <td>{{ $provider['active'] ? __('ui.voice_management.s9') : '—' }}</td>
                    <td class="dadban-actions">
                        <button type="button" wire:click="testProvider('{{ $provider['key'] }}')" wire:loading.attr="disabled"><x-filament::icon icon="heroicon-o-bolt" class="h-4 w-4" /> {{ __('ui.voice_management.test') }}</button>
                        @unless ($provider['active'])
                            <button type="button" wire:click="activateProvider('{{ $provider['key'] }}')"><x-filament::icon icon="heroicon-o-check-circle" class="h-4 w-4" /> {{ __('ui.voice_management.activate') }}</button>
                        @endunless
                        @isset($this->testResults[$provider['key']])
                            <div style="margin-top:6px;color:{{ $this->testResults[$provider['key']]['ok'] ? '#059669' : '#dc2626' }}">{{ $this->testResults[$provider['key']]['message'] }} · {{ __('ui.voice_management.latency') }}: {{ number_format($this->testResults[$provider['key']]['latency_ms']) }} {{ __('ui.voice_management.ms') }}</div>
                        @endisset
                    </td>
                </tr>
            @endforeach
            <tr>
                <td>{{ $this->getTts()['label'] }}</td>
                <td dir="ltr">—</td>
                <td>{{ $this->getTts()['configured'] ? __('ui.voice_management.s5') : __('ui.voice_management.s6') }}</td>
                <td>—</td>
                <td>—</td>
                <td>—</td>
            </tr>
            </tbody>
        </table>

        <div class="dadban-table" style="padding:16px">
            <strong>{{ __('ui.voice_management.glossary_title') }}</strong>
            <p style="margin-top:8px">{{ __('ui.voice_management.glossary_help') }}</p>
            <p dir="ltr" style="text-align:left;margin-top:6px"><code>WooCommerce | ووکامرس، وو کامرس</code><br><code>اس‌ک‌یو | SKU</code></p>
            <label style="display:block;margin-top:12px">
                {{ __('ui.voice_management.glossary_bot') }}
                <select wire:model.live="glossaryBotId" style="display:block;margin-top:6px;min-width:220px">
                    @foreach ($this->getGlossaryBots() as $glossaryBot)
                        <option value="{{ $glossaryBot->id }}">{{ $glossaryBot->name }}</option>
                    @endforeach
                </select>
            </label>
            <label style="display:block;margin-top:12px">
                {{ __('ui.voice_management.glossary_terms') }}
                <textarea wire:model="glossaryText" rows="8" dir="auto" style="display:block;width:100%;margin-top:6px" placeholder="{{ __('ui.voice_management.glossary_placeholder') }}"></textarea>
            </label>
            @error('glossaryText') <div style="color:#dc2626;margin-top:6px">{{ $message }}</div> @enderror
            <button type="button" wire:click="saveGlossary" wire:loading.attr="disabled" style="margin-top:10px">
                <x-filament::icon icon="heroicon-o-check-circle" class="h-4 w-4" />
                {{ __('ui.voice_management.glossary_save') }}
            </button>
        </div>

        <h2 class="font-bold">{{ __('ui.voice_management.s18') }}</h2>
        <table class="dadban-table">
            <thead><tr><th>{{ __('ui.voice_management.s19') }}</th><th>{{ __('ui.voice_management.s20') }}</th><th>{{ __('ui.voice_management.s21') }}</th><th>{{ __('ui.voice_management.s22') }}</th></tr></thead>
            <tbody>
            @forelse ($this->getUsage() as $row)
                <tr>
                    <td>{{ $row['provider'] }}</td><td>{{ $row['model'] }}</td>
                    <td>{{ $row['calls'] }}</td><td>{{ number_format((float) $row['cost']) }}</td>
                </tr>
            @empty
                <tr><td colspan="4">{{ __('ui.voice_management.s23') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
