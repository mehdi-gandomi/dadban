<x-filament-panels::page>
<script>(function(){function collapseSidebar(){try{var store=window.Alpine&&Alpine.store('sidebar');if(store&&store.isOpen&&window.innerWidth>1024){store.close();return;}}catch(e){}var btn=document.querySelector('[x-on\\:click*="sidebar"]')||document.querySelector('.fi-sidebar-close-btn,.fi-topbar-close-sidebar-btn');if(btn&&window.innerWidth>1024)btn.click();}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',function(){setTimeout(collapseSidebar,300)});else setTimeout(collapseSidebar,300);})();</script>

<style>
.support-inbox{display:grid;gap:16px;min-width:0}
.support-inbox .dadban-actions{display:flex;flex-wrap:wrap;align-items:center;gap:8px;white-space:normal}
.support-inbox .dadban-actions>*{margin:0;min-height:44px}
.support-inbox button:focus-visible,.support-inbox :is(input,select,textarea):focus-visible{outline:3px solid #0891b2;outline-offset:2px}
.support-inbox .dadban-actions .dadban-btn,.support-inbox .dadban-btn{background:#047857;color:white;border-color:transparent}
.support-inbox :disabled{opacity:.55;cursor:not-allowed}
.support-inbox .filters>*{flex:1 1 220px;min-width:0}
.support-inbox .workspace{display:grid;grid-template-columns:minmax(230px,28%) minmax(0,1fr) minmax(200px,24%);gap:16px;align-items:start}
.support-inbox .queue{max-height:70dvh;overflow:auto;display:grid;gap:6px}
.support-inbox .thread{display:grid;text-align:start;gap:6px;padding:12px;border-radius:12px;overflow-wrap:anywhere;border:1px solid #80808045}
.support-inbox .thread[aria-current=true]{border-color:#059669;background:#05966916}
.support-inbox .thread:hover{background:#80808014}
.support-inbox .thread small{font-size:13px}
.support-inbox .transcript{max-height:48dvh;overflow:auto;display:flex;flex-direction:column;gap:12px;padding:6px}
.support-inbox .dadban-message{align-self:flex-start;max-width:92%;border-radius:14px;background:#80808012;padding:10px 14px;overflow-wrap:anywhere}
.support-inbox .dadban-message.outbound{align-self:flex-end;background:#05966917}
.support-inbox .dadban-card{min-width:0;overflow-wrap:anywhere}
.support-inbox .empty{padding:42px 20px;text-align:center;border:1px dashed #80808070;border-radius:14px}
.support-inbox dadban-inbox{font-size:13px}
@media(max-width:860px){.support-inbox .workspace{grid-template-columns:minmax(0,1fr)}.support-inbox .queue{max-height:27dvh}.support-inbox .dadban-card{padding:12px}}
</style>
<div dir="rtl" class="dadban-rtl support-inbox">
@if($activeBot = $this->getBot())
<div class="dadban-actions">
@include('socket', ['bot' => $activeBot, 'inbox' => true])
@php($available = $this->isAvailable())
<button type="button" wire:loading.attr="disabled" data-presence="{{ (int) $available }}" aria-pressed="{{ $available ? 'true' : 'false' }}" wire:click="setAvailability({{ $available ? 'false' : 'true' }})">
{{ __('inbox.'.($available ? 'pause' : 'available')) }}
</button>
</div>
@endif
<div class="dadban-actions filters">
<select aria-label="{{ __('ui.nav.bots_model') }}" wire:model.live="botId" class="dadban-input">
@foreach($this->getBots() as $bot)<option value="{{ $bot->id }}">{{ $bot->name }}{{ $bot->enabled ? '' : ' '.__('ui.desk.s12') }}</option>@endforeach
</select>
<input type="search" aria-label="{{ __('ui.nav.inbox_search') }}" wire:model.live.debounce.500ms="search" placeholder="{{ __('ui.nav.inbox_search') }}" class="dadban-input">
</div>
<div class="dadban-actions">
@foreach(['all'=>'view_all','mine'=>'view_mine','waiting'=>'view_waiting','bot'=>'view_bot','done'=>'view_done'] as $v=>$label)
<button type="button" aria-pressed="{{ $inboxView === $v ? 'true' : 'false' }}" wire:click="setView('{{ $v }}')" @class(['dadban-btn' => $inboxView === $v])>{{ __('ui.muchat.'.$label) }}@php($counts = $this->tabCounts())@if(($counts[$v] ?? 0) > 0) <span aria-label="{{ $counts[$v] }}">({{ $counts[$v] }})</span>@endif</button>
@endforeach</div>
@php($selected = $this->chat())
<details>
<summary style="cursor:pointer;padding-block:10px">فیلتر و ترتیب گفتگوها @if($filterChannel || $filterPriority || $oldestFirst) · فعال @endif</summary>
<div class="dadban-actions filters">
<label>اولویت<select wire:model.live="filterPriority" class="dadban-input">
<option value="">همهٔ اولویت‌ها</option>
@foreach(['urgent','high','normal','low'] as $value)
<option value="{{ $value }}">{{ __('inbox.'.$value) }}</option>
@endforeach
</select></label>
<label>کانال<select wire:model.live="filterChannel" class="dadban-input">
<option value="">همهٔ کانال‌ها</option>
@foreach($this->channelNames() as $value)
<option value="{{ $value }}">{{ $value }}</option>
@endforeach
</select></label>
<label><input type="checkbox" wire:model.live="oldestFirst"> ابتدا قدیمی‌ترین در هر اولویت</label>
<button type="button" wire:click="resetFilters">پاک کردن فیلترها</button>
@if($this->getBot())
<button type="button" wire:click="saveDefaultView" wire:loading.attr="disabled">{{ $hasDefaultView ? 'به‌روزرسانی نمای من' : 'ذخیره به‌عنوان نمای پیش‌فرض من' }}</button>
@if($hasDefaultView)
<button type="button" wire:click="forgetDefaultView">حذف نمای پیش‌فرض من</button>
@endif
<small>فقط برای شما و همین ربات ذخیره می‌شود. متن جست‌وجو ذخیره نمی‌شود.</small>
@endif
</div>
</details>
<div class="workspace">
<section class="queue" aria-label="{{ __('ui.desk.s62') }}">
@php($queueRows = $this->threads())
@if($queuePage > 1 || $queueRows->count() > 50)
<nav class="dadban-actions" aria-label="صفحه‌های گفتگو">
<button type="button" wire:click="previousQueuePage" wire:loading.attr="disabled" @disabled($queuePage === 1)>قبلی</button>
<span aria-live="polite">صفحهٔ {{ $queuePage }}</span>
<button type="button" wire:click="nextQueuePage" wire:loading.attr="disabled" @disabled($queueRows->count() <= 50)>بعدی</button>
</nav>
@endif
@forelse($queueRows->take(50) as $thread)
<button type="button" class="thread" wire:key="thread-{{ $thread->id }}" aria-current="{{ $thread->id === $chatId ? 'true' : 'false' }}" wire:click="selectChat('{{ $thread->id }}')">
<strong>{{ $thread->title }}</strong>
<small>
@if($thread->channel)<bdi>{{ $thread->channel }}</bdi> · @endif
@if($thread->status === 'resolved'){{ __('inbox.resolved') }}
@elseif($thread->status === 'pending'){{ __('inbox.pending') }}
@else{{ ['waiting' => __('ui.desk.s5'), 'bot' => __('ui.desk.s2'), 'human' => __('ui.desk.s6')][$thread->state] ?? $thread->state }}
@endif
@if(in_array($thread->priority, ['urgent','high'])) · <strong>{{ __('inbox.'.$thread->priority) }}</strong>@endif
@if($thread->operator_id === auth()->id()) · {{ __('ui.muchat.view_mine') }}@endif
</small>
</button>
@empty<p class="empty">{{ __('ui.desk.s63') }}</p>@endforelse
</section>
@if($selected)
@php($locked = $selected->operator_id && $selected->operator_id != auth()->id())
<section class="dadban-card" wire:key="detail-{{ $selected->id }}">
@if($locked)<p role="status">{{ __('inbox.locked') }}</p>@endif
<h3>{{ $selected->title }}</h3>
<div class="dadban-actions" wire:key="triage-{{ $selected->id }}-{{ $selected->priority }}-{{ $selected->status }}">
<label>{{ __('inbox.priority') }}
<select class="dadban-input" @disabled($locked) wire:change="setPriority($event.target.value)">
@foreach(['urgent','high','normal','low'] as $priority)
<option value="{{ $priority }}" @selected($selected->priority === $priority)>{{ __('inbox.'.$priority) }}</option>
@endforeach
</select></label>
<label>{{ __('ui.queue.status') }}
<select class="dadban-input" @disabled($locked) wire:change="setStatus($event.target.value)">
@foreach(['open','pending','resolved'] as $status)
<option value="{{ $status }}" @selected($selected->status === $status)>{{ __('inbox.'.$status) }}</option>
@endforeach
</select></label>
</div>
<div class="transcript" role="log" x-data x-init="$nextTick(() => $el.scrollTop = $el.scrollHeight)">
@foreach($this->messages() as $msg)
<div wire:key="message-{{ $msg->id }}" @class(['dadban-message dadban-md','outbound' => in_array($msg->role,['bot','human'])])><strong>{{ ['user' => __('ui.desk.s1'), 'human' => __('ui.desk.supporter'), 'bot' => __('ui.desk.s2'), 'system' => __('ui.desk.s3')][$msg->role] ?? $msg->role }}:</strong>@if($msg->role==='user') {{ $msg->body }}@else {!! \App\Services\MarkdownRenderer::render($msg->body) !!}@endif</div>
@if($msg->delivery_state)<small role="status">{{ __('inbox.delivery_'.$msg->delivery_state) }}</small>@endif
@if($msg->role==='bot')
<div class="dadban-actions"><button type="button" wire:click="inspectMessage({{ $msg->id }})">{{ __('ui.muchat.retrieved') }}</button>
@if(auth()->user()->hasWorkspaceRole('owner','supervisor'))<button type="button" wire:click="startImprove({{ $msg->id }})">{{ __('ui.muchat.improve') }}</button>@endif</div>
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
@unless($locked)
<div x-data>
<div class="dadban-actions" aria-label="emoji">@foreach(['🙂','🙏','👍','❤️','😊'] as $emoji)<button type="button" x-on:click="$wire.set('replyText', ($wire.replyText || '') + '{{ $emoji }}')">{{ $emoji }}</button>@endforeach</div>
<label>{{ __('ui.desk.s58') }}<textarea wire:model="replyText" rows="3" class="dadban-input" style="width:100%" aria-keyshortcuts="Control+Enter Meta+Enter" x-on:keydown.enter="if (($event.ctrlKey || $event.metaKey) && !$event.isComposing && !$event.repeat && $el.value.trim()) { $event.preventDefault(); $refs.sendReply.click() }"></textarea></label>
@error('replyText')<p role="alert">{{ $message }}</p>@enderror
<div class="dadban-actions">
<button type="button" x-ref="sendReply" class="dadban-btn" wire:loading.attr="disabled" wire:target="sendReply" wire:click="sendReply">{{ __('ui.desk.s59') }} <kbd dir="ltr">Ctrl ↵</kbd></button>
<button type="button" class="dadban-btn" wire:click="assignMe">{{ __('ui.muchat.assign_me') }}</button>
<button type="button" class="dadban-btn" wire:click="resumeBot">{{ __('ui.desk.s60') }}</button>
</div>
</div>
@endunless
<div class="dadban-card"><strong>{{ __('ui.muchat.private_note') }}</strong>
@foreach($selected->notes as $note)<div>{{ $note->body }}</div>@endforeach
<textarea aria-label="{{ __('ui.muchat.private_note') }}" wire:model="noteText" rows="2" class="dadban-input"></textarea>
<button type="button" class="dadban-btn" wire:click="addNote">{{ __('ui.muchat.add_note') }}</button></div>
@if(! $locked && $this->cannedReplies()->isNotEmpty())
<div class="dadban-actions"><span>{{ __('ui.muchat.canned_hint') }}</span>
@foreach($this->cannedReplies() as $canned)<button type="button" wire:click="useCanned({{ $canned->id }})">/{{ $canned->title }}</button>@endforeach</div>
@endif
</section>
@else
<div class="empty">{{ __('inbox.choose') }}</div>
@endif
@if($selected)<aside class="dadban-card"><strong>{{ __('inbox.visitor') }}</strong><p>{{ $selected->title }}</p>@if($selected->channel)<p>{{ __('inbox.channel') }}: <bdi>{{ $selected->channel }}</bdi></p>@endif@if(!empty($selected->tags))<p>{{ __('inbox.tags') }}: {{ implode('، ', (array) $selected->tags) }}</p>@endif<p>{{ __('inbox.created') }}: {{ $selected->created_at?->format('Y/m/d H:i') }}</p></aside>@endif
</div>
</div></x-filament-panels::page>
