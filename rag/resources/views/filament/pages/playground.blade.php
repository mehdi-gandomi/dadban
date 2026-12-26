<x-filament-panels::page>
    <div class="dadban-rtl" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px">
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
            <label>{{ __('ui.muchat.pg_temperature') }}: {{ $temperature }}
                <input type="range" min="0" max="1" step="0.1" wire:model.live="temperature" style="width:100%">
            </label>
            <label>{{ __('ui.muchat.pg_draft') }}
                <textarea wire:model="draftInstructions" rows="8" class="dadban-input"></textarea>
            </label>
            <button type="button" class="dadban-btn" wire:click="saveFinal">{{ __('ui.muchat.pg_save') }}</button>
        </div>
        <div class="dadban-card">
            <form wire:submit="ask" style="display:grid;gap:12px">
                <label>{{ __('ui.muchat.pg_question') }}
                    <textarea wire:model="question" rows="3" class="dadban-input"></textarea>
                </label>
                <button class="dadban-btn" type="submit">{{ __('ui.muchat.pg_ask') }}</button>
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
