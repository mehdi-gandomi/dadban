<x-filament-panels::page><div class="dadban-rtl" style="display:grid;gap:20px">
<div class="dadban-card"><h3>{{ __('saas.checklist') }} — {{ $percent }}٪</h3>
@foreach($steps as $step)<p>{{ $step['done'] ? '✓' : '○' }} {{ __('saas.steps.'.$step['key']) }}
@if(!$step['done'] && in_array($step['key'],['test_bot','handoff']))<button class="dadban-detail-btn" wire:click="mark('{{ $step['key'] }}')">✓</button>@endif</p>@endforeach</div>
<div class="dadban-card"><h3>{{ __('saas.widget_code') }}</h3>
<textarea class="dadban-input" dir="ltr" rows="3" readonly>{{ $embedCode }}</textarea>
<label>{{ __('saas.widget_url') }}<input class="dadban-input" dir="ltr" wire:model="widgetUrl" placeholder="https://example.com"></label>
<button class="dadban-btn" wire:click="verifyWidget">{{ __('saas.widget_verify') }}</button>
@if($org->widget_verified_at)<p>✓ {{ $org->widget_domain }} — {{ $org->widget_verified_at }}</p>@endif</div>
</div></x-filament-panels::page>
