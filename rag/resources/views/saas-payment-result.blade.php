@extends('saas-layout')
@section('content')<div class="card"><p>{{ __($ok ? 'saas.payment_done' : 'saas.payment_failed') }}</p></div>@endsection
