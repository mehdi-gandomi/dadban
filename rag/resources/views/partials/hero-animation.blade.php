<!-- Dadban hero animation: silent looping product story (sources -> settings -> services -> connect -> cited chat -> human handoff -> channels). Pure CSS/JS, deterministic clock: window.__dhRender(tSeconds). -->
<div class="dh-stage" dir="rtl" role="img" aria-label="{{ __('ui.landing.hero_aria') }}">
<style>
@font-face{font-family:v;src:url('/fonts/vazir.woff2') format('woff2-variations');font-weight:100 900;font-display:swap}.dh-stage{container-type:inline-size;position:relative;width:min(520px,100%);aspect-ratio:5/6;margin:auto;border-radius:36px;overflow:hidden;background:#0a4a36;font-family:v,Vazirmatn,"Noto Kufi Arabic",Tahoma,sans-serif;color:#063c30;box-shadow:0 30px 70px -25px rgba(3,55,39,.45);isolation:isolate}
.dh-stage *{box-sizing:border-box;margin:0;padding:0}
.dh-bg{position:absolute;inset:0;opacity:0}
.dh-bg1{background:linear-gradient(160deg,#0b5a41,#033727 70%)}
.dh-bg2{background:linear-gradient(160deg,#fdf8ef,#e9f6ee)}
.dh-bg3{background:linear-gradient(160deg,#0e6b4d,#07402e 75%)}
.dh-bg4{background:linear-gradient(160deg,#fdf8ef,#e4f3ea)}
.dh-bg5{background:linear-gradient(165deg,#f4fbf6,#e2f2e7)}
.dh-bg6{background:linear-gradient(160deg,#0b5a41,#033727 70%)}
.dh-bg7{background:linear-gradient(160deg,#fdf8ef,#e9f6ee)}
.dh-stripes{position:absolute;inset:0;background:repeating-linear-gradient(90deg,rgba(255,255,255,.045) 0 46px,transparent 46px 92px)}
.dh-scene{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:18px;padding:7%;opacity:0;pointer-events:none}
.dh-card{background:#fff;border-radius:26px;box-shadow:0 24px 50px -18px rgba(3,55,39,.35);padding:26px;width:min(400px,92%)}
.dh-card h3{font-size:21px;font-weight:900;display:flex;align-items:center;gap:10px;margin-bottom:18px}
.dh-ic{width:38px;height:38px;border-radius:12px;background:#e2f5ea;color:#0a6b4a;display:grid;place-items:center;flex:none}
.dh-ic svg{width:21px;height:21px}
.dh-add{border:2px dashed #9fd8ba;border-radius:16px;padding:15px;text-align:center;color:#0a6b4a;font-weight:800;font-size:16px;background:#f4fbf6}
.dh-src{display:flex;align-items:center;gap:12px;background:#f4fbf6;border:1px solid #d8ecdf;border-radius:16px;padding:13px 15px;margin-top:14px}
.dh-src b{font-size:15.5px;display:block;line-height:1.6}
.dh-src small{color:#5d7a6e;font-size:12.5px}
.dh-chip{margin-inline-start:auto;background:#e2f5ea;color:#0a6b4a;border-radius:99px;padding:3px 11px;font-size:12px;font-weight:800;flex:none}
.dh-prog{margin-top:16px}
.dh-prog .dh-pl{display:flex;justify-content:space-between;font-size:13px;color:#5d7a6e;font-weight:700;margin-bottom:7px}
.dh-bar{height:10px;border-radius:99px;background:#e6efe9;overflow:hidden}
.dh-bar i{display:block;height:100%;width:0;border-radius:99px;background:linear-gradient(90deg,#53cd9b,#0a8a5c)}
.dh-done{display:flex;align-items:center;gap:9px;margin-top:15px;color:#0a8a5c;font-weight:900;font-size:15px}
.dh-check{width:26px;height:26px;border-radius:50%;background:#12b76a;color:#fff;display:grid;place-items:center;flex:none}
.dh-check svg{width:15px;height:15px}
.dh-row{margin-bottom:20px}
.dh-row:last-child{margin-bottom:2px}
.dh-lab{font-size:14.5px;font-weight:800;margin-bottom:10px;display:flex;justify-content:space-between}
.dh-lab span{color:#0a8a5c}
.dh-slider{position:relative;height:8px;border-radius:99px;background:linear-gradient(90deg,#53cd9b,#eeb141)}
.dh-knob{position:absolute;top:50%;width:26px;height:26px;border-radius:50%;background:#fff;border:3px solid #0a6b4a;box-shadow:0 4px 12px rgba(3,55,39,.3);transform:translate(50%,-50%)}
.dh-seg{display:flex;background:#eef4f0;border-radius:14px;padding:4px;gap:4px}
.dh-seg div{flex:1;text-align:center;padding:8px 0;border-radius:11px;font-size:14.5px;font-weight:800;color:#5d7a6e}
.dh-seg .dh-on{background:#0a6b4a;color:#fff;box-shadow:0 6px 14px -6px rgba(10,107,74,.7)}
.dh-tgl{display:flex;align-items:center;gap:12px;padding:11px 0;border-top:1px solid #eef4f0;font-size:15px;font-weight:750}
.dh-sw{margin-inline-start:auto;width:52px;height:30px;border-radius:99px;background:#d7e2db;position:relative;flex:none}
.dh-sw i{position:absolute;top:3px;inset-inline-start:3px;width:24px;height:24px;border-radius:50%;background:#fff;box-shadow:0 2px 7px rgba(3,55,39,.3)}
.dh-sw.dh-on{background:#12b76a}
.dh-prov{display:flex;align-items:center;gap:13px;border:2px solid #e6efe9;border-radius:17px;padding:13px 16px;margin-bottom:11px;font-weight:850;font-size:16px;background:#fff}
.dh-prov small{display:block;color:#5d7a6e;font-weight:650;font-size:12.5px}
.dh-prov .dh-dot{margin-inline-start:auto;width:24px;height:24px;border-radius:50%;border:2.5px solid #cfe0d6;display:grid;place-items:center;color:#fff;flex:none}
.dh-prov.dh-sel{border-color:#12b76a;background:#f2fbf5}
.dh-prov.dh-sel .dh-dot{background:#12b76a;border-color:#12b76a}
.dh-logo{width:42px;height:42px;border-radius:13px;display:grid;place-items:center;color:#fff;font-weight:950;font-size:17px;flex:none}
.dh-connect{display:flex;align-items:center;gap:6%;width:min(430px,96%)}
.dh-node{flex:1;background:#fff;border-radius:24px;box-shadow:0 24px 50px -18px rgba(3,55,39,.3);padding:24px 12px;text-align:center;font-weight:900;font-size:15.5px}
.dh-node .dh-big{width:66px;height:66px;margin:0 auto 12px;border-radius:20px;display:grid;place-items:center}
.dh-node .dh-big svg{width:36px;height:36px}
.dh-sync{width:64px;height:64px;flex:none;position:relative}
.dh-sync .dh-ring{position:absolute;inset:0;color:#0a8a5c}
.dh-sync .dh-ok{position:absolute;inset:6px;border-radius:50%;background:#12b76a;color:#fff;display:grid;place-items:center;box-shadow:0 14px 30px -10px rgba(18,183,106,.8)}
.dh-sync .dh-ok svg{width:30px;height:30px}
.dh-cap{font-size:19px;font-weight:950;color:#07402e;background:rgba(255,255,255,.75);padding:8px 22px;border-radius:99px}
.dh-chat{width:min(410px,94%);display:flex;flex-direction:column;gap:13px}
.dh-bubble{min-width:0;max-width:86%;padding:13px 17px;border-radius:21px;font-size:15.5px;line-height:1.85;box-shadow:0 14px 32px -16px rgba(3,55,39,.35)}
.dh-user{align-self:flex-start;background:#0a6b4a;color:#fff;border-bottom-right-radius:6px;font-weight:750}
.dh-bot{align-self:flex-end;background:#fff;border-bottom-left-radius:6px;width:94%;max-width:94%}
.dh-bot .dh-who{display:flex;align-items:center;gap:8px;font-size:12.5px;font-weight:900;color:#0a8a5c;margin-bottom:6px}
.dh-cite{margin-top:13px;border:1.8px solid #9fd8ba;background:linear-gradient(160deg,#f2fbf5,#e4f6ec);border-radius:17px;padding:13px 15px;position:relative;overflow:hidden}
.dh-cite:before{content:'';position:absolute;inset-inline-start:0;top:0;bottom:0;width:5px;background:#12b76a}
.dh-cite b{font-size:14.5px;color:#07402e;display:flex;align-items:center;gap:8px}
.dh-cite b svg{width:16px;height:16px;color:#0a8a5c;flex:none}
.dh-cite p{font-size:13px;color:#48665a;line-height:1.8;margin-top:5px}
.dh-cite .dh-full{color:#0a8a5c;font-weight:900;font-size:13px;margin-top:7px;display:inline-block}
.dh-input{display:flex;align-items:center;gap:11px;background:#fff;border-radius:99px;padding:9px 10px 9px 20px;box-shadow:0 18px 40px -16px rgba(3,55,39,.35);font-size:15px;font-weight:700;min-height:56px;width:min(410px,94%)}
.dh-send{width:40px;height:40px;border-radius:50%;background:#0a6b4a;color:#fff;display:grid;place-items:center;flex:none}
.dh-send svg{width:19px;height:19px;transform:scaleX(-1)}
.dh-caret{display:inline-block;width:2px;height:19px;background:#0a8a5c;vertical-align:-3px}
.dh-dots{display:flex;gap:6px;padding:4px 2px}
.dh-dots i{width:9px;height:9px;border-radius:50%;background:#9fd8ba}
.dh-inbox-row{display:flex;align-items:center;gap:12px;padding:12px 2px;border-top:1px solid #eef4f0}
.dh-ava{width:44px;height:44px;border-radius:50%;background:linear-gradient(145deg,#53cd9b,#0a6b4a);color:#fff;display:grid;place-items:center;font-weight:950;flex:none}
.dh-inbox-row b{font-size:15px;display:block}
.dh-inbox-row small{color:#5d7a6e;font-size:12.5px}
.dh-badge{margin-inline-start:auto;background:#fff4d6;color:#9a6b00;border-radius:99px;padding:4px 12px;font-size:12px;font-weight:900;flex:none}
.dh-badge.dh-green{background:#e2f5ea;color:#0a8a5c}
.dh-voice{display:flex;align-items:center;gap:11px;background:#f4fbf6;border:1px solid #d8ecdf;border-radius:16px;padding:12px 15px;margin-top:6px;font-size:13.5px;font-weight:800;color:#48665a}
.dh-wave{display:flex;align-items:center;gap:3px;direction:ltr}
.dh-wave i{width:4px;border-radius:99px;background:#12b76a}
.dh-orbit{position:relative;width:min(400px,88%);aspect-ratio:1}
.dh-orbit .dh-center{position:absolute;inset:31%;background:#0a4a36;border-radius:32%;display:grid;place-items:center;color:#eeb141;box-shadow:0 26px 55px -18px rgba(3,55,39,.55)}
.dh-orbit .dh-center svg{width:56%;height:56%}
.dh-orbit .dh-track{position:absolute;inset:4%;border:2px dashed #bfe3d0;border-radius:50%}
.dh-chan{position:absolute;width:86px;margin:-43px 0 0 -43px;background:#fff;border-radius:19px;box-shadow:0 16px 36px -14px rgba(3,55,39,.35);padding:11px 4px 9px;text-align:center;font-size:13px;font-weight:900}
.dh-chan .dh-ci{width:36px;height:36px;margin:0 auto 5px;border-radius:12px;display:grid;place-items:center;color:#fff}
.dh-chan .dh-ci svg{width:20px;height:20px}
.dh-cursor{position:absolute;width:30px;height:30px;z-index:9;filter:drop-shadow(0 4px 8px rgba(0,0,0,.35));pointer-events:none}
.dh-click{position:absolute;width:46px;height:46px;border-radius:50%;border:3px solid rgba(18,183,106,.85);z-index:8;pointer-events:none;transform:translate(-50%,-50%)}
.dh-dots-nav{position:absolute;bottom:16px;inset-inline:0;display:flex;justify-content:center;gap:7px;z-index:9}
.dh-dots-nav i{width:8px;height:8px;border-radius:99px;background:rgba(127,160,145,.45)}
.dh-dots-nav i.dh-on{width:24px;background:#12b76a}
@media (max-width:480px){.dh-stage{aspect-ratio:4/5}}
@container (max-width:430px){.dh-chat{gap:9px}.dh-cite{padding:10px 12px;margin-top:9px}.dh-scene{padding:5%;gap:12px}.dh-card{padding:18px;border-radius:21px}.dh-card h3{font-size:17px;margin-bottom:13px}.dh-bubble{font-size:13px;padding:10px 13px;line-height:1.75}.dh-cite b{font-size:12.5px}.dh-cite p{font-size:11.5px}.dh-input{font-size:13px;min-height:48px}.dh-src b{font-size:13.5px}.dh-prov{font-size:14px;padding:10px 13px}.dh-tgl{font-size:13.5px;padding:8px 0}.dh-cap{font-size:15px}.dh-node{font-size:13.5px;padding:17px 8px}.dh-chan{width:68px;margin:-34px 0 0 -34px;font-size:11px;padding:8px 2px 7px}.dh-chan .dh-ci{width:30px;height:30px}}
</style>

<div class="dh-bg dh-bg1"></div><div class="dh-bg dh-bg2"></div><div class="dh-bg dh-bg3"></div><div class="dh-bg dh-bg4"></div><div class="dh-bg dh-bg5"></div><div class="dh-bg dh-bg6"></div><div class="dh-bg dh-bg7"></div>
<div class="dh-stripes"></div>

<!-- 1 sources -->
<section class="dh-scene" data-s="0"><div class="dh-card">
<h3><span class="dh-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V4H6.5A2.5 2.5 0 0 0 4 6.5Z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/></svg></span>{{ __('ui.landing.hero_sources') }}</h3>
<div class="dh-add" id="dh-add">+ {{ __('ui.landing.hero_add_source') }}</div>
<div class="dh-src" id="dh-src"><span class="dh-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10 14a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1.5 1.5"/><path d="M14 10a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7L12.5 19"/></svg></span><span><b>{{ __('ui.landing.hero_law_name') }}</b><small>qavanin.ir</small></span><span class="dh-chip">{{ __('ui.landing.hero_link') }}</span></div>
<div class="dh-prog" id="dh-prog"><div class="dh-pl"><span>{{ __('ui.landing.hero_embedding') }}</span><span id="dh-pct">٪۰</span></div><div class="dh-bar"><i id="dh-bar"></i></div></div>
<div class="dh-done" id="dh-done"><span class="dh-check"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round"><path d="M4 12.5 9.5 18 20 6.5"/></svg></span>{{ __('ui.landing.hero_ready') }}</div>
</div></section>

<!-- 2 settings -->
<section class="dh-scene" data-s="1"><div class="dh-card">
<h3><span class="dh-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h10M18 7h2M4 17h4M12 17h8"/><circle cx="16" cy="7" r="2.4"/><circle cx="10" cy="17" r="2.4"/></svg></span>{{ __('ui.landing.hero_settings') }}</h3>
<div class="dh-row"><div class="dh-lab">{{ __('ui.landing.hero_accuracy') }}<span>{{ __('ui.landing.hero_creativity') }}</span></div><div class="dh-slider"><div class="dh-knob" id="dh-knob"></div></div></div>
<div class="dh-row"><div class="dh-lab">{{ __('ui.landing.hero_tone') }}</div><div class="dh-seg"><div id="dh-tone-f">{{ __('ui.landing.hero_formal') }}</div><div id="dh-tone-fr">{{ __('ui.landing.hero_friendly') }}</div><div>{{ __('ui.landing.hero_short') }}</div></div></div>
<div class="dh-tgl">{{ __('ui.landing.hero_only_sources') }}<span class="dh-sw" id="dh-sw1"><i></i></span></div>
<div class="dh-tgl">{{ __('ui.landing.hero_show_cites') }}<span class="dh-sw" id="dh-sw2"><i></i></span></div>
</div></section>

<!-- 3 services -->
<section class="dh-scene" data-s="2"><div class="dh-card">
<h3><span class="dh-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 3l1.8 4.6L18.5 9l-4.7 1.4L12 15l-1.8-4.6L5.5 9l4.7-1.4Z"/><path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9Z"/></svg></span>{{ __('ui.landing.hero_services') }}</h3>
<div class="dh-prov" id="dh-p1"><span class="dh-logo" style="background:#0a6b4a">A</span><span>AvalAI<small>{{ __('ui.landing.hero_chat_model') }}: deepseek-flash</small></span><span class="dh-dot"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.4" stroke-linecap="round"><path d="M4 12.5 9.5 18 20 6.5"/></svg></span></div>
<div class="dh-prov"><span class="dh-logo" style="background:#111827">O</span><span>OpenAI<small>gpt-4o-mini</small></span><span class="dh-dot"></span></div>
<div class="dh-prov"><span class="dh-logo" style="background:#eeb141;color:#5c3d00">🦙</span><span>Ollama<small>{{ __('ui.landing.hero_local') }} · bge-m3</small></span><span class="dh-dot"></span></div>
<div class="dh-src" style="margin-top:4px"><span class="dh-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="6" cy="6" r="2.6"/><circle cx="18" cy="8" r="2.6"/><circle cx="9" cy="18" r="2.6"/><path d="M8.3 7 15.6 7.7M7 8.4l1.2 7M16.4 10.3l-5 5.4"/></svg></span><span><b>{{ __('ui.landing.hero_embed_model') }}</b><small dir="ltr">text-embedding-3-small</small></span><span class="dh-chip">{{ __('ui.landing.hero_active') }}</span></div>
</div></section>

<!-- 4 connect -->
<section class="dh-scene" data-s="3">
<div class="dh-connect">
<div class="dh-node"><div class="dh-big" style="background:#e2f5ea;color:#0a6b4a"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.7 2.6 4 5.7 4 9s-1.3 6.4-4 9c-2.7-2.6-4-5.7-4-9s1.3-6.4 4-9Z"/></svg></div>{{ __('ui.landing.hero_your_site') }}</div>
<div class="dh-sync"><svg class="dh-ring" id="dh-ring" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round"><path d="M20 12a8 8 0 0 1-13.7 5.6M4 12a8 8 0 0 1 13.7-5.6"/><path d="M18.2 2.8v3.8h-3.8M5.8 21.2v-3.8h3.8"/></svg><span class="dh-ok" id="dh-ok"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M4 12.5 9.5 18 20 6.5"/></svg></span></div>
<div class="dh-node"><div class="dh-big" style="background:#0a4a36;color:#eeb141"><svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3.4" stroke-linecap="round"><path d="M32 6V57M17 57H47M7 16Q32 7 57 16M14 15L3 40H25ZM50 15L39 40H61Z"/><path fill="#eeb141" stroke="none" d="M3 40A11 9 0 0 0 25 40ZM39 40A11 9 0 0 0 61 40Z"/></svg></div>{{ __('ui.landing.hero_dadban_bot') }}</div>
</div>
<div class="dh-cap" id="dh-cap4">{{ __('ui.landing.hero_widget_active') }}</div>
</section>

<!-- 5 chat -->
<section class="dh-scene" data-s="4" style="justify-content:flex-end;padding-bottom:11%">
<div class="dh-chat">
<div class="dh-bubble dh-user" id="dh-q">{{ __('ui.landing.hero_question') }}</div>
<div class="dh-bubble dh-bot" id="dh-a"><div class="dh-who"><span class="dh-check" style="width:20px;height:20px"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 3v18M6 21h12M4 8Q12 4.5 20 8M7 7.5 3.5 15h7ZM17 7.5 13.5 15h7Z"/></svg></span>{{ __('ui.landing.hero_dadban') }}</div>
<div class="dh-dots" id="dh-typing"><i></i><i></i><i></i></div>
<div id="dh-answer"></div>
<div class="dh-cite" id="dh-cite"><b><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 3h9l5 5v13H6Z"/><path d="M14 3v6h6"/></svg>{{ __('ui.landing.hero_law_name') }} — {{ __('ui.landing.hero_article3') }}</b><p>{{ __('ui.landing.hero_cite_excerpt') }}</p><span class="dh-full">{{ __('ui.landing.hero_full_text') }} ↗</span></div>
</div>
</div>
<div class="dh-input" id="dh-input"><span class="dh-send"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M3 20.5v-6L14 12 3 9.5v-6L22 12Z"/></svg></span><span id="dh-typed"></span><span class="dh-caret" id="dh-caret"></span></div>
</section>

<!-- 6 handoff -->
<section class="dh-scene" data-s="5"><div class="dh-card">
<h3><span class="dh-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 5h16v11H9l-5 4Z"/></svg></span>{{ __('ui.landing.hero_inbox') }}</h3>
<div class="dh-inbox-row" style="border-top:0"><span class="dh-ava">س</span><span><b>{{ __('ui.landing.hero_customer') }}</b><small>{{ __('ui.landing.hero_handoff_sub') }}</small></span><span class="dh-badge" id="dh-badge1">{{ __('ui.landing.hero_needs_human') }}</span></div>
<div class="dh-voice" id="dh-voice"><span class="dh-send" style="width:34px;height:34px"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg></span><span class="dh-wave" id="dh-wave"></span><span>۰:۱۲</span><span class="dh-chip">{{ __('ui.landing.hero_transcribed') }}</span></div>
<div class="dh-inbox-row" id="dh-op"><span class="dh-ava" style="background:linear-gradient(145deg,#eeb141,#c98a12)">پ</span><span><b>{{ __('ui.landing.hero_operator') }}</b><small>{{ __('ui.landing.hero_operator_msg') }}</small></span><span class="dh-badge dh-green">{{ __('ui.landing.hero_took_over') }}</span></div>
</div></section>

<!-- 7 orbit -->
<section class="dh-scene" data-s="6">
<div class="dh-orbit" id="dh-orbit"><div class="dh-track"></div>
<div class="dh-center"><svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round"><path d="M32 6V57M17 57H47M7 16Q32 7 57 16M14 15L3 40H25ZM50 15L39 40H61Z"/><path fill="#eeb141" stroke="none" d="M3 40A11 9 0 0 0 25 40ZM39 40A11 9 0 0 0 61 40Z"/><circle cx="32" cy="12" r="4" fill="currentColor" stroke="none"/></svg></div>
</div>
<div class="dh-cap">{{ __('ui.landing.hero_everywhere') }}</div>
</section>

<div class="dh-click" id="dh-click"></div>
<svg class="dh-cursor" id="dh-cursor" viewBox="0 0 24 24"><path d="M5 3l14 7-6.2 1.8L9.5 18Z" fill="#111827" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"/></svg>
<div class="dh-dots-nav" id="dh-nav"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
</div>
<script>
(function(){
var stage=document.currentScript.previousElementSibling;
while(stage&&!stage.classList.contains('dh-stage'))stage=stage.previousElementSibling;
var $=function(id){return stage.querySelector('#'+id)};
var scenes=stage.querySelectorAll('.dh-scene'),bgs=stage.querySelectorAll('.dh-bg'),nav=stage.querySelectorAll('#dh-nav i');
var DUR=38,FA='۰۱۲۳۴۵۶۷۸۹';
function fa(n){return String(n).replace(/\d/g,function(d){return FA[d]})}
function clamp(v){return v<0?0:v>1?1:v}
function seg(t,a,b){return clamp((t-a)/(b-a))}
function ease(v){return 1-Math.pow(1-v,3)}
function back(v){var c=1.70158;return 1+(c+1)*Math.pow(v-1,3)+c*Math.pow(v-1,2)}
var bounds=[0,5.5,11,15.5,19.5,29,33,38];
function sceneOp(t,i){var a=bounds[i],b=bounds[i+1];return Math.min(seg(t,a,a+.55),1-seg(t,b-.55,b))}
function pop(el,v,dy){el.style.opacity=v;el.style.transform='translateY('+((1-ease(v))*(dy||26))+'px) scale('+(0.96+0.04*back(v))+')'}
function sw(el,v){el.classList.toggle('dh-on',v>.5);var k=el.querySelector('i');k.style.transform='translateX('+(-22*ease(v))+'px)'}
/* channels orbit */
var chans=[['{{ __('ui.landing.hero_telegram') }}','#229ed9','M21 4 3 11.2l5.4 2L10 19l3-3.4 4.6 3.4Z'],['{{ __('ui.landing.hero_bale') }}','#12b76a','M4 5h16v11H9l-5 4Z'],['{{ __('ui.landing.hero_whatsapp') }}','#25d366','M12 3a9 9 0 0 0-7.8 13.5L3 21l4.6-1.2A9 9 0 1 0 12 3Z'],['{{ __('ui.landing.hero_instagram') }}','#d62976','M7 3h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V7a4 4 0 0 1 4-4Z'],['{{ __('ui.landing.hero_website') }}','#0a6b4a','M4 5h16v12H4Z M9 21h6'],['{{ __('ui.landing.hero_phone') }}','#eeb141','M5 4h4l2 5-2.5 1.5a12 12 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 6a2 2 0 0 1 2-2Z']];
var orbit=$('dh-orbit'),chanEls=[];
chans.forEach(function(c){var d=document.createElement('div');d.className='dh-chan';d.innerHTML='<span class="dh-ci" style="background:'+c[1]+'"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="'+c[2]+'"/></svg></span>'+c[0];orbit.appendChild(d);chanEls.push(d)});
/* voice wave */
var wave=$('dh-wave'),heights=[8,14,20,11,24,16,9,19,13,22,10,15];
heights.forEach(function(h){var i=document.createElement('i');i.style.height=h+'px';wave.appendChild(i)});
var question='{{ __('ui.landing.hero_question') }}',answer='{{ __('ui.landing.hero_answer') }}';
/* cursor keyframes: t, x%, y% */
var keys=[[0,88,72],[1.15,50,42],[1.7,50,42],[3.4,66,66],[5.5,80,30],[6.6,30,47],[7.6,72,63],[8.8,72,74],[10,72,85],[11,82,26],[12.2,70,38],[13.4,70,38],[15.5,50,20],[17.5,50,46],[19.5,84,88],[21.8,16,88],[22.6,16,88],[26,50,60],[27.6,50,72],[29,84,30],[30.6,72,52],[33,50,86],[35,50,50],[38,88,72]];
var clicks=[1.25,6.7,7.7,8.9,10.1,12.3,22.7,27.7,30.7];
function cursorAt(t){
 for(var i=0;i<keys.length-1;i++){var a=keys[i],b=keys[i+1];
  if(t>=a[0]&&t<=b[0]){var v=ease(seg(t,a[0],b[0]));return[a[1]+(b[1]-a[1])*v,a[2]+(b[2]-a[2])*v]}}
 return[keys[keys.length-1][1],keys[keys.length-1][2]];
}
function render(t){
 t=((t%DUR)+DUR)%DUR;
 var active=0;
 for(var i=0;i<7;i++){var o=sceneOp(t,i);scenes[i].style.opacity=o;
  scenes[i].style.transform='scale('+(0.965+0.035*ease(seg(t,bounds[i],bounds[i]+.9)))+') translateY('+((1-ease(seg(t,bounds[i],bounds[i]+.9)))*22)+'px)';
  bgs[i].style.opacity=o;if(t>=bounds[i])active=i}
 for(var j=0;j<7;j++)nav[j].classList.toggle('dh-on',j===active);
 /* 1 sources */
 $('dh-add').style.opacity=1-0.55*seg(t,1.25,1.55);
 pop($('dh-src'),seg(t,1.5,2.0),18);
 var pv=ease(seg(t,2.1,4.2));
 $('dh-prog').style.opacity=seg(t,1.9,2.3)*(1-seg(t,4.5,4.9));
 $('dh-bar').style.width=(pv*100)+'%';$('dh-pct').textContent='٪'+fa(Math.round(pv*100));
 pop($('dh-done'),seg(t,4.35,4.8),14);
 /* 2 settings */
 $('dh-knob').style.right=(48-38*ease(seg(t,5.9,6.8)))+'%';
 $('dh-tone-f').className=seg(t,7.7,8.0)>.5?'dh-on':'';$('dh-tone-fr').className=seg(t,7.7,8.0)>.5?'':'dh-on';
 sw($('dh-sw1'),seg(t,8.9,9.3));sw($('dh-sw2'),seg(t,10.1,10.5));
 /* 3 services */
 $('dh-p1').classList.toggle('dh-sel',t>12.3);
 /* 4 connect */
 var ring=$('dh-ring'),ok=$('dh-ok'),rv=seg(t,15.8,17.6);
 ring.style.opacity=1-seg(t,17.5,17.9);ring.style.transform='rotate('+(rv*540)+'deg)';
 var okv=seg(t,17.6,18.1);ok.style.opacity=okv;ok.style.transform='scale('+back(okv)+')';
 pop($('dh-cap4'),seg(t,18.1,18.6),16);
 /* 5 chat */
 var typed=Math.floor(seg(t,19.9,22.4)*question.length);
 $('dh-typed').textContent=t<22.55?question.slice(0,typed):'';
 $('dh-caret').style.opacity=(t<22.55&&(Math.floor(t*2)%2===0))?1:0;
 pop($('dh-input'),1-seg(t,22.9,23.3),0);$('dh-input').style.display=t<23.4?'flex':'none';
 pop($('dh-q'),seg(t,22.6,23.1),18);
 pop($('dh-a'),seg(t,23.2,23.7),18);
 var typing=seg(t,23.4,23.7)*(1-seg(t,24.3,24.6));
 $('dh-typing').style.opacity=typing;$('dh-typing').style.display=typing>0?'flex':'none';
 var dots=$('dh-typing').children;
 for(var d=0;d<3;d++)dots[d].style.transform='translateY('+(-4*Math.max(0,Math.sin(t*7-d*1.1)))+'px)';
 var words=answer.split(' '),shown=Math.floor(seg(t,24.5,26.9)*words.length);
 $('dh-answer').textContent=words.slice(0,shown).join(' ');
 var cv=seg(t,27.0,27.7);pop($('dh-cite'),cv,30);
 $('dh-cite').style.boxShadow='0 0 0 '+(3+3*Math.sin(Math.max(0,t-27.7)*3.4)*seg(t,27.7,28.1)*(1-seg(t,28.4,29)))+'px rgba(18,183,106,.35),0 18px 38px -18px rgba(10,138,92,.55)';
 /* 6 handoff */
 pop($('dh-voice'),seg(t,29.7,30.2),16);
 pop($('dh-op'),seg(t,30.7,31.3),16);
 $('dh-badge1').style.opacity=1-seg(t,30.7,31.1);
 /* 7 orbit */
 var ov=seg(t,33.2,34.0),ang=(t-33)*14;
 chanEls.forEach(function(el,i){var a=(i*60+ang)*Math.PI/180,r=42;
  el.style.left=(50+r*Math.cos(a))+'%';el.style.top=(50+r*Math.sin(a))+'%';
  el.style.opacity=ov;el.style.transform='scale('+(0.7+0.3*back(clamp(ov*1.4-i*0.07)))+')'});
 /* cursor + clicks */
 var pos=cursorAt(t),cur=$('dh-cursor');
 cur.style.left='calc('+pos[0]+'% - 4px)';cur.style.top='calc('+pos[1]+'% - 2px)';
 cur.style.opacity=(t>33.4&&t<37.2)?0:1;
 var ringEl=$('dh-click'),best=0,bx=0,by=0;
 clicks.forEach(function(ct){var v=seg(t,ct,ct+.55);if(v>0&&v<1&&v>best){best=v;var p=cursorAt(ct);bx=p[0];by=p[1]}});
 ringEl.style.opacity=best?1-best:0;ringEl.style.left=bx+'%';ringEl.style.top=by+'%';
 ringEl.style.transform='translate(-50%,-50%) scale('+(0.4+best*1.5)+')';
}
window.__dhRender=render;window.__dhDuration=DUR;
var params=new URLSearchParams(location.search);
if(params.has('t')){render(parseFloat(params.get('t'))||0);return}
if(matchMedia('(prefers-reduced-motion: reduce)').matches){render(28.2);return}
var start=null,paused=0,last=0,visible=true;
new IntersectionObserver(function(e){visible=e[0].isIntersecting}).observe(stage);
function frame(ts){if(start===null){start=ts;last=ts}
 if(visible&&!document.hidden)paused+=0;else{start+=ts-last}
 last=ts;render((ts-start)/1000);requestAnimationFrame(frame)}
requestAnimationFrame(frame);
})();
</script>
