<x-filament-panels::page><div class="dadban-rtl" style="display:grid;gap:20px">
@if(session('status'))<p>{{ session('status') }}</p>@endif
@if(session('error'))<p class="dadban-error">{{ session('error') }}</p>@endif
<div class="dadban-card"><h3>{{ __('saas.status') }}: {{ __('saas.'.($org->subscription_status ?: 'legacy')) }}</h3>
<p>{{ __('saas.plan') }}: {{ $org->plan }}</p>
<p>{{ __('saas.usage') }} — {{ __('saas.conversations') }}: {{ $usage['conversations'] }} ·
{{ __('saas.platform_cost') }}: {{ $usage['platform_cost'] }} · {{ __('saas.customer_cost') }}: {{ $usage['customer_cost'] }}</p>
<button class="dadban-btn dadban-btn-danger" wire:click="cancel">{{ __('saas.cancel') }}</button></div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:16px">
@foreach($plans as $plan)<div class="dadban-card"><h3>{{ $plan->name }}</h3>
@if($plan->isByok())<p>{{ __('saas.byok_plan') }}</p>@endif
<p>{{ $plan->price_toman ? number_format($plan->price_toman).' '.__('saas.per_month') : __('saas.price_pending') }}</p>
<ul>@foreach(($plan->limits ?? []) as $k=>$v)<li>{{ $k }}: {{ $v }}</li>@endforeach</ul>
<button class="dadban-btn" wire:click="checkout({{ $plan->id }})">{{ __('saas.checkout') }}</button></div>@endforeach</div>
<div class="dadban-card"><h3>{{ __('saas.value_report') }}</h3>
<p>{{ __('saas.conversations') }}: {{ $report['total_conversations'] }} · {{ __('saas.resolved') }}: {{ $report['auto_resolved'] ?? $report['resolved'] }} ·
{{ __('saas.handoffs') }}: {{ $report['handoffs'] }} · {{ __('saas.unanswered') }}: {{ $report['unanswered'] }}</p></div>
<div class="dadban-card"><h3>{{ __('saas.payments') }}</h3>
@foreach($payments as $payment)<p>{{ $payment->created_at }} — {{ number_format($payment->amount_toman) }} — {{ $payment->status }} ({{ $payment->gateway }})</p>@endforeach</div>
</div></x-filament-panels::page>
