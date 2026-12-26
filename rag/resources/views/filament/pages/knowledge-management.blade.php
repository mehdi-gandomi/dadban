<x-filament-panels::page>
    <div dir="rtl" class="dadban-rtl space-y-6">
        <p><strong>مراحل:</strong> منابع دانش ← انتخاب ربات ← افزودن منبع (متن/فایل/پیوند) ← صبر کن وضعیت «آماده» شود. دکمهٔ شروع embed وجود ندارد؛ افزودن منبع خودش آموزش را در صف شروع می‌کند. منبع جدید فقط خودش پردازش می‌شود و منابع قبلی دوباره embed نمی‌شوند، مگر مدل embedding ربات عوض شود یا خودت برای همان منبع «ایندکس دوباره» بزنی.</p>
        <p>سندهای آموزش ربات اینجاست. یکی از سه راه را انتخاب کن: متن را خودت بنویس، فایل بده، یا پیوند صفحه را بده تا سیستم خودش متن صفحه را بگیرد. هر سه راه در پایان قطعه‌قطعه و embed می‌شوند؛ برای embedding باید در بخش «ربات‌ها» مدل بردارسازی ربات انتخاب شده باشد.</p>

        <div class="dadban-card space-y-4">
            <label>ربات
                <select wire:model.live="botId" class="dadban-input">
                    @foreach ($this->getBots() as $bot)
                        <option value="{{ $bot->id }}">{{ $bot->name }} — embedding: {{ $bot->embedding_model ?: 'انتخاب نشده' }}</option>
                    @endforeach
                </select>
            </label>
            <div class="dadban-actions" role="tablist">
                <button type="button" wire:click="setMode('text')" @class(['dadban-btn' => $mode === 'text'])>متن</button>
                <button type="button" wire:click="setMode('file')" @class(['dadban-btn' => $mode === 'file'])>فایل</button>
                <button type="button" wire:click="setMode('link')" @class(['dadban-btn' => $mode === 'link'])>پیوند</button>
            </div>
            <label><input type="checkbox" wire:model="active"> انتشار برای پاسخ‌گویی ربات</label>

            @if ($mode === 'text')
                <form wire:submit="addText" class="space-y-4">
                    <p>متن آماده را اینجا بچسبان؛ مثلاً متن یک مادهٔ قانونی یا راهنمای محصول.</p>
                    <label>عنوان
                        <input type="text" wire:model="textTitle" class="dadban-input" placeholder="مثلاً مادهٔ ۱۰ قانون مدنی">
                    </label>
                    @error('textTitle') <p class="dadban-error">{{ $message }}</p> @enderror
                    <label>متن
                        <textarea wire:model="textBody" rows="10" class="dadban-input"></textarea>
                    </label>
                    @error('textBody') <p class="dadban-error">{{ $message }}</p> @enderror
                    <button type="submit" class="dadban-btn" wire:loading.attr="disabled">ذخیره و ایندکس متن</button>
                </form>
            @elseif ($mode === 'file')
                <form wire:submit="upload" class="space-y-4">
                    <p>چند فایل را هم‌زمان انتخاب کن تا متنشان استخراج، قطعه‌قطعه و embed شود.</p>
                    <label>فایل‌ها (PDF، Word، Excel، متن؛ حداکثر ۲۰ فایل، هرکدام ۱۰ مگابایت)
                        <input type="file" wire:model="files" multiple accept=".pdf,.docx,.xlsx,.txt,.md,.csv" class="dadban-input">
                    </label>
                    @error('files') <p class="dadban-error">{{ $message }}</p> @enderror
                    @error('files.*') <p class="dadban-error">{{ $message }}</p> @enderror
                    <button type="submit" class="dadban-btn" wire:loading.attr="disabled">آپلود و ایندکس</button>
                    <span wire:loading wire:target="upload,files">در حال آپلود و استخراج متن…</span>
                </form>
            @else
                <form wire:submit="addLink" class="space-y-4">
                    <p>پیوند یعنی آدرس یک صفحهٔ وب؛ سیستم خودش صفحه را می‌گیرد، متن اصلی و عنوانش را استخراج می‌کند و ایندکس می‌کند. لازم نیست متن را کپی کنی. بعداً با دکمهٔ «همگام‌سازی دوباره» متن تازهٔ صفحه گرفته می‌شود.</p>
                    <label>آدرس صفحه (https)
                        <input type="url" dir="ltr" wire:model="linkUrl" class="dadban-input" placeholder="https://example.com/page">
                    </label>
                    @error('linkUrl') <p class="dadban-error">{{ $message }}</p> @enderror
                    <button type="submit" class="dadban-btn" wire:loading.attr="disabled">گرفتن صفحه و ایندکس</button>
                    <span wire:loading wire:target="addLink">در حال گرفتن و استخراج متن صفحه…</span>
                </form>
            @endif
        </div>

        <table class="dadban-table" wire:poll.5s>
            <thead><tr><th>سند</th><th>نوع</th><th>فعال</th><th>وضعیت ایندکس</th><th>قطعه‌ها</th><th>عملیات</th></tr></thead>
            <tbody>
            @forelse ($this->getSources() as $source)
                <tr>
                    <td>{{ $source->title }}@if ($source->url) <br><small dir="ltr">{{ $source->url }}</small>@endif</td>
                    <td>{{ ['text' => 'متن', 'web' => 'پیوند', 'pdf' => 'PDF', 'docx' => 'Word', 'xlsx' => 'Excel', 'txt' => 'متن فایل', 'md' => 'Markdown', 'csv' => 'CSV'][$source->source_type] ?? ($source->source_type ?: '—') }}</td>
                    <td>{{ $source->active ? 'بله' : 'نه' }}</td>
                    <td>{{ ['pending' => 'در صف آموزش', 'chunking' => 'در حال قطعه‌بندی', 'embedding' => 'در حال embed', 'done' => 'تمام شد', 'ready' => 'آماده برای پاسخ‌گویی', 'off' => 'خاموش (مدل embedding ندارد)', 'error' => 'خطا', 'failed' => 'خطا؛ ایندکس دوباره بزن'][$source->index_state] ?? $source->index_state }}
                        <div style="background:#e5e7eb;border-radius:999px;height:8px;margin-top:6px;min-width:120px"><div style="background:#059669;border-radius:999px;height:8px;width:{{ $source->progress }}%"></div></div>
                        <small>{{ $source->progress }}٪ · قطعه آماده: {{ number_format($source->chunk_count) }} از حدود {{ number_format($source->total_chunks) }}</small>
                        @if ($source->index_state === 'failed' && $source->index_error)
                            <details><summary>جزئیات فنی خطای اتصال</summary><p dir="auto">{{ $source->index_error }}</p><p>قدم بعدی: کلید و مدل embedding ربات را در «مدیریت LLM» تست کن، بعد «ایندکس دوباره» بزن.</p></details>
                        @endif
                        @if ($source->synced_at) <br><small>آخرین همگام‌سازی: {{ $source->synced_at }}</small>@endif</td>
                    <td dir="ltr">{{ number_format($source->chunk_count) }}</td>
                    <td class="dadban-actions">
                        <button type="button" wire:click="showChunks({{ $source->id }})">قطعه‌ها</button>
                        @if ($source->url) <button type="button" wire:click="syncSource({{ $source->id }})">همگام‌سازی دوباره</button> @endif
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
                <tr><td colspan="6">هنوز سندی برای این ربات نیست؛ از فرم بالا متن، فایل یا پیوند بده.</td></tr>
            @endforelse
            </tbody>
        </table>

        <form wire:submit="askBot" class="dadban-card space-y-4">
            <h3>تست ربات</h3>
            <p>همین‌جا از ربات انتخاب‌شده سؤال بپرس؛ لازم نیست به لندینگ سایت بروی. پاسخ و قطعه‌های بازیابی‌شده از منابع را می‌بینی. اگر منبع هنوز «آماده» نشده، اول صبر کن آموزشش تمام شود.</p>
            <label>سؤال
                <input type="text" wire:model="testQuestion" class="dadban-input" placeholder="مثلاً شرایط فسخ قرارداد چیست؟">
            </label>
            @error('testQuestion') <p class="dadban-error">{{ $message }}</p> @enderror
            <button type="submit" class="dadban-btn" wire:loading.attr="disabled">بپرس</button>
            <span wire:loading wire:target="askBot">در حال جستجو و پاسخ…</span>
            @if ($testResult)
                <div>
                    <p style="white-space:pre-wrap">{{ $testResult['body'] }}</p>
                    @forelse ($testResult['refs'] as $i => $ref)
                        <p class="dadban-chunk">[{{ $i + 1 }}] {{ $ref['title'] }}<br>{{ $ref['text'] }}</p>
                    @empty
                        <p>قطعه‌ای از منابع بازیابی نشد.</p>
                    @endforelse
                </div>
            @endif
        </form>
    </div>
</x-filament-panels::page>
