<x-filament-panels::page>
    <div class="dadban-rtl" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px">
        @forelse($this->getBots() as $bot)
            <div class="dadban-card">
                <div style="display:flex;justify-content:space-between;align-items:center">
                    <strong>{{ $bot['name'] }}</strong>
                    <span class="dadban-badge">{{ $bot['enabled'] ? __('ui.muchat.enabled') : __('ui.muchat.disabled') }}</span>
                </div>
                <div style="display:flex;gap:16px;font-size:14px">
                    <span>{{ $bot['conversations'] }} {{ __('ui.muchat.conversations') }}</span>
                    <span>{{ $bot['sources'] }} {{ __('ui.muchat.sources') }}</span>
                </div>
                <div>
                    <div style="font-size:13px;opacity:.75">{{ __('ui.muchat.activity_7d') }}</div>
                    <svg viewBox="0 0 140 36" style="width:100%;height:36px" role="img" aria-label="{{ __('ui.muchat.activity_7d') }}">
                        @foreach($bot['activity'] as $i => $value)
                            <rect x="{{ $i * 20 + 2 }}" y="{{ 34 - round($value / $bot['max'] * 32) }}" width="14" height="{{ max(2, round($value / $bot['max'] * 32)) }}" rx="3" fill="{{ $bot['color'] }}"/>
                        @endforeach
                    </svg>
                </div>
                <a class="dadban-btn" style="text-decoration:none;text-align:center" href="{{ url('/admin/legal-settings/'.$bot['id'].'/edit') }}">{{ __('ui.muchat.open_bot') }}</a>
            </div>
        @empty
            <div class="dadban-card">{{ __('ui.muchat.no_bots') }}</div>
        @endforelse
        <a class="dadban-card" style="border-style:dashed;text-decoration:none;color:inherit;place-items:center;min-height:160px" href="{{ url('/admin/bot-wizard') }}">
            <strong>+ {{ __('ui.muchat.create_bot') }}</strong>
        </a>
    </div>
</x-filament-panels::page>
