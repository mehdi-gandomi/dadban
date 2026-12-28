<x-filament-panels::page>
    @php($report = $this->report())
    <label>{{ __('ui.muchat.period') }}
        <select wire:model.live="days" class="dadban-input">
            @foreach([7,30,90] as $period)
                <option value="{{ $period }}">{{ $period }}</option>
            @endforeach
        </select>
    </label>
    <div class="dadban-rtl" style="display:grid;gap:16px">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px">
            <div class="dadban-card"><span>{{ __('ui.muchat.kpi_conversations') }}</span><strong>{{ $report['total_conversations'] }}</strong></div>
            <div class="dadban-card"><span>{{ __('ui.muchat.kpi_messages') }}</span><strong>{{ $this->messageCount() }}</strong></div>
            <div class="dadban-card"><span>{{ __('ui.muchat.kpi_resolution') }}</span><strong>{{ round($report['auto_resolution_rate'] * 100) }}٪</strong></div>
            <div class="dadban-card"><span>{{ __('ui.muchat.kpi_csat') }}</span><strong>{{ $report['csat_average'] ?? '—' }}</strong></div>
        </div>
        <div class="dadban-card"><strong>{{ __('ui.muchat.topics') }}</strong>
            @foreach($this->topics() as $topic => $count)<div>{{ $topic }}: {{ $count }}</div>@endforeach
        </div>
        <div class="dadban-card"><strong>{{ __('ui.muchat.sentiment') }}</strong>
            @foreach($this->sentiment() as $label => $count)<div>{{ $label }}: {{ $count }}</div>@endforeach
        </div>
        <div class="dadban-card"><strong>{{ __('ui.muchat.quality') }}</strong>
            <div>{{ __('ui.muchat.kpi_resolution') }}: {{ round($report['auto_resolution_rate'] * 100) }}٪</div>
            <div>{{ __('ui.muchat.kpi_csat') }}: {{ $report['csat_average'] ?? '—' }}</div>
        </div>
        <div class="dadban-actions">
            <button type="button" class="dadban-btn" wire:click="export">{{ __('ui.muchat.export_now') }}</button>
            <label><input type="checkbox" wire:model="weeklyExport"> {{ __('ui.muchat.export_schedule') }}</label>
            <button type="button" class="dadban-btn" wire:click="saveSchedule">{{ __('ui.muchat.save_schedule') }}</button>
            @if($this->hasWeeklyReport())
                <button type="button" class="dadban-btn" wire:click="downloadWeekly">{{ __('ui.muchat.download_weekly') }}</button>
            @endif
        </div>
    </div>
</x-filament-panels::page>
