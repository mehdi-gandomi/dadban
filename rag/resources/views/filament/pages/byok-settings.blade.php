<x-filament-panels::page><div class="dadban-rtl" style="display:grid;gap:20px">
<div class="dadban-card"><p>{{ __('saas.byok_note') }}</p>
<label>{{ __('saas.provider') }}<select class="dadban-input" wire:model="provider">
@foreach(['avalai','openai','hormouz','custom','ollama','openwebui'] as $p)<option value="{{ $p }}">{{ $p }}</option>@endforeach</select></label>
<label>{{ __('saas.purpose') }}<select class="dadban-input" wire:model="purpose">
<option value="any">{{ __('saas.purpose_any') }}</option><option value="chat">{{ __('saas.purpose_chat') }}</option>
<option value="embedding">{{ __('saas.purpose_embedding') }}</option></select></label>
<label>{{ __('saas.bot_override') }}<select class="dadban-input" wire:model="botId">
<option value="">{{ __('saas.all_bots') }}</option>@foreach($bots as $bot)<option value="{{ $bot->id }}">{{ $bot->name }}</option>@endforeach</select></label>
<label>{{ __('saas.base_url') }}<input class="dadban-input" dir="ltr" wire:model="baseUrl"></label>
<label>{{ __('saas.api_key') }}<input class="dadban-input" dir="ltr" type="password" wire:model="apiKey" autocomplete="off"></label>
<label><input type="checkbox" wire:model="fallback"> {{ __('saas.fallback') }} — {{ __('saas.fallback_off_note') }}</label>
<button class="dadban-btn" wire:click="save">{{ __('saas.save_key') }}</button></div>
@foreach($services as $service)<div class="dadban-card">
<p><strong>{{ $service->type }}</strong> · {{ __('saas.purpose_'.$service->purpose) }} ·
{{ $service->api_key ? __('saas.key_configured').' '.$service->maskedKey() : __('saas.key_missing') }}
@if($service->last_tested_at)· {{ $service->last_test_ok ? __('saas.test_ok') : __('saas.test_failed') }}@endif</p>
<div><button class="dadban-detail-btn" wire:click="test({{ $service->id }})">{{ __('saas.test_connection') }}</button>
<button class="dadban-detail-btn" wire:click="remove({{ $service->id }})">{{ __('saas.remove_key') }}</button></div></div>@endforeach
</div></x-filament-panels::page>
