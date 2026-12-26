<x-filament-panels::page>
    <div dir="rtl" class="dadban-rtl space-y-6">
        <p>سرور MCP را با آدرس HTTP اضافه کن و به یک ربات وصلش کن (یا عمومی بگذار). «تست اتصال» فهرست ابزارها را از خود سرور می‌گیرد. کلید یا توکن را اینجا ننویس؛ اگر سرور احراز هویت می‌خواهد، در <code>rag/.env</code> نگهش دار.</p>

        <form wire:submit="add" class="dadban-card space-y-4">
            <label>نام <input wire:model="name" class="dadban-input" placeholder="مثلاً MCP قوانین"></label>
            <label>آدرس HTTP <input wire:model="url" dir="ltr" class="dadban-input" placeholder="https://example.com/mcp"></label>
            <label>یا دستور محلی (stdio، فاز بعد) <input wire:model="command" dir="ltr" class="dadban-input" placeholder="npx -y @scope/server"></label>
            <label>ربات
                <select wire:model="botId" class="dadban-input">
                    <option value="">عمومی (همه ربات‌ها)</option>
                    @foreach ($this->getBots() as $bot)
                        <option value="{{ $bot->id }}">{{ $bot->name }}</option>
                    @endforeach
                </select>
            </label>
            @error('name') <p class="dadban-error">{{ $message }}</p> @enderror
            @error('url') <p class="dadban-error">{{ $message }}</p> @enderror
            <button type="submit" class="dadban-btn">افزودن سرور MCP</button>
        </form>

        <table class="dadban-table">
            <thead><tr><th>نام</th><th>آدرس/دستور</th><th>ربات</th><th>فعال</th><th>کلید</th><th>آخرین تست</th><th>ابزارها</th><th>عملیات</th></tr></thead>
            <tbody>
            @forelse ($this->getServers() as $server)
                <tr>
                    <td>{{ $server->name }}</td>
                    <td dir="ltr">{{ $server->url ?: $server->command }}</td>
                    <td>{{ $server->bot?->name ?: 'عمومی' }}</td>
                    <td>{{ $server->enabled ? 'بله' : 'نه' }}</td>
                    <td dir="ltr">{{ $this->keyStatus($server) }}</td>
                    <td>{{ $server->last_status ? ($server->last_status === 'ok' ? 'موفق' : 'خطا') : 'تست نشده' }}</td>
                    <td dir="ltr">{{ collect($server->tools ?? [])->pluck('name')->implode(', ') ?: '—' }}</td>
                    <td class="dadban-actions">
                        <button type="button" wire:click="test({{ $server->id }})">تست اتصال</button>
                        <button type="button" wire:click="toggle({{ $server->id }})">{{ $server->enabled ? 'غیرفعال' : 'فعال' }}</button>
                        <button type="button" wire:click="deleteServer({{ $server->id }})" wire:confirm="سرور MCP حذف شود؟">حذف</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">هنوز سرور MCP اضافه نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
