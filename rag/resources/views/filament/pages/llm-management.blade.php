<x-filament-panels::page>
    <div dir="rtl" class="dadban-rtl space-y-6">
        <p>{{ __('ui.llm_management.s6') }} <code>rag/.env</code> {{ __('ui.llm_management.s7') }}</p>

        <table class="dadban-table">
            <thead><tr><th>{{ __('ui.llm_management.s8') }}</th><th>{{ __('ui.llm_management.s9') }}</th><th>{{ __('ui.llm_management.s10') }}</th></tr></thead>
            <tbody>
            @foreach ($this->getProviders() as $provider)
                <tr>
                    <td>{{ $provider['label'] }}</td>
                    <td dir="ltr">{{ $provider['url'] ?: '—' }}</td>
                    <td>{{ $provider['configured'] ? __('ui.llm_management.s4') : __('ui.llm_management.s5') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>

        <h2 class="font-bold">{{ __('ui.llm_management.s11') }}</h2>
        <table class="dadban-table">
            <thead><tr><th>{{ __('ui.llm_management.s8') }}</th><th>{{ __('ui.llm_management.s12') }}</th><th>{{ __('ui.llm_management.s13') }}</th><th>{{ __('ui.llm_management.s14') }}</th><th>{{ __('ui.llm_management.s15') }}</th><th>{{ __('ui.llm_management.s16') }}</th></tr></thead>
            <tbody>
            @forelse ($this->getUsage() as $row)
                <tr>
                    <td>{{ $row['provider'] }}</td><td>{{ $row['model'] }}</td>
                    <td>{{ $row['calls'] }}</td><td>{{ $row['input_tokens'] }}</td>
                    <td>{{ $row['output_tokens'] }}</td><td>{{ $row['cost'] }}</td>
                </tr>
            @empty
                <tr><td colspan="6">{{ __('ui.llm_management.s17') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
