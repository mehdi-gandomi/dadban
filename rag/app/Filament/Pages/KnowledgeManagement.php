<?php

namespace App\Filament\Pages;

use App\Jobs\IndexSource;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Services\DocumentExtractor;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Livewire\WithFileUploads;

class KnowledgeManagement extends Page
{
    use WithFileUploads;

    protected static ?string $navigationLabel = 'منابع دانش';

    protected static ?string $title = 'منابع دانش و اسناد آموزش ربات';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.knowledge-management';

    public ?int $botId = null;

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $files = [];

    public ?int $chunksSourceId = null;

    public function mount(): void
    {
        $this->botId = LegalSetting::orderBy('id')->value('id');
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
            ->each(fn ($source) => $source->chunk_count = (int) ($counts[$source->id] ?? 0));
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
                    'active' => true,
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
