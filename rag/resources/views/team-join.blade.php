<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>پیوستن به تیم پشتیبانی</title>
<link rel="stylesheet" href="/base.css">
<style>body{display:grid;place-items:center;min-height:100dvh;background:#f1f6f4;color:#113932;margin:0;padding:20px;box-sizing:border-box}form{width:min(400px,100%);padding:24px;background:white;border-radius:20px;box-sizing:border-box;display:grid;gap:14px}h1{font-size:22px;margin:0}label{display:grid;gap:6px}input,button{font:inherit;min-width:0;padding:10px;border-radius:10px;border:1px solid #97afa7}button{background:#146451;color:white;cursor:pointer}p{margin:0;color:#9f1239}</style></head>
<body><form method="post" action="/join">@csrf
<h1>پیوستن به تیم پشتیبانی</h1>
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<label>کد دعوت<input required name="code" dir="ltr" autocomplete="one-time-code" maxlength="48"></label>
@auth
<span>با حساب <bdi>{{ auth()->user()->email }}</bdi> به فضای کاری دعوت‌کننده می‌پیوندید. عضویت‌های قبلی شما حفظ می‌شود.</span>
<button>پیوستن به تیم</button>
@else
<a href="/join/login">حساب دارم، ابتدا وارد می‌شوم</a>
<label>ایمیل دعوت‌شده<input required name="email" value="{{ old('email') }}" type="email" dir="ltr" autocomplete="email"></label>
<label>نام نمایشی<input required name="name" value="{{ old('name') }}" autocomplete="name"></label>
<label>رمز عبور (حداقل ۱۲ نویسه)<input type="password" name="password" minlength="12" required autocomplete="new-password"></label>
<label>تکرار رمز عبور<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
<button>عضویت و ورود</button>
@endauth
</form></body></html>
