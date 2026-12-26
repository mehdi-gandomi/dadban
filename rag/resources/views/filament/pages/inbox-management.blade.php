<x-filament-panels::page>
<div dir="rtl" class="dadban-rtl space-y-6" wire:poll.5s>
<div class="dadban-actions">
<select wire:model.live="botId" class="dadban-input">
@foreach($this->getBots() as $bot)<option value="{{ $bot->id }}">{{ $bot->name }}{{ $bot->enabled ? '' : ' '.__('ui.desk.s12') }}</option>@endforeach
</select>
<input type="search" wire:model.live.debounce.500ms="search" placeholder="{{ __('ui.nav.inbox_search') }}" class="dadban-input">
</div>
<div class="dadban-actions">
@foreach(['all'=>'view_all','mine'=>'view_mine','waiting'=>'view_waiting','bot'=>'view_bot','done'=>'view_done'] as $v=>$label)
<button type="button" wire:click="setView('{{ $v }}')" @class(['dadban-btn' => $inboxView === $v])>{{ __('ui.muchat.'.$label) }}</button>
@endforeach</div>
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
@if($msg->role==='bot')
<div class="dadban-actions"><button type="button" wire:click="inspectMessage({{ $msg->id }})">{{ __('ui.muchat.retrieved') }}</button>
<button type="button" wire:click="startImprove({{ $msg->id }})">{{ __('ui.muchat.improve') }}</button></div>
@if($inspectId === $msg->id)
<div class="dadban-card">@foreach($this->inspectedRefs() as $ref)<div class="dadban-chunk"><strong>{{ $ref['title'] ?? __('ui.muchat.chunk') }}</strong><div>{{ $ref['text'] ?? '' }}</div></div>@endforeach</div>
@endif
@endif
@endforeach
</div>
@if($improveAnswer !== '')
<div class="dadban-card"><label>{{ __('ui.muchat.improve_q') }}<textarea wire:model="improveQuestion" class="dadban-input" rows="2"></textarea></label>
<label>{{ __('ui.muchat.improve_a') }}<textarea wire:model="improveAnswer" class="dadban-input" rows="4"></textarea></label>
<button type="button" class="dadban-btn" wire:click="saveImprove">{{ __('ui.muchat.save_improve') }}</button></div>
@endif
<div>
<label>{{ __('ui.desk.s58') }}<textarea wire:model="replyText" rows="3" class="dadban-input" style="width:100%"></textarea></label>
<div class="dadban-actions">
<button type="button" class="dadban-btn" wire:click="sendReply">{{ __('ui.desk.s59') }}</button>
<button type="button" class="dadban-btn" wire:click="assignMe">{{ __('ui.muchat.assign_me') }}</button>
<button type="button" class="dadban-btn" wire:click="resumeBot">{{ __('ui.desk.s60') }}</button>
</div>
</div>
<div class="dadban-card"><strong>{{ __('ui.muchat.private_note') }}</strong>
@foreach($this->chat()->notes as $note)<div>{{ $note->body }}</div>@endforeach
<textarea wire:model="noteText" rows="2" class="dadban-input"></textarea>
<button type="button" class="dadban-btn" wire:click="addNote">{{ __('ui.muchat.add_note') }}</button></div>
<div class="dadban-actions"><span>{{ __('ui.muchat.canned_hint') }}</span>
@foreach($this->cannedReplies() as $canned)<button type="button" wire:click="useCanned({{ $canned->id }})">/{{ $canned->title }}</button>@endforeach</div>
@endif
</div></x-filament-panels::page>
