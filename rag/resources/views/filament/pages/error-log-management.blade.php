<x-filament-panels::page>
<div dir="rtl" class="dadban-rtl space-y-6" wire:poll.5s>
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
<td><button type="button" class="dadban-detail-btn" wire:click="openDetail({{ $log->id }})">{{ __('ui.error_log_management.s22') }}</button></td>
</tr>
@empty<tr><td colspan="6">{{ __('ui.error_log_management.s23') }}</td></tr>@endforelse
</tbody></table>
</div>

@if($selected = $this->getSelectedLog())
<div class="dadban-modal-backdrop" wire:click.self="closeDetail" x-data="{ copied: false }" @keydown.escape.window="$wire.closeDetail()">
<div class="dadban-modal" role="dialog" aria-modal="true" aria-label="{{ __('ui.error_log_management.detail_title') }}">
<div class="dadban-modal-head">
<strong>{{ __('ui.error_log_management.detail_title') }}</strong>
<button type="button" class="dadban-detail-btn" wire:click="closeDetail">{{ __('ui.error_log_management.close') }}</button>
</div>
<div class="dadban-modal-meta">
<span>{{ __('ui.error_log_management.s16') }}: {{ $this->jalali($selected->created_at) }}</span>
<span>{{ __('ui.error_log_management.s18') }}: {{ $this->areaLabel($selected->area) }}</span>
<span>{{ __('ui.error_log_management.s17') }}: {{ $this->levelLabel($selected->level) }}</span>
<span>{{ __('ui.error_log_management.s20') }}: {{ $selected->bot?->name ?? '—' }}@if($selected->consultation_id) / <code>{{ $selected->consultation_id }}</code>@endif</span>
</div>
<p class="dadban-message">{{ $selected->message }}</p>
<pre dir="ltr" x-ref="detail">{{ $selected->detail ?: __('ui.error_log_management.no_detail') }}</pre>
<div class="dadban-modal-actions">
<button type="button" class="dadban-btn" x-on:click="navigator.clipboard?.writeText($refs.detail.innerText).then(() => { copied = true; setTimeout(() => copied = false, 2000) })">
<span x-show="!copied">{{ __('ui.error_log_management.copy') }}</span>
<span x-show="copied" x-cloak>{{ __('ui.error_log_management.copied') }}</span>
</button>
<button type="button" class="dadban-detail-btn" wire:click="closeDetail">{{ __('ui.error_log_management.close') }}</button>
</div>
</div>
</div>
@endif
</div></x-filament-panels::page>
