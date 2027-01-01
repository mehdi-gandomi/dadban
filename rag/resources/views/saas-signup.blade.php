@extends('saas-layout',['title'=>__('saas.signup_title')])
@section('content')<div class="card"><h1>{{ __('saas.signup_title') }}</h1><p class="muted">{{ __('saas.signup_subtitle') }}</p>
<form method="post" action="{{ route('signup.store') }}">@csrf
<label>{{ __('saas.name') }}<input name="name" required value="{{ old('name') }}"></label>
<label>{{ __('saas.company') }}<input name="company" required value="{{ old('company') }}"></label>
<label>{{ __('saas.email') }}<input name="email" type="email" required dir="ltr" value="{{ old('email') }}"></label>
<label>{{ __('saas.phone') }}<input name="phone" dir="ltr" value="{{ old('phone') }}"></label>
<label>{{ __('saas.password') }}<input name="password" type="password" required minlength="8"></label>
<label>{{ __('saas.template') }}<select name="template">@foreach($templates as $key=>$tpl)<option value="{{ $key }}">{{ $tpl['name'] }}</option>@endforeach</select></label>
@foreach($errors->all() as $e)<p class="err">{{ $e }}</p>@endforeach
<button class="btn">{{ __('saas.create_account') }}</button>
<p class="muted"><a href="/admin/login">{{ __('saas.have_account') }}</a> · <a href="{{ route('pricing') }}">{{ __('saas.pricing') }}</a></p>
</form></div>@endsection
