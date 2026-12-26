<x-filament-panels::page>
<div dir="rtl" class="dadban-rtl space-y-6">
<p>هر خطای سیستم اینجاست تا معلوم شود کاربر چرا خطا خورده؛ کاربر نهایی فقط پیام ساده می‌بیند و جزئیات فنی فقط در پنل است.</p>
<div style="display:flex;gap:10px;flex-wrap:wrap">
<input class="dadban-input" style="max-width:320px" wire:model.live.debounce.400ms="search" placeholder="جستجو در پیام یا جزئیات…">
<select class="dadban-input" style="max-width:220px" wire:model.live="area">
<option value="">همه بخش‌ها</option><option value="app">اپ</option><option value="queue">صف</option><option value="embedding">بردارسازی</option><option value="llm">مدل زبانی</option><option value="mcp">MCP</option><option value="widget">ویجت</option>
</select></div>
<table class="dadban-table"><thead><tr><th>زمان</th><th>سطح</th><th>بخش</th><th>پیام</th><th>ربات / گفتگو</th><th>جزئیات فنی</th></tr></thead><tbody>
@forelse($this->getLogs() as $log)
<tr><td dir="ltr">{{ $log->created_at }}</td><td>{{ $log->level }}</td><td>{{ $log->area }}</td><td>{{ $log->message }}</td>
<td>{{ $log->bot?->name ?? '—' }}@if($log->consultation_id)<br><code>{{ $log->consultation_id }}</code>@endif</td>
<td><details><summary style="cursor:pointer">مشاهده جزئیات</summary><pre dir="ltr" style="white-space:pre-wrap;text-align:left">{{ $log->detail }}</pre></details></td></tr>
@empty<tr><td colspan="6">خطایی ثبت نشده است.</td></tr>@endforelse
</tbody></table></div></x-filament-panels::page>
