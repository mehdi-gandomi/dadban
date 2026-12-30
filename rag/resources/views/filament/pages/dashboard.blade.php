<x-filament-panels::page>
<style>
.dash{display:grid;gap:20px}
.dash-hero{border-radius:22px;padding:26px;color:#fff;background:linear-gradient(135deg,#064e3b,#059669 55%,#0d9488);box-shadow:0 18px 40px rgba(5,150,105,.28)}
.dash-hero h2{font-size:26px;font-weight:900;margin:0 0 6px}
.dash-hero p{margin:0;opacity:.92}
.dash-cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:14px}
.dash-card{border:1px solid rgba(127,127,127,.28);border-radius:18px;padding:18px;background:rgba(127,127,127,.05);transition:transform .25s,box-shadow .25s}
.dash-card:hover{transform:translateY(-3px);box-shadow:0 12px 26px rgba(0,0,0,.10)}
.dash-card strong{font-size:30px;font-weight:900;line-height:1.2;display:block}
.dash-card span{font-size:13px;opacity:.8}
.dash-card small{display:block;opacity:.65;margin-top:4px}
.dash-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px}
.dash-panel{border:1px solid rgba(127,127,127,.28);border-radius:20px;padding:22px;background:rgba(127,127,127,.04)}
.dash-panel h3{font-size:17px;font-weight:900;margin:0 0 16px}
.dash-chart{display:flex;align-items:flex-end;gap:6px;height:170px;direction:ltr}
.dash-day{flex:1;display:flex;align-items:flex-end;justify-content:center;gap:2px;height:100%}
.dash-bar{width:9px;border-radius:5px 5px 0 0;min-height:3px}
.dash-bar-c{background:#059669}.dash-bar-m{background:#38bdf8}
.dash-labels{display:flex;gap:6px;direction:ltr;margin-top:6px}
.dash-labels span{flex:1;text-align:center;font-size:10px;opacity:.65}
.dash-legend{display:flex;gap:18px;font-size:13px;margin-top:12px}
.dash-dot{display:inline-block;width:11px;height:11px;border-radius:3px;margin-inline-end:6px}
.dash-row{display:flex;justify-content:space-between;gap:12px;padding:9px 0;border-bottom:1px solid rgba(127,127,127,.2);font-size:14px}
.dash-row:last-child{border-bottom:0}
.dash-empty{opacity:.7;text-align:center;padding:22px 0}
@media (prefers-reduced-motion:reduce){.dash-card{transition:none}.dash-card:hover{transform:none}}
</style>
<div class="dash">
    <div class="dash-hero">
        <h2>{{ __('dashboard.welcome', ['name' => auth()->user()->display_name ?? auth()->user()->name]) }}</h2>
        <p>{{ __('dashboard.subtitle') }}</p>
    </div>
    <div class="dash-cards">
        @foreach ($this->stats() as $stat)
            <div class="dash-card">
                <strong>{{ $stat['value'] === null ? '—' : (is_numeric($stat['value']) ? number_format($stat['value']) : $stat['value']) }}</strong>
                <span>{{ __('dashboard.'.$stat['key']) }}</span>
                @if (! empty($stat['hint']))<small>{{ $stat['hint'] }}</small>@endif
            </div>
        @endforeach
    </div>
    <div class="dash-panel">
        <h3>{{ __('dashboard.trend') }}</h3>
        @php($trend = $this->trend())
        <div class="dash-chart">
            @foreach ($trend as $day)
                <div class="dash-day" title="{{ $day['label'] }}: {{ $day['conversations'] }} / {{ $day['messages'] }}">
                    <div class="dash-bar dash-bar-c" style="height:{{ max(2, $day['c_height']) }}%"></div>
                    <div class="dash-bar dash-bar-m" style="height:{{ max(2, $day['m_height']) }}%"></div>
                </div>
            @endforeach
        </div>
        <div class="dash-labels">@foreach ($trend as $day)<span>{{ $day['label'] }}</span>@endforeach</div>
        <div class="dash-legend">
            <span><i class="dash-dot" style="background:#059669"></i>{{ __('dashboard.conversations') }}</span>
            <span><i class="dash-dot" style="background:#38bdf8"></i>{{ __('dashboard.user_messages') }}</span>
        </div>
    </div>
    <div class="dash-grid">
        <div class="dash-panel">
            <h3>{{ __('dashboard.channels') }}</h3>
            @forelse ($this->channels() as $row)
                <div class="dash-row"><span>{{ $row['label'] }}</span><strong>{{ number_format($row['total']) }}</strong></div>
            @empty
                <div class="dash-empty">{{ __('dashboard.empty') }}</div>
            @endforelse
        </div>
        <div class="dash-panel">
            <h3>{{ __('dashboard.states') }}</h3>
            @forelse ($this->states() as $row)
                <div class="dash-row"><span>{{ $row['label'] }}</span><strong>{{ number_format($row['total']) }}</strong></div>
            @empty
                <div class="dash-empty">{{ __('dashboard.empty') }}</div>
            @endforelse
        </div>
        <div class="dash-panel">
            <h3>{{ __('dashboard.latest_conversations') }}</h3>
            @forelse ($this->latestConversations() as $c)
                <div class="dash-row"><span>{{ $c->title ?: __('dashboard.untitled') }}</span><small>{{ $c->created_at?->format('Y/m/d H:i') }}</small></div>
            @empty
                <div class="dash-empty">{{ __('dashboard.empty') }}</div>
            @endforelse
        </div>
        <div class="dash-panel">
            <h3>{{ __('dashboard.latest_errors') }}</h3>
            @forelse ($this->latestErrors() as $e)
                <div class="dash-row"><span>{{ \Illuminate\Support\Str::limit($e->message ?? $e->title ?? __('dashboard.error'), 70) }}</span><small>{{ $e->created_at?->format('Y/m/d H:i') }}</small></div>
            @empty
                <div class="dash-empty">{{ __('dashboard.no_errors') }}</div>
            @endforelse
        </div>
    </div>
</div>
</x-filament-panels::page>
