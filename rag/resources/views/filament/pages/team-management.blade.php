<x-filament-panels::page>
<div dir="rtl" class="dadban-rtl space-y-6">
<form wire:submit="invite" class="dadban-card">
<h2>دعوت همکار جدید</h2>
<p>پشتیبان به صندوق، مدیر منابع به دانش و آزمایشگاه، و سرپرست به هر دو بخش و گزارش‌ها دسترسی دارد.</p>
<label>ایمیل همکار<input wire:model="email" type="email" dir="ltr" required class="dadban-input"></label>
@error('email')<p role="alert">{{ $message }}</p>@enderror
<label>نقش<select class="dadban-input" wire:model="role">
@foreach($this::ROLES as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
</select></label>
<button wire:loading.attr="disabled" class="dadban-btn">ساخت کد دعوت</button>
@if($invitation)
<div role="status">کد فقط یک بار نمایش داده می‌شود. آن را همراه نشانی <bdi>{{ url('/join') }}</bdi> به‌صورت خصوصی به همکارتان بدهید. مهلت استفاده ۲۴ ساعت است.</div>
<input class="dadban-input" aria-label="کد دعوت" readonly onclick="this.select()" dir="ltr" value="{{ $invitation }}">
@endif
</form>
@foreach($this->invitations() as $invite)
<div class="dadban-card"><span>در انتظار عضویت · {{ $invite->email }} · {{ $this::ROLES[$invite->role] }}</span>
<button class="dadban-btn" wire:click="cancel({{ $invite->id }})">لغو دعوت</button></div>
@endforeach
<h2>اعضای فعال</h2>
@foreach($this->members() as $member)
<div class="dadban-card" wire:key="member-{{ $member->id }}-{{ $member->pivot->role }}">
<strong>{{ $member->name }}</strong><button type="button" wire:click="editProfile({{ $member->id }})" class="dadban-btn">{{ __('users.profile') }}</button><span>{{ $member->email }}</span>
@if($member->pivot->role==='owner')<span>مالک</span>@else
<label>نقش<select class="dadban-input" wire:change="updateMember({{ $member->id }},$event.target.value)">
@foreach($this::ROLES as $value=>$label)<option value="{{ $value }}" @selected($member->pivot->role===$value)>{{ $label }}</option>@endforeach
</select></label>
<button class="dadban-btn dadban-btn-danger" wire:confirm="دسترسی این همکار قطع شود و گفتگوهای فعال به صف برگردند؟" wire:click="updateMember({{ $member->id }},'remove')">حذف دسترسی</button>
@endif
</div>
@endforeach
</div>

@if($profileUserId)<section class="dadban-card" style="display:grid;gap:12px"><strong>{{ __('users.profile') }}</strong>
<label>{{ __('users.display_name') }}<input wire:model="displayName" class="dadban-input"></label>
<label>{{ __('users.avatar') }}<input type="file" wire:model="avatar" accept="image/*" class="dadban-input"></label>
<label>{{ __('users.status') }}<select wire:model="operatorStatus" class="dadban-input"><option value="online">{{ __('users.online') }}</option><option value="busy">{{ __('users.busy') }}</option><option value="offline">{{ __('users.offline') }}</option></select></label>
<label>{{ __('users.working_hours') }}<input wire:model="workingHours" class="dadban-input"></label>
<label>{{ __('users.working_days') }}<input wire:model="workingDays" class="dadban-input"></label>
<label>{{ __('users.operator_welcome') }}<input wire:model="operatorWelcome" class="dadban-input"></label>
<button type="button" wire:click="saveProfile" class="dadban-btn">{{ __('users.save_profile') }}</button></section>@endif
</x-filament-panels::page>
