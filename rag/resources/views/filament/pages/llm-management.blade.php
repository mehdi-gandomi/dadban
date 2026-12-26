<x-filament-panels::page>
    <div dir="rtl" class="dadban-rtl space-y-6">
        <p>کلیدها فقط در <code>rag/.env</code> هستند و اینجا نمایش داده نمی‌شوند؛ فقط وضعیت تنظیم‌شدن دیده می‌شود. مدل هر ربات و مدل embedding از بخش ربات‌ها انتخاب می‌شود.</p>

        <table class="dadban-table">
            <thead><tr><th>ارائه‌دهنده</th><th>آدرس</th><th>وضعیت کلید</th></tr></thead>
            <tbody>
            @foreach ($this->getProviders() as $provider)
                <tr>
                    <td>{{ $provider['label'] }}</td>
                    <td dir="ltr">{{ $provider['url'] ?: '—' }}</td>
                    <td>{{ $provider['configured'] ? 'تنظیم شده' : 'تنظیم نشده' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>

        <h2 class="font-bold">مصرف و هزینه ۳۰ روز اخیر به تفکیک مدل</h2>
        <table class="dadban-table">
            <thead><tr><th>ارائه‌دهنده</th><th>مدل</th><th>فراخوانی</th><th>توکن ورودی</th><th>توکن خروجی</th><th>هزینه</th></tr></thead>
            <tbody>
            @forelse ($this->getUsage() as $row)
                <tr>
                    <td>{{ $row['provider'] }}</td><td>{{ $row['model'] }}</td>
                    <td>{{ $row['calls'] }}</td><td>{{ $row['input_tokens'] }}</td>
                    <td>{{ $row['output_tokens'] }}</td><td>{{ $row['cost'] }}</td>
                </tr>
            @empty
                <tr><td colspan="6">هنوز مصرفی ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
