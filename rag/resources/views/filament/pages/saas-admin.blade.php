<x-filament-panels::page><div class="dadban-rtl" style="display:grid;gap:20px">
<div class="dadban-card"><h3>{{ __('saas.health') }}</h3><p>{{ json_encode($health) }}</p></div>
<div class="dadban-card"><h3>{{ __('saas.customers') }}</h3>
@foreach($organizations as $o)<p>{{ $o->name }} — {{ $o->plan }} — {{ $o->subscription_status }} — {{ $o->bots_count }} / {{ $o->members_count }}</p>@endforeach</div>
<div class="dadban-card"><h3>{{ __('saas.payments') }}</h3>
@foreach($payments as $payment)<p>{{ $payment->created_at }} — {{ number_format($payment->amount_toman) }} — {{ $payment->status }}</p>@endforeach</div>
</div></x-filament-panels::page>
