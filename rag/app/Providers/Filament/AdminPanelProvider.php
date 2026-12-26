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
            ->login()->brandName(__('ui.brand'))
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => Blade::render(<<<'HTML'
                <style>
                @font-face{font-family:Vazirmatn;src:url('/fonts/vazir.woff2') format('woff2');font-display:swap}
                html{direction:rtl} body,.fi-body{font-family:Vazirmatn,Tahoma,sans-serif}
                .dadban-rtl{text-align:right;line-height:1.9}
                .dadban-table{width:100%;border-collapse:collapse;font-size:14px;background:rgba(127,127,127,.06);border-radius:12px;overflow:hidden}
                .dadban-table th,.dadban-table td{padding:10px 14px;text-align:right;border-bottom:1px solid rgba(127,127,127,.25);vertical-align:top;overflow-wrap:break-word}
                .dadban-table td[dir=ltr],.dadban-table th[dir=ltr]{text-align:left;direction:ltr;unicode-bidi:isolate}
                .dadban-card{border:1px solid rgba(127,127,127,.3);border-radius:14px;padding:18px;display:grid;gap:14px}
                .dadban-card label{display:grid;gap:6px;font-size:14px}
                .dadban-input{width:100%;border:1px solid rgba(127,127,127,.45);border-radius:10px;padding:9px 12px;background:transparent;color:inherit}
                .dadban-btn{background:#059669;color:#fff;border:0;border-radius:10px;padding:10px 22px;font-weight:700;cursor:pointer;justify-self:start}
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
                .dadban-btn-danger{background:#dc2626}.dadban-chunk{border-inline-start:3px solid #059669;padding:6px 12px;margin:8px 0;white-space:pre-wrap}
                code{direction:ltr;unicode-bidi:isolate}
                [role=switch]{direction:ltr;flex:none}
                .fi-fo-toggle .fi-fo-field-wrp-label,.fi-toggle{direction:ltr}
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
