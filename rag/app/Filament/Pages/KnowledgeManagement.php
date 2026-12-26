<?php

namespace App\Filament\Pages;

use App\Jobs\IndexSource;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Services\DocumentExtractor;
use App\Services\ErrorRecorder;
use App\Services\KnowledgeSync;
use App\Models\AppSetting;
use App\Services\LegalAnswer;
use App\Services\LlmAdminService;
use App\Services\ModelGateway;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Livewire\WithFileUploads;

class KnowledgeManagement extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    use WithFileUploads;

    protected static ?int $navigationSort = 1;


    public static function getNavigationLabel(): string { return __('ui.nav.knowledge'); }
    public function getTitle(): string { return __('ui.nav.knowledge_title'); }
    protected string $view = 'filament.pages.knowledge-management';

    public ?int $botId = null;

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $files = [];

    public ?int $chunksSourceId = null;

    public string $mode = 'text';

    public string $textTitle = '';

    public string $textBody = '';

    public string $linkUrl = '';

    public bool $active = true;

    public string $testQuestion = '';

    public ?array $testResult = null;

    public int $embeddingTimeout = 60;

    public ?array $embeddingTest = null;

    public function mount(): void
    {
        $requested = (int) request('bot');
        $this->botId = LegalSetting::whereKey($requested)->value('id') ?? LegalSetting::orderBy('id')->value('id');
        $this->embeddingTimeout = ModelGateway::embeddingTimeout();
    }

    public function getBots()
    {
        return LegalSetting::orderBy('id')->get(['id', 'name', 'embedding_provider', 'embedding_model']);
    }

    public function getSources()
    {
        if (! $this->botId) {
            return collect();
        }
        $counts = DB::table('knowledge_chunks')->selectRaw('source_id, count(*) as c')->groupBy('source_id')->pluck('c', 'source_id');

        return LegalSource::where('bot_id', $this->botId)->latest('updated_at')->get()
            ->each(function ($source) use ($counts) {
                $source->chunk_count = (int) ($counts[$source->id] ?? 0);
                $source->total_chunks = max(1, (int) ceil(mb_strlen($source->body) / 1050));
                $source->progress = match ($source->index_state) {
                    'ready' => 100,
                    'embedding' => 70,
                    'chunking' => 35,
                    'pending' => 10,
                    default => 0,
                };
            });
    }

    public function getChunks(): array
    {
        if (! $this->chunksSourceId) {
            return [];
        }

        return DB::table('knowledge_chunks')->where('source_id', $this->chunksSourceId)
            ->orderBy('id')->limit(50)->pluck('excerpt')->all();
    }

    public function upload(): void
    {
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
        $this->mode = in_array($mode, ['text', 'file', 'link'], true) ? $mode : 'text';
    }

    public function addText(): void
    {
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
        $source = LegalSource::where('bot_id', $this->botId)->findOrFail($id);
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
        $bot = LegalSetting::findOrFail($this->botId);
        $this->testResult = app(LegalAnswer::class)->answer($this->testQuestion, true, $bot, null, 'panel-test');
    }

    public function reindex(int $id): void
    {
        $source = LegalSource::where('bot_id', $this->botId)->findOrFail($id);
        IndexSource::schedule($source);
        Notification::make()->title(__('ui.knowledge_management.s17').$source->title.__('ui.knowledge_management.s18'))->success()->send();
    }

    public function failedCount(): int
    {
        return $this->botId ? LegalSource::where('bot_id', $this->botId)->where('index_state', 'failed')->count() : 0;
    }

    public function retryFailed(): void
    {
        $sources = LegalSource::where('bot_id', $this->botId)->where('index_state', 'failed')->get();
        foreach ($sources as $source) {
            IndexSource::schedule($source);
        }
        Notification::make()
            ->title($sources->isEmpty() ? __('ui.knowledge_management.s19') : __('ui.knowledge_management.s20').$sources->count().__('ui.knowledge_management.s21'))
            ->{$sources->isEmpty() ? 'warning' : 'success'}()->send();
    }

    public function saveEmbeddingTimeout(): void
    {
        $this->validate(['embeddingTimeout' => 'required|integer|min:10|max:300'], [], ['embeddingTimeout' => __('ui.knowledge_management.s22')]);
        AppSetting::put('embedding_timeout_seconds', (string) $this->embeddingTimeout);
        Notification::make()->title(__('ui.knowledge_management.s23').$this->embeddingTimeout.__('ui.knowledge_management.s24'))->success()->send();
    }

    public function testEmbedding(): void
    {
        $bot = LegalSetting::with('embeddingService')->findOrFail($this->botId);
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
        $source = LegalSource::where('bot_id', $this->botId)->findOrFail($id);
        $source->update(['active' => ! $source->active]);
        IndexSource::schedule($source->fresh());
    }

    public function deleteSource(int $id): void
    {
        LegalSource::where('bot_id', $this->botId)->findOrFail($id)->delete();
        Notification::make()->title(__('ui.knowledge_management.s27'))->success()->send();
    }

    public function showChunks(int $id): void
    {
        $this->chunksSourceId = $this->chunksSourceId === $id ? null : $id;
    }
}
