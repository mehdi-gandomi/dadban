<!doctype html><html dir="rtl" lang="fa"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ __('sewing.title') }} — {{ __('sewing.tagline') }}</title><link rel="stylesheet" href="/base.css">
<style>
/* Design read: Persian workshop landing for sewing-machine owners and a company
   manager; trust-first, editorial asymmetry, one deep-green accent on warm paper.
   Dials: variance 6 / motion 3 / density 4. No gradients, no glass, no giant type. */
:root{--ink:#17352b;--muted:#4d665c;--paper:#faf6ec;--line:#ddd6c4;--accent:#0c6b4c;--accent-soft:#e3efe6;--warn:#8a5a00}
html{direction:rtl;scroll-behavior:smooth}
body{direction:rtl;text-align:start;background:var(--paper);color:var(--ink);font-size:15.5px;line-height:1.85;overflow-x:hidden}
.wrap{max-width:1180px;margin-inline:auto;padding-inline:24px}
header{border-bottom:1px solid var(--line)}
.head{display:flex;align-items:center;gap:28px;min-height:64px}
.logo{display:flex;align-items:center;gap:10px;font-size:17px;font-weight:800;line-height:1.35}
.logo small{display:block;font-size:12px;font-weight:500;color:var(--muted)}
.logo img{width:44px;height:34px;object-fit:cover;border-radius:8px;border:1px solid var(--line)}
nav{display:flex;gap:22px;font-size:14px;font-weight:600;color:var(--muted)}
nav a{padding-block:6px}nav a:hover{color:var(--accent)}
.login{margin-inline-start:auto;font-size:14px;font-weight:700;color:var(--accent);border:1px solid var(--accent);border-radius:9px;padding:7px 16px;white-space:nowrap}
.login:hover{background:var(--accent-soft)}
.hero{display:grid;grid-template-columns:minmax(0,7fr) minmax(0,5fr);gap:48px;align-items:center;padding-block:56px 40px}
.eyebrow{font-size:13px;font-weight:700;color:var(--accent);letter-spacing:.02em;margin-bottom:14px}
h1{font-size:clamp(30px,3.6vw,44px);font-weight:850;line-height:1.45;max-width:16ch}
h1 em{font-style:normal;color:var(--accent)}
.lede{margin-top:16px;font-size:16.5px;color:var(--muted);max-width:52ch}
.cta-row{display:flex;flex-wrap:wrap;gap:12px;margin-top:26px}
.cta{display:inline-flex;align-items:center;min-height:46px;border-radius:10px;padding:10px 22px;font-size:15px;font-weight:750;background:var(--accent);color:#fff}
.cta:hover{background:#095a3f}
.cta-ghost{background:transparent;color:var(--accent);border:1px solid var(--line)}
.cta-ghost:hover{background:var(--accent-soft)}
.benefits{list-style:none;margin:26px 0 0;padding:18px 0 0;border-top:1px solid var(--line);display:grid;gap:8px;font-size:14px;color:var(--muted)}
.benefits li{display:flex;gap:9px;align-items:baseline}
.benefits svg{flex:none;color:var(--accent);transform:translateY(3px)}
.hero-side{justify-self:end;width:min(400px,100%)}
.examples{border-block:1px solid var(--line)}
.examples-in{display:grid;grid-template-columns:repeat(3,1fr)}
.examples button{background:none;color:var(--ink);text-align:start;font-size:14.5px;font-weight:600;line-height:1.7;padding:18px 20px;min-height:52px;border-radius:0;display:flex;gap:10px;align-items:center}
.examples button+button{border-inline-start:1px solid var(--line)}
.examples button:hover{background:var(--accent-soft);color:var(--accent)}
.examples b{margin-inline-start:auto;color:var(--accent);font-size:18px}
.notice{margin-block:28px;background:#fdf3d8;border:1px solid #e3c878;border-radius:12px;padding:20px 22px}
.notice h2{font-size:17px;font-weight:800;color:var(--warn);margin-bottom:6px}
.notice code{display:block;direction:ltr;text-align:left;background:var(--ink);color:#e9f6ee;border-radius:8px;padding:10px 14px;margin-top:12px;overflow-x:auto;font-size:13.5px}
section{padding-block:52px;scroll-margin-top:16px}
.sec-head{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:24px;align-items:baseline;margin-bottom:30px}
section h2{font-size:clamp(22px,2.4vw,29px);font-weight:850;line-height:1.5}
.sec-sub{color:var(--muted);max-width:58ch}
.rows{border-top:1px solid var(--line)}
.row{display:grid;grid-template-columns:56px minmax(0,4fr) minmax(0,7fr);gap:20px;padding-block:20px;border-bottom:1px solid var(--line);align-items:baseline}
.row .num{font-size:14px;font-weight:800;color:var(--accent)}
.row h3{font-size:16.5px;font-weight:800}
.row p{color:var(--muted);max-width:62ch}
.learn-grid{display:grid;grid-template-columns:minmax(0,7fr) minmax(0,5fr);gap:20px}
.learn-main{background:#fff;border:1px solid var(--line);border-radius:14px;padding:26px}
.learn-main img{width:100%;height:190px;object-fit:cover;border-radius:10px;border:1px solid var(--line);margin-bottom:18px}
.learn-stack{display:grid;gap:20px}
.learn-card{background:#fff;border:1px solid var(--line);border-radius:14px;padding:22px 24px}
.learn-grid h3{font-size:16.5px;font-weight:800;margin-bottom:6px}
.learn-grid p{color:var(--muted)}
.buy{background:#fff;border-block:1px solid var(--line)}
.buy-grid{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:36px;align-items:start}
.buy-notes{display:grid;gap:0;border-top:1px solid var(--line)}
.buy-note{display:grid;grid-template-columns:40px 1fr;gap:14px;padding-block:16px;border-bottom:1px solid var(--line);align-items:start}
.buy-note .ic{width:40px;height:40px;border-radius:11px;background:var(--accent-soft);color:var(--accent);display:grid;place-items:center}
.buy-note h3{font-size:15.5px;font-weight:800;margin-bottom:2px}
.buy-note p{color:var(--muted);font-size:14.5px}
.buy-cta{margin-top:20px}
.buy-panel{background:var(--paper);border:1px solid var(--line);border-radius:16px;padding:20px}
.buy-panel-head{display:flex;align-items:center;gap:10px;margin-bottom:16px}
.buy-panel-head img{width:40px;height:31px;object-fit:cover;border-radius:7px;border:1px solid var(--line)}
.buy-panel-head b{font-size:14.5px}
.sample-badge{margin-inline-start:auto;font-size:12px;font-weight:750;color:var(--warn);background:#fdf3d8;border:1px solid #e3c878;border-radius:999px;padding:2px 10px}
.msg{max-width:88%;border-radius:14px;padding:11px 14px;font-size:14.5px;line-height:1.75;margin-bottom:10px}
.msg-user{background:var(--accent);color:#fff;margin-inline-start:auto;border-end-end-radius:4px}
.msg-bot{background:#fff;border:1px solid var(--line);border-end-start-radius:4px}
.chips{display:flex;flex-wrap:wrap;gap:8px;margin:4px 0 14px}
.chips span{font-size:13px;font-weight:650;color:var(--accent);background:var(--accent-soft);border-radius:999px;padding:5px 12px}
.catalog{background:#fff;border:1px solid var(--line);border-radius:13px;padding:16px;display:grid;grid-template-columns:76px 1fr;gap:16px;align-items:center}
.catalog img{width:76px;height:58px;object-fit:cover;border-radius:9px;border:1px solid var(--line)}
.catalog h3{font-size:15.5px;font-weight:800}
.catalog dl{display:grid;gap:3px;margin:6px 0 0;font-size:13.5px;text-align:start}
.catalog dd{margin:0}
.catalog dl div{display:flex;flex-wrap:wrap;gap:4px 10px}
.catalog dt{color:var(--muted)}
.catalog dd{font-weight:750}
.safety-grid{display:grid;grid-template-columns:minmax(0,6fr) minmax(0,6fr);gap:20px}
.safety-warn{background:#fdf3d8;color:#5c4300;border-radius:16px;padding:26px}
.safety-warn .ic{width:48px;height:48px;border-radius:13px;background:#f3dfae;color:#8a5a00;display:grid;place-items:center;margin-bottom:14px}
.safety-warn h3{font-size:18px;font-weight:850;margin-bottom:6px}
.safety-warn p{color:#6d5518}
.safety-stack{display:grid;gap:20px}
.safety-card{border:1px solid #ffffff2b;border-radius:16px;padding:22px 24px}
.safety-card h3{color:#fff;font-size:16px;font-weight:800;margin-bottom:5px}
.safety-card p{color:#b9d2c5;font-size:14.5px}
.handoff{display:flex;flex-wrap:wrap;align-items:center;gap:10px;margin-top:14px;font-size:13.5px;font-weight:700}
.handoff span{border:1px solid #ffffff38;border-radius:999px;padding:5px 13px;color:#dcebe2}
.handoff i{font-style:normal;color:#7fd6ae}
.faq-wrap{display:grid;grid-template-columns:minmax(0,4fr) minmax(0,8fr);gap:36px;align-items:start}
.faq-side p{color:var(--muted);margin-top:10px;max-width:34ch}
.faq-side .cta{margin-top:18px}
.faq-grid{display:grid;gap:12px}
.faq-grid details{background:#fff;border:1px solid var(--line);border-radius:13px;padding:2px 18px}
.faq-grid summary{list-style:none;display:flex;align-items:center;gap:12px}
.faq-grid summary::-webkit-details-marker{display:none}
.faq-grid summary::after{content:"+";margin-inline-start:auto;color:var(--accent);font-size:20px;font-weight:700;line-height:1}
.faq-grid details[open] summary::after{content:"−"}
.final{grid-template-columns:minmax(0,7fr) minmax(0,5fr);border-inline-start:5px solid var(--accent)}
.final-asks{display:grid;gap:10px}
.final-asks span{font-size:13px;font-weight:750;color:var(--accent)}
.final-asks button{background:#fff;border:1px solid var(--line);border-radius:11px;text-align:start;font-size:14.5px;font-weight:650;color:var(--ink);padding:12px 16px;min-height:48px;display:flex;align-items:center;gap:10px}
.final-asks button:hover{border-color:var(--accent);color:var(--accent)}
.final-asks b{margin-inline-start:auto;color:var(--accent)}
footer{padding-block:40px 92px}
footer li a{display:inline-block;padding-block:3px}
.foot-contact{background:#ffffff12;border:1px solid #ffffff24;border-radius:13px;padding:16px 18px}
.foot-contact li{overflow-wrap:anywhere}
.safety{background:var(--ink);color:#dcebe2}
.safety h2{color:#fff}.safety .sec-sub{color:#a9c4b6}
.safety .rows{border-top-color:#ffffff2b}
.safety .row{border-bottom-color:#ffffff2b}
.safety .row p{color:#b9d2c5}.safety .num{color:#7fd6ae}
summary{cursor:pointer;font-weight:750;font-size:15.5px;padding-block:12px;min-height:48px}
details p{color:var(--muted);padding-bottom:16px}
.final{display:grid;gap:28px;align-items:center;border:1px solid var(--line);border-radius:16px;background:var(--accent-soft);padding:34px 36px;margin-bottom:64px}
.final h2{font-size:clamp(21px,2.2vw,27px);font-weight:850;line-height:1.5}
.final p{color:var(--muted);margin-top:8px;max-width:52ch}
footer{background:var(--ink);color:#b9d2c5;font-size:14px}
.foot-grid{display:grid;grid-template-columns:2.2fr 1fr 1fr 1.2fr;gap:36px}
footer h3{color:#fff;font-size:15px;font-weight:800;margin-bottom:12px}
footer ul{list-style:none;margin:0;padding:0;display:grid;gap:8px}
footer a:hover{color:#7fd6ae;text-decoration:underline}
.foot-logo{display:flex;align-items:center;gap:10px;color:#fff;font-size:17px;font-weight:800;margin-bottom:10px}
.foot-logo img{width:44px;height:34px;object-fit:cover;border-radius:8px}
.foot-legal{border-top:1px solid #ffffff2b;margin-top:34px;padding-top:18px;font-size:13px;display:flex;flex-wrap:wrap;gap:6px 28px}
@media(max-width:900px){
.hero{grid-template-columns:1fr;gap:34px;padding-block:38px 30px}
.hero-side{justify-self:start}
.sec-head{grid-template-columns:1fr;gap:8px}
.learn-grid{grid-template-columns:1fr}
.buy-grid,.safety-grid,.faq-wrap{grid-template-columns:1fr}
.buy-panel{order:-1}
.final{grid-template-columns:1fr;padding:28px 24px}
.foot-grid{grid-template-columns:1fr 1fr}
}
@media(max-width:640px){
.wrap{padding-inline:18px}
.head{flex-wrap:wrap;gap:10px 16px;padding-block:12px}
nav{order:3;width:100%;gap:18px;overflow-x:auto;padding-bottom:4px;font-size:13.5px}
h1{font-size:29px}
.examples-in{grid-template-columns:1fr}
.examples button+button{border-inline-start:0;border-top:1px solid var(--line)}
.row{grid-template-columns:38px 1fr;gap:6px 14px}
.row p{grid-column:2}
section{padding-block:40px}
.foot-grid{grid-template-columns:1fr}
.catalog{grid-template-columns:60px 1fr;gap:12px}
.catalog img{width:60px;height:48px}
.msg{max-width:96%}
}
@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}}
</style>
<header><div class="wrap head"><a class="logo" href="/sewing"><img src="/sewing-assets/machine.svg" alt=""><span>{{ __('sewing.title') }}<small>{{ __('sewing.tagline') }}</small></span></a>
<nav><a href="#troubleshoot">{{ __('sewing.nav_troubleshoot') }}</a><a href="#learn">{{ __('sewing.nav_learn') }}</a><a href="#buy">{{ __('sewing.nav_buy') }}</a><a href="#faq">{{ __('sewing.nav_faq') }}</a></nav>
<a class="login" href="/admin">{{ __('sewing.panel_login') }}</a></div></header>

<div class="wrap hero"><div>
<p class="eyebrow">{{ __('sewing.tagline') }}</p>
<h1>{{ __('sewing.hero_title_1') }} <em>{{ __('sewing.hero_title_2') }}</em> {{ __('sewing.hero_title_3') }}</h1>
<p class="lede">{{ __('sewing.hero_sub') }}</p>
@if($bot && $bot->enabled)<div class="cta-row"><button class="cta" data-ask="">{{ __('sewing.hero_cta') }}</button><a class="cta cta-ghost" href="#troubleshoot">{{ __('sewing.nav_troubleshoot') }}</a></div>@endif
<ul class="benefits">@foreach(['hero_b1','hero_b2','hero_b3'] as $b)<li><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M8.5 12.5 11 15l4.5-5.5"/></svg>{{ __('sewing.'.$b) }}</li>@endforeach</ul>
</div><div class="hero-side">@include('partials.sewing-hero-animation')</div></div>

@if($bot && $bot->enabled)
<div class="examples"><div class="wrap examples-in">@foreach([__('sewing.ask1'),__('sewing.ask2'),__('sewing.ask3')] as $item)<button data-ask="{{$item}}">{{$item}}<b aria-hidden="true">‹</b></button>@endforeach</div></div>
@else
<div class="wrap"><div class="notice"><h2>{{ __('sewing.bot_missing_title') }}</h2><p>{{ __('sewing.bot_missing_body') }}</p><code>{{ __('sewing.bot_missing_cmd') }}</code></div></div>
@endif

<section id="troubleshoot"><div class="wrap">
<div class="sec-head"><h2>{{ __('sewing.trouble_title') }}</h2><p class="sec-sub">{{ __('sewing.trouble_sub') }}</p></div>
<div class="rows">@foreach(['t1','t2','t3'] as $i => $k)<article class="row"><span class="num">{{ $i + 1 }}</span><h3>{{ __('sewing.'.$k.'_t') }}</h3><p>{{ __('sewing.'.$k.'_d') }}</p></article>@endforeach</div>
</div></section>

<section id="learn"><div class="wrap">
<div class="sec-head"><h2>{{ __('sewing.learn_title') }}</h2><p class="sec-sub">{{ __('sewing.learn_sub') }}</p></div>
<div class="learn-grid">
<article class="learn-main"><img src="/sewing-assets/machine.svg" alt=""><h3>{{ __('sewing.l1_t') }}</h3><p>{{ __('sewing.l1_d') }}</p></article>
<div class="learn-stack">
<article class="learn-card"><h3>{{ __('sewing.l2_t') }}</h3><p>{{ __('sewing.l2_d') }}</p></article>
<article class="learn-card"><h3>{{ __('sewing.l3_t') }}</h3><p>{{ __('sewing.l3_d') }}</p></article>
</div></div>
</div></section>

<section id="buy" class="buy"><div class="wrap">
<div class="sec-head"><h2>{{ __('sewing.buy_title') }}</h2><p class="sec-sub">{{ __('sewing.buy_sub') }}</p></div>
<div class="buy-grid">
<div><div class="buy-notes">
<article class="buy-note"><span class="ic"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h4"/></svg></span><div><h3>{{ __('sewing.buy1_t') }}</h3><p>{{ __('sewing.buy1_d') }}</p></div></article>
<article class="buy-note"><span class="ic"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 20c6-1 14-9 16-16-7 2-15 10-16 16Z"/><path d="M4 20c3-6 8-11 14-14"/></svg></span><div><h3>{{ __('sewing.buy2_t') }}</h3><p>{{ __('sewing.buy2_d') }}</p></div></article>
<article class="buy-note"><span class="ic"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span><div><h3>{{ __('sewing.buy3_t') }}</h3><p>{{ __('sewing.buy3_d') }}</p></div></article>
</div>
@if($bot && $bot->enabled)<button class="cta buy-cta" data-ask="{{ __('sewing.ask3') }}">{{ __('sewing.buy_cta') }}</button>@endif
</div>
<div class="buy-panel" role="img" aria-label="{{ __('sewing.buy_panel_label') }}">
<div class="buy-panel-head"><img src="/sewing-assets/machine.svg" alt=""><b>{{ __('sewing.title') }}</b><span class="sample-badge">{{ __('sewing.sample_label') }}</span></div>
<p class="msg msg-user">{{ __('sewing.buy_chat_q') }}</p>
<p class="msg msg-bot">{{ __('sewing.buy_chat_a') }}</p>
<div class="chips"><span>{{ __('sewing.buy_chip_budget') }}</span><span>{{ __('sewing.buy_chip_fabric') }}</span><span>{{ __('sewing.buy_chip_use') }}</span></div>
<div class="catalog"><img src="/sewing-assets/machine.svg" alt=""><div>
<h3>{{ __('sewing.buy_catalog_model') }}</h3>
<dl>
<div><dt>{{ __('sewing.buy_price_label') }}</dt><dd>{{ __('sewing.buy_price_value') }}</dd></div>
<div><dt>{{ __('sewing.buy_checked_label') }}</dt><dd>{{ __('sewing.buy_checked_value') }}</dd></div>
</dl></div></div>
</div>
</div>
</div></section>

<section id="safety" class="safety"><div class="wrap">
<div class="sec-head"><h2>{{ __('sewing.safety_title') }}</h2><p class="sec-sub">{{ __('sewing.safety_sub') }}</p></div>
<div class="safety-grid">
<article class="safety-warn"><span class="ic"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M13 2 4 14h6l-1 8 9-12h-6l1-8Z"/></svg></span><h3>{{ __('sewing.s1_t') }}</h3><p>{{ __('sewing.s1_d') }}</p></article>
<div class="safety-stack">
<article class="safety-card"><h3>{{ __('sewing.s2_t') }}</h3><p>{{ __('sewing.s2_d') }}</p></article>
<article class="safety-card"><h3>{{ __('sewing.s3_t') }}</h3><p>{{ __('sewing.s3_d') }}</p>
<div class="handoff"><span>{{ __('sewing.safety_handoff_from') }}</span><i aria-hidden="true">←</i><span>{{ __('sewing.safety_handoff_to') }}</span><span>{{ __('sewing.safety_handoff_note') }}</span></div>
</article>
</div>
</div>
</div></section>

<section id="faq"><div class="wrap faq-wrap">
<div class="faq-side"><h2>{{ __('sewing.faq_title') }}</h2><p>{{ __('sewing.faq_sub') }}</p>
@if($bot && $bot->enabled)<button class="cta cta-ghost" data-ask="">{{ __('sewing.faq_cta') }}</button>@endif
</div>
<div class="faq-grid">@foreach([1,2,3,4] as $n)<details><summary>{{ __('sewing.faq_q'.$n) }}</summary><p>{{ __('sewing.faq_a'.$n) }}</p></details>@endforeach</div>
</div></section>

<div class="wrap"><div class="final"><div><h2>{{ __('sewing.final_title') }}</h2><p>{{ __('sewing.final_sub') }}</p>
@if($bot && $bot->enabled)<div class="cta-row"><button class="cta" data-ask="">{{ __('sewing.final_cta') }}</button></div>@else<div class="cta-row"><a class="cta" href="/admin">{{ __('sewing.panel_login') }}</a></div>@endif
</div>
@if($bot && $bot->enabled)<div class="final-asks"><span>{{ __('sewing.final_ask_label') }}</span>
<button data-ask="{{ __('sewing.ask1') }}">{{ __('sewing.ask1') }}<b aria-hidden="true">‹</b></button>
<button data-ask="{{ __('sewing.ask3') }}">{{ __('sewing.ask3') }}<b aria-hidden="true">‹</b></button>
</div>@endif
</div></div>

<footer><div class="wrap">
<div class="foot-grid">
<div><div class="foot-logo"><img src="/sewing-assets/machine.svg" alt="">{{ __('sewing.title') }}</div><p>{{ __('sewing.footer_about') }}</p></div>
<div><h3>{{ __('sewing.footer_sections') }}</h3><ul><li><a href="#troubleshoot">{{ __('sewing.nav_troubleshoot') }}</a></li><li><a href="#learn">{{ __('sewing.nav_learn') }}</a></li><li><a href="#buy">{{ __('sewing.nav_buy') }}</a></li><li><a href="#faq">{{ __('sewing.nav_faq') }}</a></li></ul></div>
<div><h3>{{ __('sewing.footer_product') }}</h3><ul><li><a href="/admin">{{ __('sewing.footer_panel') }}</a></li><li><a href="/">{{ __('sewing.footer_main') }}</a></li></ul></div>
<div class="foot-contact"><h3>{{ __('sewing.footer_contact') }}</h3><ul><li>{{ $bot?->business_name ?: __('sewing.sample_label') }}</li><li>{{ $bot?->support_phone ?: __('sewing.sample_label') }}</li></ul></div>
</div>
<div class="foot-legal"><p>{{ __('sewing.footer_legal') }}</p><p>© {{ __('sewing.title') }} — {{ __('sewing.footer_rights') }}</p></div>
</div></footer>
@if($bot && $bot->enabled)<script src="/embed/{{ $bot->id }}/widget.js"></script>
<script>document.querySelectorAll('[data-ask]').forEach(el=>el.onclick=()=>window.Dadban?.open(el.dataset.ask))</script>@endif
</html>
