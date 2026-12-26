<?php

namespace App\Filament\Pages;

use App\Jobs\IndexSource;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Services\DocumentExtractor;
use App\Services\KnowledgeSync;
use App\Services\LegalAnswer;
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

    protected static ?string $navigationLabel = 'منابع دانش';

    protected static ?string $title = 'منابع دانش و اسناد آموزش ربات';

    protected static ?int $navigationSort = 1;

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

    public function mount(): void
    {
        $requested = (int) request('bot');
        $this->botId = LegalSetting::whereKey($requested)->value('id') ?? LegalSetting::orderBy('id')->value('id');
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
        ], [], ['botId' => 'ربات', 'files' => 'فایل‌ها']);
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
            ->title($ok.' سند اضافه و برای ایندکس/embedding صف شد.'.($failed ? ' ناموفق: '.implode(' | ', $failed) : ''))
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
        ], [], ['botId' => 'ربات', 'textTitle' => 'عنوان', 'textBody' => 'متن']);
        $source = LegalSource::create([
            'bot_id' => $this->botId, 'title' => $this->textTitle, 'url' => '',
            'body' => $this->textBody, 'active' => $this->active, 'source_type' => 'text',
            'content_hash' => hash('sha256', $this->textBody),
        ]);
        IndexSource::schedule($source);
        $this->reset(['textTitle', 'textBody']);
        Notification::make()->title('منبع متنی ذخیره و برای ایندکس صف شد.')->success()->send();
    }

    public function addLink(): void
    {
        $this->validate([
            'botId' => 'required|exists:legal_settings,id',
            'linkUrl' => 'required|url:https|max:2000',
        ], [], ['botId' => 'ربات', 'linkUrl' => 'پیوند']);
        try {
            $page = app(KnowledgeSync::class)->fetchPage($this->linkUrl);
        } catch (\Throwable $e) {
            Notification::make()->title('گرفتن صفحه ناموفق بود: '.$e->getMessage())->danger()->send();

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
        Notification::make()->title('صفحه گرفته شد: «'.$page['title'].'» و برای ایندکس صف شد.')->success()->send();
    }

    public function syncSource(int $id): void
    {
        $source = LegalSource::where('bot_id', $this->botId)->findOrFail($id);
        if (! $source->url) {
            Notification::make()->title('این منبع پیوند ندارد؛ همگام‌سازی فقط برای منابع پیوندی است.')->warning()->send();

            return;
        }
        try {
            $changed = app(KnowledgeSync::class)->sync($source);
            Notification::make()->title($changed ? 'صفحه دوباره گرفته شد و متن تازه ایندکس می‌شود.' : 'صفحه تغییری نکرده بود.')->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('همگام‌سازی ناموفق بود: '.$e->getMessage())->danger()->send();
        }
    }

    public function askBot(): void
    {
        $this->validate(['botId' => 'required|exists:legal_settings,id', 'testQuestion' => 'required|string|max:500'],
            [], ['botId' => 'ربات', 'testQuestion' => 'سؤال']);
        $bot = LegalSetting::findOrFail($this->botId);
        $this->testResult = app(LegalAnswer::class)->answer($this->testQuestion, true, $bot, null, 'panel-test');
    }

    public function reindex(int $id): void
    {
        $source = LegalSource::where('bot_id', $this->botId)->findOrFail($id);
        IndexSource::schedule($source);
        Notification::make()->title('ایندکس دوبارهٔ «'.$source->title.'» صف شد.')->success()->send();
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
        Notification::make()->title('سند حذف شد.')->success()->send();
    }

    public function showChunks(int $id): void
    {
        $this->chunksSourceId = $this->chunksSourceId === $id ? null : $id;
    }
}
