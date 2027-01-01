@extends('saas-layout',['title'=>__('saas.pricing')])
@section('content')<h1>{{ __('saas.pricing') }}</h1><div class="grid">
@foreach($plans as $plan)<div class="card"><h2>{{ $plan->name }}</h2>
@if($plan->price_toman)<p class="price">{{ number_format($plan->price_toman) }} <small>{{ __('saas.per_month') }}</small></p>
@else<p class="muted">{{ __('saas.price_pending') }}</p>@endif
@if($plan->isByok())<p>{{ __('saas.byok_plan') }}</p>@endif
@if($plan->trial_days)<p>{{ $plan->trial_days }} {{ __('saas.trial_days') }}</p>@endif
<ul>@foreach(($plan->limits ?? []) as $k=>$v)<li>{{ $k }}: {{ $v }}</li>@endforeach</ul>
<a class="btn" href="{{ route('signup') }}">{{ __('saas.create_account') }}</a></div>@endforeach
</div>@endsection
