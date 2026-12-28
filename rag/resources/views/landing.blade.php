<!doctype html><html dir="rtl" lang="fa"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $bot->name }} {{ __('ui.landing.s5') }}</title><link rel="stylesheet" href="/base.css">
<style>
html{direction:rtl;scroll-behavior:smooth}body{direction:rtl;text-align:start;max-width:1440px;margin:auto;background:#fdf8ef;overflow-x:hidden}
header,nav,.logo,.examples,main{display:flex;align-items:center;justify-content:space-between}
header{min-height:115px;padding-inline:5%;gap:24px}.logo{gap:12px;font-size:30px;font-weight:950;line-height:1.1;text-align:start}.logo small{display:block;font-size:13px;margin-top:7px}
nav{gap:30px;font-weight:650}nav a{white-space:nowrap}nav a:first-child{border-bottom:4px solid #53cd9b}
.login{display:inline-flex;align-items:center;gap:7px;border:1.6px solid;border-radius:14px;padding:6px 19px;font-weight:650;white-space:nowrap}
main{margin:4vh 0;gap:2%;padding-inline:5%}.intro{width:44%}.hero-anim{width:55%;display:grid;place-items:center}.hero-anim .dh-stage{width:min(500px,100%)}
h1{font-weight:950;font-size:clamp(50px,6.7vw,100px);line-height:1.36;letter-spacing:-3px;color:#033727}
em{font-style:normal;position:relative;isolation:isolate}em:after{content:'';position:absolute;inset-inline-start:-3%;bottom:19%;width:106%;height:24%;border-radius:80px;background:#adf2d1;z-index:-1}
.intro p{font-size:clamp(17px,1.52vw,23px);margin:22px 0 30px;max-width:460px}
.cta{display:inline-flex;align-items:center;gap:12px;border-radius:65px;padding:15px 32px;font-size:21px;text-align:start}.cta svg{flex:none}
.benefits{list-style:none;margin:26px 0 0;padding:0;display:grid;gap:9px;font-weight:750;color:#135242}
.benefits li{display:flex;align-items:center;gap:9px}.benefits svg{flex:none;color:#0a8a5c}
.examples{padding:24px 5% 45px}.examples button{background:none;color:inherit;display:flex;gap:14px;align-items:center;flex:1;border-radius:0;font-size:16px;text-align:start;padding:10px 2%}
.examples button+button{border-inline-start:1px solid #bfcfc6}.examples button:hover{color:#178967}.examples b{margin-inline-start:auto;color:#179861;font-size:25px}.examples svg{flex:none}
section{padding:56px 5%;border-top:1px solid #dcded4;text-align:start;scroll-margin-top:20px}
section h2{font-size:clamp(28px,3.4vw,42px);font-weight:950;color:#033727;line-height:1.4}
.sec-sub{margin:12px 0 34px;max-width:760px;color:#48665a;font-size:17px}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:18px}
.card{background:#fff;border:1px solid #e0e9e4;border-radius:22px;padding:24px;box-shadow:0 14px 34px -24px rgba(3,55,39,.35)}
.card .ic{width:48px;height:48px;border-radius:15px;background:#e2f5ea;color:#0a6b4a;display:grid;place-items:center;margin-bottom:15px}
.card h3{font-size:19px;font-weight:900;margin-bottom:8px}.card p{color:#48665a}
.steps{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:18px;counter-reset:step}
.step{background:#0a4a36;color:#e9f6ee;border-radius:22px;padding:24px}.step .num{width:40px;height:40px;border-radius:50%;background:#53cd9b;color:#063c30;display:grid;place-items:center;font-weight:950;font-size:19px;margin-bottom:14px}
.step h3{font-size:19px;font-weight:900;margin-bottom:8px}.step p{color:#cfe8da}
.sample{max-width:760px;background:#fff;border:1px solid #e0e9e4;border-radius:26px;padding:26px;box-shadow:0 20px 44px -28px rgba(3,55,39,.4)}
.sample .q{margin-inline-start:auto;width:fit-content;max-width:92%;background:#18564c;color:#fff;border-radius:18px;border-end-end-radius:4px;padding:12px 16px;font-weight:750}
.sample .a{margin-top:16px;background:#f5f8f6;border:1px solid #e0e9e4;border-radius:18px;border-end-start-radius:4px;padding:16px;max-width:96%}
.sample .cite{margin-top:14px;border:1.8px solid #9fd8ba;background:#f2fbf5;border-radius:15px;padding:13px 15px}
.sample .cite b{color:#07402e}.sample .cite p{color:#48665a;font-size:14px;margin-top:4px}
.sample .ask{margin-top:20px}
.chips{display:flex;flex-wrap:wrap;gap:12px}.chip{background:#fff;border:1.6px solid #bfcfc6;border-radius:99px;padding:10px 20px;font-weight:800;color:#135242}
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
.foot-legal{border-top:1px solid #ffffff2b;margin-top:40px;padding-top:22px;font-size:13.5px;display:grid;gap:8px}
@media(max-width:850px){
header{min-height:0;padding-block:18px;flex-wrap:wrap}.logo{font-size:22px}.logo svg{width:40px}.login{font-size:13px;padding:5px 13px}
nav{order:3;width:100%;gap:22px;overflow-x:auto;padding-bottom:6px;font-size:14.5px}
main,.examples{flex-direction:column}main{margin:25px 0 0}.hero-anim{width:min(95%,440px);margin-top:22px}
.intro{width:100%;text-align:center}.intro p{margin:10px auto 18px;font-size:16px}h1{font-size:48px}
.cta{font-size:17px;padding:11px 23px}.benefits{justify-items:center;text-align:start}
.examples button{width:100%;border-bottom:1px solid #dcded4}.examples button+button{border-inline-start:0}
section{padding-block:42px}.foot-grid{grid-template-columns:1fr 1fr}.final{margin-bottom:56px;padding:40px 7%}
}
@media(max-width:480px){.foot-grid{grid-template-columns:1fr}.cards,.steps{grid-template-columns:1fr}}
</style>
<header><a class="logo" href="/"><svg width="62" height="60" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="3"><path d="M32 6V57M17 57H47M7 16Q32 7 57 16M14 15L3 40H25ZM50 15L39 40H61Z"/><path fill="#eeb141" d="M3 40A11 9 0 0 0 25 40ZM39 40A11 9 0 0 0 61 40Z"/><circle cx="32" cy="12" r="4" fill="currentColor"/></svg><span>{{$bot->name}}<small>{{ __('ui.landing.s6') }}</small></span></a><nav><a href="/">{{ __('ui.landing.s7') }}</a><a href="#features">{{ __('ui.landing.nav_features') }}</a><a href="#how">{{ __('ui.landing.nav_how') }}</a><a href="#channels">{{ __('ui.landing.nav_channels') }}</a><a href="#faq">{{ __('ui.landing.s10') }}</a></nav><a class="login" href="/admin"><svg width="23" height="23" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="7" r="5"/><path d="M3 22Q3 14 12 14T21 22Z"/></svg>{{ __('ui.landing.s11') }}</a></header>
<main><div class="intro"><h1>{{ __('ui.landing.s12') }}<br>{{ __('ui.landing.s13') }} <em>{{ __('ui.landing.s14') }}</em></h1><p>{{ __('ui.landing.s15') }}</p>
@if($bot->enabled)<button class="cta" data-ask=""><svg width="32" height="32" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2.3"><path d="M5 22A13 12 0 1 1 13 27L3 30Z"/><path d="M9 15h2m4 0h2m4 0h2"/></svg>{{ __('ui.landing.s16') }} {{$bot->name}}</button>@else<p>{{ __('ui.landing.s17') }}</p>@endif
<ul class="benefits">@foreach(['hero_b1','hero_b2','hero_b3'] as $b)<li><svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M8.5 12.5 11 15l4.5-5.5"/></svg>{{ __('ui.landing.'.$b) }}</li>@endforeach</ul>
</div><div class="hero-anim">@include('partials.hero-animation')</div></main>
@if($bot->enabled)<div class="examples">@foreach([__('ui.landing.s1'),__('ui.landing.s2'),__('ui.landing.s3')] as $item)<button data-ask="{{$item}}"><svg width="32" height="32" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="{{['M3 10H29V28H3Z M11 10V5H21V10M3 17H29M15 16V20H17V16','M6 3H20L27 10V29H6ZM19 3V11H27M10 16H23M10 22H21','M2 15L16 3L30 15M6 12V28H26V12M13 28V19H19V28'][$loop->index]}}"/></svg>{{$item}}<b aria-hidden="true">›</b></button>@endforeach</div>@endif

<section id="features"><h2>{{ __('ui.landing.feat_title') }}</h2><p class="sec-sub">{{ __('ui.landing.feat_sub') }}</p>
<div class="cards">
@php($featureIcons=['M4 19.5A2.5 2.5 0 0 1 6.5 17H20V4H6.5A2.5 2.5 0 0 0 4 6.5Z M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5','M6 3h9l5 5v13H6Z M14 3v6h6 M9 14l2 2 4-4','M4 5h16v11H9l-5 4Z','M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Z M3 12h18 M12 3c2.7 2.6 4 5.7 4 9s-1.3 6.4-4 9c-2.7-2.6-4-5.7-4-9s1.3-6.4 4-9Z','M5 4h4l2 5-2.5 1.5a12 12 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 6a2 2 0 0 1 2-2Z','M4 20V10 M10 20V4 M16 20v-8 M22 20H2','M12 3l1.8 4.6L18.5 9l-4.7 1.4L12 15l-1.8-4.6L5.5 9l4.7-1.4Z','M8 9l-4 3 4 3 M16 9l4 3-4 3 M13 5l-2 14'])
@foreach(['f1','f2','f3','f4','f5','f6','f7','f8'] as $f)
<article class="card"><span class="ic"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $featureIcons[$loop->index] }}"/></svg></span><h3>{{ __('ui.landing.'.$f.'_t') }}</h3><p>{{ __('ui.landing.'.$f.'_d') }}</p></article>
@endforeach
</div></section>

<section id="how"><h2>{{ __('ui.landing.how_title') }}</h2><p class="sec-sub">{{ __('ui.landing.how_sub') }} {{ __('ui.landing.s21') }}</p>
<div class="steps">@foreach(['step1','step2','step3','step4'] as $step)<article class="step"><span class="num">{{ ['۱','۲','۳','۴'][$loop->index] }}</span><h3>{{ __('ui.landing.'.$step.'_t') }}</h3><p>{{ __('ui.landing.'.$step.'_d') }}</p></article>@endforeach</div></section>

<section id="sample"><h2>{{ __('ui.landing.sample_title') }}</h2><p class="sec-sub">{{ __('ui.landing.s18') }} <a href="https://qavanin.ir/"><u>{{ __('ui.landing.s19') }}</u></a> {{ __('ui.landing.s20') }}</p>
<div class="sample"><div class="q">{{ __('ui.landing.sample_q') }}</div>
<div class="a">{{ __('ui.landing.sample_a') }}<div class="cite"><b>{{ __('ui.landing.sample_cite') }}</b><p>{{ __('ui.landing.sample_excerpt') }}</p></div></div>
@if($bot->enabled)<button class="cta ask" data-ask="{{ __('ui.landing.sample_q') }}">{{ __('ui.landing.sample_ask') }}</button>@endif
</div></section>

<section id="channels"><h2>{{ __('ui.landing.chan_title') }}</h2><p class="sec-sub">{{ __('ui.landing.chan_sub') }}</p>
<div class="chips">@foreach(['chan_website','chan_telegram','chan_bale','chan_eitaa','chan_rubika','chan_whatsapp','chan_instagram','chan_email','chan_phone'] as $chan)<span class="chip">{{ __('ui.landing.'.$chan) }}</span>@endforeach</div></section>

<section id="uses"><h2>{{ __('ui.landing.uses_title') }}</h2><p class="sec-sub">{{ __('ui.landing.feat_sub') }}</p>
<div class="cards">@foreach(['use1','use2','use3','use4'] as $use)<article class="card"><h3>{{ __('ui.landing.'.$use.'_t') }}</h3><p>{{ __('ui.landing.'.$use.'_d') }}</p></article>@endforeach</div></section>

<section id="security"><h2>{{ __('ui.landing.sec_title') }}</h2><p class="sec-sub">{{ __('ui.landing.footer_about') }}</p>
<div class="cards">@foreach(['sec1','sec2','sec3'] as $sec)<article class="card"><h3>{{ __('ui.landing.'.$sec.'_t') }}</h3><p>{{ __('ui.landing.'.$sec.'_d') }}</p></article>@endforeach</div></section>

<section id="faq"><h2>{{ __('ui.landing.s10') }}</h2>
<details><summary>{{ __('ui.landing.s22') }}</summary>{{ __('ui.landing.s23') }}</details>
<details><summary>{{ __('ui.landing.s24') }}</summary>{{ __('ui.landing.s25') }}</details>
<details><summary>{{ __('ui.landing.faq_q3') }}</summary>{{ __('ui.landing.faq_a3') }}</details>
<details><summary>{{ __('ui.landing.faq_q4') }}</summary>{{ __('ui.landing.faq_a4') }}</details>
<details><summary>{{ __('ui.landing.faq_q5') }}</summary>{{ __('ui.landing.faq_a5') }}</details>
</section>

<div class="final"><h2>{{ __('ui.landing.final_title') }}</h2><p>{{ __('ui.landing.final_sub') }}</p>
@if($bot->enabled)<button class="cta" data-ask="">{{ __('ui.landing.final_cta') }} {{$bot->name}}</button>@else<a class="cta" href="/admin">{{ __('ui.landing.footer_panel') }}</a>@endif
</div>

<footer><div class="foot-grid">
<div><div class="foot-logo"><svg width="44" height="42" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="3"><path d="M32 6V57M17 57H47M7 16Q32 7 57 16M14 15L3 40H25ZM50 15L39 40H61Z"/><path fill="#eeb141" d="M3 40A11 9 0 0 0 25 40ZM39 40A11 9 0 0 0 61 40Z"/><circle cx="32" cy="12" r="4" fill="currentColor"/></svg>{{$bot->name}}</div><p>{{ __('ui.landing.footer_about') }}</p></div>
<div><h3>{{ __('ui.landing.footer_sections') }}</h3><ul><li><a href="#features">{{ __('ui.landing.nav_features') }}</a></li><li><a href="#how">{{ __('ui.landing.nav_how') }}</a></li><li><a href="#sample">{{ __('ui.landing.sample_title') }}</a></li><li><a href="#channels">{{ __('ui.landing.nav_channels') }}</a></li><li><a href="#faq">{{ __('ui.landing.s10') }}</a></li></ul></div>
<div><h3>{{ __('ui.landing.footer_product') }}</h3><ul><li><a href="/admin">{{ __('ui.landing.footer_panel') }}</a></li><li><a href="#uses">{{ __('ui.landing.uses_title') }}</a></li><li><a href="#security">{{ __('ui.landing.sec_title') }}</a></li></ul></div>
<div><h3>{{ __('ui.landing.footer_resources') }}</h3><ul><li><a href="https://github.com/mehdi-gandomi/dadban" target="_blank" rel="noopener noreferrer">{{ __('ui.landing.footer_github') }}</a></li><li><a href="https://github.com/mehdi-gandomi/dadban/blob/main/docs/local-run.md" target="_blank" rel="noopener noreferrer">{{ __('ui.landing.footer_docs') }}</a></li><li><a href="https://qavanin.ir/" target="_blank" rel="noopener noreferrer">{{ __('ui.landing.s19') }}</a></li></ul></div>
</div>
<div class="foot-legal"><p>{{ __('ui.landing.footer_legal') }}</p><p>© {{$bot->name}} — {{ __('ui.landing.footer_rights') }}</p></div>
</footer>
@if($bot->enabled)<script src="/embed/{{ $bot->id }}/widget.js"></script>
<script>document.querySelectorAll('[data-ask]').forEach(el=>el.onclick=()=>window.Dadban?.open(el.dataset.ask))</script>@endif
</html>
