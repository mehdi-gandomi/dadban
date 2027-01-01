<!doctype html><html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale()==='fa' ? 'rtl' : 'ltr' }}"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $title ?? \App\Services\Brand::name() }}</title>
<link rel="icon" href="{{ \App\Services\Brand::favicon() }}">
<style>{!! \App\Services\Brand::cssVariables() !!}
@font-face{font-family:Vazirmatn;src:url('/fonts/vazir.woff2') format('woff2');font-display:swap}
*{box-sizing:border-box}body{margin:0;font-family:Vazirmatn,Tahoma,sans-serif;background:var(--brand-surface,#f8fafc);color:var(--brand-ink,#0f172a)}
.wrap{max-width:880px;margin:0 auto;padding:32px 18px 64px}.card{background:#fff;border:1px solid var(--brand-border,#e2e8f0);border-radius:var(--brand-radius,18px);padding:28px;box-shadow:var(--brand-shadow,0 18px 40px rgba(15,23,42,.08))}
.logo{display:flex;align-items:center;gap:12px;margin-bottom:20px}.logo img{width:52px;height:52px;border-radius:14px}
h1{font-size:28px;margin:0 0 8px}.muted{opacity:.75;line-height:1.9}label{display:grid;gap:6px;margin:14px 0;font-size:14px}
input,select{padding:11px 13px;border:1px solid var(--brand-border,#cbd5e1);border-radius:11px;font:inherit;width:100%}
.btn{display:inline-block;background:var(--brand-gradient,linear-gradient(135deg,#14b8a6,#2563eb));color:#fff;border:0;border-radius:12px;padding:13px 26px;font:inherit;font-weight:800;cursor:pointer;text-decoration:none}
.btn-ghost{background:transparent;color:inherit;border:1px solid var(--brand-border,#cbd5e1)}
.err{color:var(--brand-danger,#dc2626);font-size:13px}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:16px}
.price{font-size:24px;font-weight:900}ul{line-height:2;padding-inline-start:20px}
</style></head><body><div class="wrap">
<div class="logo"><img src="{{ \App\Services\Brand::logo() }}" alt=""><strong>{{ \App\Services\Brand::name() }}</strong></div>
@yield('content')</div></body></html>
