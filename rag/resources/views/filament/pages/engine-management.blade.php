<x-filament-panels::page>
    <div dir="rtl" class="dadban-rtl space-y-6">
        <p>{{ __('engines.intro') }}</p>

        @php($health = $this->health())
        <div class="dadban-table" style="padding:16px">
            <strong>{{ __('engines.health') }}</strong>
            <div style="margin-top:8px">
                {{ __('engines.worker') }}:
                <span style="color:{{ $health['ok'] ? '#059669' : '#dc2626' }}">{{ $health['ok'] ? __('engines.online') : __('engines.offline') }}</span>
                · {{ __('engines.contract') }}: <span dir="ltr">{{ $health['contract'] ?? '—' }}</span>
                · {{ __('engines.latency') }}: {{ number_format($health['latency_ms'] ?? 0) }} {{ __('engines.ms') }}
            </div>
            <div style="margin-top:6px">
                {{ __('engines.mineru') }}:
                {{ ($health['mineru']['installed'] ?? false) ? __('engines.installed') : __('engines.not_installed') }}
                @if ($health['mineru']['version'] ?? null) · <span dir="ltr">{{ $health['mineru']['version'] }}</span> @endif
            </div>
            <div style="margin-top:6px">
                {{ __('engines.mineru_model') }}:
                @foreach (['basic','standard','advanced'] as $tier)
                    {{ $tier }}={{ ($health['mineru']['model_ready'][$tier] ?? false) ? __('engines.model_ready') : __('engines.model_missing') }}
                @endforeach
                @if (($health['mineru']['download_state'] ?? '') === 'downloading')
                    · {{ __('engines.mineru_downloading') }} {{ $health['mineru']['download_tier'] ?? '' }}
                    @isset($health['mineru']['download_progress']) ({{ $health['mineru']['download_progress'] }}٪) @endisset
                @elseif (($health['mineru']['download_state'] ?? '') === 'error')
                    · <span style="color:#dc2626">{{ $health['mineru']['download_error'] ?? '' }}</span>
                @endif
            </div>
            <div style="margin-top:6px" data-testid="mineru-cache-size">
                {{ __('engines.mineru_cache') }}:
                <strong>{{ number_format($health['mineru']['cache_mb'] ?? (($health['mineru']['cache_bytes'] ?? 0) / 1048576), 1) }} MB</strong>
            </div>
            <div style="margin-top:8px">
                <button type="button" wire:click="downloadMineru('basic')" wire:loading.attr="disabled">{{ __('engines.mineru_download_basic') }}</button>
                <button type="button" wire:click="downloadMineru('standard')" wire:loading.attr="disabled">{{ __('engines.mineru_download_heavy') }}</button>
            </div>
            <small>{{ __('engines.mineru_cache_hint') }}</small>
            @if ($health['capabilities'] ?? null)
                <div dir="ltr" style="margin-top:6px;text-align:left">{{ __('engines.capabilities') }}: {{ implode(', ', $health['capabilities']) }}</div>
            @endif
            <button type="button" wire:click="testConnection" wire:loading.attr="disabled" style="margin-top:10px">
                <x-filament::icon icon="heroicon-o-bolt" class="h-4 w-4" /> {{ __('engines.test') }}
            </button>
            @if ($this->testResult)
                <div style="margin-top:8px;color:{{ $this->testResult['ok'] ? '#059669' : '#dc2626' }}">
                    {{ $this->testResult['message'] ?? '' }}
                    @isset($this->testResult['embed_ms']) · {{ number_format($this->testResult['embed_ms']) }} {{ __('engines.ms') }} @endisset
                </div>
            @endif
            <p style="margin-top:8px">{{ __('engines.attribution') }}</p>
        </div>

        <form wire:submit="save" class="space-y-6">
            <div class="dadban-table" style="padding:16px">
                <strong>{{ __('engines.org_default') }}</strong>
                <div style="display:grid;gap:12px;margin-top:12px">
                    <label>{{ __('engines.processing') }}
                        <select wire:model="orgProcessing">
                            <option value="auto">{{ __('engines.engine_auto') }}</option>
                            <option value="laravel">{{ __('engines.engine_laravel') }}</option>
                            <option value="mineru">{{ __('engines.engine_mineru') }}</option>
                        </select></label>
                    <small>{{ __('engines.auto_hint') }}</small>
                    <label>{{ __('engines.embedding') }}
                        <select wire:model="orgEmbedding">
                            <option value="provider">{{ __('engines.engine_provider') }}</option>
                            <option value="python-provider">{{ __('engines.engine_python_provider') }}</option>
                            <option value="python-provider">{{ __('engines.engine_python_provider') }}</option>
                                    <option value="python-local">{{ __('engines.engine_python_local') }}</option>
                        </select></label>
                    <small>{{ __('engines.embedding_hint') }}</small>
                    @if ($this->embeddingInfo())
                        <small>{{ __('engines.embedding_service') }}:
                            {{ $this->embeddingInfo()['provider'] }} ·
                            {{ $this->embeddingInfo()['model'] }} ·
                            {{ $this->embeddingInfo()['base_url'] }} ·
                            {{ __('engines.embedding_dimensions') }}={{ $this->embeddingInfo()['dimensions'] ?? __('engines.embedding_dimensions_default') }} ·
                            {{ $this->embeddingInfo()['key_configured'] ? __('engines.key_configured') : __('engines.key_missing') }}
                        </small>
                    @endif
                    <label>{{ __('engines.search') }}
                        <select wire:model="orgSearch">
                            <option value="laravel">{{ __('engines.engine_laravel') }}</option>
                            <option value="python">{{ __('engines.engine_python') }}</option>
                        </select></label>
                    <small>{{ __('engines.search_hint') }}</small>
                    @if ($this->reindexWarning())
                        <small role="alert">{{ __('engines.reindex_warning') }}</small>
                    @endif
                    <label><input type="checkbox" wire:model="orgMineruEnabled"> {{ __('engines.mineru_enabled') }}</label>
                    <label>{{ __('engines.mineru_tier') }}
                        <select wire:model="orgMineruTier">
                            @foreach (['flash','basic','standard','advanced'] as $tier)
                                <option value="{{ $tier }}">{{ __('engines.tier_'.$tier) }}</option>
                            @endforeach
                        </select></label>
                    <label><input type="checkbox" wire:model="orgFallback"> {{ __('engines.fallback') }}</label>
                </div>
            </div>

            <div class="dadban-table" style="padding:16px">
                <strong>{{ __('engines.per_bot') }}</strong>
                @foreach ($this->bots as $id => $row)
                    <div style="border-top:1px solid #e5e7eb;padding:12px 0">
                        <strong>{{ __('engines.bot') }}: {{ $row['name'] }}</strong>
                        <div style="margin:6px 0">{{ __('engines.effective') }}:
                            {{ __('engines.processing') }}={{ $row['effective']['processing'] }} ·
                            {{ __('engines.embedding') }}={{ $row['effective']['embedding'] }} ·
                            {{ __('engines.search') }}={{ $row['effective']['search'] }} ·
                            MinerU={{ $row['effective']['mineru_enabled'] ? $row['effective']['mineru_tier'] : 'off' }}
                        </div>
                        <div style="display:grid;gap:8px">
                            <label>{{ __('engines.processing') }}
                                <select wire:model="bots.{{ $id }}.processing">
                                    <option value="">{{ __('engines.inherit') }}</option>
                                    <option value="auto">{{ __('engines.engine_auto') }}</option>
                                    <option value="laravel">{{ __('engines.engine_laravel') }}</option>
                                    <option value="mineru">{{ __('engines.engine_mineru') }}</option>
                                </select></label>
                            <label>{{ __('engines.embedding') }}
                                <select wire:model="bots.{{ $id }}.embedding">
                                    <option value="">{{ __('engines.inherit') }}</option>
                                    <option value="provider">{{ __('engines.engine_provider') }}</option>
                                    <option value="python-local">{{ __('engines.engine_python_local') }}</option>
                                </select></label>
                            <label>{{ __('engines.search') }}
                                <select wire:model="bots.{{ $id }}.search">
                                    <option value="">{{ __('engines.inherit') }}</option>
                                    <option value="laravel">{{ __('engines.engine_laravel') }}</option>
                                    <option value="python">{{ __('engines.engine_python') }}</option>
                                </select></label>
                            <label>{{ __('engines.mineru_enabled') }}
                                <select wire:model="bots.{{ $id }}.mineru_enabled">
                                    <option value="">{{ __('engines.inherit') }}</option>
                                    <option value="1">{{ __('engines.online') }}</option>
                                    <option value="0">{{ __('engines.offline') }}</option>
                                </select></label>
                            <label>{{ __('engines.mineru_tier') }}
                                <select wire:model="bots.{{ $id }}.mineru_tier">
                                    <option value="">{{ __('engines.inherit') }}</option>
                                    @foreach (['flash','basic','standard','advanced'] as $tier)
                                        <option value="{{ $tier }}">{{ __('engines.tier_'.$tier) }}</option>
                                    @endforeach
                                </select></label>
                            <label>{{ __('engines.fallback') }}
                                <select wire:model="bots.{{ $id }}.fallback">
                                    <option value="">{{ __('engines.inherit') }}</option>
                                    <option value="1">{{ __('engines.online') }}</option>
                                    <option value="0">{{ __('engines.offline') }}</option>
                                </select></label>
                        </div>
                    </div>
                @endforeach
            </div>

            <button type="submit">
                <x-filament::icon icon="heroicon-o-check-circle" class="h-4 w-4" /> {{ __('engines.save') }}
            </button>
        </form>
    </div>
</x-filament-panels::page>
