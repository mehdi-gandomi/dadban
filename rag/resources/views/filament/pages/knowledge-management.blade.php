<x-filament-panels::page>
    <div dir="rtl" class="dadban-rtl space-y-6">
        <p><strong>{{ __('ui.knowledge_management.s46') }}</strong> {{ __('ui.knowledge_management.s47') }}</p>
        <p>{{ __('ui.knowledge_management.s48') }}</p>

        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:12px">
@foreach(['file'=>'src_file','link'=>'src_website','text'=>'src_text'] as $m=>$label)
<button type="button" class="dadban-card" wire:click="setMode('{{ $m }}')"><strong>{{ __('ui.muchat.'.$label) }}</strong></button>
@endforeach
<div class="dadban-card"><strong>{{ __('ui.muchat.src_qa') }}</strong></div>
<div class="dadban-card"><strong>{{ __('ui.muchat.src_wordpress') }}</strong></div>
<div class="dadban-card"><strong>{{ __('ui.muchat.src_api') }}</strong></div>
</div>
<div class="dadban-card space-y-4">
            <label>{{ __('ui.knowledge_management.s1') }}
                <select wire:model.live="botId" class="dadban-input">
                    @foreach ($this->getBots() as $bot)
                        <option value="{{ $bot->id }}">{{ $bot->name }} — embedding: {{ $bot->embedding_model ?: __('ui.knowledge_management.s28') }}</option>
                    @endforeach
                </select>
            </label>
            <div class="dadban-actions" role="tablist">
                <button type="button" wire:click="setMode('text')" @class(['dadban-btn' => $mode === 'text'])>{{ __('ui.knowledge_management.s49') }}</button>
                <button type="button" wire:click="setMode('file')" @class(['dadban-btn' => $mode === 'file'])>{{ __('ui.knowledge_management.s50') }}</button>
                <button type="button" wire:click="setMode('link')" @class(['dadban-btn' => $mode === 'link'])>{{ __('ui.knowledge_management.s51') }}</button>
            </div>
            <label><input type="checkbox" wire:model="active"> {{ __('ui.knowledge_management.s52') }}</label>

            @if ($mode === 'text')
                <form wire:submit="addText" class="space-y-4">
                    <p>{{ __('ui.knowledge_management.s53') }}</p>
                    <label>{{ __('ui.knowledge_management.s5') }}
                        <input type="text" wire:model="textTitle" class="dadban-input" placeholder="{{ __('ui.knowledge_management.s44') }}">
                    </label>
                    @error('textTitle') <p class="dadban-error">{{ $message }}</p> @enderror
                    <label>{{ __('ui.knowledge_management.s6') }}
                        <textarea wire:model="textBody" rows="10" class="dadban-input"></textarea>
                    </label>
                    @error('textBody') <p class="dadban-error">{{ $message }}</p> @enderror
                    <button type="submit" class="dadban-btn" wire:loading.attr="disabled">{{ __('ui.knowledge_management.s54') }}</button>
                </form>
            @elseif ($mode === 'file')
                <form wire:submit="upload" class="space-y-4">
                    <p>{{ __('ui.knowledge_management.s55') }}</p>
                    <label>{{ __('ui.knowledge_management.s56') }}
                        <input type="file" wire:model="files" multiple accept=".pdf,.docx,.xlsx,.txt,.md,.csv" class="dadban-input">
                    </label>
                    @error('files') <p class="dadban-error">{{ $message }}</p> @enderror
                    @error('files.*') <p class="dadban-error">{{ $message }}</p> @enderror
                    <button type="submit" class="dadban-btn" wire:loading.attr="disabled">{{ __('ui.knowledge_management.s57') }}</button>
                    <span wire:loading wire:target="upload,files">{{ __('ui.knowledge_management.s58') }}</span>
                </form>
            @else
                <form wire:submit="addLink" class="space-y-4">
                    <p>{{ __('ui.knowledge_management.s59') }}</p>
                    <label>{{ __('ui.knowledge_management.s60') }}
                        <input type="url" dir="ltr" wire:model="linkUrl" class="dadban-input" placeholder="https://example.com/page">
                    </label>
                    @error('linkUrl') <p class="dadban-error">{{ $message }}</p> @enderror
                    <button type="submit" class="dadban-btn" wire:loading.attr="disabled">{{ __('ui.knowledge_management.s61') }}</button>
                    <span wire:loading wire:target="addLink">{{ __('ui.knowledge_management.s62') }}</span>
                </form>
            @endif
        </div>

        <div class="dadban-card">
            <h3>{{ __('ui.knowledge_management.s63') }}</h3>
            <p>{{ __('ui.knowledge_management.s64') }}</p>
            <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:end">
                @if(auth()->user()->managesInstallation())
                <label>{{ __('ui.knowledge_management.s65') }}
                    <input type="number" min="10" max="300" wire:model="embeddingTimeout" class="dadban-input" style="max-width:160px">
                </label>
                <button type="button" class="dadban-btn" wire:click="saveEmbeddingTimeout">{{ __('ui.knowledge_management.s66') }}</button>
                @endif
                <button type="button" class="dadban-btn" wire:click="testEmbedding" wire:loading.attr="disabled">{{ __('ui.knowledge_management.s67') }}</button>
                @if ($this->failedCount() > 0)
                    <button type="button" class="dadban-btn dadban-btn-danger" wire:click="retryFailed">{{ __('ui.knowledge_management.s68') }}{{ $this->failedCount() }})</button>
                @endif
            </div>
            @error('embeddingTimeout') <p class="dadban-error">{{ $message }}</p> @enderror
            @if ($embeddingTest)
                <p class="{{ $embeddingTest['ok'] ? '' : 'dadban-error' }}">
                    {{ __('ui.knowledge_management.s69') }}{{ isset($embeddingTest['service']) ? __('ui.knowledge_management.s29').$embeddingTest['service'].__('ui.knowledge_management.s30').$embeddingTest['model'] : '' }}:
                    {{ $embeddingTest['message'] }}@if (($embeddingTest['latency_ms'] ?? 0) > 0) ({{ number_format($embeddingTest['latency_ms']) }} {{ __('ui.knowledge_management.s70') }})@endif
                </p>
            @endif
        </div>

        <div class="dadban-table-wrap">
        <table class="dadban-table" wire:poll.3s>
            <thead><tr><th>{{ __('ui.knowledge_management.s71') }}</th><th>{{ __('ui.knowledge_management.s72') }}</th><th>{{ __('ui.knowledge_management.s43') }}</th><th>{{ __('ui.knowledge_management.s73') }}</th><th>{{ __('ui.knowledge_management.s74') }}</th><th>{{ __('ui.knowledge_management.s75') }}</th></tr></thead>
            <tbody>
            @forelse ($this->getSources() as $source)
                <tr>
                    <td>{{ $source->title }}@if ($source->url) <br><small dir="ltr">{{ $source->url }}</small>@endif</td>
                    <td>{{ ['text' => __('ui.knowledge_management.s6'), 'web' => __('ui.knowledge_management.s8'), 'pdf' => 'PDF', 'docx' => 'Word', 'xlsx' => 'Excel', 'txt' => __('ui.knowledge_management.s31'), 'md' => 'Markdown', 'csv' => 'CSV'][$source->source_type] ?? ($source->source_type ?: '—') }}</td>
                    <td>{{ $source->active ? __('ui.knowledge_management.s32') : __('ui.knowledge_management.s33') }}</td>
                    <td>{{ ['pending' => __('ui.knowledge_management.s34'), 'chunking' => __('ui.knowledge_management.s35'), 'embedding' => __('ui.knowledge_management.s36'), 'done' => __('ui.knowledge_management.s37'), 'ready' => __('ui.knowledge_management.s38'), 'off' => __('ui.knowledge_management.s39'), 'error' => __('ui.knowledge_management.s40'), 'failed' => __('ui.knowledge_management.s41')][$source->index_state] ?? $source->index_state }}
                        <div style="background:#e5e7eb;border-radius:999px;height:8px;margin-top:6px;min-width:120px"><div style="background:#059669;border-radius:999px;height:8px;width:{{ $source->progress }}%"></div></div>
                        <small>{{ $source->progress }}{{ __('ui.knowledge_management.s76') }} {{ number_format($source->chunk_count) }} {{ __('ui.knowledge_management.s77') }} {{ number_format($source->total_chunks) }} {{ __('ui.knowledge_management.s91') }}</small>
                        @if ($source->index_state === 'failed' && $source->index_error)
                            <p class="dadban-error">{{ $source->index_error }}</p>
                            <button type="button" class="dadban-btn dadban-btn-danger" wire:click="reindex({{ $source->id }})">{{ __('ui.knowledge_management.s78') }}</button>
                        @endif
                        @if ($source->synced_at) <br><small>{{ __('ui.knowledge_management.s79') }} {{ $source->synced_at }}</small>@endif</td>
                    <td dir="ltr">{{ number_format($source->chunk_count) }}</td>
                    <td class="dadban-actions">
                        <button type="button" wire:click="showChunks({{ $source->id }})">{{ __('ui.knowledge_management.s80') }}</button>
                        @if ($source->url) <button type="button" wire:click="syncSource({{ $source->id }})">{{ __('ui.knowledge_management.s81') }}</button> @endif
                        @if ($source->index_state !== 'failed') <button type="button" wire:click="reindex({{ $source->id }})">{{ __('ui.knowledge_management.s82') }}</button> @endif
                        <button type="button" wire:click="toggleActive({{ $source->id }})">{{ $source->active ? __('ui.knowledge_management.s42') : __('ui.knowledge_management.s43') }}</button>
                        <button type="button" wire:click="deleteSource({{ $source->id }})" wire:confirm="{{ __('ui.knowledge_management.confirm_delete') }}">{{ __('ui.knowledge_management.s83') }}</button>
                    </td>
                </tr>
                @if ($chunksSourceId === $source->id)
                    <tr><td colspan="6">
                        @forelse ($this->getChunks() as $chunk)
                            <p class="dadban-chunk">{{ $chunk }}</p>
                        @empty
                            <p>{{ __('ui.knowledge_management.s84') }}</p>
                        @endforelse
                    </td></tr>
                @endif
            @empty
                <tr><td colspan="6">{{ __('ui.knowledge_management.s85') }}</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>

        <form wire:submit="askBot" class="dadban-card space-y-4">
            <h3>{{ __('ui.knowledge_management.s86') }}</h3>
            <p>{{ __('ui.knowledge_management.s87') }}</p>
            <label>{{ __('ui.knowledge_management.s16') }}
                <input type="text" wire:model="testQuestion" class="dadban-input" placeholder="{{ __('ui.knowledge_management.s45') }}">
            </label>
            @error('testQuestion') <p class="dadban-error">{{ $message }}</p> @enderror
            <button type="submit" class="dadban-btn" wire:loading.attr="disabled">{{ __('ui.knowledge_management.s88') }}</button>
            <span wire:loading wire:target="askBot">{{ __('ui.knowledge_management.s89') }}</span>
            @if ($testResult)
                <div>
                    <p style="white-space:pre-wrap">{{ $testResult['body'] }}</p>
                    @forelse ($testResult['refs'] as $i => $ref)
                        <p class="dadban-chunk">[{{ $i + 1 }}] {{ $ref['title'] }}<br>{{ $ref['text'] }}</p>
                    @empty
                        <p>{{ __('ui.knowledge_management.s90') }}</p>
                    @endforelse
                </div>
            @endif
        </form>
    </div>
</x-filament-panels::page>
