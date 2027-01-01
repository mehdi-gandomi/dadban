@extends('saas-layout',['title'=>__('saas.test_payment')])
@section('content')<div class="card"><h1>{{ __('saas.test_payment') }}</h1>
<p class="muted">{{ __('saas.test_payment_note') }}</p><p class="price">{{ number_format($payment->amount_toman) }}</p>
<form method="post" action="{{ route('payment.callback') }}">@csrf
<input type="hidden" name="authority" value="{{ $payment->authority }}">
<button class="btn" name="status" value="success">{{ __('saas.pay_success') }}</button>
<button class="btn btn-ghost" name="status" value="failed">{{ __('saas.pay_fail') }}</button>
</form></div>@endsection
