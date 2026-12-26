<x-filament-panels::page>
    <div dir="rtl" class="dadban-rtl space-y-6">
        <p>سندهای آموزش ربات اینجاست: چند فایل را هم‌زمان انتخاب کن تا متنشان استخراج، قطعه‌قطعه و embed شود. برای embedding باید در بخش «ربات‌ها» مدل بردارسازی ربات انتخاب شده باشد؛ اگر خالی باشد سند ذخیره می‌شود ولی وضعیتش «خاموش» می‌ماند.</p>

        <form wire:submit="upload" class="dadban-card space-y-4">
            <label>ربات
                <select wire:model.live="botId" class="dadban-input">
                    @foreach ($this->getBots() as $bot)
                        <option value="{{ $bot->id }}">{{ $bot->name }} — embedding: {{ $bot->embedding_model ?: 'انتخاب نشده' }}</option>
                    @endforeach
                </select>
            </label>
            <label>فایل‌ها (PDF، Word، Excel، متن؛ حداکثر ۲۰ فایل، هرکدام ۱۰ مگابایت)
                <input type="file" wire:model="files" multiple accept=".pdf,.docx,.xlsx,.txt,.md,.csv" class="dadban-input">
            </label>
            @error('files') <p class="dadban-error">{{ $message }}</p> @enderror
            @error('files.*') <p class="dadban-error">{{ $message }}</p> @enderror
            <button type="submit" class="dadban-btn" wire:loading.attr="disabled">آپلود و ایندکس</button>
            <span wire:loading wire:target="upload,files">در حال آپلود و استخراج متن…</span>
        </form>

        <table class="dadban-table">
            <thead><tr><th>سند</th><th>نوع</th><th>فعال</th><th>وضعیت ایندکس</th><th>قطعه‌ها</th><th>عملیات</th></tr></thead>
            <tbody>
            @forelse ($this->getSources() as $source)
                <tr>
                    <td>{{ $source->title }}</td>
                    <td dir="ltr">{{ $source->source_type ?: '—' }}</td>
                    <td>{{ $source->active ? 'بله' : 'نه' }}</td>
                    <td>{{ ['pending' => 'در صف', 'done' => 'تمام شد', 'ready' => 'آماده', 'off' => 'خاموش (مدل embedding ندارد)', 'error' => 'خطا'][$source->index_state] ?? $source->index_state }}</td>
                    <td dir="ltr">{{ number_format($source->chunk_count) }}</td>
                    <td class="dadban-actions">
                        <button type="button" wire:click="showChunks({{ $source->id }})">قطعه‌ها</button>
                        <button type="button" wire:click="reindex({{ $source->id }})">ایندکس دوباره</button>
                        <button type="button" wire:click="toggleActive({{ $source->id }})">{{ $source->active ? 'غیرفعال' : 'فعال' }}</button>
                        <button type="button" wire:click="deleteSource({{ $source->id }})" wire:confirm="سند حذف شود؟">حذف</button>
                    </td>
                </tr>
                @if ($chunksSourceId === $source->id)
                    <tr><td colspan="6">
                        @forelse ($this->getChunks() as $chunk)
                            <p class="dadban-chunk">{{ $chunk }}</p>
                        @empty
                            <p>هنوز قطعه‌ای ساخته نشده؛ ایندکس در صف است یا مدل embedding انتخاب نشده.</p>
                        @endforelse
                    </td></tr>
                @endif
            @empty
                <tr><td colspan="6">هنوز سندی برای این ربات نیست؛ از فرم بالا فایل بده.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
