<x-filament-panels::page>
<div dir="rtl" class="dadban-rtl space-y-6" wire:poll.3s>
<p>{{ __('ui.queue.intro') }}</p>
@php($counts = $this->counts())
<div class="dadban-actions">
<span class="dadban-badge">{{ __('ui.queue.pending') }}: {{ $counts['pending'] }}</span>
<span class="dadban-badge">{{ __('ui.queue.running') }}: {{ $counts['running'] }}</span>
<span class="dadban-badge">{{ __('ui.queue.done') }}: {{ $counts['done'] }}</span>
<span class="dadban-badge dadban-badge-danger">{{ __('ui.queue.failed') }}: {{ $counts['failed'] }}</span>
@if($counts['failed'])<button type="button" class="dadban-btn" wire:click="retryAll">{{ __('ui.queue.retry_all') }}</button>@endif
</div>
<h3>{{ __('ui.queue.pending_title') }}</h3>
<div class="dadban-table-wrap"><table class="dadban-table"><thead><tr><th>{{ __('ui.queue.job') }}</th><th>{{ __('ui.queue.queue') }}</th><th>{{ __('ui.queue.status') }}</th><th>{{ __('ui.queue.attempts') }}</th><th>{{ __('ui.queue.time') }}</th></tr></thead><tbody>
@forelse($this->pendingJobs() as $job)
<tr><td>{{ $this->jobName($job->payload) }}</td><td>{{ $job->queue }}</td><td>{{ $job->reserved_at ? __('ui.queue.running') : __('ui.queue.pending') }}</td><td>{{ $job->attempts }}</td><td>{{ $job->created_at ? date('Y/m/d H:i:s', $job->created_at) : '—' }}</td></tr>
@empty<tr><td colspan="5">{{ __('ui.queue.empty') }}</td></tr>@endforelse
</tbody></table></div>
<h3>{{ __('ui.queue.failed_title') }}</h3>
<div class="dadban-table-wrap"><table class="dadban-table"><thead><tr><th>{{ __('ui.queue.job') }}</th><th>{{ __('ui.queue.queue') }}</th><th>{{ __('ui.queue.time') }}</th><th>{{ __('ui.queue.last_error') }}</th><th></th></tr></thead><tbody>
@forelse($this->failedJobs() as $job)
<tr><td>{{ $this->jobName($job->payload) }}</td><td>{{ $job->queue }}</td><td>{{ $job->failed_at }}</td><td class="dadban-message">{{ \Illuminate\Support\Str::limit($job->exception, 300) }}</td><td><button type="button" class="dadban-btn" wire:click="retry('{{ $job->uuid }}')">{{ __('ui.queue.retry') }}</button></td></tr>
@empty<tr><td colspan="5">{{ __('ui.queue.no_failed') }}</td></tr>@endforelse
</tbody></table></div>
<h3>{{ __('ui.queue.log_title') }}</h3>
<div class="dadban-table-wrap"><table class="dadban-table"><thead><tr><th>{{ __('ui.queue.time') }}</th><th>{{ __('ui.queue.job') }}</th><th>{{ __('ui.queue.status') }}</th><th>{{ __('ui.queue.attempts') }}</th><th>{{ __('ui.queue.last_error') }}</th></tr></thead><tbody>
@forelse($this->events() as $event)
<tr><td>{{ $event->created_at }}</td><td>{{ $this->jobName(json_encode(['displayName' => $event->job])) }}</td><td>{{ __('ui.queue.status_'.$event->status) }}</td><td>{{ $event->attempts }}</td><td class="dadban-message">{{ $event->error ?: '—' }}</td></tr>
@empty<tr><td colspan="5">{{ __('ui.queue.no_log') }}</td></tr>@endforelse
</tbody></table></div>
</div></x-filament-panels::page>
