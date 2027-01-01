@php
    $channelMeta = [
        'telegram' => ['color' => '#229ED9', 'icon' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21.9 4.4 18.8 19c-.2 1-.8 1.3-1.7.8l-4.6-3.4-2.2 2.1c-.3.3-.5.5-1 .5l.4-4.7 8.5-7.7c.4-.3-.1-.5-.6-.2L6.9 13.1 2.4 11.7c-1-.3-1-1 .2-1.5l17.8-6.9c.8-.3 1.6.2 1.5 1.1Z"/></svg>'],
        'bale' => ['color' => '#00A651', 'icon' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M 10.156528,21.843635 C 8.0580195,21.393321 6.45087,20.511666 4.9603268,18.993082 3.7148689,17.724192 2.9338023,16.475532 2.4609268,14.997387 2.0084771,13.583084 2.0002672,13.456023 2.0000083,7.8627271 1.9997806,2.885576 2.0031335,2.7665683 2.150182,2.5287721 2.334259,2.2311091 2.8194157,2.0166976 3.1630804,2.0811311 c 0.2472636,0.046359 1.2443478,0.6817793 2.2124287,1.4099313 0.305111,0.229495 0.5911703,0.4172643 0.6356848,0.4172643 0.044512,0 0.3215672,-0.1555719 0.615678,-0.3457151 1.5993311,-1.0339688 4.0430791,-1.6781124 5.8627421,-1.5453457 4.584747,0.3345139 8.264696,3.4811437 9.287697,7.9416701 0.721161,3.144445 -0.343333,6.732219 -2.699147,9.097213 -1.450342,1.455995 -3.163557,2.373232 -5.208788,2.788729 -1.0204,0.207298 -2.743707,0.206722 -3.712848,-0.0011 z m 1.172168,-4.972394 c 0.473377,-0.229211 6.476179,-6.25793 6.680648,-6.709491 0.205122,-0.4530065 0.205181,-1.1845626 1.03e-4,-1.6378008 -0.186245,-0.411671 -0.530969,-0.7806833 -0.925289,-0.9904831 -0.404542,-0.2152416 -1.285263,-0.2257959 -1.713289,-0.020538 -0.185922,0.089159 -1.166292,1.004591 -2.607186,2.434488 L 10.454494,12.239011 9.51087,11.310572 C 8.4127043,10.230077 8.1072888,10.052092 7.3631176,10.058943 6.8058424,10.064097 6.4619545,10.190837 6.0683431,10.53622 5.6069553,10.941079 5.465385,11.290132 5.465385,12.02288 c 0,0.508091 0.031837,0.691471 0.161587,0.930569 0.088876,0.163782 0.9639021,1.097049 1.9445143,2.073928 1.5834204,1.577396 1.8278098,1.792141 2.1839862,1.919074 0.4933185,0.17581 1.1163095,0.146024 1.5732235,-0.07521 z"/></svg>'],
        'eitaa' => ['color' => '#F26522', 'icon' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="rect3"/></svg>'],
        'rubika' => ['color' => '#7B2CBF', 'icon' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="rect18"/></svg>'],
        'whatsapp' => ['color' => '#25D366', 'icon' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.2 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.4-.7-2.9-1.2-4.7-4.1-4.9-4.3-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .6l-.4.6-.4.5c-.1.1-.3.3-.1.6.2.3.8 1.4 1.8 2.2 1.2 1.1 2.3 1.5 2.6 1.6.3.1.5.1.7-.1l1-1.2c.2-.3.4-.2.7-.1l2.1 1c.3.2.5.3.6.4 0 .1 0 .7-.2 1.3Z"/></svg>'],
        'whatsapp_qr' => ['color' => '#128C7E', 'icon' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.2 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.4-.7-2.9-1.2-4.7-4.1-4.9-4.3-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .6l-.4.6-.4.5c-.1.1-.3.3-.1.6.2.3.8 1.4 1.8 2.2 1.2 1.1 2.3 1.5 2.6 1.6.3.1.5.1.7-.1l1-1.2c.2-.3.4-.2.7-.1l2.1 1c.3.2.5.3.6.4 0 .1 0 .7-.2 1.3Z"/></svg>'],
        'instagram' => ['color' => '#E1306C', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r="1.1" fill="currentColor" stroke="none"/></svg>'],
        'email' => ['color' => '#64748B', 'icon' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M3 5h18a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Zm9 7.4L4.2 7h15.6L12 12.4Z"/></svg>'],
    ];
    $channels = $this->channels();
    $connectedCount = collect($channels)->where('connected', true)->count();
@endphp
<x-filament-panels::page>
<style>
.dn-channels{font-family:Vazirmatn,inherit;display:grid;gap:18px}
.dn-channels *{box-sizing:border-box}
.dn-head{display:flex;flex-wrap:wrap;gap:14px;align-items:end;justify-content:space-between}
.dn-head p{margin:4px 0 0;opacity:.72;font-size:14px;line-height:1.9}
.dn-bot{display:grid;gap:6px;min-width:min(320px,100%);font-size:13px;font-weight:600}
.dn-bot select,.dn-wp input{width:100%;padding:10px 12px;border-radius:12px;border:1px solid rgba(127,127,127,.35);background:rgba(127,127,127,.07);color:inherit;font:inherit}
.dn-summary{display:flex;gap:8px;flex-wrap:wrap}
.dn-summary span{padding:6px 12px;border-radius:999px;background:rgba(34,197,94,.14);color:#16a34a;font-size:13px;font-weight:700}
.dn-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}
@media(max-width:1200px){.dn-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:640px){.dn-grid{grid-template-columns:1fr}}
.dn-card{border:1px solid rgba(127,127,127,.22);background:rgba(127,127,127,.05);border-radius:18px;padding:16px;display:grid;gap:12px;align-content:start;transition:transform .18s ease,border-color .18s ease,box-shadow .18s ease}
.dn-card:hover{transform:translateY(-3px);border-color:var(--brand);box-shadow:0 14px 30px rgba(0,0,0,.14)}
.dn-top{display:flex;align-items:center;gap:12px}
.dn-icon{width:52px;height:52px;flex:0 0 52px;border-radius:16px;display:grid;place-items:center;color:#fff;background:linear-gradient(145deg,var(--brand),color-mix(in srgb,var(--brand) 62%,#000));box-shadow:0 8px 18px color-mix(in srgb,var(--brand) 42%,transparent)}
.dn-icon svg{width:29px;height:29px}
.dn-name{font-weight:800;font-size:16px}
.dn-hint{font-size:12.5px;opacity:.68;line-height:1.8;margin-top:2px}
.dn-status{display:inline-flex;align-items:center;gap:7px;justify-self:start;padding:5px 11px;border-radius:999px;font-size:12.5px;font-weight:700}
.dn-status i{width:8px;height:8px;border-radius:50%;background:currentColor}
.dn-on{background:rgba(34,197,94,.15);color:#16a34a}
.dn-off{background:rgba(245,158,11,.16);color:#d97706}
.dn-hook{display:flex;gap:8px}
.dn-hook input{flex:1;min-width:0;padding:9px 10px;border-radius:11px;border:1px solid rgba(127,127,127,.3);background:rgba(127,127,127,.07);color:inherit;font-size:12px}
.dn-copy{border:0;border-radius:11px;padding:0 14px;background:var(--brand);color:#fff;font:inherit;font-size:13px;font-weight:700;cursor:pointer;white-space:nowrap}
.dn-copy:hover{filter:brightness(1.08)}
.dn-warn{background:rgba(245,158,11,.14);color:#b45309;border-radius:12px;padding:9px 11px;font-size:12.5px;line-height:1.9;font-weight:600}
.dn-guide{font-size:13px;line-height:2}
.dn-guide summary{cursor:pointer;font-weight:700}
.dn-guide ol{margin:6px 0 0;padding-inline-start:20px;opacity:.85}
.dn-actions{display:flex;gap:8px;flex-wrap:wrap}
.dn-actions button{border:1px solid rgba(127,127,127,.35);background:rgba(127,127,127,.07);color:inherit;border-radius:11px;padding:8px 13px;font:inherit;font-size:13px;font-weight:700;cursor:pointer}
.dn-actions button:hover{border-color:var(--brand)}
.dn-wp{--brand:#21759B}
.dn-wp form{display:flex;gap:10px;flex-wrap:wrap}
.dn-wp form input{flex:1;min-width:min(320px,100%)}
.dn-primary{border:0;border-radius:12px;padding:10px 20px;background:linear-gradient(145deg,#21759B,#155e75);color:#fff;font:inherit;font-weight:800;cursor:pointer}
.dn-primary:hover{filter:brightness(1.1)}
</style>
<div class="dn-channels" dir="rtl">
    <div class="dn-head">
        <div>
            <p>{{ __('ui.muchat.channels_intro') }}</p>
            <div class="dn-summary" style="margin-top:10px">
                <span>{{ __('ui.muchat.channels_connected_count', ['count' => $connectedCount, 'total' => count($channels)]) }}</span>
            </div>
        </div>
        <label class="dn-bot">{{ __('ui.muchat.channel_bot') }}
            <select wire:model.live="botId">
                @foreach($this->bots() as $bot)<option value="{{ $bot->id }}">{{ $bot->name }}</option>@endforeach
            </select>
        </label>
    </div>

    <div class="dn-grid">
        @foreach($channels as $channel)
            @php $meta = $channelMeta[$channel['name']] ?? ['color' => '#64748B', 'icon' => $channelMeta['email']['icon']]; @endphp
            <article class="dn-card" style="--brand:{{ $meta['color'] }}">
                <div class="dn-top">
                    <span class="dn-icon">{!! $meta['icon'] !!}</span>
                    <div>
                        <div class="dn-name">{{ __('ui.muchat.channel_names.'.$channel['name']) }}</div>
                        <div class="dn-hint">{{ __('ui.muchat.channel_hints.'.$channel['name']) }}</div>
                    </div>
                </div>
                <span class="dn-status {{ $channel['connected'] ? 'dn-on' : 'dn-off' }}"><i></i>{{ $channel['connected'] ? __('ui.muchat.channel_connected') : __('ui.muchat.channel_setup') }}</span>
                @if(__('ui.muchat.channel_warnings.'.$channel['name']) !== 'ui.muchat.channel_warnings.'.$channel['name'])
                    <div class="dn-warn">{{ __('ui.muchat.channel_warnings.'.$channel['name']) }}</div>
                @endif
                <details class="dn-guide">
                    <summary>{{ __('ui.muchat.channel_guide_title') }}</summary>
                    <ol>
                        @foreach(__('ui.muchat.channel_guides.'.$channel['name']) as $step)<li>{{ $step }}</li>@endforeach
                    </ol>
                </details>
                <div class="dn-actions">
                    @if($channel['registerable'])
                        <button type="button" wire:click="registerWebhook('{{ $channel['name'] }}')">{{ __('ui.muchat.channel_register') }}</button>
                    @endif
                    <button type="button" wire:click="testConnection('{{ $channel['name'] }}')">{{ __('ui.muchat.channel_test') }}</button>
                </div>
                @if($channel['name'] === 'whatsapp_qr')
                    <div class="dn-actions">
                        <button type="button" wire:click="connectWhatsappQr">{{ __('ui.muchat.channel_qr_connect') }}</button>
                        <button type="button" wire:click="refreshWhatsappQr">{{ __('ui.muchat.channel_qr_refresh') }}</button>
                        <button type="button" wire:click="disconnectWhatsappQr">{{ __('ui.muchat.channel_qr_disconnect') }}</button>
                        <button type="button" wire:click="loadWhatsappGroups">{{ __('ui.muchat.channel_qr_groups') }}</button>
                        <button type="button" wire:click="loadWhatsappContacts">{{ __('ui.muchat.channel_qr_contacts') }}</button>
                    </div>
                    @if($qrGroups)<div class="dn-hint">@foreach($qrGroups as $g)<div>{{ $g['name'] ?? $g['id'] }} · {{ __('ui.muchat.channel_qr_members', ['count' => $g['participants'] ?? 0]) }}</div>@endforeach</div>@endif
                    @if($qrContacts)<div class="dn-hint">@foreach(array_slice($qrContacts, 0, 50) as $c)<div>{{ $c['name'] ?: $c['phone'] }} <span dir="ltr">+{{ $c['phone'] }}</span></div>@endforeach</div>@endif
                    <label class="dn-bot">{{ __('ui.muchat.channel_qr_proxy') }}<input dir="ltr" wire:model="qrProxy" placeholder="socks5://user:pass@host:1080"></label>
                    <label class="dn-bot">{{ __('ui.muchat.channel_qr_tunnel') }}<input dir="ltr" wire:model="qrTunnelUrl" placeholder="https://example.trycloudflare.com"></label>
                    <div class="dn-hint">{{ __('ui.muchat.channel_qr_tunnel_hint') }}</div>
                    <div class="dn-actions"><button type="button" wire:click="saveWhatsappNetwork">{{ __('ui.muchat.channel_qr_save_network') }}</button></div>
                    @if($qrWid)
                        <div class="dn-hint" dir="ltr">+{{ $qrWid }}</div>
                    @endif
                    @if($qrAccountStatus)
                        <span class="dn-status {{ $qrAccountStatus === 'connected' ? 'dn-on' : 'dn-off' }}"><i></i>{{ __('ui.muchat.channel_qr_statuses.'.$qrAccountStatus) }}</span>
                    @endif
                    @if($qrSvg)
                        <div style="display:grid;place-items:center;background:#fff;border-radius:14px;padding:12px">{!! $qrSvg !!}</div>
                        <div class="dn-hint">{{ __('ui.muchat.channel_qr_scan') }}</div>
                    @endif
                @endif
                <div class="dn-hook">
                    <input aria-label="{{ __('ui.muchat.channel_webhook') }}" readonly dir="ltr" onclick="this.select()" value="{{ $channel['webhook'] }}">
                    <button type="button" class="dn-copy" x-data x-on:click="navigator.clipboard.writeText(@js($channel['webhook'])); $el.textContent = @js(__('ui.muchat.channel_copied')); setTimeout(() => $el.textContent = @js(__('ui.muchat.channel_copy')), 1600)">{{ __('ui.muchat.channel_copy') }}</button>
                </div>
            </article>
        @endforeach
    </div>

    <section class="dn-card dn-wp">
        <div class="dn-top">
            <span class="dn-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M5.5 8.5h2l1.6 6 1.8-5.2 1.8 5.2 1.6-6h2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
            <div>
                <div class="dn-name">{{ __('ui.muchat.channel_names.wordpress') }}</div>
                <div class="dn-hint">{{ __('ui.muchat.channel_hints.wordpress') }}</div>
            </div>
        </div>
        <form wire:submit="syncWordPress">
            <input dir="ltr" wire:model="wordpressUrl" placeholder="https://example.com" aria-label="{{ __('ui.muchat.wp_url') }}">
            <button class="dn-primary" type="submit">{{ __('ui.muchat.wp_sync') }}</button>
        </form>
    </section>
</div>
</x-filament-panels::page>
