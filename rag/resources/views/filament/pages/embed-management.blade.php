<x-filament-panels::page>
<div dir="rtl" class="dadban-rtl space-y-6">
<div class="dadban-actions">
<select wire:model.live="botId" class="dadban-input">
@foreach($this->getBots() as $bot)<option value="{{ $bot->id }}">{{ $bot->name }}{{ $bot->enabled ? '' : ' '.__('ui.desk.s12') }}</option>@endforeach
</select>
@if($this->getBot())<a class="dadban-btn" href="/admin/legal-settings/{{ $this->botId }}/edit">{{ __('ui.desk.s19') }}</a>
<a class="dadban-btn" href="/admin/knowledge-management?bot={{ $this->botId }}">{{ __('ui.desk.s20') }}</a>@endif
</div>
@if($this->getBot())
<h3>{{ __('ui.desk.s66') }} — {{ $this->getBot()->name }}</h3>
<p>{{ __('ui.desk.s67') }}</p>
<p>{{ __('ui.desk.s39') }}: {{ $this->getBot()->origins ?: __('ui.nav.embed_no_origin') }}</p>
<textarea readonly dir="ltr" id="embed-code" rows="3" style="width:100%">{{ $this->embedCode() }}</textarea>
<div class="dadban-actions">
<button type="button" class="dadban-btn" onclick="navigator.clipboard.writeText(document.getElementById('embed-code').value).then(()=>this.textContent=@js(__('ui.desk.s68')))">{{ __('ui.desk.copy_code') }}</button>
<a class="dadban-btn" href="/widget/{{ $this->botId }}" target="_blank" rel="noopener">{{ __('ui.nav.embed_open_widget') }}</a>
</div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px">
<div class="dadban-card">
<label>{{ __('ui.muchat.wizard_name') }}<input class="dadban-input" wire:model.live="widgetName"></label>
<label>{{ __('ui.muchat.wizard_color') }}<input class="dadban-input" type="color" wire:model.live="widgetColor"></label>
<label>{{ __('ui.nav.embed') }}<textarea class="dadban-input" wire:model.live="widgetWelcome" rows="3"></textarea></label>
<button type="button" class="dadban-btn" wire:click="saveWidget">{{ __('ui.muchat.widget_save') }}</button>
<div class="dadban-actions">
<button type="button" wire:click="$set('codeTab','html')">{{ __('ui.muchat.code_html') }}</button>
<button type="button" wire:click="$set('codeTab','react')">{{ __('ui.muchat.code_react') }}</button>
<button type="button" wire:click="$set('codeTab','next')">{{ __('ui.muchat.code_next') }}</button>
</div>
<textarea readonly dir="ltr" id="install-code" rows="4" style="width:100%">{{ $this->installCode() }}</textarea>
<button type="button" class="dadban-btn" onclick="navigator.clipboard.writeText(document.getElementById('install-code').value)">{{ __('ui.muchat.copy_code') }}</button>
</div>
<div class="dadban-card"><strong>{{ __('ui.muchat.widget_preview') }}</strong>
<div style="border-radius:16px;overflow:hidden;border:1px solid #ddd">
<div style="background:{{ $widgetColor }};color:#fff;padding:14px"><strong>{{ $widgetName }}</strong></div>
<div style="padding:14px">{{ $widgetWelcome }}</div>
</div>
<iframe src="/widget/{{ $this->botId }}" style="width:100%;height:420px;border:0" title="{{ __('ui.muchat.widget_preview') }}"></iframe>
</div></div>
@if($this->getBot()->enabled)
<p>{{ __('ui.desk.s69') }}</p>
<script src="/embed/{{ $this->botId }}/widget.js"></script>
@else
<p role="alert">{{ __('ui.nav.embed_disabled') }}</p>
@endif
@endif
</div></x-filament-panels::page>
