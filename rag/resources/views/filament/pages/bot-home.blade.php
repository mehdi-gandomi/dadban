<x-filament-panels::page>
    @php($workspace = auth()->user()->ensureOrganization())
    <section class="dadban-card" dir="rtl">
        <button type="button" wire:click="createSewingBot" wire:loading.attr="disabled" class="dadban-btn">{{ __('media.sewing_create') }}</button>
        <label>فضای کاری
            <select class="dadban-input" wire:change="switchWorkspace($event.target.value)">
                @foreach(auth()->user()->organizations()->orderBy('name')->get() as $org)
                    <option value="{{ $org->id }}" @selected($org->id === $workspace->id)>{{ $org->name }}</option>
                @endforeach
            </select>
        </label>
        @if(auth()->user()->hasWorkspaceRole('owner','supervisor'))
            @php($used = \App\Models\Consultation::whereIn('bot_id', $workspace->bots()->select('id'))->where('created_at','>=',now()->startOfMonth())->count())
            <span>گفتگوهای این ماه · {{ number_format($used) }} @if($workspace->monthly_conversation_quota) از {{ number_format($workspace->monthly_conversation_quota) }} @endif</span>
            @if($workspace->monthly_conversation_quota && $used >= $workspace->monthly_conversation_quota)
                <strong role="status">سهمیهٔ ماهانه تمام شده است. درخواست‌های جدید به صف پشتیبانی می‌روند.</strong>
            @endif
        @endif
        @if(auth()->user()->managesInstallation())
            <details>
                <summary style="cursor:pointer;padding:10px">ایجاد فضای کاری برای کسب‌وکار جدید</summary>
                <form wire:submit="createWorkspace" style="display:grid;gap:12px">
                    <label>نام کسب‌وکار<input wire:model="workspaceName" class="dadban-input" required maxlength="90"></label>
                    @error('workspaceName')<span role="alert">{{ $message }}</span>@enderror
                    <label>قالب اولین ربات<select wire:model="template" class="dadban-input">
                        <option value="general">پشتیبانی عمومی</option>
                        <option value="shop">فروشگاه</option>
                        <option value="clinic">کلینیک</option>
                        <option value="legal">حقوقی</option>
                    </select></label>
                    <p>این فضا با منابع، اعضا و گزارش‌های جداگانه در طرح رایگان ساخته می‌شود.</p>
                    <button type="submit" wire:loading.attr="disabled" class="dadban-btn">ساخت فضای کاری</button>
                </form>
            </details>
        @endif
    </section>
    <div class="dadban-rtl" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px">
        @forelse($this->getBots() as $bot)
            <div class="dadban-card">
                <div style="display:flex;justify-content:space-between;align-items:center">
                    <strong>{{ $bot['name'] }}</strong>
                    <span class="dadban-badge">{{ $bot['enabled'] ? __('ui.muchat.enabled') : __('ui.muchat.disabled') }}</span>
                </div>
                <div style="display:flex;gap:16px;font-size:14px">
                    <span>{{ $bot['conversations'] }} {{ __('ui.muchat.conversations') }}</span>
                    <span>{{ $bot['sources'] }} {{ __('ui.muchat.sources') }}</span>
                </div>
                <div>
                    <div style="font-size:13px;opacity:.75">{{ __('ui.muchat.activity_7d') }}</div>
                    <svg viewBox="0 0 140 36" style="width:100%;height:36px" role="img" aria-label="{{ __('ui.muchat.activity_7d') }}">
                        @foreach($bot['activity'] as $i => $value)
                            <rect x="{{ $i * 20 + 2 }}" y="{{ 34 - round($value / $bot['max'] * 32) }}" width="14" height="{{ max(2, round($value / $bot['max'] * 32)) }}" rx="3" fill="{{ $bot['color'] }}"/>
                        @endforeach
                    </svg>
                </div>
                <a class="dadban-btn" style="text-decoration:none;text-align:center" href="{{ url(auth()->user()->hasWorkspaceRole('owner') ? '/admin/legal-settings/'.$bot['id'].'/edit' : (auth()->user()->hasWorkspaceRole('knowledge_admin') ? '/admin/knowledge-management?bot=' : '/admin/inbox-management?bot=').$bot['id']) }}">{{ __('ui.muchat.open_bot') }}</a>
            </div>
        @empty
            <div class="dadban-card">{{ __('ui.muchat.no_bots') }}</div>
        @endforelse
        @if(auth()->user()->hasWorkspaceRole('owner'))
        <a class="dadban-card" style="border-style:dashed;text-decoration:none;color:inherit;place-items:center;min-height:160px" href="{{ url('/admin/bot-wizard') }}">
            <strong>+ {{ __('ui.muchat.create_bot') }}</strong>
        </a>
        @endif
    </div>
</x-filament-panels::page>
