<div class="sh-stage" role="img" aria-label="{{ __('sewing.hero_scene_q') }}">
<style>
.sh-stage{width:min(500px,100%);background:linear-gradient(150deg,#0a4a36,#063c30 60%,#04291f);border-radius:34px;padding:22px;box-shadow:0 34px 70px -30px rgba(3,55,39,.55);color:#e9f6ee;overflow:hidden}
.sh-head{display:flex;align-items:center;gap:12px;margin-bottom:16px}
.sh-head img{width:64px;height:48px;object-fit:cover;border-radius:14px;background:#e7f6ee}
.sh-head b{font-size:18px}.sh-head small{display:block;color:#9fd8ba}
.sh-dot{margin-inline-start:auto;width:12px;height:12px;border-radius:50%;background:#53cd9b;box-shadow:0 0 0 5px #53cd9b33}
.sh-chat{display:grid;gap:12px;min-height:340px;align-content:start}
.sh-msg{max-width:92%;padding:13px 16px;border-radius:18px;font-weight:700;line-height:1.8;opacity:0;transform:translateY(14px);animation:sh-in .6s ease forwards}
.sh-q{margin-inline-start:auto;background:#18564c;color:#fff;border-end-end-radius:4px;animation-delay:.4s}
.sh-a{background:#f5f8f6;color:#063c30;border-end-start-radius:4px;animation-delay:1.6s}
.sh-a img{width:100%;border-radius:14px;margin-top:10px;display:block}
.sh-next{display:inline-block;margin-top:10px;background:#53cd9b;color:#063c30;border-radius:99px;padding:4px 16px;font-size:14px}
.sh-card{background:#fff;color:#063c30;border:1.8px solid #9fd8ba;border-radius:16px;padding:12px 16px;animation-delay:3.4s}
.sh-card b{color:#0a6b4a}
.sh-buy{background:#fdf3d8;color:#5b4305;border-end-start-radius:4px;animation-delay:5.2s}
@keyframes sh-in{to{opacity:1;transform:none}}
@media(prefers-reduced-motion:reduce){.sh-msg{animation:none;opacity:1;transform:none}}
</style>
<div class="sh-head"><img src="/sewing-assets/machine.svg" alt=""><div><b>{{ __('sewing.title') }}</b><small>{{ __('sewing.tagline') }}</small></div><span class="sh-dot"></span></div>
<div class="sh-chat">
<div class="sh-msg sh-q">{{ __('sewing.hero_scene_q') }}</div>
<div class="sh-msg sh-a">{{ __('sewing.hero_scene_step') }}<img src="/sewing-assets/machine.svg" alt=""><span class="sh-next">{{ __('sewing.hero_scene_next') }} ←</span></div>
<div class="sh-msg sh-card"><b>{{ __('sewing.hero_scene_tutorial') }}</b></div>
<div class="sh-msg sh-buy">{{ __('sewing.hero_scene_buy_a') }}</div>
</div>
</div>
