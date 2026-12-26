<x-filament-panels::page>
    <div dir="rtl" class="dadban-rtl space-y-6">
        <p>{{ __('ui.voice_management.s10') }} <code>rag/.env</code> {{ __('ui.voice_management.s11') }} <code>STT_PROVIDER</code> {{ __('ui.voice_management.s12') }}</p>

        <table class="dadban-table">
            <thead><tr><th>{{ __('ui.voice_management.s13') }}</th><th>{{ __('ui.voice_management.s14') }}</th><th>{{ __('ui.voice_management.s15') }}</th><th>{{ __('ui.voice_management.s16') }}</th><th>{{ __('ui.voice_management.s17') }}</th></tr></thead>
            <tbody>
            @foreach ($this->getProviders() as $provider)
                <tr>
                    <td>{{ $provider['label'] }}</td>
                    <td dir="ltr">{{ $provider['url'] ?: '—' }}</td>
                    <td>{{ $provider['configured'] ? __('ui.voice_management.s5') : __('ui.voice_management.s6') }}</td>
                    <td>{{ $provider['price_per_minute'] === 0 ? __('ui.voice_management.s7') : number_format($provider['price_per_minute']).__('ui.voice_management.s8') }}</td>
                    <td>{{ $provider['active'] ? __('ui.voice_management.s9') : '—' }}</td>
                </tr>
            @endforeach
            <tr>
                <td>{{ $this->getTts()['label'] }}</td>
                <td dir="ltr">—</td>
                <td>{{ $this->getTts()['configured'] ? __('ui.voice_management.s5') : __('ui.voice_management.s6') }}</td>
                <td>—</td>
                <td>—</td>
            </tr>
            </tbody>
        </table>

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
