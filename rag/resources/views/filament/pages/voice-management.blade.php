<x-filament-panels::page>
    <div dir="rtl" class="dadban-rtl space-y-6">
        <p>کلیدها فقط در <code>rag/.env</code> هستند و اینجا نمایش داده نمی‌شوند؛ فقط وضعیت تنظیم‌شدن دیده می‌شود. ارائه‌دهندهٔ فعال از همین صفحه انتخاب می‌شود و <code>STT_PROVIDER</code> در .env نقش fallback دارد. TinyASR محلی و رایگان است؛ واج‌لبز به‌ازای هر دقیقه هزینه دارد.</p>

        <table class="dadban-table">
            <thead><tr><th>ارائه‌دهندهٔ STT</th><th>آدرس</th><th>وضعیت کلید/آدرس</th><th>هزینه هر دقیقه</th><th>فعال</th></tr></thead>
            <tbody>
            @foreach ($this->getProviders() as $provider)
                <tr>
                    <td>{{ $provider['label'] }}</td>
                    <td dir="ltr">{{ $provider['url'] ?: '—' }}</td>
                    <td>{{ $provider['configured'] ? 'تنظیم شده' : 'تنظیم نشده' }}</td>
                    <td>{{ $provider['price_per_minute'] === 0 ? 'رایگان (محلی)' : number_format($provider['price_per_minute']).' تومان' }}</td>
                    <td>{{ $provider['active'] ? '✅ فعال' : '—' }}</td>
                </tr>
            @endforeach
            <tr>
                <td>{{ $this->getTts()['label'] }}</td>
                <td dir="ltr">—</td>
                <td>{{ $this->getTts()['configured'] ? 'تنظیم شده' : 'تنظیم نشده' }}</td>
                <td>—</td>
                <td>—</td>
            </tr>
            </tbody>
        </table>

        <h2 class="font-bold">مصرف ویس ۳۰ روز اخیر به تفکیک ارائه‌دهنده</h2>
        <table class="dadban-table">
            <thead><tr><th>ارائه‌دهنده</th><th>مدل</th><th>فراخوانی</th><th>هزینه (تومان)</th></tr></thead>
            <tbody>
            @forelse ($this->getUsage() as $row)
                <tr>
                    <td>{{ $row['provider'] }}</td><td>{{ $row['model'] }}</td>
                    <td>{{ $row['calls'] }}</td><td>{{ number_format((float) $row['cost']) }}</td>
                </tr>
            @empty
                <tr><td colspan="4">هنوز مصرف ویسی ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
