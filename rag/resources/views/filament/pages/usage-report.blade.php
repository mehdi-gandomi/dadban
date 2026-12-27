<x-filament-panels::page>
    <div dir="rtl" class="dadban-rtl space-y-6" wire:poll.5s>
        <p>{{ __('ui.usage_report.s4') }} <span dir="ltr">rag/config/legal.php</span> {{ __('ui.usage_report.s5') }} <span dir="ltr">prices</span> {{ __('ui.usage_report.s6') }}</p>
        <div class="dadban-actions">
            <button type="button" wire:click="setDays(1)" @class(['dadban-btn' => $days === 1])>{{ __('ui.usage_report.s7') }}</button>
            <button type="button" wire:click="setDays(7)" @class(['dadban-btn' => $days === 7])>{{ __('ui.usage_report.s8') }}</button>
            <button type="button" wire:click="setDays(30)" @class(['dadban-btn' => $days === 30])>{{ __('ui.usage_report.s9') }}</button>
        </div>
        @php($totals = $this->getTotals())
        <div class="dadban-card">
            <strong>{{ __('ui.usage_report.s10') }}</strong>
            {{ __('ui.usage_report.s11') }} {{ number_format($totals['calls']) }} {{ __('ui.usage_report.s12') }} {{ number_format($totals['input_tokens']) }} {{ __('ui.usage_report.s13') }} {{ number_format($totals['output_tokens']) }} {{ __('ui.usage_report.s14') }} {{ number_format($totals['embedding_tokens']) }} {{ __('ui.usage_report.s15') }} {{ (float) $totals['cost'] > 0 ? number_format((float) $totals['cost'], 4) : __('ui.usage_report.s3') }}
        </div>

        <h3>{{ __('ui.usage_report.s16') }}</h3>
        @php($daily = $this->getDaily())
        @php($max = max(1, (int) $daily->max('tokens')))
        <div class="dadban-card" dir="ltr" style="display:flex;align-items:flex-end;gap:4px;height:120px">
            @forelse ($daily as $day)
                <div title="{{ $day->day }}: {{ number_format($day->tokens) }} tokens, {{ $day->calls }} calls"
                     style="background:linear-gradient(180deg,#14b8a6,#059669);border-radius:6px 6px 0 0;flex:1;min-width:6px;height:{{ max(3, (int) round($day->tokens / $max * 100)) }}%"></div>
            @empty
                <p dir="rtl">{{ __('ui.usage_report.s17') }}</p>
            @endforelse
        </div>

        @php($breakdown = $this->getBreakdown())
        @php($totalTokens = max(1, $breakdown->sum(fn ($r) => $r->input_tokens + $r->output_tokens + $r->embedding_tokens)))
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px">
            <div class="dadban-card">
                <h3>{{ __('ui.usage_report.s18') }}</h3>
                @forelse ($breakdown->groupBy(fn ($r) => $r->provider.' / '.$r->model) as $label => $rows)
                    @php($tokens = $rows->sum(fn ($r) => $r->input_tokens + $r->output_tokens + $r->embedding_tokens))
                    <p><span dir="ltr">{{ $label }}</span> — {{ number_format($tokens) }} {{ __('ui.usage_report.s19') }}{{ round($tokens / $totalTokens * 100) }}{{ __('ui.usage_report.s20') }}</p>
                    <div style="background:#e5e7eb;border-radius:999px;height:10px"><div style="background:linear-gradient(90deg,#059669,#0d9488);border-radius:999px;height:10px;width:{{ max(2, round($tokens / $totalTokens * 100)) }}%"></div></div>
                @empty <p>{{ __('ui.usage_report.s21') }}</p> @endforelse
            </div>
            <div class="dadban-card">
                <h3>{{ __('ui.usage_report.s22') }}</h3>
                @forelse ($breakdown->groupBy('channel') as $channel => $rows)
                    @php($tokens = $rows->sum(fn ($r) => $r->input_tokens + $r->output_tokens + $r->embedding_tokens))
                    @php($calls = $rows->sum('calls'))
                    <p>{{ ['web' => __('ui.usage_report.s1'), 'voice' => __('ui.usage_report.s2'), 'embedding' => 'embedding', 'mcp' => 'MCP'][$channel] ?? $channel }} — {{ number_format($calls) }} {{ __('ui.usage_report.s23') }} {{ number_format($tokens) }} {{ __('ui.usage_report.s24') }}</p>
                    <div style="background:#e5e7eb;border-radius:999px;height:10px"><div style="background:linear-gradient(90deg,#0d9488,#14b8a6);border-radius:999px;height:10px;width:{{ max(2, round($tokens / $totalTokens * 100)) }}%"></div></div>
                @empty <p>{{ __('ui.usage_report.s21') }}</p> @endforelse
            </div>
        </div>

        <h3>{{ __('ui.usage_report.s25') }}</h3>
        <table class="dadban-table">
            <thead><tr><th>{{ __('ui.usage_report.s26') }}</th><th>{{ __('ui.usage_report.s27') }}</th><th>{{ __('ui.usage_report.s28') }}</th><th>{{ __('ui.usage_report.s29') }}</th><th>{{ __('ui.usage_report.s30') }}</th><th>{{ __('ui.usage_report.s31') }}</th><th>{{ __('ui.usage_report.s32') }}</th><th>{{ __('ui.usage_report.embedding_col') }}</th><th>{{ __('ui.usage_report.s33') }}</th></tr></thead>
            <tbody>
            @forelse ($breakdown as $row)
                <tr>
                    <td>{{ $row->bot }}</td>
                    <td>{{ ['web' => __('ui.usage_report.s1'), 'voice' => __('ui.usage_report.s2'), 'embedding' => 'embedding', 'mcp' => 'MCP'][$row->channel] ?? $row->channel }}</td>
                    <td dir="ltr">{{ $row->provider }}</td>
                    <td dir="ltr">{{ $row->model }}</td>
                    <td dir="ltr">{{ number_format($row->calls) }}</td>
                    <td dir="ltr">{{ number_format($row->input_tokens) }}</td>
                    <td dir="ltr">{{ number_format($row->output_tokens) }}</td>
                    <td dir="ltr">{{ number_format($row->embedding_tokens) }}</td>
                    <td>{{ (float) $row->cost > 0 ? number_format((float) $row->cost, 4) : __('ui.usage_report.s3') }}</td>
                </tr>
            @empty
                <tr><td colspan="9">{{ __('ui.usage_report.s34') }}</td></tr>
            @endforelse
            </tbody>
        </table>

        <h3>{{ __('ui.usage_report.s35') }}</h3>
        <table class="dadban-table">
            <thead><tr><th>{{ __('ui.usage_report.s36') }}</th><th>{{ __('ui.usage_report.s26') }}</th><th>{{ __('ui.usage_report.s27') }}</th><th>{{ __('ui.usage_report.s37') }}</th><th>{{ __('ui.usage_report.s38') }}</th><th>{{ __('ui.usage_report.s33') }}</th></tr></thead>
            <tbody>
            @forelse ($this->getRecent() as $row)
                <tr>
                    <td dir="ltr">{{ $row->created_at }}</td>
                    <td>{{ $row->bot }}</td>
                    <td>{{ ['web' => __('ui.usage_report.s1'), 'voice' => __('ui.usage_report.s2'), 'embedding' => 'embedding', 'mcp' => 'MCP'][$row->channel] ?? $row->channel }}</td>
                    <td dir="ltr">{{ $row->provider }} / {{ $row->model }}</td>
                    <td dir="ltr">{{ number_format($row->input_tokens + $row->output_tokens + $row->embedding_tokens) }}</td>
                    <td>{{ (float) $row->cost > 0 ? number_format((float) $row->cost, 4) : __('ui.usage_report.s3') }}</td>
                </tr>
            @empty
                <tr><td colspan="6">{{ __('ui.usage_report.s39') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
