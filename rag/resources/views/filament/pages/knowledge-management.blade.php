<x-filament-panels::page>
    @php
        $sources = $this->getSources();
        $readyCount = $sources->whereIn('index_state', ['ready', 'done'])->count();
        $chunkTotal = $sources->sum('chunk_count');
        $failedTotal = $sources->where('index_state', 'failed')->count();
        $icons = [
            'file' => '<path d="M7 3h7l5 5v12a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1Z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h6"/>',
            'link' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.6 3.8 5.7 3.8 9S14.5 18.4 12 21c-2.5-2.6-3.8-5.7-3.8-9S9.5 5.6 12 3Z"/>',
            'text' => '<path d="M5 6h14M5 10h14M5 14h8"/><path d="m15.5 19.5 4.2-4.2a1.8 1.8 0 0 0-2.5-2.5l-4.2 4.2-.7 3.2 3.2-.7Z"/>',
            'qa' => '<path d="M21 12a8 8 0 0 1-8 8H4l2.3-2.9A8 8 0 1 1 21 12Z"/><path d="M9.5 10.2c.3-1.2 1.3-2 2.5-2a2.4 2.4 0 0 1 .4 4.8c-.8.2-1.2.7-1.2 1.5"/><circle cx="11.2" cy="17" r=".4" fill="currentColor"/>',
            'wordpress' => '<circle cx="12" cy="12" r="9"/><path d="m5.5 8 2.2 8L10 9l2.3 7 2.2-8M15 8h3.5"/>',
            'api' => '<path d="m8 8-4 4 4 4M16 8l4 4-4 4M13.5 5l-3 14"/>',
            'image' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="10" r="1.6"/><path d="m5 19 5-5 3 3 3-3 3 3"/>',
            'video' => '<rect x="3" y="6" width="13" height="12" rx="2"/><path d="m16 10 5-3v10l-5-3"/>',
        ];
        $cards = [
            ['mode' => 'file', 'label' => 'src_file', 'desc' => 'src_file_desc', 'tone' => 'file'],
            ['mode' => 'link', 'label' => 'src_website', 'desc' => 'src_website_desc', 'tone' => 'link'],
            ['mode' => 'text', 'label' => 'src_text', 'desc' => 'src_text_desc', 'tone' => 'text'],
            ['mode' => 'image', 'label' => 'src_image', 'desc' => 'src_image_desc', 'tone' => 'image', 'media' => true],
            ['mode' => 'video', 'label' => 'src_video', 'desc' => 'src_video_desc', 'tone' => 'video', 'media' => true],
        ];
        $soon = [
            ['label' => 'src_qa', 'desc' => 'src_qa_desc', 'tone' => 'qa'],
            ['label' => 'src_wordpress', 'desc' => 'src_wordpress_desc', 'tone' => 'wordpress'],
            ['label' => 'src_api', 'desc' => 'src_api_desc', 'tone' => 'api'],
        ];
    @endphp
    <div dir="rtl" class="dadban-rtl km-wrap">
        <section class="km-hero">
            <div class="km-hero-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V4a2 2 0 0 0-2-2H6.5A2.5 2.5 0 0 0 4 4.5v15Z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/></svg>
            </div>
            <div>
                <h2>{{ __('knowledge.hero_title') }}</h2>
                <p>{{ __('knowledge.hero_desc') }}</p>
                <div class="km-steps">
                    <span>{{ __('knowledge.step_bot') }}</span>
                    <span>{{ __('knowledge.step_add') }}</span>
                    <span>{{ __('knowledge.step_ready') }}</span>
                </div>
            </div>
        </section>

        <section class="km-stats">
            <div class="km-stat"><strong>{{ number_format($sources->count()) }}</strong><span>{{ __('knowledge.stat_sources') }}</span></div>
            <div class="km-stat km-stat-ready"><strong>{{ number_format($readyCount) }}</strong><span>{{ __('knowledge.stat_ready') }}</span></div>
            <div class="km-stat"><strong>{{ number_format($chunkTotal) }}</strong><span>{{ __('knowledge.stat_chunks') }}</span></div>
            <div class="km-stat @if ($failedTotal) km-stat-failed @endif"><strong>{{ number_format($failedTotal) }}</strong><span>{{ __('knowledge.stat_failed') }}</span></div>
        </section>

        <section class="km-panel">
            <div class="km-panel-head">
                <h3>{{ __('knowledge.add_title') }}</h3>
                <label class="km-bot">{{ __('ui.knowledge_management.s1') }}
                    <select wire:model.live="botId" class="dadban-input">
                        @foreach ($this->getBots() as $bot)
                            <option value="{{ $bot->id }}">{{ $bot->name }} — embedding: {{ $bot->embedding_model ?: __('ui.knowledge_management.s28') }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <div class="km-grid" role="tablist">
                @foreach ($cards as $card)
                    <button type="button" wire:click="setMode('{{ $card['mode'] }}')"
                        @class(['km-card', 'km-active' => $mode === $card['mode']]) aria-pressed="{{ $mode === $card['mode'] ? 'true' : 'false' }}">
                        <span class="km-icon km-i-{{ $card['tone'] }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icons[$card['tone']] !!}</svg>
                        </span>
                        <strong>{{ !empty($card['media']) ? __('media.'.$card['label']) : __('ui.muchat.'.$card['label']) }}</strong>
                        <small>{{ !empty($card['media']) ? __('media.'.$card['desc']) : __('knowledge.'.$card['desc']) }}</small>
                        @if ($mode === $card['mode'])<span class="km-check">✓</span>@endif
                    </button>
                @endforeach
                @foreach ($soon as $card)
                    <div class="km-card km-soon" aria-disabled="true">
                        <span class="km-icon km-i-{{ $card['tone'] }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icons[$card['tone']] !!}</svg>
                        </span>
                        <strong>{{ __('ui.muchat.'.$card['label']) }}</strong>
                        <small>{{ __('knowledge.'.$card['desc']) }}</small>
                        <span class="km-soon-badge">{{ __('ui.muchat.channel_soon') }}</span>
                    </div>
                @endforeach
            </div>

            <label class="km-switch-row">
                <span>{{ __('ui.knowledge_management.s52') }}</span>
                <span class="km-switch"><input type="checkbox" wire:model="active"><span class="km-track"><span class="km-knob"></span></span></span>
            </label>

            <div class="km-form" wire:key="km-form-{{ $mode }}">
            @if ($mode === 'text')
                <form wire:submit="addText" class="space-y-4">
                    <p class="km-hint">{{ __('ui.knowledge_management.s53') }}</p>
                    <label>{{ __('ui.knowledge_management.s5') }}
                        <input type="text" wire:model="textTitle" class="dadban-input" placeholder="{{ __('ui.knowledge_management.s44') }}">
                    </label>
                    @error('textTitle') <p class="dadban-error">{{ $message }}</p> @enderror
                    <label>{{ __('ui.knowledge_management.s6') }}
                        <textarea wire:model="textBody" rows="8" class="dadban-input"></textarea>
                    </label>
                    @error('textBody') <p class="dadban-error">{{ $message }}</p> @enderror
                    <button type="submit" class="dadban-btn km-submit" wire:loading.attr="disabled">{{ __('ui.knowledge_management.s54') }}</button>
                </form>
            @elseif ($mode === 'file')
                <form wire:submit="uploadFiles" class="space-y-4">
                    <p class="km-hint">{{ __('ui.knowledge_management.s55') }}</p>
                    <label class="km-drop">{{ __('ui.knowledge_management.s56') }}
                        <input type="file" wire:model="files" multiple accept=".pdf,.docx,.xlsx,.txt,.md,.csv" class="dadban-input"
                        onchange="for (const f of this.files) { if (f.size > 10 * 1024 * 1024) { alert(@js(__('knowledge.upload_too_big'))); this.value = ''; break; } }">
                    </label>
                    @error('files') <p class="dadban-error">{{ $message }}</p> @enderror
                    @error('files.*') <p class="dadban-error">{{ $message }}</p> @enderror
                    <button type="submit" class="dadban-btn km-submit" wire:loading.attr="disabled">{{ __('ui.knowledge_management.s57') }}</button>
                    <span wire:loading wire:target="uploadFiles,files">{{ __('ui.knowledge_management.s58') }}</span>
                </form>
            @elseif ($mode === 'image' || $mode === 'video')
                <form wire:submit="{{ $mode === 'image' ? 'uploadImages' : 'uploadVideo' }}" class="space-y-4">
                    <p class="km-hint">{{ __($mode === 'image' ? 'media.image_hint' : 'media.video_hint') }}</p>
                    <label>{{ __('media.media_title') }}
                        <input type="text" wire:model="mediaTitle" class="dadban-input">
                    </label>
                    <label>{{ __('media.media_tags') }}
                        <input type="text" wire:model="mediaTags" class="dadban-input" placeholder="{{ __('media.media_tags_ph') }}">
                    </label>
                    <label>{{ __('media.media_desc') }}
                        <textarea wire:model="mediaDescription" rows="3" class="dadban-input" placeholder="{{ __('media.media_desc_ph') }}"></textarea>
                    </label>
                    @if ($mode === 'image')
                    <label class="km-drop">{{ __('media.src_image') }}
                        <input type="file" wire:model="images" multiple accept=".jpg,.jpeg,.png,.webp,.gif" class="dadban-input"
                        onchange="for (const f of this.files) { if (f.size > 10 * 1024 * 1024) { alert(@js(__('media.image_too_big'))); this.value = ''; break; } }">
                    </label>
                    @error('images') <p class="dadban-error">{{ $message }}</p> @enderror
                    @error('images.*') <p class="dadban-error">{{ $message }}</p> @enderror
                    @else
                    <label class="km-drop">{{ __('media.src_video') }}
                        <input type="file" wire:model="video" accept=".mp4,.webm,.mov,.mkv" class="dadban-input"
                        onchange="if (this.files[0] && this.files[0].size > 200 * 1024 * 1024) { alert(@js(__('media.video_too_big'))); this.value = ''; }">
                    </label>
                    @error('video') <p class="dadban-error">{{ $message }}</p> @enderror
                    @endif
                    <button type="submit" class="dadban-btn km-submit" wire:loading.attr="disabled">{{ __($mode === 'image' ? 'media.add_images' : 'media.add_video') }}</button>
                    <span wire:loading>{{ __('ui.knowledge_management.s58') }}</span>
                </form>
            @else
                <form wire:submit="addLink" class="space-y-4">
                    <p class="km-hint">{{ __('ui.knowledge_management.s59') }}</p>
                    <label>{{ __('ui.knowledge_management.s60') }}
                        <input type="url" dir="ltr" wire:model="linkUrl" class="dadban-input" placeholder="https://example.com/page">
                    </label>
                    @error('linkUrl') <p class="dadban-error">{{ $message }}</p> @enderror
                    <button type="submit" class="dadban-btn km-submit" wire:loading.attr="disabled">{{ __('ui.knowledge_management.s61') }}</button>
                    <span wire:loading wire:target="addLink">{{ __('ui.knowledge_management.s62') }}</span>
                </form>
            @endif
            </div>
        </section>

        <section class="km-panel" wire:poll.3s="pollSources">
            <div class="km-panel-head"><h3>{{ __('knowledge.sources_title') }}</h3></div>
            <div class="km-sources">
            @forelse ($sources as $source)
                @php
                    $stateLabel = ['analyzing' => __('media.stage_analyzing'), 'audio' => __('media.stage_audio'), 'transcribing' => __('media.stage_transcribing'), 'framing' => __('media.stage_framing'), 'vision' => __('media.stage_vision'), 'pending' => __('ui.knowledge_management.s34'), 'chunking' => __('ui.knowledge_management.s35'), 'embedding' => __('ui.knowledge_management.s36'), 'done' => __('ui.knowledge_management.s37'), 'ready' => __('ui.knowledge_management.s38'), 'off' => __('ui.knowledge_management.s39'), 'error' => __('ui.knowledge_management.s40'), 'failed' => __('ui.knowledge_management.s41')][$source->index_state] ?? $source->index_state;
                    $typeLabel = ['text' => __('ui.knowledge_management.s6'), 'web' => __('ui.knowledge_management.s8'), 'pdf' => 'PDF', 'docx' => 'Word', 'xlsx' => 'Excel', 'txt' => __('ui.knowledge_management.s31'), 'md' => 'Markdown', 'csv' => 'CSV', 'image' => __('media.src_image'), 'video' => __('media.src_video')][$source->source_type] ?? ($source->source_type ?: '—');
                    $tone = in_array($source->source_type, ['image','video'], true) ? $source->source_type : ($source->source_type === 'web' ? 'link' : ($source->source_type === 'text' ? 'text' : 'file'));
                @endphp
                <article class="km-source">
                    <span class="km-icon km-i-{{ $tone }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icons[$tone] !!}</svg>
                    </span>
                    <div class="km-source-main">
                        <div class="km-source-top">
                            <strong>{{ $source->title }}</strong>
                            <span class="km-badge km-st-{{ $source->index_state }}">{{ $stateLabel }}</span>
                            <span class="km-badge">{{ $typeLabel }}</span>
                            <span class="km-badge">{{ $source->active ? __('ui.knowledge_management.s43') : __('ui.knowledge_management.s42') }}</span>
                        </div>
                        @if ($source->url) <small dir="ltr" class="km-url">{{ $source->url }}</small> @endif
                        @if ($source->isMedia() && $source->media_path)
                            @php $mediaFile = basename($source->media_path); $meta = $source->mediaMeta(); @endphp
                            <div style="margin:8px 0">
                            @if ($source->source_type === 'image')
                                <img src="/knowledge-media/{{ $source->id }}/{{ $mediaFile }}" alt="{{ $source->title }}" style="max-width:220px;max-height:160px;border-radius:12px;object-fit:contain;background:#10231c">
                            @else
                                <video src="/knowledge-media/{{ $source->id }}/{{ $mediaFile }}" controls preload="metadata" style="max-width:320px;max-height:200px;border-radius:12px;background:#10231c"></video>
                                @if ($source->media_duration) <small>{{ __('media.duration') }}: {{ number_format($source->media_duration) }} {{ __('media.seconds') }}</small> @endif
                            @endif
                            @if (!empty($meta['calls_estimate'])) <small>{{ __('media.calls_estimate') }}: {{ number_format($meta['calls_estimate']) }}</small> @endif
                            @if (!empty($meta['cached'])) <small>{{ __('media.cached') }}</small> @endif
                            @if (!empty($meta['warning'])) <p class="dadban-error">{{ $meta['warning'] }}</p> @endif
                            @if (!empty($meta['analysis']['description'])) <small>{{ $meta['analysis']['description'] }}</small> @endif
                            </div>
                        @endif
                        <div class="km-progress"><div class="km-progress-bar @if ($source->index_state === 'failed') km-progress-failed @endif" style="width:{{ $source->progress }}%"></div></div>
                        <small>{{ $source->progress }}{{ __('ui.knowledge_management.s76') }} {{ number_format($source->chunk_count) }} {{ __('ui.knowledge_management.s77') }} {{ number_format($source->total_chunks) }} {{ __('ui.knowledge_management.s91') }}
                            @if ($source->synced_at) · {{ __('ui.knowledge_management.s79') }} {{ $source->synced_at }} @endif
                        </small>
                        @if ($source->index_state === 'failed' && $source->index_error)
                            <p class="dadban-error">{{ $source->index_error }}</p>
                        @endif
                        <div class="km-actions">
                            <button type="button" wire:click="showChunks({{ $source->id }})">{{ __('ui.knowledge_management.s80') }}</button>
                            @if ($source->isMedia()) <button type="button" wire:click="editMedia({{ $source->id }})">{{ __('media.edit_media') }}</button> @endif
                            @if ($source->url) <button type="button" wire:click="syncSource({{ $source->id }})">{{ __('ui.knowledge_management.s81') }}</button> @endif
                            @if ($source->index_state === 'failed')
                                <button type="button" class="km-danger" wire:click="reindex({{ $source->id }})">{{ __('ui.knowledge_management.s78') }}</button>
                            @else
                                <button type="button" wire:click="reindex({{ $source->id }})">{{ __('ui.knowledge_management.s82') }}</button>
                            @endif
                            <button type="button" wire:click="toggleActive({{ $source->id }})">{{ $source->active ? __('ui.knowledge_management.s42') : __('ui.knowledge_management.s43') }}</button>
                            <button type="button" class="km-danger" wire:click="deleteSource({{ $source->id }})" wire:confirm="{{ __('ui.knowledge_management.confirm_delete') }}">{{ __('ui.knowledge_management.s83') }}</button>
                        </div>
                        @if ($editingMediaId === $source->id)
                            <form wire:submit="saveMediaEdit" class="km-form space-y-4">
                                <label>{{ __('media.media_title') }}<input type="text" wire:model="editTitle" class="dadban-input"></label>
                                <label>{{ __('media.media_tags') }}<input type="text" wire:model="editTags" class="dadban-input"></label>
                                <label>{{ __('media.media_desc') }}<textarea wire:model="editDescription" rows="3" class="dadban-input"></textarea></label>
                                <button type="submit" class="dadban-btn km-submit">{{ __('media.save_reindex') }}</button>
                            </form>
                        @endif
                        @if ($chunksSourceId === $source->id)
                            <div class="km-chunks">
                                @forelse ($this->getChunks() as $chunk)
                                    <p class="dadban-chunk">{{ $chunk }}</p>
                                @empty
                                    <p>{{ __('ui.knowledge_management.s84') }}</p>
                                @endforelse
                            </div>
                        @endif
                    </div>
                </article>
            @empty
                <div class="km-empty">
                    <span class="km-icon km-i-text">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icons['file'] !!}</svg>
                    </span>
                    <strong>{{ __('knowledge.empty_title') }}</strong>
                    <p>{{ __('ui.knowledge_management.s85') }}</p>
                </div>
            @endforelse
            </div>
        </section>

        <section class="km-panel">
            <div class="km-panel-head"><h3>{{ __('knowledge.embedding_title') }}</h3></div>
            <p class="km-hint">{{ __('ui.knowledge_management.s64') }}</p>
            <div class="km-row">
                @if(auth()->user()->managesInstallation())
                <label>{{ __('ui.knowledge_management.s65') }}
                    <input type="number" min="10" max="300" wire:model="embeddingTimeout" class="dadban-input" style="max-width:160px">
                </label>
                <button type="button" class="dadban-btn" wire:click="saveEmbeddingTimeout">{{ __('ui.knowledge_management.s66') }}</button>
                @endif
                <button type="button" class="dadban-btn" wire:click="testEmbedding" wire:loading.attr="disabled">{{ __('ui.knowledge_management.s67') }}</button>
                @if(auth()->user()->managesInstallation())
                <label>{{ __('knowledge.engine_title') }}
                    <select wire:model="indexerEngine" class="dadban-input">
                        <option value="laravel">{{ __('knowledge.engine_laravel') }}</option>
                        <option value="python">{{ __('knowledge.engine_python') }}</option>
                    </select>
                </label>
                <button type="button" class="dadban-btn" wire:click="saveIndexerEngine">{{ __('ui.knowledge_management.s66') }}</button>
                @endif
                @if ($this->failedCount() > 0)
                    <button type="button" class="dadban-btn dadban-btn-danger" wire:click="retryFailed">{{ __('ui.knowledge_management.s68') }}{{ $this->failedCount() }})</button>
                @endif
            </div>
            @error('embeddingTimeout') <p class="dadban-error">{{ $message }}</p> @enderror
            <p class="km-hint">{{ __('knowledge.engine_hint') }}</p>
            @if ($embeddingTest)
                <p class="{{ $embeddingTest['ok'] ? '' : 'dadban-error' }}">
                    {{ __('ui.knowledge_management.s69') }}{{ isset($embeddingTest['service']) ? __('ui.knowledge_management.s29').$embeddingTest['service'].__('ui.knowledge_management.s30').$embeddingTest['model'] : '' }}:
                    {{ $embeddingTest['message'] }}@if (($embeddingTest['latency_ms'] ?? 0) > 0) ({{ number_format($embeddingTest['latency_ms']) }} {{ __('ui.knowledge_management.s70') }})@endif
                </p>
            @endif
        </section>

        <form wire:submit="askBot" class="km-panel space-y-4">
            <div class="km-panel-head"><h3>{{ __('knowledge.test_title') }}</h3></div>
            <p class="km-hint">{{ __('ui.knowledge_management.s87') }}</p>
            <label>{{ __('ui.knowledge_management.s16') }}
                <input type="text" wire:model="testQuestion" class="dadban-input" placeholder="{{ __('ui.knowledge_management.s45') }}">
            </label>
            @error('testQuestion') <p class="dadban-error">{{ $message }}</p> @enderror
            <button type="submit" class="dadban-btn km-submit" wire:loading.attr="disabled">{{ __('ui.knowledge_management.s88') }}</button>
            <span wire:loading wire:target="askBot">{{ __('ui.knowledge_management.s89') }}</span>
            @if ($testResult)
                <div class="km-form">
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
