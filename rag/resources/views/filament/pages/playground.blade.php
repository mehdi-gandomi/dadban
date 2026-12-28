<x-filament-panels::page>
    <div class="dadban-rtl" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,320px),1fr));gap:16px">
        <div class="dadban-card">
            <label>{{ __('ui.nav.bots_model') }}
                <select wire:model.live="botId" class="dadban-input">
                    @foreach($this->getBots() as $bot)<option value="{{ $bot->id }}">{{ $bot->name }}</option>@endforeach
                </select>
            </label>
            <label>{{ __('ui.muchat.pg_model_auto') }}
                <select wire:model="model" class="dadban-input">
                    <option value="auto">{{ __('ui.muchat.pg_model_auto') }}</option>
                    @foreach($this->getBots() as $bot)@if($bot->model)<option value="{{ $bot->model }}">{{ $bot->model }}</option>@endif @endforeach
                </select>
            </label>
            @if($supportsTemperature)
            <label>{{ __('ui.muchat.pg_temperature') }} · {{ $temperature ?? __('ui.muchat.pg_default') }}
                <input type="range" min="0" max="1" step="0.1" wire:model.change="temperature" style="width:100%">
            </label>
            <button type="button" wire:click="$set('temperature', null)">{{ __('ui.muchat.pg_default') }}</button>
            @endif
            <label>{{ __('ui.muchat.pg_draft') }}
                <textarea wire:model="draftInstructions" rows="8" class="dadban-input"></textarea>
            </label>
            <button type="button" class="dadban-btn" wire:click="saveFinal">{{ __('ui.muchat.pg_save') }}</button>
        </div>
        <div class="dadban-card">
            <form wire:submit="ask" style="display:grid;gap:12px">
                <label>{{ __('ui.muchat.pg_question') }}
                    <textarea wire:model="question" rows="1" class="dadban-input" style="resize:none;overflow-y:hidden;max-height:160px;line-height:1.8" x-data x-init="$el.style.height='auto';$el.style.height=Math.min($el.scrollHeight,160)+'px'" x-on:input="$el.style.height='auto';$el.style.height=Math.min($el.scrollHeight,160)+'px';$el.style.overflowY=$el.scrollHeight>160?'auto':'hidden'"></textarea>
                </label>
                <label><input type="checkbox" wire:model="useModel"> {{ __('ui.muchat.pg_external') }}</label>
                <button class="dadban-btn" wire:loading.attr="disabled" type="submit">{{ __('ui.muchat.pg_ask') }}</button>
            </form>
            @if($answer !== '')
                <div><strong>{{ __('ui.muchat.pg_answer') }}</strong>
                    <div>{!! \App\Services\MarkdownRenderer::render($answer) !!}</div>
                    @foreach($refs as $i => $ref)
                        <div class="dadban-chunk"><strong>[{{ $i + 1 }}] {{ $ref['title'] ?? '' }}</strong>
                            <div>{{ $ref['text'] ?? '' }}</div>
                            @if(!empty($ref['url']))<a href="{{ $ref['url'] }}" target="_blank" rel="noopener noreferrer">{{ __('ui.muchat.cite_open') }}</a>@endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
