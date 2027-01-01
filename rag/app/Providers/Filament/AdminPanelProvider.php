<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->homeUrl(fn (): string => \App\Filament\Pages\Dashboard::getUrl())
            ->brandName(fn (): string => \App\Services\Brand::name())
            ->brandLogo(fn (): string => \App\Services\Brand::logo())
            ->favicon(fn (): string => \App\Services\Brand::favicon())
            ->colors(['primary' => Color::hex(\App\Services\Brand::token('primary'))])
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => Blade::render('<style>' . \App\Services\Brand::cssVariables() . <<<'HTML'
                @font-face{font-family:Vazirmatn;src:url('/fonts/vazir.woff2') format('woff2');font-display:swap}
                html{direction:rtl} body,.fi-body{font-family:Vazirmatn,Tahoma,sans-serif}
                .dadban-rtl{text-align:right;line-height:1.9}
                .dadban-table{width:100%;border-collapse:collapse;font-size:14px;background:rgba(127,127,127,.06);border-radius:12px;overflow:hidden}
                .dadban-table th,.dadban-table td{padding:10px 14px;text-align:right;border-bottom:1px solid rgba(127,127,127,.25);vertical-align:top;overflow-wrap:break-word}
                .dadban-table td[dir=ltr],.dadban-table th[dir=ltr]{text-align:left;direction:ltr;unicode-bidi:isolate}
                .dadban-card{border:1px solid rgba(127,127,127,.3);border-radius:14px;padding:18px;display:grid;gap:14px}
                .dadban-card label{display:grid;gap:6px;font-size:14px}
                .dadban-input{width:100%;border:1px solid rgba(127,127,127,.45);border-radius:10px;padding:9px 12px;background:transparent;color:inherit}
                .dadban-btn{background:var(--brand-primary);color:#fff;border:0;border-radius:10px;padding:10px 22px;font-weight:700;cursor:pointer;justify-self:start}
                .dadban-actions{white-space:nowrap}.dadban-actions button{border:1px solid rgba(127,127,127,.45);background:transparent;color:inherit;border-radius:8px;padding:5px 10px;margin-inline-end:6px;cursor:pointer}
                .dadban-error{color:#f87171}
                .dadban-table-wrap{overflow-x:auto;border-radius:12px}
                .dadban-error-table{min-width:1020px;table-layout:fixed}
                .dadban-nowrap{white-space:nowrap}
                .dadban-message{white-space:normal;overflow-wrap:break-word;line-height:1.9}.dadban-md p{margin:0 0 8px}.dadban-md ul,.dadban-md ol{margin:4px 0;padding-inline-start:22px}.dadban-md code{background:rgba(127,127,127,.18);padding:1px 5px;border-radius:6px;font-size:12px}.dadban-md pre{overflow:auto;text-align:left;direction:ltr}.dadban-md table{border-collapse:collapse}.dadban-md th,.dadban-md td{border:1px solid rgba(127,127,127,.35);padding:5px 8px}
                .dadban-badge{display:inline-block;white-space:nowrap;border:1px solid rgba(127,127,127,.5);border-radius:999px;padding:2px 12px;font-size:13px}
                .dadban-badge-danger{color:#f87171;border-color:rgba(248,113,113,.6)}
                .dadban-detail-btn{border:1px solid rgba(127,127,127,.5);background:transparent;color:inherit;border-radius:8px;padding:5px 14px;cursor:pointer;white-space:nowrap;font-family:inherit}
                .dadban-modal-backdrop{position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.65);display:flex;align-items:center;justify-content:center;padding:20px}
                .dadban-modal{width:min(920px,100%);max-height:90vh;overflow:auto;border-radius:16px;padding:24px;background:Canvas;color:CanvasText;box-shadow:0 24px 70px rgba(0,0,0,.5);display:grid;gap:16px}
                .dadban-modal-head{display:flex;align-items:center;justify-content:space-between;gap:12px}
                .dadban-modal-meta{display:flex;flex-wrap:wrap;gap:8px 22px;font-size:14px}
                .dadban-modal pre{direction:ltr;text-align:left;white-space:pre-wrap;overflow-wrap:anywhere;max-height:52vh;overflow:auto;background:rgba(127,127,127,.14);border-radius:12px;padding:16px;font-family:ui-monospace,Consolas,monospace;font-size:13px;line-height:1.75;margin:0}
                .dadban-modal-actions{display:flex;gap:10px;justify-content:flex-start}
                .dadban-btn-danger{background:var(--brand-danger)}.dadban-chunk{border-inline-start:3px solid var(--brand-secondary);padding:6px 12px;margin:8px 0;white-space:pre-wrap}
                code{direction:ltr;unicode-bidi:isolate}
                /* Filament 5 toggle: label right, switch at row end, knob LTR inside track */
                .fi-fo-toggle-wrp{display:flex;align-items:center;gap:.85rem;direction:rtl;width:100%;min-width:0}
                .fi-fo-toggle-wrp .fi-fo-field-label-col{flex:1 1 auto;min-width:0}
                .fi-fo-toggle-wrp .fi-fo-field-label,.fi-fo-toggle-wrp .fi-fo-field-label-ctn{display:flex;align-items:center;gap:.6rem;min-width:0}
                .fi-fo-toggle-wrp .fi-fo-field-label-content{overflow-wrap:break-word;line-height:1.8;text-align:right}
                .fi-fo-toggle-wrp .fi-fo-field-content-col{flex:0 0 auto;width:auto;min-width:0}
                .fi-fo-toggle-wrp .fi-fo-field-content-ctn{width:auto}
                .fi-toggle,.fi-ta-toggle,[role=switch]{direction:ltr;flex:none;margin:0}
                .fi-toggle.fi-toggle-on>:first-child{transform:translateX(1.25rem)}
                .fi-toggle.fi-toggle-off>:first-child{transform:translateX(0)}
                @media (max-width:640px){.fi-fo-toggle-wrp{gap:.65rem}.fi-fo-toggle-wrp .fi-fo-field-label-content{font-size:.8125rem}}
                .km-wrap{display:grid;gap:20px}
                .km-hero{position:relative;overflow:hidden;display:flex;gap:18px;align-items:center;padding:26px;border-radius:22px;color:#fff;background:var(--brand-gradient);box-shadow:var(--brand-shadow)}
                .km-hero::before,.km-hero::after{content:"";position:absolute;border-radius:50%;background:rgba(255,255,255,.14)}
                .km-hero::before{width:260px;height:260px;inset-inline-end:-70px;top:-130px}
                .km-hero::after{width:150px;height:150px;inset-inline-end:110px;bottom:-95px;background:rgba(250,204,21,.22)}
                .km-hero h2{font-size:26px;font-weight:900;margin:0 0 6px;position:relative;z-index:1}
                .km-hero p{margin:0;opacity:.92;max-width:640px;position:relative;z-index:1}
                .km-hero-icon{flex:none;width:72px;height:72px;border-radius:20px;display:grid;place-items:center;background:rgba(255,255,255,.18);box-shadow:inset 0 1px 0 rgba(255,255,255,.45),0 10px 24px rgba(0,0,0,.18);position:relative;z-index:1}
                .km-hero-icon svg{width:38px;height:38px}
                .km-steps{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px;position:relative;z-index:1}
                .km-steps span{background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.35);border-radius:999px;padding:3px 14px;font-size:13px;font-weight:700}
                .km-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:14px}
                .km-stat{border:1px solid rgba(127,127,127,.28);border-radius:18px;padding:16px 18px;display:grid;gap:2px;background:rgba(127,127,127,.05);transition:transform .25s,box-shadow .25s}
                .km-stat:hover{transform:translateY(-3px);box-shadow:0 12px 26px rgba(0,0,0,.10)}
                .km-stat strong{font-size:28px;font-weight:900;line-height:1.2}
                .km-stat span{font-size:13px;opacity:.75}
                .km-stat-ready strong{color:#059669}.km-stat-failed strong{color:#dc2626}
                .km-panel{border:1px solid rgba(127,127,127,.28);border-radius:20px;padding:22px;display:grid;gap:16px;background:rgba(127,127,127,.04)}
                .km-panel-head{display:flex;flex-wrap:wrap;gap:12px;align-items:end;justify-content:space-between}
                .km-panel-head h3{font-size:19px;font-weight:900;margin:0}
                .km-bot{display:grid;gap:6px;font-size:14px;min-width:min(340px,100%)}
                .km-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(148px,1fr));gap:14px}
                .km-card{position:relative;display:grid;gap:7px;justify-items:start;text-align:right;padding:18px;border-radius:18px;border:2px solid rgba(127,127,127,.25);background:rgba(127,127,127,.05);color:inherit;font:inherit;cursor:pointer;transition:transform .25s,box-shadow .25s,border-color .25s}
                button.km-card:hover{transform:translateY(-4px);box-shadow:0 16px 32px rgba(0,0,0,.13);border-color:#059669}
                .km-card strong{font-size:16px}.km-card small{opacity:.72;line-height:1.7}
                .km-active{border-color:#059669;background:rgba(5,150,105,.10);box-shadow:0 12px 28px rgba(5,150,105,.20)}
                .km-check{position:absolute;top:12px;inset-inline-end:12px;width:24px;height:24px;border-radius:50%;display:grid;place-items:center;background:#059669;color:#fff;font-size:14px;font-weight:900;animation:km-pop .3s ease}
                .km-soon{cursor:default;opacity:.68}
                .km-soon-badge{font-size:12px;font-weight:800;border:1px solid rgba(127,127,127,.5);border-radius:999px;padding:1px 10px}
                .km-icon{width:50px;height:50px;border-radius:15px;display:grid;place-items:center;color:#fff;box-shadow:inset 0 1px 0 rgba(255,255,255,.5),0 8px 18px rgba(0,0,0,.16)}
                .km-icon svg{width:27px;height:27px}
                .km-i-file{background:linear-gradient(145deg,#f59e0b,#ea580c)}
                .km-i-link{background:linear-gradient(145deg,#38bdf8,#2563eb)}
                .km-i-text{background:linear-gradient(145deg,#34d399,#059669)}
                .km-i-qa{background:linear-gradient(145deg,#c084fc,#7c3aed)}
                .km-i-wordpress{background:linear-gradient(145deg,#60a5fa,#1d4ed8)}
                .km-i-api{background:linear-gradient(145deg,#f472b6,#db2777)}
                .km-hint{opacity:.8;margin:0}
                .km-form{animation:km-fade .35s ease}
                .km-submit{transition:transform .2s,box-shadow .2s}.km-submit:hover{transform:translateY(-2px);box-shadow:0 10px 22px rgba(5,150,105,.35)}
                .km-drop{border:2px dashed rgba(5,150,105,.55);border-radius:16px;padding:18px;display:grid;gap:10px;background:rgba(5,150,105,.06)}
                .km-switch-row{display:flex;align-items:center;justify-content:space-between;gap:14px;font-weight:700;direction:rtl;min-width:0}
                .km-switch-row>span:first-child{flex:1;min-width:0;overflow-wrap:break-word;line-height:1.8}
                .km-switch{flex:none;line-height:0}
                .km-switch input{position:absolute;opacity:0;width:0;height:0}
                .km-track{display:inline-block;width:52px;height:30px;border-radius:999px;background:rgba(127,127,127,.45);position:relative;transition:background .25s;flex:none;cursor:pointer}
                .km-knob{position:absolute;top:3px;inset-inline-start:3px;width:24px;height:24px;border-radius:50%;background:#fff;box-shadow:0 2px 8px rgba(0,0,0,.3);transition:transform .25s}
                .km-switch input:checked+.km-track{background:#059669}
                .km-switch input:checked+.km-track .km-knob{transform:translateX(-22px)}
                .km-switch input:focus-visible+.km-track{outline:3px solid #da9b31;outline-offset:2px}
                .km-sources{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:14px;align-items:start}.km-source{display:flex;gap:12px;border:1px solid rgba(127,127,127,.25);border-radius:18px;padding:14px;background:rgba(127,127,127,.04);transition:transform .25s,box-shadow .25s;animation:km-fade .4s ease}
                .km-source:hover{transform:translateY(-2px);box-shadow:0 14px 30px rgba(0,0,0,.10)}
                .km-source-main{flex:1;min-width:0;display:grid;gap:8px}
                .km-source-top{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
                .km-badge{font-size:12px;font-weight:800;border:1px solid rgba(127,127,127,.45);border-radius:999px;padding:1px 11px;white-space:nowrap}
                .km-st-ready,.km-st-done{background:rgba(5,150,105,.14);color:#059669;border-color:rgba(5,150,105,.5)}
                .km-st-failed,.km-st-error{background:rgba(220,38,38,.12);color:#dc2626;border-color:rgba(220,38,38,.5)}
                .km-st-pending,.km-st-chunking,.km-st-embedding{background:rgba(245,158,11,.14);color:#d97706;border-color:rgba(245,158,11,.55)}
                .km-url{opacity:.65;overflow-wrap:anywhere}
                .km-progress{background:rgba(127,127,127,.25);border-radius:999px;height:10px;overflow:hidden}
                .km-progress-bar{height:100%;border-radius:999px;background:linear-gradient(90deg,#059669,#34d399);background-size:28px 100%;animation:km-stripes 1s linear infinite;transition:width .6s ease}
                .km-progress-failed{background:#dc2626;animation:none}
                .km-actions{display:flex;flex-wrap:wrap;gap:8px}
                .km-actions button{border:1px solid rgba(127,127,127,.45);background:transparent;color:inherit;border-radius:10px;padding:5px 14px;cursor:pointer;font:inherit;font-size:13px;transition:transform .2s,border-color .2s}
                .km-actions button:hover{transform:translateY(-2px);border-color:#059669}
                .km-actions .km-danger:hover{border-color:#dc2626;color:#dc2626}
                .km-chunks{display:grid;gap:8px;animation:km-fade .35s ease}
                .km-empty{display:grid;justify-items:center;gap:8px;text-align:center;padding:34px 18px;border:2px dashed rgba(127,127,127,.35);border-radius:18px}
                .km-empty p{margin:0;opacity:.75}
                .km-row{display:flex;gap:10px;flex-wrap:wrap;align-items:end}
                @keyframes km-fade{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}
                @keyframes km-pop{from{transform:scale(.4)}to{transform:scale(1)}}
                @keyframes km-stripes{from{background-position:0 0}to{background-position:28px 0}}
                @media (prefers-reduced-motion:reduce){.km-card,.km-stat,.km-source,.km-submit,.km-actions button,.km-progress-bar,.km-knob,.km-track{transition:none}.km-form,.km-source,.km-chunks,.km-check,.km-progress-bar{animation:none}button.km-card:hover,.km-stat:hover,.km-source:hover,.km-submit:hover,.km-actions button:hover{transform:none}}
                </style>
                HTML))

            ->renderHook(PanelsRenderHook::BODY_END, fn () => Blade::render(<<<'HTML'
                <div x-data="{open:false,q:'',items:[
                    {t:@js(__('ui.muchat.home')),u:'/admin/bot-home'},
                    {t:@js(__('ui.nav.bots_plural')),u:'/admin/legal-settings'},
                    {t:@js(__('ui.nav.knowledge')),u:'/admin/knowledge-management'},
                    {t:@js(__('ui.nav.inbox')),u:'/admin/inbox-management'},
                    {t:@js(__('ui.nav.embed')),u:'/admin/embed-management'},
                    {t:@js(__('ui.nav.usage')),u:'/admin/usage-report'},
                    {t:@js(__('ui.nav.services')),u:'/admin/ai-services'},
                    {t:@js(__('ui.nav.llm')),u:'/admin/llm-management'},
                    {t:@js(__('ui.nav.voice')),u:'/admin/voice-management'},
                    {t:@js(__('ui.nav.mcp')),u:'/admin/mcp-management'},
                    {t:@js(__('ui.nav.error_log')),u:'/admin/error-log-management'},
                    {t:@js(__('ui.nav.queue')),u:'/admin/queue-management'},
                ]}" @keydown.window="if(($event.ctrlKey||$event.metaKey)&&$event.key.toLowerCase()==='k'){$event.preventDefault();open=true;$nextTick(()=>$refs.q.focus())} if($event.key==='Escape')open=false">
                    <div x-show="open" x-cloak class="dadban-modal-backdrop" @click.self="open=false">
                        <div class="dadban-modal" style="max-width:560px">
                            <input x-ref="q" x-model="q" class="dadban-input" placeholder="{{ __('ui.muchat.search_hint') }}">
                            <template x-for="item in items.filter(i=>i.t.includes(q))" :key="item.u">
                                <a :href="item.u" x-text="item.t" style="padding:10px 12px;border-radius:10px;text-decoration:none;color:inherit"></a>
                            </template>
                        </div>
                    </div>
                </div>
                HTML))
            ->sidebarCollapsibleOnDesktop()
            ->colors([
                'primary' => Color::Emerald,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
