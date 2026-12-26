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
@if($this->getBot()->enabled)
<p>{{ __('ui.desk.s69') }}</p>
<script src="/embed/{{ $this->botId }}/widget.js"></script>
@else
<p role="alert">{{ __('ui.nav.embed_disabled') }}</p>
@endif
@endif
</div></x-filament-panels::page>
