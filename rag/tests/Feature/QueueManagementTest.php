<?php

use App\Filament\Pages\QueueManagement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(RefreshDatabase::class);
test('queue page shows pending failed and log with retry', function () {
    DB::table('jobs')->insert(['queue' => 'default', 'payload' => json_encode(['displayName' => 'App\\Jobs\\IndexSource']), 'attempts' => 1, 'available_at' => time(), 'created_at' => time()]);
    DB::table('failed_jobs')->insert(['uuid' => (string) Str::uuid(), 'connection' => 'database', 'queue' => 'default', 'payload' => json_encode(['displayName' => 'App\\Jobs\\AnswerChat']), 'exception' => 'boom', 'failed_at' => now()]);
    DB::table('job_events')->insert(['job' => 'App\\Jobs\\IndexSource', 'queue' => 'default', 'status' => 'done', 'attempts' => 1, 'created_at' => now(), 'updated_at' => now()]);
    $page = new QueueManagement;
    expect($page->counts())->toMatchArray(['pending' => 1, 'failed' => 1, 'done' => 1])
        ->and($page->jobName(json_encode(['displayName' => 'App\\Jobs\\IndexSource'])))->toBe('بردارسازی منبع دانش');
    Livewire::actingAs(User::factory()->create(['legal_admin' => true]))->test(QueueManagement::class)->assertSee('صف و جاب‌ها')->assertSee('بردارسازی منبع دانش');
    expect(file_get_contents(resource_path('views/filament/pages/queue-management.blade.php')))->toContain('wire:poll.3s');
});
