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
            'tutorial' => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2Z"/><path d="M4 19a2 2 0 0 1 2-2h13"/><path d="m10 7 5 3-5 3Z"/>',
        ];
        $cards = [
            ['mode' => 'file', 'label' => 'src_file', 'desc' => 'src_file_desc', 'tone' => 'file'],
            ['mode' => 'link', 'label' => 'src_website', 'desc' => 'src_website_desc', 'tone' => 'link'],
            ['mode' => 'text', 'label' => 'src_text', 'desc' => 'src_text_desc', 'tone' => 'text'],
            ['mode' => 'image', 'label' => 'src_image', 'desc' => 'src_image_desc', 'tone' => 'image', 'media' => true],
            ['mode' => 'video', 'label' => 'src_video', 'desc' => 'src_video_desc', 'tone' => 'video', 'media' => true],
            ['mode' => 'tutorial', 'label' => 'src_tutorial', 'desc' => 'src_tutorial_desc', 'tone' => 'tutorial', 'media' => true],
            ['mode' => 'qa', 'label' => 'src_qa', 'desc' => 'src_qa_desc', 'tone' => 'qa', 'media' => true],
            ['mode' => 'article', 'label' => 'src_article', 'desc' => 'src_article_desc', 'tone' => 'text', 'media' => true],
        ];
        $soon = [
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

            @elseif ($mode === 'tutorial')
                <form wire:submit="saveTutorial" class="space-y-4">
                    <p class="km-hint">{{ __('media.tutorial_hint') }}</p>
                    <label>{{ __('media.tutorial_title') }}<input type="text" wire:model="tutorialTitle" class="dadban-input"></label>
                    @error('tutorialTitle') <p class="dadban-error">{{ $message }}</p> @enderror
                    <label>{{ __('media.tutorial_status') }}<select wire:model="tutorialStatus" class="dadban-input"><option value="published">{{ __('media.article_published') }}</option><option value="draft">{{ __('media.article_draft') }}</option></select></label>
                    <label>{{ __('media.tutorial_goal') }}<textarea wire:model="tutorialDescription" rows="3" class="dadban-input"></textarea></label>
                    <div class="km-row">
                        <label>{{ __('media.tutorial_tags_label') }}<input type="text" wire:model="tutorialTags" class="dadban-input" placeholder="{{ __('media.media_tags_ph') }}"></label>
                        <label>{{ __('media.tutorial_category') }}<input type="text" wire:model="tutorialCategory" class="dadban-input"></label>
                        <label>{{ __('media.tutorial_model') }}<input type="text" wire:model="tutorialModelName" class="dadban-input"></label>
                    </div>
                    <label class="km-drop">{{ __('media.tutorial_main_video') }}
                        <small>{{ __('media.tutorial_main_video_hint') }}</small>
                        <input type="file" wire:model="tutorialMainVideo" accept=".mp4,.webm,.mov,.mkv" class="dadban-input">
                    </label>
                    @error('tutorialMainVideo') <p class="dadban-error">{{ $message }}</p> @enderror
                    <h4>{{ __('media.tutorial_steps') }}</h4>
                    @foreach ($tutorialSteps as $index => $step)
                        <fieldset class="km-form space-y-4" wire:key="tutorial-step-{{ $index }}-{{ $step['id'] ?? 'new' }}">
                            <legend><strong>{{ __('media.tutorial_step_label', ['number' => $index + 1]) }}</strong></legend>
                            <div class="km-actions">
                                <button type="button" wire:click="moveTutorialStep({{ $index }}, -1)">{{ __('media.tutorial_move_up') }}</button>
                                <button type="button" wire:click="moveTutorialStep({{ $index }}, 1)">{{ __('media.tutorial_move_down') }}</button>
                                <button type="button" class="km-danger" wire:click="removeTutorialStep({{ $index }})">{{ __('media.tutorial_remove_step') }}</button>
                            </div>
                            <label>{{ __('media.tutorial_step_title') }}<input type="text" wire:model="tutorialSteps.{{ $index }}.title" class="dadban-input"></label>
                            @error('tutorialSteps.'.$index.'.title') <p class="dadban-error">{{ $message }}</p> @enderror
                            <label>{{ __('media.tutorial_step_body') }}<textarea wire:model="tutorialSteps.{{ $index }}.body" rows="4" class="dadban-input"></textarea></label>
                            @error('tutorialSteps.'.$index.'.body') <p class="dadban-error">{{ $message }}</p> @enderror
                            <label>{{ __('media.tutorial_step_safety') }}<textarea wire:model="tutorialSteps.{{ $index }}.safety" rows="2" class="dadban-input"></textarea></label>
                            <label class="km-drop">{{ __('media.tutorial_step_images') }}
                                <input type="file" wire:model="tutorialStepImages.{{ $index }}" multiple accept=".jpg,.jpeg,.png,.webp,.gif,.svg" class="dadban-input">
                            </label>
                            @error('tutorialStepImages.'.$index.'.*') <p class="dadban-error">{{ $message }}</p> @enderror
                            <label class="km-drop">{{ __('media.tutorial_step_video') }}
                                <input type="file" wire:model="tutorialStepVideos.{{ $index }}" accept=".mp4,.webm,.mov,.mkv" class="dadban-input">
                            </label>
                            @error('tutorialStepVideos.'.$index) <p class="dadban-error">{{ $message }}</p> @enderror
                            <div class="km-row">
                                <label>{{ __('media.tutorial_video_start') }}<input type="text" dir="ltr" wire:model="tutorialSteps.{{ $index }}.video_start" class="dadban-input" placeholder="01:30"></label>
                                <label>{{ __('media.tutorial_video_end') }}<input type="text" dir="ltr" wire:model="tutorialSteps.{{ $index }}.video_end" class="dadban-input" placeholder="02:10"></label>
                            </div>
                            @if (!empty($step['id']))
                                @php $existingMedia = \App\Models\LegalSource::where('tutorial_step_id', $step['id'])->whereIn('source_type', ['image','video'])->get(); @endphp
                                @if ($existingMedia->isNotEmpty())
                                    <div><strong>{{ __('media.tutorial_existing_media') }}</strong>
                                    @foreach ($existingMedia as $mediaSource)
                                        <label class="km-switch-row"><span>{{ $mediaSource->title }} — {{ $mediaSource->index_state }}</span>
                                            <span><input type="checkbox" wire:model="tutorialSteps.{{ $index }}.remove_media_ids" value="{{ $mediaSource->id }}"> {{ __('media.tutorial_remove_media') }}</span>
                                        </label>
                                    @endforeach</div>
                                @endif
                            @endif
                        </fieldset>
                    @endforeach
                    <button type="button" class="dadban-btn" wire:click="addTutorialStep">{{ __('media.tutorial_add_step') }}</button>
                    <button type="submit" class="dadban-btn km-submit" wire:loading.attr="disabled">{{ __('media.tutorial_save') }}</button>
                    <span wire:loading>{{ __('ui.knowledge_management.s58') }}</span>
                </form>

            @elseif ($mode === 'qa')
                <form wire:submit="saveQa" class="space-y-4">
                    <label>{{ __('media.qa_question') }}<input type="text" wire:model="qaQuestion" class="dadban-input"></label>
                    @error('qaQuestion') <p class="dadban-error">{{ $message }}</p> @enderror
                    <label>{{ __('media.qa_variants') }}<small>{{ __('media.qa_variants_hint') }}</small><textarea wire:model="qaVariants" rows="3" class="dadban-input"></textarea></label>
                    <label>{{ __('media.qa_answer') }}<textarea wire:model="qaAnswer" rows="5" class="dadban-input"></textarea></label>
                    @error('qaAnswer') <p class="dadban-error">{{ $message }}</p> @enderror
                    <div class="km-row">
                        <label>{{ __('media.tutorial_category') }}<input type="text" wire:model="qaCategory" class="dadban-input"></label>
                        <label>{{ __('media.tutorial_tags_label') }}<input type="text" wire:model="qaTags" class="dadban-input"></label>
                    </div>
                    <label>{{ __('media.qa_related_url') }}<input type="url" dir="ltr" wire:model="qaRelatedUrl" class="dadban-input"></label>
                    <label class="km-switch-row"><span>{{ __('media.content_active') }}</span><span class="km-switch"><input type="checkbox" wire:model="qaActive"><span class="km-track"><span class="km-knob"></span></span></span></label>
                    <button type="submit" class="dadban-btn km-submit">{{ __('media.qa_save') }}</button>
                </form>
                <form wire:submit="importQa" class="km-form space-y-4">
                    <h4>{{ __('media.qa_import') }}</h4><p class="km-hint">{{ __('media.qa_import_hint') }}</p>
                    <textarea wire:model="qaImportText" rows="5" class="dadban-input" placeholder="سؤال | جواب | شکل دیگر"></textarea>
                    <label class="km-drop">{{ __('media.qa_import_file') }}<input type="file" wire:model="qaImportFile" accept=".txt,.csv,.xlsx" class="dadban-input"></label>
                    <button type="submit" class="dadban-btn">{{ __('media.qa_import_button') }}</button>
                </form>
            @elseif ($mode === 'article')
                <form wire:submit="saveArticle" class="space-y-4">
                    <label>{{ __('media.article_title') }}<input type="text" wire:model="articleTitle" class="dadban-input"></label>
                    @error('articleTitle') <p class="dadban-error">{{ $message }}</p> @enderror
                    <label>{{ __('media.article_summary') }}<textarea wire:model="articleSummary" rows="3" class="dadban-input"></textarea></label>
                    <label>{{ __('media.article_body') }}<textarea wire:model="articleBody" rows="12" class="dadban-input"></textarea></label>
                    @error('articleBody') <p class="dadban-error">{{ $message }}</p> @enderror
                    <div class="km-row">
                        <label>{{ __('media.tutorial_category') }}<input type="text" wire:model="articleCategory" class="dadban-input"></label>
                        <label>{{ __('media.tutorial_tags_label') }}<input type="text" wire:model="articleTags" class="dadban-input"></label>
                        <label>{{ __('media.article_status') }}<select wire:model="articleStatus" class="dadban-input"><option value="draft">{{ __('media.article_draft') }}</option><option value="published">{{ __('media.article_published') }}</option></select></label>
                    </div>
                    <div class="km-row">
                        <label>{{ __('media.article_slug') }}<input type="text" dir="ltr" wire:model="articleSlug" class="dadban-input"></label>
                        <label>{{ __('media.article_external_url') }}<input type="url" dir="ltr" wire:model="articleExternalUrl" class="dadban-input"></label>
                    </div>
                    <label class="km-drop">{{ __('media.article_cover') }}<input type="file" wire:model="articleCover" accept=".jpg,.jpeg,.png,.webp,.gif,.svg" class="dadban-input"></label>
                    <button type="submit" class="dadban-btn km-submit">{{ __('media.article_save') }}</button>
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



        @php $qas = $this->getQas(); $articles = $this->getArticles(); @endphp
        @if ($qas->isNotEmpty())
        <section class="km-panel" wire:poll.3s="pollSources"><div class="km-panel-head"><h3>{{ __('media.src_qa') }}</h3></div><div class="km-sources">
            @foreach ($qas as $qa)<article class="km-source"><div class="km-source-main">
                <div class="km-source-top"><strong>{{ $qa->question }}</strong><span class="km-badge">{{ $qa->active ? __('media.content_active') : __('ui.knowledge_management.s42') }}</span>@if($qa->category)<span class="km-badge">{{ $qa->category }}</span>@endif</div>
                <small>{{ $qa->answer }}</small>
                @foreach ($qa->sources as $qaSource)<small>{{ $qaSource->index_state }} — {{ $qaSource->indexProgress() }}%</small>@if($qaSource->index_error)<p class="dadban-error">{{ $qaSource->index_error }}</p>@endif @endforeach
                <div class="km-actions"><button type="button" wire:click="editQa({{ $qa->id }})">{{ __('media.content_edit') }}</button><button type="button" wire:click="toggleQa({{ $qa->id }})">{{ $qa->active ? __('ui.knowledge_management.s42') : __('ui.knowledge_management.s43') }}</button><button type="button" class="km-danger" wire:click="deleteQa({{ $qa->id }})" wire:confirm="{{ __('ui.knowledge_management.confirm_delete') }}">{{ __('ui.knowledge_management.s83') }}</button></div>
            </div></article>@endforeach
        </div></section>@endif
        @if ($articles->isNotEmpty())
        <section class="km-panel" wire:poll.3s="pollSources"><div class="km-panel-head"><h3>{{ __('media.src_article') }}</h3></div><div class="km-sources">
            @foreach ($articles as $article)<article class="km-source"><div class="km-source-main">
                <div class="km-source-top"><strong>{{ $article->title }}</strong><span class="km-badge">{{ $article->status === 'published' ? __('media.article_published') : __('media.article_draft') }}</span>@if($article->category)<span class="km-badge">{{ $article->category }}</span>@endif</div>
                @if($article->summary)<small>{{ $article->summary }}</small>@endif
                <small dir="ltr">{{ $article->publicUrl() }}</small>
                @foreach ($article->sources as $articleSource)<small>{{ $articleSource->source_type }}: {{ $articleSource->index_state }} — {{ $articleSource->indexProgress() }}%</small>@if($articleSource->index_error)<p class="dadban-error">{{ $articleSource->index_error }}</p>@endif @endforeach
                <div class="km-actions"><button type="button" wire:click="editArticle({{ $article->id }})">{{ __('media.content_edit') }}</button><a href="{{ $article->publicUrl() }}" target="_blank" rel="noopener">{{ __('media.read_article') }}</a><button type="button" class="km-danger" wire:click="deleteArticle({{ $article->id }})" wire:confirm="{{ __('ui.knowledge_management.confirm_delete') }}">{{ __('ui.knowledge_management.s83') }}</button></div>
            </div></article>@endforeach
        </div></section>@endif

        @php $tutorials = $this->getTutorials(); @endphp
        @if ($tutorials->isNotEmpty())
        <section class="km-panel" wire:poll.3s="pollSources">
            <div class="km-panel-head"><h3>{{ __('media.tutorial_list') }}</h3></div>
            <div class="km-sources">
            @foreach ($tutorials as $tutorial)
                <article class="km-source">
                    <span class="km-icon km-i-video"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icons['tutorial'] !!}</svg></span>
                    <div class="km-source-main">
                        <div class="km-source-top"><strong>{{ $tutorial->title }}</strong>
                            <span class="km-badge">{{ __('media.src_tutorial') }}</span>
                            <span class="km-badge">{{ $tutorial->steps->count() }} {{ __('media.tutorial_steps') }}</span>
                            @if ($tutorial->model_name)<span class="km-badge">{{ $tutorial->model_name }}</span>@endif
                        </div>
                        @if ($tutorial->description)<small>{{ $tutorial->description }}</small>@endif
                        @foreach ($tutorial->steps as $step)
                            <div class="km-form">
                                <strong>{{ __('media.tutorial_step_label', ['number' => $step->position]) }} — {{ $step->title }}</strong>
                                @foreach ($step->sources as $stepSource)
                                    <small>{{ $stepSource->source_type === 'tutorial_step' ? __('ui.knowledge_management.s6') : ($stepSource->source_type === 'image' ? __('media.src_image') : __('media.src_video')) }}: {{ $stepSource->index_state }} — {{ $stepSource->indexProgress() }}%</small>
                                    @if ($stepSource->index_state === 'failed' && $stepSource->index_error)<p class="dadban-error">{{ $stepSource->index_error }}</p>@endif
                                @endforeach
                            </div>
                        @endforeach
                        <div class="km-actions">
                            <button type="button" wire:click="editTutorial({{ $tutorial->id }})">{{ __('media.tutorial_edit') }}</button>
                            @if ($tutorial->slug && $tutorial->status === 'published')<a href="{{ $tutorial->publicUrl() }}" target="_blank" rel="noopener">{{ __('media.view_tutorial') }}</a>@endif
                            <button type="button" wire:click="retryTutorial({{ $tutorial->id }})">{{ __('media.tutorial_retry') }}</button>
                            <button type="button" class="km-danger" wire:click="deleteTutorial({{ $tutorial->id }})" wire:confirm="{{ __('ui.knowledge_management.confirm_delete') }}">{{ __('ui.knowledge_management.s83') }}</button>
                        </div>
                    </div>
                </article>
            @endforeach
            </div>
        </section>
        @endif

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
                        @if (!empty($source->extraction_reason))<small>{{ __('engines.extraction_report') }}: {{ $source->extraction_reason }}</small>@endif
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
                            @if ($source->archived_at)
                                <button type="button" wire:click="unarchiveSource({{ $source->id }})">{{ __('knowledge.source_unarchive') }}</button>
                                <small>{{ $source->archive_reason }} · {{ $source->archived_at }}</small>
                            @else
                                <button type="button" wire:click="archiveSource({{ $source->id }})">{{ __('knowledge.source_archive') }}</button>
                            @endif
                            @if (in_array($source->index_state, ['pending','chunking','embedding'], true))
                                <button type="button" wire:click="cancelIndex({{ $source->id }})">{{ __('knowledge.index_cancel') }}</button>
                            @endif
                            <small>{{ __('knowledge.chunk_hits') }}: {{ number_format($source->hit_count ?? 0) }}</small>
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
                                    <div class="dadban-chunk">
                                        <strong>{{ __('knowledge.chunk_child') }}</strong>
                                        <p style="white-space:pre-wrap">{{ is_array($chunk) ? $chunk['text'] : $chunk }}</p>
                                        @if (is_array($chunk) && ($chunk['parent'] ?? '') !== $chunk['text'])
                                            <strong>{{ __('knowledge.chunk_parent') }}</strong>
                                            <p style="white-space:pre-wrap">{{ $chunk['parent'] }}</p>
                                        @endif
                                        @if (is_array($chunk))
                                            <p class="km-hint">
                                                @if (! empty($chunk['heading_path'])) {{ __('knowledge.heading_path') }}: {{ $chunk['heading_path'] }} · @endif
                                                @if (isset($chunk['char_start'])) {{ __('knowledge.char_span') }}: {{ number_format($chunk['char_start']) }}–{{ number_format($chunk['char_end'] ?? 0) }} · @endif
                                                {{ __('knowledge.chunk_hits') }}: {{ number_format($chunk['hit_count'] ?? 0) }}
                                            </p>
                                            <button type="button" wire:click="toggleChunk({{ $chunk['id'] }}, {{ ($chunk['enabled'] ?? true) ? 'false' : 'true' }})">{{ ($chunk['enabled'] ?? true) ? __('knowledge.chunk_disable') : __('knowledge.chunk_enable') }}</button>
                                        @endif
                                    </div>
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



        <section class="km-panel space-y-4">
            <div class="km-panel-head"><h3>{{ __('knowledge.rag_settings_title') }}</h3></div>
            <p class="km-hint">{{ __('knowledge.rag_settings_hint') }}</p>
            @php($ragHealth = $this->ragHealth())
            <p class="km-hint">
                {{ $ragHealth['embedding_ready'] ? __('knowledge.rag_health_embedding_ok') : __('knowledge.rag_health_embedding_missing') }} ·
                {{ __('knowledge.rag_health_chunks') }}: {{ number_format($ragHealth['ready_chunks']) }} ·
                {{ __('knowledge.rag_health_parent') }}: {{ number_format($ragHealth['parent_chunks']) }} ·
                {{ __('knowledge.rag_health_engine') }}: {{ $ragHealth['engine'] }}
            </p>
            <p class="km-hint">{{ __('knowledge.rag_health_parent_hint') }}</p>
            <label><input type="checkbox" wire:model="ragHybrid"> {{ __('knowledge.rag_hybrid') }}</label>
            <p class="km-hint">{{ __('knowledge.rag_hybrid_hint') }}</p>
            <label><input type="checkbox" wire:model="ragRerank"> {{ __('knowledge.rag_rerank') }}</label>
            <p class="km-hint">{{ __('knowledge.rag_rerank_hint') }}</p>
            <label><input type="checkbox" wire:model="ragParentContext"> {{ __('knowledge.rag_parent') }}</label>
            <p class="km-hint">{{ __('knowledge.rag_parent_hint') }}</p>
            <label><input type="checkbox" wire:model="ragMetadataFilter"> {{ __('knowledge.rag_metadata_filter') }}</label>
            <p class="km-hint">{{ __('knowledge.rag_metadata_filter_hint') }}</p>
            <label><input type="checkbox" wire:model="ragCache"> {{ __('knowledge.rag_cache') }}</label>
            <p class="km-hint">{{ __('knowledge.rag_cache_hint') }} · {{ __('knowledge.cache_hits') }}: {{ number_format($this->cacheStats()['embedding_hits']) }} / {{ number_format($this->cacheStats()['answer_hits']) }}</p>
            <label><input type="checkbox" wire:model="ragAnswerHistory"> {{ __('knowledge.rag_answer_history') }}</label>
            <p class="km-hint">{{ __('knowledge.rag_answer_history_hint') }}</p>
            <label><input type="checkbox" wire:model="ragApproxIndex"> {{ __('knowledge.rag_approx_index') }}</label>
            <p class="km-hint">{{ __('knowledge.rag_approx_index_hint') }}</p>
            <label>{{ __('knowledge.abstain_threshold') }}
                <input type="text" inputmode="decimal" wire:model="abstainThreshold" class="dadban-input" placeholder="0.45">
            </label>
            <label>{{ __('knowledge.abstain_questions') }}
                <textarea wire:model="abstainQuestions" class="dadban-input" rows="3"></textarea>
            </label>
            <button type="button" class="dadban-btn" wire:click="previewAbstention" wire:loading.attr="disabled">{{ __('knowledge.abstain_preview') }}</button>
            @if ($abstainPreview)
                <p class="km-hint">{{ number_format($abstainPreview['answered']) }} / {{ number_format($abstainPreview['total']) }} · {{ $abstainPreview['threshold'] }}</p>
                @foreach ($abstainPreview['rows'] as $row)
                    <p class="km-hint">{{ $row['question'] }} — {{ $row['answered'] ? __('knowledge.abstain_answered') : __('knowledge.abstain_abstains') }}@if ($row['top']) · {{ $row['top'] }}@endif</p>
                @endforeach
            @endif
            <button type="button" class="dadban-btn km-submit" wire:click="saveRagSettings" wire:loading.attr="disabled">{{ __('knowledge.rag_save') }}</button>
        </section>
        <section class="km-panel space-y-4">
            <div class="km-panel-head"><h3>{{ __('knowledge.meta_title') }}</h3></div>
            @foreach ($this->getMetadataFields() as $field)
                <p class="km-hint">{{ $field['label'] }} · <code>{{ $field['key'] }}</code> · {{ $field['field_type'] === 'date' ? __('knowledge.meta_type_date') : __('knowledge.meta_type_text') }}</p>
            @endforeach
            <label>{{ __('knowledge.meta_key') }}<input type="text" wire:model="metaFieldKey" class="dadban-input"></label>
            <label>{{ __('knowledge.meta_label') }}<input type="text" wire:model="metaFieldLabel" class="dadban-input"></label>
            <label><select wire:model="metaFieldType" class="dadban-input">
                <option value="text">{{ __('knowledge.meta_type_text') }}</option>
                <option value="date">{{ __('knowledge.meta_type_date') }}</option>
            </select></label>
            <button type="button" class="dadban-btn" wire:click="defineMetadataField">{{ __('knowledge.meta_define') }}</button>
            <label>{{ __('knowledge.meta_source') }}<input type="number" wire:model="metaSourceId" class="dadban-input"></label>
            <label>{{ __('knowledge.meta_key') }}<input type="text" wire:model="metaFieldForValue" class="dadban-input"></label>
            <label>{{ __('knowledge.meta_value') }}<input type="text" wire:model="metaValue" class="dadban-input"></label>
            <button type="button" class="dadban-btn" wire:click="setMetadataValue">{{ __('knowledge.meta_set_value') }}</button>
            <label>{{ __('knowledge.archive_reason') }}<input type="text" wire:model="archiveReason" class="dadban-input"></label>
        </section>
        <section class="km-panel space-y-4">
            <div class="km-panel-head"><h3>{{ __('knowledge.estimate_title') }}</h3></div>
            <button type="button" class="dadban-btn" wire:click="estimateText">{{ __('knowledge.estimate_run') }}</button>
            @if ($indexEstimate)
                <p class="km-hint">
                    {{ number_format($indexEstimate['chunks']) }} {{ __('knowledge.estimate_chunks') }} ·
                    {{ number_format($indexEstimate['tokens']) }} {{ __('knowledge.estimate_tokens') }} ·
                    {{ __('knowledge.estimate_cost') }}: {{ $indexEstimate['cost'] }} ·
                    {{ __('knowledge.estimate_seconds') }}: {{ number_format($indexEstimate['seconds']) }}
                    @if ($indexEstimate['cap'] !== null) · {{ __('knowledge.estimate_cap') }}: {{ $indexEstimate['cap'] }} @endif
                </p>
                @if ($indexEstimate['over_cap'])
                    <p class="dadban-error">{{ __('knowledge.estimate_over_cap') }}</p>
                    <label><input type="checkbox" wire:model="confirmOverCap"> {{ __('knowledge.estimate_confirm') }}</label>
                @endif
            @endif
        </section>
        <section class="km-panel space-y-4">
            <div class="km-panel-head"><h3>{{ __('knowledge.unanswered_title') }}</h3></div>
            <label>{{ __('knowledge.unanswered_answer') }}
                <textarea wire:model="unansweredAnswer" class="dadban-input" rows="2"></textarea>
            </label>
            @forelse ($this->getUnanswered() as $row)
                <div class="dadban-chunk">
                    <strong>{{ $row->question }}</strong>
                    <p class="km-hint">{{ __('knowledge.unanswered_topic') }}: {{ $row->topic ?? '' }} · {{ __('knowledge.unanswered_hits') }}: {{ number_format($row->hits) }} · {{ __('knowledge.unanswered_last') }}: {{ $row->last_asked_at }}</p>
                    <button type="button" class="dadban-btn" wire:click="createQaFromUnanswered({{ $row->id }})">{{ __('knowledge.unanswered_add_qa') }}</button>
                    <button type="button" class="dadban-btn" wire:click="retestUnanswered({{ $row->id }})">{{ __('knowledge.unanswered_retest') }}</button>
                </div>
            @empty
                <p class="km-hint">—</p>
            @endforelse
            <h4>{{ __('knowledge.most_used_qa') }}</h4>
            @foreach ($this->getMostUsedQa() as $qa)
                <p class="km-hint">{{ $qa->question }} · {{ number_format($qa->hit_count) }}</p>
            @endforeach
            <h4>{{ __('knowledge.unanswered_without_qa') }}</h4>
            @foreach ($this->getUnansweredWithoutQa() as $row)
                <p class="km-hint">{{ $row->question }} · {{ number_format($row->hits) }}</p>
            @endforeach
        </section>
        <form wire:submit="testRetrieval" class="km-panel space-y-4">
            <div class="km-panel-head"><h3>{{ __('knowledge.retrieval_title') }}</h3></div>
            <p class="km-hint">{{ __('knowledge.retrieval_hint') }}</p>
            <label>{{ __('knowledge.retrieval_question') }}
                <input type="text" wire:model="retrievalQuestion" class="dadban-input">
            </label>
            <label>{{ __('knowledge.retrieval_filter_key') }}
                <input type="text" wire:model="retrievalFilterKey" class="dadban-input">
            </label>
            <label>{{ __('knowledge.retrieval_filter_value') }}
                <input type="text" wire:model="retrievalFilterValue" class="dadban-input">
            </label>
            @error('retrievalQuestion') <p class="dadban-error">{{ $message }}</p> @enderror
            <button type="submit" class="dadban-btn km-submit" wire:loading.attr="disabled">{{ __('knowledge.retrieval_run') }}</button>
            @if ($retrievalResult)
                @if (! empty($retrievalResult['error']))
                    <p class="dadban-error">{{ $retrievalResult['error'] }}</p>
                @endif
                @if (! empty($retrievalResult['metadata_filter']['applied']))
                    <p class="km-hint">{{ __('knowledge.metadata_applied') }}: {{ json_encode($retrievalResult['metadata_filter']['applied'], JSON_UNESCAPED_UNICODE) }}</p>
                @endif
                @if (! empty($retrievalResult['metadata_filter']['fallback']))
                    <p class="dadban-error">{{ __('knowledge.metadata_fallback') }}</p>
                @endif
                @if (! empty($retrievalResult['timings']))
                    <p class="km-hint">
                        {{ __('knowledge.timing_embedding') }}: {{ number_format($retrievalResult['timings']['embedding_ms'] ?? 0) }} {{ __('knowledge.timing_ms') }} ·
                        {{ __('knowledge.timing_retrieval') }}: {{ number_format($retrievalResult['timings']['retrieval_ms'] ?? 0) }} {{ __('knowledge.timing_ms') }} ·
                        {{ __('knowledge.timing_rerank') }}: {{ number_format($retrievalResult['timings']['rerank_ms'] ?? 0) }} {{ __('knowledge.timing_ms') }} ·
                        {{ __('knowledge.timing_total') }}: {{ number_format($retrievalResult['timings']['total_ms'] ?? 0) }} {{ __('knowledge.timing_ms') }}
                    </p>
                @endif
                <div class="km-form">
                    @forelse ($retrievalResult['refs'] as $i => $ref)
                        <div class="dadban-chunk">
                            <strong>[{{ $i + 1 }}] {{ $ref['title'] ?? '' }}</strong>
                            <p class="km-hint">
                                {{ __('knowledge.score_semantic') }}: {{ number_format((float) ($ref['semantic_score'] ?? 0), 3) }} ·
                                {{ __('knowledge.score_text') }}: {{ number_format((float) ($ref['text_score'] ?? 0), 3) }} ·
                                {{ __('knowledge.score_final') }}: {{ number_format((float) ($ref['rerank_score'] ?? 0), 3) }}
                                @if (! empty($ref['heading_path'])) · {{ __('knowledge.heading_path') }}: {{ $ref['heading_path'] }} @endif
                                @if (isset($ref['char_start'])) · {{ __('knowledge.char_span') }}: {{ number_format($ref['char_start']) }}–{{ number_format($ref['char_end'] ?? 0) }} @endif
                            </p>
                            <strong>{{ __('knowledge.chunk_child') }}</strong>
                            <p style="white-space:pre-wrap">{{ $ref['child_text'] ?? $ref['text'] ?? '' }}</p>
                            @if (($ref['text'] ?? '') !== ($ref['child_text'] ?? ''))
                                <strong>{{ __('knowledge.chunk_parent') }}</strong>
                                <p style="white-space:pre-wrap">{{ $ref['text'] }}</p>
                            @endif
                        </div>
                    @empty
                        <p>{{ __('knowledge.retrieval_empty') }}</p>
                    @endforelse
                </div>
            @endif
        </form>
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
                    @if (! empty($testResult['timings']))
                        <p class="km-hint">
                            {{ __('knowledge.timing_embedding') }}: {{ number_format($testResult['timings']['embedding_ms'] ?? 0) }} {{ __('knowledge.timing_ms') }} ·
                            {{ __('knowledge.timing_retrieval') }}: {{ number_format($testResult['timings']['retrieval_ms'] ?? 0) }} {{ __('knowledge.timing_ms') }} ·
                            {{ __('knowledge.timing_first_token') }}: {{ number_format($testResult['timings']['llm_first_token_ms'] ?? 0) }} {{ __('knowledge.timing_ms') }} ·
                            {{ __('knowledge.timing_total') }}: {{ number_format($testResult['timings']['total_ms'] ?? 0) }} {{ __('knowledge.timing_ms') }}
                        </p>
                    @endif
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
