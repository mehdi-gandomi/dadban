<x-filament-panels::page>
<div dir="rtl" class="dadban-rtl space-y-6" wire:poll.5s>
<div class="dadban-actions">
<select wire:model.live="botId" class="dadban-input">
@foreach($this->getBots() as $bot)<option value="{{ $bot->id }}">{{ $bot->name }}{{ $bot->enabled ? '' : ' '.__('ui.desk.s12') }}</option>@endforeach
</select>
<input type="search" wire:model.live.debounce.500ms="search" placeholder="{{ __('ui.nav.inbox_search') }}" class="dadban-input">
</div>
<h3>{{ __('ui.desk.s62') }}</h3>
<div class="dadban-table-wrap"><table class="dadban-table"><thead><tr><th>{{ __('ui.desk.s34') }}</th><th>{{ __('ui.queue.status') }}</th><th></th></tr></thead><tbody>
@forelse($this->threads() as $thread)
<tr><td>{{ $thread->title }}</td><td><span class="dadban-badge">{{ ['waiting' => __('ui.desk.s5'), 'bot' => __('ui.desk.s2'), 'human' => __('ui.desk.s6')][$thread->state] ?? $thread->state }}</span></td>
<td><button type="button" class="dadban-btn" wire:click="selectChat('{{ $thread->id }}')">{{ __('ui.nav.inbox_open') }}</button></td></tr>
@empty<tr><td colspan="3">{{ __('ui.desk.s63') }}</td></tr>@endforelse
</tbody></table></div>
@if($this->chat())
<h3>{{ $this->chat()->title }}</h3>
<div class="space-y-2">
@foreach($this->messages() as $msg)
<div class="dadban-message dadban-md"><strong>{{ ['user' => __('ui.desk.s1'), 'human' => __('ui.desk.supporter'), 'bot' => __('ui.desk.s2'), 'system' => __('ui.desk.s3')][$msg->role] ?? $msg->role }}:</strong>@if($msg->role==='user') {{ $msg->body }}@else {!! \App\Services\MarkdownRenderer::render($msg->body) !!}@endif</div>
@endforeach
</div>
<div>
<label>{{ __('ui.desk.s58') }}<textarea wire:model="replyText" rows="3" class="dadban-input" style="width:100%"></textarea></label>
<div class="dadban-actions">
<button type="button" class="dadban-btn" wire:click="sendReply">{{ __('ui.desk.s59') }}</button>
<button type="button" class="dadban-btn" wire:click="resumeBot">{{ __('ui.desk.s60') }}</button>
</div>
</div>
@endif
</div></x-filament-panels::page>
