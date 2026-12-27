<x-filament-panels::page>
    <div dir="rtl" class="dadban-rtl space-y-6">
        <p>{{ __('ui.llm_management.s6') }} <code>rag/.env</code> {{ __('ui.llm_management.s7') }}</p>

        <table class="dadban-table">
            <thead><tr><th>{{ __('ui.llm_management.s8') }}</th><th>{{ __('ui.llm_management.s9') }}</th><th>{{ __('ui.llm_management.s10') }}</th><th>{{ __('ui.llm_management.actions') }}</th></tr></thead>
            <tbody>
            @foreach ($this->getProviders() as $provider)
                <tr>
                    <td><span style="display:inline-flex;align-items:center;gap:8px"><x-filament::icon :icon="'heroicon-o-'.(['avalai' => 'sparkles', 'openai' => 'cpu-chip', 'custom' => 'adjustments-horizontal', 'openwebui' => 'globe-alt', 'dify' => 'squares-2x2', 'ollama' => 'home-modern'][$provider['key']] ?? 'cpu-chip')" class="h-5 w-5" />{{ $provider['label'] }}</span></td>
                    <td dir="ltr">{{ $provider['url'] ?: '—' }}</td>
                    <td>{{ $provider['configured'] ? __('ui.llm_management.s4') : __('ui.llm_management.s5') }}</td>
                    <td class="dadban-actions">
                        <button type="button" wire:click="testProvider('{{ $provider['key'] }}')" wire:loading.attr="disabled"><x-filament::icon icon="heroicon-o-bolt" class="h-4 w-4" /> {{ __('ui.llm_management.test') }}</button>
                        @isset($this->testResults[$provider['key']])
                            <div style="margin-top:6px;color:{{ $this->testResults[$provider['key']]['ok'] ? '#059669' : '#dc2626' }}">{{ $this->testResults[$provider['key']]['message'] }} · {{ __('ui.llm_management.latency') }}: {{ number_format($this->testResults[$provider['key']]['latency_ms']) }} {{ __('ui.llm_management.ms') }}</div>
                        @endisset
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>

        @php($avalai = $this->getAvalaiCredit())
        <div class="dadban-card">
            <strong>{{ __('ui.llm_management.avalai_credit') }}:</strong>
            @if ($avalai['ok'])
                {{ $avalai['credit'] }} {{ __('ui.llm_management.avalai_unit') }}
            @else
                {{ $avalai['message'] }}
            @endif
        </div>

        <h2 class="font-bold">{{ __('ui.llm_management.s11') }}</h2>
        <table class="dadban-table">
            <thead><tr><th>{{ __('ui.llm_management.s8') }}</th><th>{{ __('ui.llm_management.s12') }}</th><th>{{ __('ui.llm_management.s13') }}</th><th>{{ __('ui.llm_management.s14') }}</th><th>{{ __('ui.llm_management.s15') }}</th><th>{{ __('ui.llm_management.s16') }}</th></tr></thead>
            <tbody>
            @forelse ($this->getUsage() as $row)
                <tr>
                    <td>{{ $row['provider'] }}</td><td>{{ $row['model'] }}</td>
                    <td>{{ $row['calls'] }}</td><td>{{ $row['input_tokens'] }}</td>
                    <td>{{ $row['output_tokens'] }}</td><td>{{ (float) $row['cost'] > 0 ? number_format((float) $row['cost'], 4) : __('ui.usage_report.s3') }}</td>
                </tr>
            @empty
                <tr><td colspan="6">{{ __('ui.llm_management.s17') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
