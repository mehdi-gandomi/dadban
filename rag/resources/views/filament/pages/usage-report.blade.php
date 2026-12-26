<x-filament-panels::page>
    <div dir="rtl" class="dadban-rtl space-y-6">
        <p>مصرف همهٔ سرویس‌ها اینجاست: چت LLM، embedding، ویس (STT) و MCP، به تفکیک ربات، ارائه‌دهنده، مدل و کانال. اگر هزینه صفر است یعنی قیمت مدل تنظیم نشده؛ قیمت‌ها در <span dir="ltr">rag/config/legal.php</span> بخش <span dir="ltr">prices</span> به‌ازای هر هزار توکن تنظیم می‌شوند.</p>
        <div class="dadban-actions">
            <button type="button" wire:click="setDays(1)" @class(['dadban-btn' => $days === 1])>امروز</button>
            <button type="button" wire:click="setDays(7)" @class(['dadban-btn' => $days === 7])>۷ روز</button>
            <button type="button" wire:click="setDays(30)" @class(['dadban-btn' => $days === 30])>۳۰ روز</button>
        </div>
        @php($totals = $this->getTotals())
        <div class="dadban-card">
            <strong>جمع بازه:</strong>
            فراخوانی: {{ number_format($totals['calls']) }} ·
            توکن ورودی: {{ number_format($totals['input_tokens']) }} ·
            توکن خروجی: {{ number_format($totals['output_tokens']) }} ·
            توکن embedding: {{ number_format($totals['embedding_tokens']) }} ·
            هزینه: {{ number_format((float) $totals['cost'], 4) }}
        </div>

        <h3>روند روزانه</h3>
        @php($daily = $this->getDaily())
        @php($max = max(1, (int) $daily->max('tokens')))
        <div class="dadban-card" dir="ltr" style="display:flex;align-items:flex-end;gap:4px;height:120px">
            @forelse ($daily as $day)
                <div title="{{ $day->day }}: {{ number_format($day->tokens) }} tokens, {{ $day->calls }} calls"
                     style="background:#059669;flex:1;min-width:6px;height:{{ max(3, (int) round($day->tokens / $max * 100)) }}%"></div>
            @empty
                <p dir="rtl">در این بازه مصرفی ثبت نشده است.</p>
            @endforelse
        </div>

        <h3>به تفکیک ربات، کانال، ارائه‌دهنده و مدل</h3>
        <table class="dadban-table">
            <thead><tr><th>ربات</th><th>کانال</th><th>ارائه‌دهنده</th><th>مدل</th><th>فراخوانی</th><th>ورودی</th><th>خروجی</th><th>embedding</th><th>هزینه</th></tr></thead>
            <tbody>
            @forelse ($this->getBreakdown() as $row)
                <tr>
                    <td>{{ $row->bot }}</td>
                    <td>{{ ['web' => 'ویجت', 'voice' => 'ویس', 'embedding' => 'embedding', 'mcp' => 'MCP'][$row->channel] ?? $row->channel }}</td>
                    <td dir="ltr">{{ $row->provider }}</td>
                    <td dir="ltr">{{ $row->model }}</td>
                    <td dir="ltr">{{ number_format($row->calls) }}</td>
                    <td dir="ltr">{{ number_format($row->input_tokens) }}</td>
                    <td dir="ltr">{{ number_format($row->output_tokens) }}</td>
                    <td dir="ltr">{{ number_format($row->embedding_tokens) }}</td>
                    <td>{{ (float) $row->cost > 0 ? number_format((float) $row->cost, 4) : 'قیمت تنظیم نشده' }}</td>
                </tr>
            @empty
                <tr><td colspan="9">مصرفی ثبت نشده؛ بعد از اولین پاسخ ربات اینجا دیده می‌شود.</td></tr>
            @endforelse
            </tbody>
        </table>

        <h3>آخرین رویدادهای مصرف</h3>
        <table class="dadban-table">
            <thead><tr><th>زمان</th><th>ربات</th><th>کانال</th><th>ارائه‌دهنده / مدل</th><th>توکن‌ها</th><th>هزینه</th></tr></thead>
            <tbody>
            @forelse ($this->getRecent() as $row)
                <tr>
                    <td dir="ltr">{{ $row->created_at }}</td>
                    <td>{{ $row->bot }}</td>
                    <td>{{ ['web' => 'ویجت', 'voice' => 'ویس', 'embedding' => 'embedding', 'mcp' => 'MCP'][$row->channel] ?? $row->channel }}</td>
                    <td dir="ltr">{{ $row->provider }} / {{ $row->model }}</td>
                    <td dir="ltr">{{ number_format($row->input_tokens + $row->output_tokens + $row->embedding_tokens) }}</td>
                    <td>{{ (float) $row->cost > 0 ? number_format((float) $row->cost, 4) : 'قیمت تنظیم نشده' }}</td>
                </tr>
            @empty
                <tr><td colspan="6">رویدادی نیست.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
