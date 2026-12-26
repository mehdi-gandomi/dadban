<x-filament-panels::page>
<div dir="rtl" class="dadban-rtl space-y-6">
<p>{{ __('ui.error_log_management.s14') }}</p>
<div style="display:flex;gap:10px;flex-wrap:wrap">
<input class="dadban-input" style="max-width:340px" wire:model.live.debounce.400ms="search" placeholder="{{ __('ui.error_log_management.s13') }}">
<select class="dadban-input" style="max-width:220px" wire:model.live="area">
<option value="">{{ __('ui.error_log_management.s15') }}</option>
@foreach (\App\Filament\Pages\ErrorLogManagement::areas() as $value => $label)
<option value="{{ $value }}">{{ $label }}</option>
@endforeach
</select></div>
<div class="dadban-table-wrap">
<table class="dadban-table dadban-error-table">
<colgroup><col style="width:170px"><col style="width:90px"><col style="width:120px"><col><col style="width:170px"><col style="width:150px"></colgroup>
<thead><tr><th>{{ __('ui.error_log_management.s16') }}</th><th>{{ __('ui.error_log_management.s17') }}</th><th>{{ __('ui.error_log_management.s18') }}</th><th>{{ __('ui.error_log_management.s19') }}</th><th>{{ __('ui.error_log_management.s20') }}</th><th>{{ __('ui.error_log_management.s21') }}</th></tr></thead><tbody>
@forelse($this->getLogs() as $log)
<tr>
<td class="dadban-nowrap">{{ $this->jalali($log->created_at) }}</td>
<td><span class="dadban-badge dadban-badge-danger">{{ $this->levelLabel($log->level) }}</span></td>
<td><span class="dadban-badge">{{ $this->areaLabel($log->area) }}</span></td>
<td class="dadban-message">{{ $log->message }}</td>
<td>{{ $log->bot?->name ?? '—' }}@if($log->consultation_id)<br><code>{{ $log->consultation_id }}</code>@endif</td>
<td>
@if($log->detail)
<details class="dadban-detail"><summary>{{ __('ui.error_log_management.s22') }}</summary><pre dir="ltr">{{ $log->detail }}</pre></details>
@else — @endif
</td></tr>
@empty<tr><td colspan="6">{{ __('ui.error_log_management.s23') }}</td></tr>@endforelse
</tbody></table>
</div>
</div></x-filament-panels::page>
