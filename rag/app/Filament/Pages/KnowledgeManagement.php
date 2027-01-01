<?php

namespace App\Filament\Pages;

use App\Jobs\IndexSource;
use App\Models\AppSetting;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeQa;
use App\Models\KnowledgeTutorial;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Services\ContentManager;
use App\Services\DocumentExtractor;
use App\Services\ErrorRecorder;
use App\Services\IndexerEngine;
use App\Services\IndexEstimator;
use App\Services\IndexFairQueue;
use App\Services\KnowledgeCache;
use App\Services\KnowledgeLoop;
use App\Services\KnowledgeSync;
use App\Services\LegalAnswer;
use App\Services\LlmAdminService;
use App\Services\MediaIndexer;
use App\Services\MetadataFilter;
use App\Services\ModelGateway;
use App\Services\TutorialManager;
use App\Services\VectorSearch;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class KnowledgeManagement extends Page
{
    public static function canAccess(): bool
    {
        return auth()->user()?->hasWorkspaceRole('owner', 'knowledge_admin', 'supervisor') ?? false;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    use WithFileUploads;

    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return __('ui.nav.knowledge');
    }

    public function getTitle(): string
    {
        return __('ui.nav.knowledge_title');
    }

    protected string $view = 'filament.pages.knowledge-management';

    public ?int $botId = null;

    /** @var array<int, TemporaryUploadedFile> */
    public array $files = [];

    public ?int $chunksSourceId = null;

    public string $mode = 'text';

    public string $textTitle = '';

    public string $textBody = '';

    public string $linkUrl = '';

    /** @var array<int, TemporaryUploadedFile> */
    public array $images = [];

    public $video = null;

    public string $mediaTitle = '';

    public string $mediaTags = '';

    public string $mediaDescription = '';

    public ?int $editingMediaId = null;

    public string $editTitle = '';

    public string $editTags = '';

    public string $editDescription = '';

    public bool $active = true;

    public ?int $editingTutorialId = null;

    public string $tutorialTitle = '';

    public string $tutorialDescription = '';

    public string $tutorialTags = '';

    public string $tutorialCategory = '';

    public string $tutorialModelName = '';

    /** @var array<int, array{id:?int,title:string,body:string,safety:string,video_start:string,video_end:string,remove_media_ids:array<int,int>}> */
    public array $tutorialSteps = [];

    /** @var array<int, array<int, TemporaryUploadedFile>> */
    public array $tutorialStepImages = [];

    /** @var array<int, TemporaryUploadedFile|null> */
    public array $tutorialStepVideos = [];

    public $tutorialMainVideo = null;

    public string $tutorialStatus = 'published';

    public ?int $editingQaId = null;

    public string $qaQuestion = '';

    public string $qaVariants = '';

    public string $qaAnswer = '';

    public string $qaCategory = '';

    public string $qaTags = '';

    public string $qaRelatedUrl = '';

    public bool $qaActive = true;

    public string $qaImportText = '';

    public $qaImportFile = null;

    public ?int $editingArticleId = null;

    public string $articleTitle = '';

    public string $articleSummary = '';

    public string $articleBody = '';

    public string $articleCategory = '';

    public string $articleTags = '';

    public string $articleStatus = 'draft';

    public string $articleSlug = '';

    public string $articleExternalUrl = '';

    public $articleCover = null;

    public string $testQuestion = '';

    public ?array $testResult = null;

    public string $retrievalQuestion = '';

    public ?array $retrievalResult = null;

    public bool $ragHybrid = false;

    public bool $ragRerank = false;

    public bool $ragParentContext = false;

    public bool $ragMetadataFilter = false;

    public bool $ragCache = false;

    public bool $ragAnswerHistory = false;

    public bool $ragApproxIndex = false;

    public string $abstainThreshold = '';

    public string $abstainQuestions = '';

    public ?array $abstainPreview = null;

    public string $metaFieldKey = '';

    public string $metaFieldLabel = '';

    public string $metaFieldType = 'text';

    public ?int $metaSourceId = null;

    public string $metaFieldForValue = '';

    public string $metaValue = '';

    public string $retrievalFilterKey = '';

    public string $retrievalFilterValue = '';

    public ?array $indexEstimate = null;

    public bool $confirmOverCap = false;

    public string $unansweredAnswer = '';

    public ?array $retestResult = null;

    public string $archiveReason = '';

    public int $embeddingTimeout = 60;

    public string $indexerEngine = 'laravel';

    public ?array $embeddingTest = null;

    /** @var array<int, string> last index_state seen per source, for
     *  ready/failed notifications on transition only (no reload spam). */
    public array $seenStates = [];

    public function mount(): void
    {
        $requested = (int) request('bot');
        $this->botId = LegalSetting::visibleTo(auth()->user())->whereKey($requested)->value('id') ?? LegalSetting::visibleTo(auth()->user())->orderBy('id')->value('id');
        $this->embeddingTimeout = ModelGateway::embeddingTimeout();
        $this->indexerEngine = IndexerEngine::engine();
        $this->tutorialSteps = [$this->blankTutorialStep()];
        $this->seenStates = $this->botId
            ? $this->sources()->pluck('index_state', 'id')->map(fn ($state) => (string) $state)->all()
            : [];
    }

    /** Called by wire:poll every 3s: notify once when a source finishes. */
    public function pollSources(): void
    {
        if (! $this->botId) {
            return;
        }
        foreach ($this->sources()->get(['id', 'title', 'index_state']) as $source) {
            $previous = $this->seenStates[$source->id] ?? null;
            if ($previous !== null && $previous !== $source->index_state
                && in_array($previous, ['pending', 'chunking', 'embedding', 'analyzing', 'audio', 'transcribing', 'framing', 'vision'], true)) {
                if (in_array($source->index_state, ['ready', 'done'], true)) {
                    Notification::make()
                        ->title(__('ui.knowledge_management.s92').$source->title)
                        ->body(number_format($source->readyChunkCount()).__('ui.knowledge_management.s93'))
                        ->success()->send();
                } elseif ($source->index_state === 'failed') {
                    Notification::make()
                        ->title(__('ui.knowledge_management.s94').$source->title)
                        ->danger()->send();
                }
            }
            $this->seenStates[$source->id] = (string) $source->index_state;
        }
    }

    public function getBots()
    {
        return LegalSetting::visibleTo(auth()->user())->orderBy('id')->get(['id', 'name', 'embedding_provider', 'embedding_model']);
    }

    private function sources(): Builder
    {
        return LegalSource::where('bot_id', $this->botId)->whereNull('tutorial_id')->whereNull('article_id')->whereNull('qa_id')
            ->whereIn('bot_id', LegalSetting::visibleTo(auth()->user())->select('id'));
    }

    public function updatedBotId(): void
    {
        $bot = $this->botId ? LegalSetting::visibleTo(auth()->user())->find($this->botId) : null;
        $this->ragHybrid = (bool) ($bot?->rag_hybrid ?? false);
        $this->ragRerank = (bool) ($bot?->rag_rerank ?? false);
        $this->ragParentContext = (bool) ($bot?->rag_parent_context ?? false);
        $this->ragMetadataFilter = (bool) ($bot?->rag_metadata_filter ?? false);
        $this->ragCache = (bool) ($bot?->rag_cache ?? false);
        $this->ragAnswerHistory = (bool) ($bot?->rag_answer_history ?? false);
        $this->ragApproxIndex = (bool) ($bot?->rag_approx_index ?? false);
        $this->abstainThreshold = $bot?->rag_abstain_threshold !== null && $bot?->rag_abstain_threshold !== null
            ? (string) $bot->rag_abstain_threshold : '';
        $this->reset(['chunksSourceId', 'testResult', 'retrievalResult', 'embeddingTest', 'files', 'textTitle', 'textBody', 'linkUrl']);
        $this->seenStates = $this->botId
            ? $this->sources()->pluck('index_state', 'id')->map(fn ($state) => (string) $state)->all()
            : [];
    }

    public function getSources()
    {
        if (! $this->botId) {
            return collect();
        }
        $counts = DB::table('knowledge_chunks')->whereIn('source_id', $this->sources()->select('id'))->selectRaw('source_id, count(*) as c')->groupBy('source_id')->pluck('c', 'source_id');

        return $this->sources()->latest('updated_at')->get()
            ->each(function ($source) use ($counts) {
                $source->chunk_count = (int) ($counts[$source->id] ?? 0);
                $source->total_chunks = $source->totalChunkEstimate($source->chunk_count);
                $source->progress = $source->indexProgress($source->chunk_count);
                $source->index_timings = json_decode((string) ($source->index_timings ?? ''), true) ?: null;
            });
    }

    /** Chunk preview: child text plus parent context when indexed. */
    public function getChunks(): array
    {
        if (! $this->chunksSourceId || ! $this->sources()->whereKey($this->chunksSourceId)->exists()) {
            return [];
        }
        $columns = ['id', 'excerpt'];
        foreach (['parent_text', 'chunk_index', 'heading_path', 'char_start', 'char_end', 'enabled', 'hit_count'] as $column) {
            if (Schema::hasColumn('knowledge_chunks', $column)) {
                $columns[] = $column;
            }
        }

        return DB::table('knowledge_chunks')->where('source_id', $this->chunksSourceId)
            ->orderBy('id')->limit(50)->get($columns)
            ->map(fn ($row) => [
                'id' => $row->id,
                'text' => $row->excerpt,
                'parent' => ($row->parent_text ?? null) ?: $row->excerpt,
                'index' => $row->chunk_index ?? null,
                'heading_path' => $row->heading_path ?? null,
                'char_start' => $row->char_start ?? null,
                'char_end' => $row->char_end ?? null,
                'enabled' => (bool) ($row->enabled ?? true),
                'hit_count' => (int) ($row->hit_count ?? 0),
            ])->all();
    }

    public function saveRagSettings(): void
    {
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        $bot->update([
            'rag_hybrid' => $this->ragHybrid,
            'rag_rerank' => $this->ragRerank,
            'rag_parent_context' => $this->ragParentContext,
            'rag_metadata_filter' => $this->ragMetadataFilter,
            'rag_cache' => $this->ragCache,
            'rag_answer_history' => $this->ragAnswerHistory,
            'rag_approx_index' => $this->ragApproxIndex,
            'rag_abstain_threshold' => $this->abstainThreshold === '' ? null
                : max(0.0, min(1.0, (float) $this->abstainThreshold)),
        ]);
        Notification::make()->title(__('knowledge.rag_settings_saved'))->success()->send();
    }

    /** Plain health state shown before enabling each retrieval feature. */
    public function ragHealth(): array
    {
        $bot = $this->botId ? LegalSetting::visibleTo(auth()->user())->find($this->botId) : null;
        $readyChunks = $bot ? DB::table('knowledge_chunks')
            ->join('legal_sources', 'legal_sources.id', '=', 'knowledge_chunks.source_id')
            ->where('legal_sources.bot_id', $bot->id)->where('legal_sources.index_state', 'ready')->count() : 0;
        $withParent = $bot && Schema::hasColumn('knowledge_chunks', 'parent_text')
            ? DB::table('knowledge_chunks')->join('legal_sources', 'legal_sources.id', '=', 'knowledge_chunks.source_id')
                ->where('legal_sources.bot_id', $bot->id)->whereNotNull('knowledge_chunks.parent_text')->count() : 0;

        return [
            'embedding_ready' => (bool) ($bot?->embedding_model),
            'ready_chunks' => $readyChunks,
            'parent_chunks' => $withParent,
            'engine' => IndexerEngine::engine(),
        ];
    }

    /** Retrieval test: ranked chunks, scores and stage timings, no LLM call. */
    public function testRetrieval(): void
    {
        $this->validate(['botId' => 'required|exists:legal_settings,id', 'retrievalQuestion' => 'required|string|max:500'],
            [], ['botId' => __('ui.knowledge_management.s1'), 'retrievalQuestion' => __('knowledge.retrieval_question')]);
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        try {
            $filters = $this->retrievalFilterKey !== '' && $this->retrievalFilterValue !== ''
                ? [$this->retrievalFilterKey => $this->retrievalFilterValue] : [];
            $this->retrievalResult = app(VectorSearch::class)->findDetailed($bot, $this->retrievalQuestion, 10, preview: true, filters: $filters);
        } catch (\Throwable $e) {
            app(ErrorRecorder::class)->record('embedding', $e, $bot->id);
            $this->retrievalResult = ['refs' => [], 'timings' => [], 'error' => __('knowledge.retrieval_failed')];
        }
    }

    public function uploadFiles(): void
    {
        LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        $this->validate([
            'botId' => 'required|exists:legal_settings,id',
            'files' => 'required|array|min:1|max:20',
            'files.*' => 'file|mimes:txt,md,csv,pdf,docx,xlsx,pptx|max:10240',
        ], [], ['botId' => __('ui.knowledge_management.s1'), 'files' => __('ui.knowledge_management.s2')]);
        $ok = 0;
        $failed = [];
        foreach ($this->files as $file) {
            try {
                $extracted = app(DocumentExtractor::class)->extractForBot($file, LegalSetting::find($this->botId));
                $source = LegalSource::create([
                    'bot_id' => $this->botId,
                    'title' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                    'url' => '',
                    'body' => $extracted['body'],
                    'active' => $this->active,
                    'source_type' => $extracted['type'],
                    'content_hash' => hash('sha256', $extracted['body']),
                    'extraction_engine' => $extracted['engine_used'] ?? null,
                    'extraction_reason' => $extracted['extraction_reason'] ?? null,
                ]);
                IndexSource::schedule($source);
                $ok++;
            } catch (\Throwable $e) {
                $failed[] = $file->getClientOriginalName().': '.$e->getMessage();
            }
        }
        $this->files = [];
        Notification::make()
            ->title($ok.__('ui.knowledge_management.s3').($failed ? __('ui.knowledge_management.s4').implode(' | ', $failed) : ''))
            ->{$ok ? 'success' : 'danger'}()->send();
    }

    public function setMode(string $mode): void
    {
        $this->mode = in_array($mode, ['text', 'file', 'link', 'image', 'video', 'tutorial', 'qa', 'article'], true) ? $mode : 'text';
    }

    public function uploadImages(): void
    {
        LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        $this->validate([
            'botId' => 'required|exists:legal_settings,id',
            'images' => 'required|array|min:1|max:'.config('legal.media.image_max_count', 30),
            'images.*' => 'file|mimes:jpg,jpeg,png,webp,gif|max:'.(config('legal.media.image_max_mb', 10) * 1024),
            'mediaTitle' => 'nullable|string|max:200',
            'mediaTags' => 'nullable|string|max:500',
            'mediaDescription' => 'nullable|string|max:2000',
        ], [], ['images' => __('media.src_image')]);
        $ok = 0;
        foreach ($this->images as $file) {
            $source = LegalSource::create([
                'bot_id' => $this->botId,
                'title' => $this->mediaTitle !== '' && count($this->images) === 1 ? $this->mediaTitle : pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                'url' => '', 'body' => trim($this->mediaDescription.' '.$this->mediaTags),
                'active' => $this->active, 'source_type' => 'image',
                'manual_tags' => $this->mediaTags ?: null,
                'manual_description' => $this->mediaDescription ?: null,
                'media_mime' => $file->getMimeType(), 'media_size' => $file->getSize(),
                'content_hash' => hash_file('sha256', $file->getRealPath()),
            ]);
            $name = 'original.'.strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $dir = MediaIndexer::mediaDir($source->id);
            @mkdir($dir, 0775, true);
            copy($file->getRealPath(), $dir.'/'.$name);
            $source->update(['media_path' => 'knowledge-media/'.$source->id.'/'.$name]);
            IndexSource::schedule($source->fresh());
            $ok++;
        }
        $this->reset(['images', 'mediaTitle', 'mediaTags', 'mediaDescription']);
        Notification::make()->title($ok.' — '.__('media.media_added'))->success()->send();
    }

    public function uploadVideo(): void
    {
        LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        $this->validate([
            'botId' => 'required|exists:legal_settings,id',
            'video' => 'required|file|mimes:mp4,webm,mov,mkv|max:'.(config('legal.media.video_max_mb', 200) * 1024),
            'mediaTitle' => 'nullable|string|max:200',
            'mediaTags' => 'nullable|string|max:500',
            'mediaDescription' => 'nullable|string|max:2000',
        ], [], ['video' => __('media.src_video')]);
        $file = $this->video;
        $source = LegalSource::create([
            'bot_id' => $this->botId,
            'title' => $this->mediaTitle !== '' ? $this->mediaTitle : pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'url' => '', 'body' => trim($this->mediaDescription.' '.$this->mediaTags),
            'active' => $this->active, 'source_type' => 'video',
            'manual_tags' => $this->mediaTags ?: null,
            'manual_description' => $this->mediaDescription ?: null,
            'media_mime' => $file->getMimeType(), 'media_size' => $file->getSize(),
            'content_hash' => hash_file('sha256', $file->getRealPath()),
        ]);
        $name = 'original.'.strtolower($file->getClientOriginalExtension() ?: 'mp4');
        $dir = MediaIndexer::mediaDir($source->id);
        @mkdir($dir, 0775, true);
        copy($file->getRealPath(), $dir.'/'.$name);
        $source->update(['media_path' => 'knowledge-media/'.$source->id.'/'.$name]);
        IndexSource::schedule($source->fresh());
        $this->reset(['video', 'mediaTitle', 'mediaTags', 'mediaDescription']);
        Notification::make()->title(__('media.media_added'))->success()->send();
    }

    private function blankTutorialStep(): array
    {
        return ['id' => null, 'title' => '', 'body' => '', 'safety' => '', 'video_start' => '', 'video_end' => '', 'remove_media_ids' => []];
    }

    public function addTutorialStep(): void
    {
        $this->tutorialSteps[] = $this->blankTutorialStep();
    }

    public function removeTutorialStep(int $index): void
    {
        if (count($this->tutorialSteps) <= 1) {
            return;
        }
        array_splice($this->tutorialSteps, $index, 1);
        array_splice($this->tutorialStepImages, $index, 1);
        array_splice($this->tutorialStepVideos, $index, 1);
        $this->tutorialSteps = array_values($this->tutorialSteps);
        $this->tutorialStepImages = array_values($this->tutorialStepImages);
        $this->tutorialStepVideos = array_values($this->tutorialStepVideos);
    }

    public function moveTutorialStep(int $index, int $direction): void
    {
        $target = $index + $direction;
        if (! isset($this->tutorialSteps[$index], $this->tutorialSteps[$target])) {
            return;
        }
        foreach (['tutorialSteps', 'tutorialStepImages', 'tutorialStepVideos'] as $property) {
            $values = $this->{$property};
            $values += array_fill(0, count($this->tutorialSteps), $property === 'tutorialStepImages' ? [] : null);
            [$values[$index], $values[$target]] = [$values[$target] ?? null, $values[$index] ?? null];
            $this->{$property} = array_values($values);
        }
    }

    public function getTutorials()
    {
        if (! $this->botId) {
            return collect();
        }

        return KnowledgeTutorial::where('bot_id', $this->botId)
            ->with(['steps.sources', 'sources', 'mainVideo'])
            ->latest('updated_at')->get();
    }

    public function saveTutorial(): void
    {
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        $rules = [
            'botId' => 'required|exists:legal_settings,id',
            'tutorialTitle' => 'required|string|max:200',
            'tutorialDescription' => 'nullable|string|max:3000',
            'tutorialTags' => 'nullable|string|max:500',
            'tutorialCategory' => 'nullable|string|max:120',
            'tutorialModelName' => 'nullable|string|max:120',
            'tutorialSteps' => 'required|array|min:1|max:50',
            'tutorialSteps.*.title' => 'required|string|max:200',
            'tutorialSteps.*.body' => 'required|string|min:5|max:10000',
            'tutorialSteps.*.safety' => 'nullable|string|max:2000',
            'tutorialSteps.*.video_start' => 'nullable|string|max:20',
            'tutorialSteps.*.video_end' => 'nullable|string|max:20',
            'tutorialStepImages.*' => 'nullable|array|max:10',
            'tutorialStepImages.*.*' => 'file|mimes:jpg,jpeg,png,webp,gif,svg|max:'.(config('legal.media.image_max_mb', 10) * 1024),
            'tutorialStepVideos.*' => 'nullable|file|mimes:mp4,webm,mov,mkv|max:'.(config('legal.media.video_max_mb', 200) * 1024),
            'tutorialMainVideo' => 'nullable|file|mimes:mp4,webm,mov,mkv|max:'.(config('legal.media.video_max_mb', 200) * 1024),
        ];
        $this->validate($rules, [], ['tutorialTitle' => __('media.tutorial_title')]);

        $steps = [];
        foreach (array_values($this->tutorialSteps) as $index => $step) {
            $media = [];
            foreach ($this->tutorialStepImages[$index] ?? [] as $file) {
                if ($file) {
                    $media[] = ['path' => $file->getRealPath(), 'mime' => $file->getMimeType(), 'name' => $file->getClientOriginalName(), 'type' => 'image'];
                }
            }
            $video = $this->tutorialStepVideos[$index] ?? null;
            if ($video) {
                $media[] = ['path' => $video->getRealPath(), 'mime' => $video->getMimeType(), 'name' => $video->getClientOriginalName(), 'type' => 'video'];
            }
            $steps[] = $step + ['media' => $media];
        }
        $mainVideo = $this->tutorialMainVideo ? [
            'path' => $this->tutorialMainVideo->getRealPath(),
            'mime' => $this->tutorialMainVideo->getMimeType(),
            'name' => $this->tutorialMainVideo->getClientOriginalName(),
            'type' => 'video',
        ] : null;
        $tutorial = $this->editingTutorialId
            ? KnowledgeTutorial::where('bot_id', $bot->id)->findOrFail($this->editingTutorialId)
            : null;
        app(TutorialManager::class)->save($bot, [
            'title' => $this->tutorialTitle,
            'description' => $this->tutorialDescription ?: null,
            'tags' => $this->tutorialTags ?: null,
            'category' => $this->tutorialCategory ?: null,
            'model_name' => $this->tutorialModelName ?: null,
            'active' => $this->active,
            'status' => $this->tutorialStatus,
        ], $steps, $mainVideo, $tutorial);
        $this->resetTutorialForm();
        Notification::make()->title(__('media.tutorial_saved'))->success()->send();
    }

    public function editTutorial(int $id): void
    {
        $tutorial = KnowledgeTutorial::where('bot_id', $this->botId)->with('steps')->findOrFail($id);
        $this->mode = 'tutorial';
        $this->editingTutorialId = $tutorial->id;
        $this->tutorialTitle = $tutorial->title;
        $this->tutorialDescription = (string) $tutorial->description;
        $this->tutorialTags = (string) $tutorial->tags;
        $this->tutorialCategory = (string) $tutorial->category;
        $this->tutorialModelName = (string) $tutorial->model_name;
        $this->active = $tutorial->active;
        $this->tutorialStatus = $tutorial->status ?: 'published';
        $this->tutorialSteps = $tutorial->steps->map(fn ($step) => [
            'id' => $step->id,
            'title' => $step->title,
            'body' => $step->body,
            'safety' => (string) $step->safety,
            'video_start' => $step->video_start !== null ? (string) $step->video_start : '',
            'video_end' => $step->video_end !== null ? (string) $step->video_end : '',
            'remove_media_ids' => [],
        ])->all();
        $this->tutorialStepImages = [];
        $this->tutorialStepVideos = [];
        $this->tutorialMainVideo = null;
    }

    public function deleteTutorial(int $id): void
    {
        $tutorial = KnowledgeTutorial::where('bot_id', $this->botId)->findOrFail($id);
        app(TutorialManager::class)->delete($tutorial);
        if ($this->editingTutorialId === $id) {
            $this->resetTutorialForm();
        }
        Notification::make()->title(__('media.tutorial_deleted'))->success()->send();
    }

    public function retryTutorial(int $id): void
    {
        $tutorial = KnowledgeTutorial::where('bot_id', $this->botId)->findOrFail($id);
        app(TutorialManager::class)->retry($tutorial);
        Notification::make()->title(__('media.tutorial_saved'))->success()->send();
    }

    private function resetTutorialForm(): void
    {
        $this->reset(['editingTutorialId', 'tutorialTitle', 'tutorialDescription', 'tutorialTags', 'tutorialCategory', 'tutorialModelName', 'tutorialStepImages', 'tutorialStepVideos', 'tutorialMainVideo']);
        $this->tutorialSteps = [$this->blankTutorialStep()];
    }

    public function getQas()
    {
        return $this->botId ? KnowledgeQa::where('bot_id', $this->botId)->with('sources')->latest('updated_at')->get() : collect();
    }

    public function getArticles()
    {
        return $this->botId ? KnowledgeArticle::where('bot_id', $this->botId)->with('sources')->latest('updated_at')->get() : collect();
    }

    public function saveQa(): void
    {
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        $this->validate([
            'qaQuestion' => 'required|string|max:1000',
            'qaVariants' => 'nullable|string|max:3000',
            'qaAnswer' => 'required|string|max:10000',
            'qaCategory' => 'nullable|string|max:120',
            'qaTags' => 'nullable|string|max:500',
            'qaRelatedUrl' => 'nullable|url:https|max:2000',
        ]);
        $qa = $this->editingQaId ? KnowledgeQa::where('bot_id', $bot->id)->findOrFail($this->editingQaId) : null;
        app(ContentManager::class)->saveQa($bot, [
            'question' => $this->qaQuestion, 'variants' => $this->qaVariants ?: null,
            'answer' => $this->qaAnswer, 'category' => $this->qaCategory ?: null,
            'tags' => $this->qaTags ?: null, 'active' => $this->qaActive,
            'related_url' => $this->qaRelatedUrl ?: null,
        ], $qa);
        $this->reset(['editingQaId', 'qaQuestion', 'qaVariants', 'qaAnswer', 'qaCategory', 'qaTags', 'qaRelatedUrl']);
        $this->qaActive = true;
        Notification::make()->title(__('media.qa_saved'))->success()->send();
    }

    public function editQa(int $id): void
    {
        $qa = KnowledgeQa::where('bot_id', $this->botId)->findOrFail($id);
        $this->mode = 'qa';
        $this->editingQaId = $qa->id;
        $this->qaQuestion = $qa->question;
        $this->qaVariants = (string) $qa->variants;
        $this->qaAnswer = $qa->answer;
        $this->qaCategory = (string) $qa->category;
        $this->qaTags = (string) $qa->tags;
        $this->qaRelatedUrl = (string) $qa->related_url;
        $this->qaActive = $qa->active;
    }

    public function deleteQa(int $id): void
    {
        app(ContentManager::class)->deleteQa(KnowledgeQa::where('bot_id', $this->botId)->findOrFail($id));
        Notification::make()->title(__('media.content_deleted'))->success()->send();
    }

    public function toggleQa(int $id): void
    {
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        $qa = KnowledgeQa::where('bot_id', $bot->id)->findOrFail($id);
        app(ContentManager::class)->saveQa($bot, [
            'question' => $qa->question, 'variants' => $qa->variants, 'answer' => $qa->answer,
            'category' => $qa->category, 'tags' => $qa->tags, 'active' => ! $qa->active,
            'related_article_id' => $qa->related_article_id,
            'related_tutorial_id' => $qa->related_tutorial_id,
            'related_url' => $qa->related_url,
        ], $qa);
    }

    public function importQa(): void
    {
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        $this->validate([
            'qaImportText' => 'nullable|string|max:200000',
            'qaImportFile' => 'nullable|file|mimes:txt,csv,xlsx|max:10240',
        ]);
        $text = $this->qaImportText;
        if ($this->qaImportFile) {
            $text .= "\n".app(DocumentExtractor::class)->extract($this->qaImportFile)['body'];
        }
        $count = app(ContentManager::class)->importQa($bot, $text);
        $this->reset(['qaImportText', 'qaImportFile']);
        Notification::make()->title(__('media.qa_imported').' '.$count)->{$count ? 'success' : 'warning'}()->send();
    }

    public function saveArticle(): void
    {
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        $this->validate([
            'articleTitle' => 'required|string|max:200',
            'articleSummary' => 'nullable|string|max:3000',
            'articleBody' => 'required|string|min:20|max:500000',
            'articleCategory' => 'nullable|string|max:120',
            'articleTags' => 'nullable|string|max:500',
            'articleStatus' => 'required|in:draft,published',
            'articleSlug' => 'nullable|string|max:200',
            'articleExternalUrl' => 'nullable|url:https|max:2000',
            'articleCover' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,svg|max:'.(config('legal.media.image_max_mb', 10) * 1024),
        ]);
        $article = $this->editingArticleId ? KnowledgeArticle::where('bot_id', $bot->id)->findOrFail($this->editingArticleId) : null;
        $cover = $this->articleCover ? [
            'path' => $this->articleCover->getRealPath(), 'mime' => $this->articleCover->getMimeType(),
            'name' => $this->articleCover->getClientOriginalName(), 'type' => 'image',
        ] : null;
        app(ContentManager::class)->saveArticle($bot, [
            'title' => $this->articleTitle, 'summary' => $this->articleSummary ?: null,
            'body' => $this->articleBody, 'category' => $this->articleCategory ?: null,
            'tags' => $this->articleTags ?: null, 'status' => $this->articleStatus,
            'slug' => $this->articleSlug ?: null, 'external_url' => $this->articleExternalUrl ?: null,
        ], $article, $cover);
        $this->reset(['editingArticleId', 'articleTitle', 'articleSummary', 'articleBody', 'articleCategory', 'articleTags', 'articleSlug', 'articleExternalUrl', 'articleCover']);
        $this->articleStatus = 'draft';
        Notification::make()->title(__('media.article_saved'))->success()->send();
    }

    public function editArticle(int $id): void
    {
        $article = KnowledgeArticle::where('bot_id', $this->botId)->findOrFail($id);
        $this->mode = 'article';
        $this->editingArticleId = $article->id;
        $this->articleTitle = $article->title;
        $this->articleSummary = (string) $article->summary;
        $this->articleBody = $article->body;
        $this->articleCategory = (string) $article->category;
        $this->articleTags = (string) $article->tags;
        $this->articleStatus = $article->status;
        $this->articleSlug = (string) $article->slug;
        $this->articleExternalUrl = (string) $article->external_url;
    }

    public function deleteArticle(int $id): void
    {
        app(ContentManager::class)->deleteArticle(KnowledgeArticle::where('bot_id', $this->botId)->findOrFail($id));
        Notification::make()->title(__('media.content_deleted'))->success()->send();
    }

    public function editMedia(int $id): void
    {
        $source = $this->sources()->findOrFail($id);
        $this->editingMediaId = $id;
        $this->editTitle = $source->title;
        $this->editTags = (string) $source->manual_tags;
        $this->editDescription = (string) $source->manual_description;
    }

    public function saveMediaEdit(): void
    {
        $source = $this->sources()->findOrFail($this->editingMediaId);
        $this->validate(['editTitle' => 'required|string|max:200', 'editTags' => 'nullable|string|max:500', 'editDescription' => 'nullable|string|max:2000']);
        $source->update(['title' => $this->editTitle, 'manual_tags' => $this->editTags ?: null, 'manual_description' => $this->editDescription ?: null]);
        $this->editingMediaId = null;
        IndexSource::schedule($source->fresh());
        Notification::make()->title(__('media.media_added'))->success()->send();
    }

    public function addText(): void
    {
        LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        $this->validate([
            'botId' => 'required|exists:legal_settings,id',
            'textTitle' => 'required|string|max:200',
            'textBody' => 'required|string|min:10|max:500000',
        ], [], ['botId' => __('ui.knowledge_management.s1'), 'textTitle' => __('ui.knowledge_management.s5'), 'textBody' => __('ui.knowledge_management.s6')]);
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        $this->indexEstimate = app(IndexEstimator::class)->estimate($bot, $this->textTitle, $this->textBody);
        if ($this->indexEstimate['over_cap'] && ! $this->confirmOverCap) {
            Notification::make()->title(__('knowledge.estimate_over_cap'))->warning()->send();

            return;
        }
        $source = LegalSource::create([
            'bot_id' => $this->botId, 'title' => $this->textTitle, 'url' => '',
            'body' => $this->textBody, 'active' => $this->active, 'source_type' => 'text',
            'content_hash' => hash('sha256', $this->textBody),
            'index_estimate' => json_encode($this->indexEstimate),
        ]);
        IndexSource::schedule($source);
        $this->confirmOverCap = false;
        $this->reset(['textTitle', 'textBody']);
        Notification::make()->title(__('ui.knowledge_management.s7'))->success()->send();
    }

    public function addLink(): void
    {
        LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        $this->validate([
            'botId' => 'required|exists:legal_settings,id',
            'linkUrl' => 'required|url:https|max:2000',
        ], [], ['botId' => __('ui.knowledge_management.s1'), 'linkUrl' => __('ui.knowledge_management.s8')]);
        try {
            $page = app(KnowledgeSync::class)->fetchPage($this->linkUrl);
        } catch (\Throwable $e) {
            app(ErrorRecorder::class)->record('knowledge', $e, $this->botId ?: null, null, ['message' => __('ui.knowledge_management.s9')]);
            Notification::make()->title(__('ui.knowledge_management.sync_failed'))->danger()->send();

            return;
        }
        $source = LegalSource::updateOrCreate(
            ['bot_id' => $this->botId, 'url' => $this->linkUrl],
            ['title' => $page['title'], 'body' => $page['body'], 'active' => $this->active,
                'source_type' => 'web', 'auto_sync' => true,
                'content_hash' => hash('sha256', $page['body']), 'synced_at' => now()]
        );
        IndexSource::schedule($source->fresh());
        $this->reset('linkUrl');
        Notification::make()->title(__('ui.knowledge_management.s10').$page['title'].__('ui.knowledge_management.s11'))->success()->send();
    }

    public function syncSource(int $id): void
    {
        $source = $this->sources()->findOrFail($id);
        if (! $source->url) {
            Notification::make()->title(__('ui.knowledge_management.s12'))->warning()->send();

            return;
        }
        try {
            $changed = app(KnowledgeSync::class)->sync($source);
            Notification::make()->title($changed ? __('ui.knowledge_management.s13') : __('ui.knowledge_management.s14'))->success()->send();
        } catch (\Throwable $e) {
            app(ErrorRecorder::class)->record('knowledge', $e, $this->botId ?: null, null, ['message' => __('ui.knowledge_management.s15'), 'source_id' => $source->id]);
            Notification::make()->title(__('ui.knowledge_management.sync_failed'))->danger()->send();
        }
    }

    public function askBot(): void
    {
        $this->validate(['botId' => 'required|exists:legal_settings,id', 'testQuestion' => 'required|string|max:500'],
            [], ['botId' => __('ui.knowledge_management.s1'), 'testQuestion' => __('ui.knowledge_management.s16')]);
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        $this->testResult = app(LegalAnswer::class)->answer($this->testQuestion, true, $bot, null, 'panel-test');
    }

    public function reindex(int $id): void
    {
        $source = $this->sources()->findOrFail($id);
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        $this->indexEstimate = app(IndexEstimator::class)->estimate($bot, $source->title, (string) $source->body);
        $source->forceFill(['index_estimate' => json_encode($this->indexEstimate)])->save();
        if ($this->indexEstimate['over_cap'] && ! $this->confirmOverCap) {
            Notification::make()->title(__('knowledge.estimate_over_cap'))->warning()->send();

            return;
        }
        $this->confirmOverCap = false;
        // A failed source resumes from its saved chunks; an explicit
        // re-index of a healthy source starts fresh.
        IndexSource::schedule($source, resume: $source->index_state === 'failed');
        Notification::make()->title(__('ui.knowledge_management.s17').$source->title.__('ui.knowledge_management.s18'))->success()->send();
    }

    public function failedCount(): int
    {
        return $this->botId ? $this->sources()->where('index_state', 'failed')->count() : 0;
    }

    public function retryFailed(): void
    {
        $sources = $this->sources()->where('index_state', 'failed')->get();
        foreach ($sources as $source) {
            // Resume: keep chunks already embedded before the failure.
            IndexSource::schedule($source, resume: true);
        }
        Notification::make()
            ->title($sources->isEmpty() ? __('ui.knowledge_management.s19') : __('ui.knowledge_management.s20').$sources->count().__('ui.knowledge_management.s21'))
            ->{$sources->isEmpty() ? 'warning' : 'success'}()->send();
    }

    public function saveEmbeddingTimeout(): void
    {
        abort_unless(auth()->user()->managesInstallation(), 403);
        $this->validate(['embeddingTimeout' => 'required|integer|min:10|max:300'], [], ['embeddingTimeout' => __('ui.knowledge_management.s22')]);
        AppSetting::put('embedding_timeout_seconds', (string) $this->embeddingTimeout);
        Notification::make()->title(__('ui.knowledge_management.s23').$this->embeddingTimeout.__('ui.knowledge_management.s24'))->success()->send();
    }

    public function saveIndexerEngine(): void
    {
        abort_unless(auth()->user()->managesInstallation(), 403);
        $this->validate(['indexerEngine' => 'required|in:laravel,python']);
        AppSetting::put('indexer_engine', $this->indexerEngine);
        Notification::make()->title(__('knowledge.engine_saved'))->success()->send();
    }

    public function testEmbedding(): void
    {
        $bot = LegalSetting::visibleTo(auth()->user())->with('embeddingService')->findOrFail($this->botId);
        if (! $bot->embedding_model) {
            $this->embeddingTest = ['ok' => false, 'message' => __('ui.knowledge_management.s25'), 'latency_ms' => 0];
        } else {
            $result = app(LlmAdminService::class)->testConnection($bot->embedding_provider ?: 'avalai', $bot->embeddingService);
            $this->embeddingTest = $result + ['service' => $bot->embeddingService?->name ?: $bot->embedding_provider, 'model' => $bot->embedding_model];
        }
        Notification::make()->title(__('ui.knowledge_management.s26').$this->embeddingTest['message'])
            ->{$this->embeddingTest['ok'] ? 'success' : 'danger'}()->send();
    }

    public function toggleActive(int $id): void
    {
        $source = $this->sources()->findOrFail($id);
        $source->update(['active' => ! $source->active]);
        IndexSource::schedule($source->fresh());
    }

    public function deleteSource(int $id): void
    {
        $this->sources()->findOrFail($id)->delete();
        Notification::make()->title(__('ui.knowledge_management.s27'))->success()->send();
    }

    public function showChunks(int $id): void
    {
        $this->chunksSourceId = $this->chunksSourceId === $id ? null : $id;
    }

    // ---- Phase 3 panel ----

    public function estimateText(): void
    {
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        $this->indexEstimate = app(IndexEstimator::class)->estimate($bot, $this->textTitle, $this->textBody);
    }

    public function getMetadataFields(): array
    {
        $bot = $this->botId ? LegalSetting::visibleTo(auth()->user())->find($this->botId) : null;

        return $bot ? app(MetadataFilter::class)->fields($bot) : [];
    }

    public function defineMetadataField(): void
    {
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        $this->validate(['metaFieldKey' => 'required|string|max:60', 'metaFieldLabel' => 'required|string|max:120',
            'metaFieldType' => 'required|in:text,date']);
        app(MetadataFilter::class)->defineField($bot, $this->metaFieldKey, $this->metaFieldLabel, $this->metaFieldType);
        $this->reset(['metaFieldKey', 'metaFieldLabel']);
        Notification::make()->title(__('knowledge.meta_field_saved'))->success()->send();
    }

    public function setMetadataValue(): void
    {
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        $this->validate(['metaSourceId' => 'required|integer', 'metaFieldForValue' => 'required|string|max:60',
            'metaValue' => 'nullable|string|max:200']);
        $ok = app(MetadataFilter::class)->setSourceValue($bot, (int) $this->metaSourceId, $this->metaFieldForValue, $this->metaValue);
        Notification::make()->title(__($ok ? 'knowledge.meta_value_saved' : 'knowledge.meta_value_failed'))
            ->{$ok ? 'success' : 'danger'}()->send();
    }

    public function getUnanswered()
    {
        $bot = $this->botId ? LegalSetting::visibleTo(auth()->user())->find($this->botId) : null;

        return $bot ? app(KnowledgeLoop::class)->unanswered($bot) : collect();
    }

    public function getMostUsedQa()
    {
        $bot = $this->botId ? LegalSetting::visibleTo(auth()->user())->find($this->botId) : null;

        return $bot ? app(KnowledgeLoop::class)->mostUsedQa($bot) : collect();
    }

    public function getUnansweredWithoutQa()
    {
        $bot = $this->botId ? LegalSetting::visibleTo(auth()->user())->find($this->botId) : null;

        return $bot ? app(KnowledgeLoop::class)->unansweredWithoutQa($bot) : collect();
    }

    public function createQaFromUnanswered(int $id): void
    {
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        $this->validate(['unansweredAnswer' => 'required|string|max:10000']);
        $qa = app(KnowledgeLoop::class)->createQaFromUnanswered($bot, $id, $this->unansweredAnswer, auth()->user());
        $this->unansweredAnswer = '';
        Notification::make()->title(__($qa ? 'knowledge.unanswered_qa_saved' : 'knowledge.meta_value_failed'))
            ->{$qa ? 'success' : 'danger'}()->send();
    }

    public function retestUnanswered(int $id): void
    {
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        $this->retestResult = app(KnowledgeLoop::class)->retest($bot, $id, auth()->user());
        Notification::make()->title(__($this->retestResult['resolved']
            ? 'knowledge.unanswered_retest_ok' : 'knowledge.unanswered_retest_empty'))
            ->{$this->retestResult['resolved'] ? 'success' : 'warning'}()->send();
    }

    public function archiveSource(int $id): void
    {
        $source = $this->sources()->findOrFail($id);
        app(KnowledgeLoop::class)->archive($source, $this->archiveReason, auth()->user());
        $this->archiveReason = '';
        Notification::make()->title(__('knowledge.source_archived'))->success()->send();
    }

    public function unarchiveSource(int $id): void
    {
        $source = $this->sources()->findOrFail($id);
        app(KnowledgeLoop::class)->unarchive($source);
        Notification::make()->title(__('knowledge.source_unarchived'))->success()->send();
    }

    public function cancelIndex(int $id): void
    {
        $source = $this->sources()->findOrFail($id);
        app(IndexFairQueue::class)->cancel($source);
        Notification::make()->title(__('knowledge.index_cancelled'))->success()->send();
    }

    public function toggleChunk(int $chunkId, bool $enabled): void
    {
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        app(KnowledgeLoop::class)->setChunkEnabled($bot, $chunkId, $enabled);
    }

    /** Preview abstention threshold on the bot's own questions. */
    public function previewAbstention(): void
    {
        $bot = LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        $threshold = $this->abstainThreshold === '' ? 0.45 : max(0.0, min(1.0, (float) $this->abstainThreshold));
        $questions = array_values(array_filter(array_map('trim', preg_split('/\R/u', $this->abstainQuestions) ?: [])));
        if (! $questions) {
            $questions = $this->getUnanswered()->pluck('question')->take(10)->all();
        }
        $rows = [];
        foreach (array_slice($questions, 0, 20) as $question) {
            $result = app(VectorSearch::class)->findDetailed($bot, $question, 4, preview: true, thresholdOverride: $threshold);
            $rows[] = ['question' => $question, 'answered' => $result['refs'] !== [],
                'top' => $result['refs'][0]['title'] ?? null,
                'score' => $result['refs'][0]['score'] ?? null];
        }
        $this->abstainPreview = ['threshold' => $threshold, 'rows' => $rows,
            'answered' => count(array_filter($rows, fn ($row) => $row['answered'])), 'total' => count($rows)];
    }

    public function cacheStats(): array
    {
        $bot = $this->botId ? LegalSetting::visibleTo(auth()->user())->find($this->botId) : null;

        return $bot ? app(KnowledgeCache::class)->stats($bot) : ['embedding_hits' => 0, 'answer_hits' => 0];
    }

    public static function getNavigationGroup(): ?string
    {
        return __('ui.muchat.group_bot');
    }
}
