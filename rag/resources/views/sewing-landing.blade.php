<!doctype html><html dir="rtl" lang="fa"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ __('sewing.title') }} — {{ __('sewing.tagline') }}</title><link rel="stylesheet" href="/base.css">
<style>
html{direction:rtl;scroll-behavior:smooth}body{direction:rtl;text-align:start;max-width:1440px;margin:auto;background:#fdf8ef;overflow-x:hidden}
header,nav,.logo,.examples,main{display:flex;align-items:center;justify-content:space-between}
header{min-height:115px;padding-inline:5%;gap:24px}.logo{gap:12px;font-size:28px;font-weight:950;line-height:1.1;text-align:start}.logo small{display:block;font-size:13px;margin-top:7px;color:#48665a}
.logo img{width:74px;height:56px;object-fit:cover;border-radius:16px}
nav{gap:28px;font-weight:650}nav a{white-space:nowrap}nav a:first-child{border-bottom:4px solid #53cd9b}
.login{display:inline-flex;align-items:center;gap:7px;border:1.6px solid;border-radius:14px;padding:6px 19px;font-weight:650;white-space:nowrap}
main{margin:4vh 0;gap:2%;padding-inline:5%}.intro{width:44%}.hero-anim{width:55%;display:grid;place-items:center}
h1{font-weight:950;font-size:clamp(46px,6.2vw,92px);line-height:1.36;letter-spacing:-2px;color:#033727}
em{font-style:normal;position:relative;isolation:isolate}em:after{content:'';position:absolute;inset-inline-start:-3%;bottom:19%;width:106%;height:24%;border-radius:80px;background:#adf2d1;z-index:-1}
.intro p{font-size:clamp(17px,1.52vw,23px);margin:22px 0 30px;max-width:480px}
.cta{display:inline-flex;align-items:center;gap:12px;border-radius:65px;padding:15px 32px;font-size:21px;text-align:start;background:#0a6b4a;color:#fff;box-shadow:0 18px 34px -18px rgba(10,107,74,.7)}
.benefits{list-style:none;margin:26px 0 0;padding:0;display:grid;gap:9px;font-weight:750;color:#135242}
.benefits li{display:flex;align-items:center;gap:9px}.benefits svg{flex:none;color:#0a8a5c}
.examples{padding:24px 5% 45px}.examples button{background:none;color:inherit;display:flex;gap:14px;align-items:center;flex:1;border-radius:0;font-size:16px;text-align:start;padding:10px 2%}
.examples button+button{border-inline-start:1px solid #bfcfc6}.examples button:hover{color:#178967}.examples b{margin-inline-start:auto;color:#179861;font-size:25px}
.notice{margin:10px 5% 40px;background:#fff7e0;border:1.8px solid #f2b63c;border-radius:22px;padding:24px}
.notice h2{font-size:22px;font-weight:950;color:#5b4305;margin-bottom:8px}.notice code{display:block;direction:ltr;text-align:left;background:#063c30;color:#e9f6ee;border-radius:12px;padding:12px 16px;margin-top:14px;overflow-x:auto}
section{padding:56px 5%;border-top:1px solid #dcded4;text-align:start;scroll-margin-top:20px}
section h2{font-size:clamp(28px,3.4vw,42px);font-weight:950;color:#033727;line-height:1.4}
.sec-sub{margin:12px 0 34px;max-width:760px;color:#48665a;font-size:17px}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:18px}
.card{background:#fff;border:1px solid #e0e9e4;border-radius:22px;padding:24px;box-shadow:0 14px 34px -24px rgba(3,55,39,.35);transition:transform .25s ease,box-shadow .25s ease}
.card:hover{transform:translateY(-4px);box-shadow:0 22px 40px -24px rgba(3,55,39,.45)}
.card .ic{width:52px;height:52px;border-radius:16px;background:linear-gradient(145deg,#e2f5ea,#bfe9d2);color:#0a6b4a;display:grid;place-items:center;margin-bottom:15px;box-shadow:inset 0 2px 3px #ffffffcc,0 8px 16px -10px rgba(10,107,74,.6)}
.card h3{font-size:19px;font-weight:900;margin-bottom:8px}.card p{color:#48665a}
.final{background:#0a4a36;color:#e9f6ee;border-radius:30px;margin:0 5% 70px;padding:52px 6%;text-align:center}
.final h2{color:#fff}.final p{margin:14px auto 28px;max-width:560px;color:#cfe8da}
.final .cta{background:#53cd9b;color:#063c30}
details{margin:14px 0;max-width:820px;background:#fff;border:1px solid #e0e9e4;border-radius:16px;padding:16px 20px}
summary{cursor:pointer;font-weight:800;text-align:start}
footer{background:#063c30;color:#cfe8da;padding:56px 5% 110px;text-align:start}
.foot-grid{display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:34px}
footer h3{color:#fff;font-size:17px;font-weight:900;margin-bottom:14px}
footer ul{list-style:none;margin:0;padding:0;display:grid;gap:9px}
footer a:hover{color:#93f1bc;text-decoration:underline}
.foot-logo{display:flex;align-items:center;gap:11px;color:#fff;font-size:25px;font-weight:950;margin-bottom:12px}
.foot-logo img{width:64px;height:48px;object-fit:cover;border-radius:14px}
.foot-legal{border-top:1px solid #ffffff2b;margin-top:40px;padding-top:22px;font-size:13.5px;display:grid;gap:8px}
@media(max-width:850px){
header{min-height:0;padding-block:18px;flex-wrap:wrap}.logo{font-size:21px}.login{font-size:13px;padding:5px 13px}
nav{order:3;width:100%;gap:20px;overflow-x:auto;padding-bottom:6px;font-size:14.5px}
main,.examples{flex-direction:column}main{margin:25px 0 0}.hero-anim{width:min(95%,440px);margin-top:22px}
.intro{width:100%;text-align:center}.intro p{margin:10px auto 18px;font-size:16px}h1{font-size:44px}
.cta{font-size:17px;padding:11px 23px}.benefits{justify-items:center;text-align:start}
.examples button{width:100%;border-bottom:1px solid #dcded4}.examples button+button{border-inline-start:0}
section{padding-block:42px}.foot-grid{grid-template-columns:1fr 1fr}.final{margin-bottom:56px;padding:40px 7%}
}
@media(max-width:480px){.foot-grid{grid-template-columns:1fr}.cards{grid-template-columns:1fr}}
@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}.card{transition:none}}
</style>
<header><a class="logo" href="/sewing"><img src="/sewing-assets/machine.svg" alt=""><span>{{ __('sewing.title') }}<small>{{ __('sewing.tagline') }}</small></span></a>
<nav><a href="/sewing">{{ __('sewing.nav_home') }}</a><a href="#troubleshoot">{{ __('sewing.nav_troubleshoot') }}</a><a href="#learn">{{ __('sewing.nav_learn') }}</a><a href="#buy">{{ __('sewing.nav_buy') }}</a><a href="#faq">{{ __('sewing.nav_faq') }}</a></nav>
<a class="login" href="/admin">{{ __('sewing.panel_login') }}</a></header>

<main><div class="intro"><h1>{{ __('sewing.hero_title_1') }}<br><em>{{ __('sewing.hero_title_2') }}</em> {{ __('sewing.hero_title_3') }}</h1><p>{{ __('sewing.hero_sub') }}</p>
@if($bot && $bot->enabled)<button class="cta" data-ask="">{{ __('sewing.hero_cta') }}</button>@endif
<ul class="benefits">@foreach(['hero_b1','hero_b2','hero_b3'] as $b)<li><svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M8.5 12.5 11 15l4.5-5.5"/></svg>{{ __('sewing.'.$b) }}</li>@endforeach</ul>
</div><div class="hero-anim">@include('partials.sewing-hero-animation')</div></main>

@if($bot && $bot->enabled)
<div class="examples">@foreach([__('sewing.ask1'),__('sewing.ask2'),__('sewing.ask3')] as $item)<button data-ask="{{$item}}">{{$item}}<b aria-hidden="true">›</b></button>@endforeach</div>
@else
<div class="notice"><h2>{{ __('sewing.bot_missing_title') }}</h2><p>{{ __('sewing.bot_missing_body') }}</p><code>{{ __('sewing.bot_missing_cmd') }}</code></div>
@endif

@php($icons=['M11 4a7 7 0 1 0 4.9 12.1L21 21','M4 6h16M4 12h16M4 18h10','M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7Z','M4 19.5A2.5 2.5 0 0 1 6.5 17H20V4H6.5A2.5 2.5 0 0 0 4 6.5Z M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5','M4 5h16v11H9l-5 4Z','M8 9h8M8 13h5 M5 3h14v18H5Z','M3 9l1.5-5h15L21 9M3 9v11h18V9M3 9h18M9 20v-6h6v6','M12 3v18M7 7h7a3 3 0 0 1 0 6H7','M4 20V10 M10 20V4 M16 20v-8 M22 20H2'])
<section id="troubleshoot"><h2>{{ __('sewing.trouble_title') }}</h2><p class="sec-sub">{{ __('sewing.trouble_sub') }}</p>
<div class="cards">@foreach(['t1','t2','t3'] as $i => $k)<article class="card"><span class="ic"><svg width="27" height="27" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons[$i] }}"/></svg></span><h3>{{ __('sewing.'.$k.'_t') }}</h3><p>{{ __('sewing.'.$k.'_d') }}</p></article>@endforeach</div></section>

<section id="learn"><h2>{{ __('sewing.learn_title') }}</h2><p class="sec-sub">{{ __('sewing.learn_sub') }}</p>
<div class="cards">@foreach(['l1','l2','l3'] as $i => $k)<article class="card"><span class="ic"><svg width="27" height="27" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons[$i + 3] }}"/></svg></span><h3>{{ __('sewing.'.$k.'_t') }}</h3><p>{{ __('sewing.'.$k.'_d') }}</p></article>@endforeach</div></section>

<section id="buy"><h2>{{ __('sewing.buy_title') }}</h2><p class="sec-sub">{{ __('sewing.buy_sub') }}</p>
<div class="cards">@foreach(['buy1','buy2','buy3'] as $i => $k)<article class="card"><span class="ic"><svg width="27" height="27" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons[$i + 6] }}"/></svg></span><h3>{{ __('sewing.'.$k.'_t') }}</h3><p>{{ __('sewing.'.$k.'_d') }}</p></article>@endforeach</div></section>

<section id="safety"><h2>{{ __('sewing.safety_title') }}</h2><p class="sec-sub">{{ __('sewing.safety_sub') }}</p>
<div class="cards">@foreach(['s1','s2','s3'] as $k)<article class="card"><h3>{{ __('sewing.'.$k.'_t') }}</h3><p>{{ __('sewing.'.$k.'_d') }}</p></article>@endforeach</div></section>

<section id="faq"><h2>{{ __('sewing.faq_title') }}</h2>
@foreach([1,2,3,4] as $n)<details><summary>{{ __('sewing.faq_q'.$n) }}</summary>{{ __('sewing.faq_a'.$n) }}</details>@endforeach
</section>

<div class="final"><h2>{{ __('sewing.final_title') }}</h2><p>{{ __('sewing.final_sub') }}</p>
@if($bot && $bot->enabled)<button class="cta" data-ask="">{{ __('sewing.final_cta') }}</button>@else<a class="cta" href="/admin">{{ __('sewing.panel_login') }}</a>@endif
</div>

<footer><div class="foot-grid">
<div><div class="foot-logo"><img src="/sewing-assets/machine.svg" alt="">{{ __('sewing.title') }}</div><p>{{ __('sewing.footer_about') }}</p></div>
<div><h3>{{ __('sewing.footer_sections') }}</h3><ul><li><a href="#troubleshoot">{{ __('sewing.nav_troubleshoot') }}</a></li><li><a href="#learn">{{ __('sewing.nav_learn') }}</a></li><li><a href="#buy">{{ __('sewing.nav_buy') }}</a></li><li><a href="#faq">{{ __('sewing.nav_faq') }}</a></li></ul></div>
<div><h3>{{ __('sewing.footer_product') }}</h3><ul><li><a href="/admin">{{ __('sewing.footer_panel') }}</a></li><li><a href="/">{{ __('sewing.footer_main') }}</a></li></ul></div>
<div><h3>{{ __('sewing.footer_contact') }}</h3><ul><li>{{ $bot?->business_name ?: __('sewing.sample_label') }}</li><li>{{ $bot?->support_phone ?: __('sewing.sample_label') }}</li></ul></div>
</div>
<div class="foot-legal"><p>{{ __('sewing.footer_legal') }}</p><p>© {{ __('sewing.title') }} — {{ __('sewing.footer_rights') }}</p></div>
</footer>
@if($bot && $bot->enabled)<script src="/embed/{{ $bot->id }}/widget.js"></script>
<script>document.querySelectorAll('[data-ask]').forEach(el=>el.onclick=()=>window.Dadban?.open(el.dataset.ask))</script>@endif
</html>
