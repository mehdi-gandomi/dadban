<?php

namespace App\Filament\Pages;

use App\Jobs\IndexSource;
use App\Models\AppSetting;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Services\DocumentExtractor;
use App\Services\ErrorRecorder;
use App\Services\IndexerEngine;
use App\Services\KnowledgeSync;
use App\Services\LegalAnswer;
use App\Services\LlmAdminService;
use App\Services\ModelGateway;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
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

    public string $testQuestion = '';

    public ?array $testResult = null;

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
        return LegalSource::where('bot_id', $this->botId)
            ->whereIn('bot_id', LegalSetting::visibleTo(auth()->user())->select('id'));
    }

    public function updatedBotId(): void
    {
        $this->reset(['chunksSourceId', 'testResult', 'embeddingTest', 'files', 'textTitle', 'textBody', 'linkUrl']);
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
            });
    }

    public function getChunks(): array
    {
        if (! $this->chunksSourceId || ! $this->sources()->whereKey($this->chunksSourceId)->exists()) {
            return [];
        }

        return DB::table('knowledge_chunks')->where('source_id', $this->chunksSourceId)
            ->orderBy('id')->limit(50)->pluck('excerpt')->all();
    }

    public function uploadFiles(): void
    {
        LegalSetting::visibleTo(auth()->user())->findOrFail($this->botId);
        $this->validate([
            'botId' => 'required|exists:legal_settings,id',
            'files' => 'required|array|min:1|max:20',
            'files.*' => 'file|mimes:txt,md,csv,pdf,docx,xlsx|max:10240',
        ], [], ['botId' => __('ui.knowledge_management.s1'), 'files' => __('ui.knowledge_management.s2')]);
        $ok = 0;
        $failed = [];
        foreach ($this->files as $file) {
            try {
                $extracted = app(DocumentExtractor::class)->extract($file);
                $source = LegalSource::create([
                    'bot_id' => $this->botId,
                    'title' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                    'url' => '',
                    'body' => $extracted['body'],
                    'active' => $this->active,
                    'source_type' => $extracted['type'],
                    'content_hash' => hash('sha256', $extracted['body']),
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
        $this->mode = in_array($mode, ['text', 'file', 'link', 'image', 'video'], true) ? $mode : 'text';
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
            $dir = \App\Services\MediaIndexer::mediaDir($source->id);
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
        $dir = \App\Services\MediaIndexer::mediaDir($source->id);
        @mkdir($dir, 0775, true);
        copy($file->getRealPath(), $dir.'/'.$name);
        $source->update(['media_path' => 'knowledge-media/'.$source->id.'/'.$name]);
        IndexSource::schedule($source->fresh());
        $this->reset(['video', 'mediaTitle', 'mediaTags', 'mediaDescription']);
        Notification::make()->title(__('media.media_added'))->success()->send();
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
        $source = LegalSource::create([
            'bot_id' => $this->botId, 'title' => $this->textTitle, 'url' => '',
            'body' => $this->textBody, 'active' => $this->active, 'source_type' => 'text',
            'content_hash' => hash('sha256', $this->textBody),
        ]);
        IndexSource::schedule($source);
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

    public static function getNavigationGroup(): ?string
    {
        return __('ui.muchat.group_bot');
    }
}
