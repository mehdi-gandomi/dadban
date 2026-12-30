<div class="sh-stage" role="img" aria-label="{{ __('sewing.hero_scene_q') }}">
<style>
.sh-stage{width:100%;background:#fff;border:1px solid #ddd6c4;border-radius:16px;padding:18px;color:#17352b}
.sh-head{display:flex;align-items:center;gap:10px;padding-bottom:14px;border-bottom:1px solid #ddd6c4;margin-bottom:14px}
.sh-head img{width:44px;height:34px;object-fit:cover;border-radius:8px}
.sh-head b{font-size:15px}.sh-head small{display:block;font-size:12px;color:#4d665c}
.sh-dot{margin-inline-start:auto;width:9px;height:9px;border-radius:50%;background:#0c6b4c}
.sh-chat{display:grid;gap:10px;font-size:14px;line-height:1.8}
.sh-msg{max-width:94%;padding:10px 14px;border-radius:12px;}
.sh-q{margin-inline-start:auto;background:#e3efe6;font-weight:700;border-end-end-radius:4px;}
.sh-a{background:#faf6ec;border:1px solid #ddd6c4;border-end-start-radius:4px;}
.sh-a img{width:100%;height:130px;object-fit:cover;border-radius:9px;margin-top:10px;display:block}
.sh-next{display:inline-block;margin-top:10px;background:#0c6b4c;color:#fff;border-radius:8px;padding:3px 14px;font-size:13px;font-weight:700}
.sh-card{border:1px solid #b9d2c5;border-radius:10px;padding:9px 14px;}
.sh-card b{color:#0c6b4c}
.sh-buy{background:#fdf3d8;border-end-start-radius:4px;}
</style>
<div class="sh-head"><img src="/sewing-assets/machine.svg" alt=""><div><b>{{ __('sewing.title') }}</b><small>{{ __('sewing.tagline') }}</small></div><span class="sh-dot"></span></div>
<div class="sh-chat">
<div class="sh-msg sh-q">{{ __('sewing.hero_scene_q') }}</div>
<div class="sh-msg sh-a">{{ __('sewing.hero_scene_step') }}<img src="/sewing-assets/machine.svg" alt=""><span class="sh-next">{{ __('sewing.hero_scene_next') }} ←</span></div>
<div class="sh-msg sh-card"><b>{{ __('sewing.hero_scene_tutorial') }}</b></div>
<div class="sh-msg sh-buy">{{ __('sewing.hero_scene_buy_a') }}</div>
</div>
</div>
