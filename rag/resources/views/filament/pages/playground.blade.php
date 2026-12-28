<x-filament-panels::page>
    @php
        $bots = $this->getBots();
        $currentBot = $this->getCurrentBot();
        $readySources = $currentBot ? $currentBot->sources->whereIn('index_state', ['ready', 'done'])->count() : 0;
        $totalSources = $currentBot ? $currentBot->sources->count() : 0;
        $robot = '<svg viewBox="0 0 60 60" aria-hidden="true"><rect x="7" y="15" width="46" height="36" rx="17" fill="#fff9ed"/><rect x="12" y="21" width="36" height="23" rx="12" fill="#063829"/><path d="M18 32q3-7 6 0m12 0q3-7 6 0M26 36q4 4 8 0" fill="none" stroke="#8af9bb" stroke-width="2.4" stroke-linecap="round"/><path d="M30 15V8" stroke="#fff9ed" stroke-width="3" stroke-linecap="round"/><circle cx="30" cy="6" r="3" fill="#facc15"/></svg>';
    @endphp
    <style>
        .pg-wrap{display:grid;gap:18px}
        .pg-hero{position:relative;overflow:hidden;display:flex;flex-wrap:wrap;gap:16px;align-items:center;padding:24px;border-radius:22px;color:#fff;background:linear-gradient(135deg,#064e3b,#059669 55%,#0d9488);box-shadow:0 18px 40px rgba(5,150,105,.28)}
        .pg-hero::before,.pg-hero::after{content:"";position:absolute;border-radius:50%;background:rgba(255,255,255,.14)}
        .pg-hero::before{width:260px;height:260px;inset-inline-end:-70px;top:-130px}
        .pg-hero::after{width:150px;height:150px;inset-inline-end:130px;bottom:-95px;background:rgba(250,204,21,.22)}
        .pg-hero>*{position:relative;z-index:1}
        .pg-hero-icon{flex:none;width:72px;height:72px;border-radius:20px;display:grid;place-items:center;background:rgba(255,255,255,.18);box-shadow:inset 0 1px 0 rgba(255,255,255,.45),0 10px 24px rgba(0,0,0,.18)}
        .pg-hero-icon svg{width:48px;height:48px}
        .pg-hero h2{font-size:25px;font-weight:900;margin:0 0 4px}
        .pg-hero p{margin:0;opacity:.93;max-width:620px}
        .pg-hero-side{margin-inline-start:auto;display:grid;gap:8px;min-width:min(300px,100%)}
        .pg-hero-side label{display:grid;gap:5px;font-size:13px;font-weight:800}
        .pg-hero-side select{width:100%;border:1px solid rgba(255,255,255,.5);border-radius:12px;padding:10px 12px;background:rgba(255,255,255,.95);color:#064e3b;font:inherit;font-weight:800;cursor:pointer}
        .pg-chips{display:flex;flex-wrap:wrap;gap:7px}
        .pg-chip{background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.35);border-radius:999px;padding:2px 12px;font-size:12.5px;font-weight:700;white-space:nowrap}
        .pg-chip b{font-weight:900}
        .pg-grid{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:18px;align-items:start}
        .pg-chat{display:flex;flex-direction:column;border:1px solid rgba(127,127,127,.28);border-radius:20px;background:rgba(127,127,127,.04);overflow:hidden;min-height:560px}
        .pg-chat-head{display:flex;align-items:center;gap:10px;padding:13px 18px;border-bottom:1px solid rgba(127,127,127,.22);background:rgba(127,127,127,.05)}
        .pg-avatar{flex:none;width:40px;height:40px;border-radius:50%;background:linear-gradient(145deg,#059669,#064e3b);display:grid;place-items:center;box-shadow:0 6px 14px rgba(5,150,105,.35)}
        .pg-avatar svg{width:27px;height:27px}
        .pg-chat-head strong{font-size:16px}
        .pg-dot{display:inline-block;width:9px;height:9px;border-radius:50%;background:#22c55e;box-shadow:0 0 0 3px rgba(34,197,94,.25);vertical-align:middle;margin-inline-end:5px}
        .pg-dot-off{background:#9ca3af;box-shadow:0 0 0 3px rgba(156,163,175,.25)}
        .pg-clear{margin-inline-start:auto;border:1px solid rgba(127,127,127,.45);background:transparent;color:inherit;border-radius:10px;padding:6px 14px;font:inherit;font-size:13px;font-weight:700;cursor:pointer;transition:transform .2s,border-color .2s,color .2s}
        .pg-clear:hover{transform:translateY(-1px);border-color:#dc2626;color:#dc2626}
        .pg-messages{flex:1;display:grid;gap:16px;align-content:start;padding:20px;overflow-y:auto;max-height:62vh;scroll-behavior:smooth}
        .pg-row{display:flex;gap:10px;align-items:flex-end;animation:pg-up .35s ease both}
        .pg-row-user{justify-content:flex-end}
        .pg-row .pg-avatar{width:34px;height:34px}
        .pg-row .pg-avatar svg{width:23px;height:23px}
        .pg-bubble{max-width:min(78%,640px);padding:12px 16px;border-radius:18px;line-height:1.95;overflow-wrap:break-word}
        .pg-bubble-bot{background:rgba(127,127,127,.10);border:1px solid rgba(127,127,127,.22);border-end-start-radius:6px}
        .pg-bubble-user{background:linear-gradient(145deg,#059669,#047857);color:#fff;border-end-end-radius:6px;box-shadow:0 10px 22px rgba(5,150,105,.30);white-space:pre-wrap}
        .pg-who{display:block;font-size:12px;font-weight:800;opacity:.65;margin-bottom:2px}
        .pg-bubble-user .pg-who{opacity:.85}
        .pg-sources{margin-top:10px;border-top:1px dashed rgba(127,127,127,.4);padding-top:8px}
        .pg-sources summary{cursor:pointer;font-weight:800;font-size:13.5px;color:#059669;list-style:none}
        .pg-sources summary::-webkit-details-marker{display:none}
        .pg-source{border-inline-start:3px solid #059669;background:rgba(5,150,105,.07);border-radius:10px;padding:8px 12px;margin-top:8px;font-size:13.5px;white-space:pre-wrap}
        .pg-source a{color:#059669;font-weight:800}
        .pg-empty{display:grid;justify-items:center;text-align:center;gap:8px;padding:34px 16px 10px;animation:pg-up .4s ease both}
        .pg-empty .pg-avatar{width:76px;height:76px;border-radius:24px}
        .pg-empty .pg-avatar svg{width:52px;height:52px}
        .pg-empty h3{margin:6px 0 0;font-size:20px;font-weight:900}
        .pg-empty p{margin:0;opacity:.75;max-width:460px}
        .pg-suggested{display:flex;flex-wrap:wrap;gap:9px;justify-content:center;margin-top:12px}
        .pg-suggest{border:1.5px solid rgba(5,150,105,.55);background:rgba(5,150,105,.07);color:inherit;border-radius:999px;padding:8px 16px;font:inherit;font-size:13.5px;font-weight:700;cursor:pointer;transition:transform .2s,box-shadow .2s,background .2s}
        .pg-suggest:hover{transform:translateY(-2px);background:rgba(5,150,105,.15);box-shadow:0 10px 20px rgba(5,150,105,.22)}
        .pg-typing{display:flex;align-items:center;gap:9px;padding:11px 16px;border-radius:18px;border-end-start-radius:6px;background:rgba(127,127,127,.10);border:1px solid rgba(127,127,127,.22)}
        .pg-dots{display:inline-flex;gap:3px}
        .pg-dots i{width:6px;height:6px;border-radius:50%;background:#059669;animation:pg-dot 1.2s ease-in-out infinite}
        .pg-dots i:nth-child(2){animation-delay:.15s}.pg-dots i:nth-child(3){animation-delay:.3s}
        .pg-composer{border-top:1px solid rgba(127,127,127,.22);padding:14px 16px;display:grid;gap:10px;background:rgba(127,127,127,.05)}
        .pg-composer-box{display:flex;align-items:flex-end;gap:10px;border:1.5px solid rgba(127,127,127,.4);border-radius:18px;padding:8px 8px 8px 14px;background:rgba(127,127,127,.05);transition:border-color .2s,box-shadow .2s}
        .pg-composer-box:focus-within{border-color:#059669;box-shadow:0 0 0 3px rgba(5,150,105,.22)}
        .pg-composer textarea{flex:1;border:0;outline:0;background:transparent;color:inherit;font:inherit;line-height:1.8;resize:none;overflow-y:hidden;max-height:160px;padding:6px 2px}
        .pg-send{flex:none;width:44px;height:44px;border:0;border-radius:50%;background:linear-gradient(145deg,#10b981,#047857);color:#fff;display:grid;place-items:center;cursor:pointer;box-shadow:0 10px 20px rgba(5,150,105,.35);transition:transform .2s,opacity .2s}
        .pg-send:hover{transform:translateY(-2px) scale(1.04)}
        .pg-send:disabled{opacity:.55;cursor:wait;transform:none}
        .pg-send svg{width:20px;height:20px;transform:scaleX(-1)}
        .pg-switch-row{display:flex;align-items:center;gap:12px;font-size:13.5px;line-height:1.8;cursor:pointer}
        .pg-switch{flex:none;line-height:0}
        .pg-switch input{position:absolute;opacity:0;width:0;height:0}
        .pg-track{display:inline-block;width:52px;height:30px;border-radius:999px;background:rgba(127,127,127,.45);position:relative;transition:background .25s;cursor:pointer}
        .pg-knob{position:absolute;top:3px;inset-inline-start:3px;width:24px;height:24px;border-radius:50%;background:#fff;box-shadow:0 2px 8px rgba(0,0,0,.3);transition:transform .25s}
        .pg-switch input:checked+.pg-track{background:#059669}
        .pg-switch input:checked+.pg-track .pg-knob{transform:translateX(-22px)}
        .pg-switch input:focus-visible+.pg-track{outline:3px solid #da9b31;outline-offset:2px}
        .pg-side{border:1px solid rgba(127,127,127,.28);border-radius:20px;padding:20px;display:grid;gap:16px;background:rgba(127,127,127,.04)}
        .pg-side h3{margin:0;font-size:17px;font-weight:900}
        .pg-summary{display:grid;grid-template-columns:1fr 1fr;gap:9px}
        .pg-sum{border:1px solid rgba(127,127,127,.25);border-radius:14px;padding:10px 12px;display:grid;gap:1px;background:rgba(127,127,127,.05)}
        .pg-sum span{font-size:12px;opacity:.7}
        .pg-sum strong{font-size:14px;overflow-wrap:anywhere}
        .pg-field{display:grid;gap:6px;font-size:14px;font-weight:700}
        .pg-field small{font-weight:400;opacity:.72;line-height:1.75}
        .pg-temp{display:flex;align-items:center;gap:10px}
        .pg-temp input[type=range]{flex:1;accent-color:#059669}
        .pg-temp-val{min-width:74px;text-align:center;border:1px solid rgba(127,127,127,.35);border-radius:999px;padding:2px 10px;font-size:13px}
        .pg-ghost{border:1px solid rgba(127,127,127,.45);background:transparent;color:inherit;border-radius:10px;padding:6px 14px;font:inherit;font-size:13px;font-weight:700;cursor:pointer;justify-self:start;transition:transform .2s,border-color .2s}
        .pg-ghost:hover{transform:translateY(-1px);border-color:#059669}
        .pg-save{width:100%;justify-self:stretch;text-align:center;transition:transform .2s,box-shadow .2s}
        .pg-save:hover{transform:translateY(-2px);box-shadow:0 12px 24px rgba(5,150,105,.35)}
        @keyframes pg-up{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
        @keyframes pg-dot{0%,60%,100%{transform:translateY(0);opacity:.45}30%{transform:translateY(-4px);opacity:1}}
        @media (max-width:1020px){.pg-grid{grid-template-columns:1fr}.pg-side{order:2}.pg-chat{min-height:480px}}
        @media (max-width:640px){.pg-hero{padding:18px}.pg-hero-icon{width:56px;height:56px}.pg-hero-icon svg{width:38px;height:38px}.pg-hero h2{font-size:21px}.pg-messages{padding:14px;max-height:none}.pg-bubble{max-width:88%}.pg-summary{grid-template-columns:1fr 1fr}}
        @media (prefers-reduced-motion:reduce){.pg-row,.pg-empty{animation:none}.pg-dots i{animation:none}.pg-messages{scroll-behavior:auto}}
    </style>

    <div dir="rtl" class="dadban-rtl pg-wrap">
        <section class="pg-hero">
            <div class="pg-hero-icon">{!! $robot !!}</div>
            <div>
                <h2>{{ __('ui.muchat.playground_title') }}</h2>
                <p>{{ __('ui.muchat.pg_hero_desc') }}</p>
            </div>
            <div class="pg-hero-side">
                <label>{{ __('ui.muchat.pg_bot') }}
                    <select wire:model.live="botId">
                        @foreach ($bots as $bot)
                            <option value="{{ $bot->id }}">{{ $bot->name }}</option>
                        @endforeach
                    </select>
                </label>
                @if ($currentBot)
                    <div class="pg-chips">
                        <span class="pg-chip">{{ __('ui.muchat.pg_summary_provider') }}: <b dir="ltr">{{ $currentBot->provider }}</b></span>
                        <span class="pg-chip">{{ __('ui.muchat.pg_summary_model') }}: <b dir="ltr">{{ $model !== 'auto' ? $model : ($currentBot->model ?: __('ui.muchat.pg_model_auto')) }}</b></span>
                        <span class="pg-chip">{{ __('ui.muchat.pg_summary_sources') }}: <b>{{ $readySources }}/{{ $totalSources }}</b></span>
                    </div>
                @endif
            </div>
        </section>

        @if (! $currentBot)
            <section class="pg-chat">
                <div class="pg-empty">
                    <span class="pg-avatar">{!! $robot !!}</span>
                    <h3>{{ __('ui.muchat.pg_no_bot') }}</h3>
                </div>
            </section>
        @else
            <div class="pg-grid">
                <section class="pg-chat">
                    <div class="pg-chat-head">
                        <span class="pg-avatar">{!! $robot !!}</span>
                        <div>
                            <strong>{{ $currentBot->name }}</strong>
                            <div style="font-size:12.5px;opacity:.75">
                                <span @class(['pg-dot', 'pg-dot-off' => ! $currentBot->enabled])></span>{{ $currentBot->enabled ? __('ui.muchat.pg_active') : __('ui.muchat.pg_inactive') }}
                            </div>
                        </div>
                        @if ($history)
                            <button type="button" class="pg-clear" wire:click="clearChat">{{ __('ui.muchat.pg_clear') }}</button>
                        @endif
                    </div>

                    <div class="pg-messages" x-data x-init="$el.scrollTop = $el.scrollHeight" x-effect="$el.scrollTop = $el.scrollHeight">
                        @if (! $history)
                            <div class="pg-empty">
                                <span class="pg-avatar">{!! $robot !!}</span>
                                <h3>{{ __('ui.muchat.pg_empty_title') }}</h3>
                                <p>{{ __('ui.muchat.pg_empty_desc') }}</p>
                                <div>
                                    <div style="font-size:13px;font-weight:800;opacity:.7;margin-top:8px">{{ __('ui.muchat.pg_suggested') }}</div>
                                    <div class="pg-suggested">
                                        @foreach ($this->getSuggestedQuestions() as $suggested)
                                            <button type="button" class="pg-suggest" wire:click="askSuggested(@js($suggested))" wire:loading.attr="disabled">{{ $suggested }}</button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif

                        @foreach ($history as $message)
                            @if ($message['role'] === 'user')
                                <div class="pg-row pg-row-user">
                                    <div class="pg-bubble pg-bubble-user"><span class="pg-who">{{ __('ui.muchat.pg_you') }}</span>{{ $message['body'] }}</div>
                                </div>
                            @else
                                <div class="pg-row">
                                    <span class="pg-avatar">{!! $robot !!}</span>
                                    <div class="pg-bubble pg-bubble-bot">
                                        <span class="pg-who">{{ $currentBot->name }}</span>
                                        <div class="dadban-md">{!! \App\Services\MarkdownRenderer::render($message['body']) !!}</div>
                                        @if (! empty($message['refs']))
                                            <details class="pg-sources">
                                                <summary>{{ __('ui.muchat.cite_sources_count', ['count' => count($message['refs'])]) }}</summary>
                                                @foreach ($message['refs'] as $i => $ref)
                                                    <div class="pg-source"><strong>[{{ $i + 1 }}] {{ $ref['title'] ?? '' }}</strong>
                                                        <div>{{ $ref['text'] ?? '' }}</div>
                                                        @if (! empty($ref['url']))
                                                            <a href="{{ $ref['url'] }}" target="_blank" rel="noopener noreferrer">{{ __('ui.muchat.cite_open') }}</a>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </details>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        @endforeach

                        <div class="pg-row" wire:loading.flex wire:target="ask,askSuggested" role="status">
                            <span class="pg-avatar">{!! $robot !!}</span>
                            <span class="pg-typing">
                                <span>{{ __('ui.widget.s43') }}</span>
                                <span class="pg-dots" aria-hidden="true"><i></i><i></i><i></i></span>
                            </span>
                        </div>
                    </div>

                    <form class="pg-composer" wire:submit="ask">
                        <label class="pg-switch-row">
                            <span class="pg-switch">
                                <input type="checkbox" wire:model="useModel">
                                <span class="pg-track"><span class="pg-knob"></span></span>
                            </span>
                            <span>{{ __('ui.muchat.pg_external') }}</span>
                        </label>
                        <div class="pg-composer-box">
                            <textarea wire:model="question" rows="1" maxlength="2000" placeholder="{{ __('ui.muchat.pg_placeholder') }}"
                                x-data
                                x-init="$el.style.height='auto';$el.style.height=Math.min($el.scrollHeight,160)+'px'"
                                x-on:input="$el.style.height='auto';$el.style.height=Math.min($el.scrollHeight,160)+'px';$el.style.overflowY=$el.scrollHeight>160?'auto':'hidden'"
                                x-on:keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); $el.form.requestSubmit(); }"></textarea>
                            <button class="pg-send" type="submit" wire:loading.attr="disabled" aria-label="{{ __('ui.muchat.pg_ask') }}" title="{{ __('ui.muchat.pg_ask') }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4Z"/></svg>
                            </button>
                        </div>
                        @error('question')<div class="dadban-error">{{ $message }}</div>@enderror
                    </form>
                </section>

                <aside class="pg-side">
                    <h3>{{ __('ui.muchat.pg_settings') }}</h3>
                    <div class="pg-summary">
                        <div class="pg-sum"><span>{{ __('ui.muchat.pg_summary_provider') }}</span><strong dir="ltr">{{ $currentBot->provider }}</strong></div>
                        <div class="pg-sum"><span>{{ __('ui.muchat.pg_summary_model') }}</span><strong dir="ltr">{{ $model !== 'auto' ? $model : ($currentBot->model ?: __('ui.muchat.pg_model_auto')) }}</strong></div>
                        <div class="pg-sum"><span>{{ __('ui.muchat.pg_summary_service') }}</span><strong>{{ $currentBot->chatService?->name ?: '—' }}</strong></div>
                        <div class="pg-sum"><span>{{ __('ui.muchat.pg_summary_sources') }}</span><strong>{{ $readySources }}/{{ $totalSources }}</strong></div>
                    </div>

                    <label class="pg-field">{{ __('ui.muchat.pg_model_auto') }}
                        <select wire:model.live="model" class="dadban-input">
                            <option value="auto">{{ __('ui.muchat.pg_model_auto') }}</option>
                            @foreach ($bots as $bot)
                                @if ($bot->model)<option value="{{ $bot->model }}">{{ $bot->model }}</option>@endif
                            @endforeach
                        </select>
                    </label>

                    @if ($supportsTemperature)
                        <div class="pg-field">
                            <span>{{ __('ui.muchat.pg_temperature') }}</span>
                            <div class="pg-temp">
                                <input type="range" min="0" max="1" step="0.1" wire:model.live="temperature">
                                <span class="pg-temp-val">{{ $temperature ?? __('ui.muchat.pg_default') }}</span>
                            </div>
                            <small>{{ __('ui.muchat.pg_temperature_hint') }}</small>
                            <button type="button" class="pg-ghost" wire:click="$set('temperature', null)">{{ __('ui.muchat.pg_default') }}</button>
                        </div>
                    @endif

                    <label class="pg-field">{{ __('ui.muchat.pg_draft') }}
                        <textarea wire:model="draftInstructions" rows="7" class="dadban-input"></textarea>
                        <small>{{ __('ui.muchat.pg_draft_hint') }}</small>
                    </label>

                    <button type="button" class="dadban-btn pg-save" wire:click="saveFinal">{{ __('ui.muchat.pg_save') }}</button>
                </aside>
            </div>
        @endif
    </div>
</x-filament-panels::page>
