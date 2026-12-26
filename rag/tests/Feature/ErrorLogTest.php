<?php
use App\Models\ErrorLog;
use App\Services\ErrorRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;
uses(RefreshDatabase::class);
test('errors are recorded for the panel with secrets scrubbed', function () {
    app(ErrorRecorder::class)->record('embedding', new RuntimeException('Bearer abcdefghijklmnop failed sk-secretsecretsecret'), 1, 'chat-1');
    $log = ErrorLog::first();
    expect($log->area)->toBe('embedding')->and($log->message)->toContain('بردارسازی')
        ->and($log->detail)->not->toContain('abcdefghijklmnop')->not->toContain('sk-secretsecretsecret')
        ->and($log->consultation_id)->toBe('chat-1');
});
test('workspace sources tab goes straight to Filament knowledge management', function () {
    $controller = file_get_contents(app_path('Http/Controllers/DeskController.php'));
    expect($controller)->toContain("redirect('/admin/knowledge-management?bot='");
});

test('index_error column exists after migrations', function () {
    expect(\Illuminate\Support\Facades\Schema::hasColumn('legal_sources', 'index_error'))->toBeTrue()
        ->and(\Illuminate\Support\Facades\Schema::hasTable('error_logs'))->toBeTrue();
});
