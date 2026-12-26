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

test('openwebui models are listed from its API with a docker-local default url', function () {
    expect(config('legal.providers.openwebui.url'))->toContain('3090');
    config(['legal.providers.openwebui.url' => 'http://host.docker.internal:3090/api', 'legal.providers.openwebui.key' => null]);
    \Illuminate\Support\Facades\Http::fake(['host.docker.internal:3090/*' => \Illuminate\Support\Facades\Http::response(['data' => [['id' => 'dadban-bot'], ['id' => 'llama3']]], 200)]);
    $result = app(\App\Services\LlmAdminService::class)->models('openwebui', true);
    expect($result['ok'])->toBeTrue()->and($result['models'])->toContain('dadban-bot');
});

test('ai service key is encrypted, hidden and rotatable', function () {
    $service = \App\Models\AiService::create(['name' => 'OpenWebUI من', 'type' => 'openwebui', 'base_url' => 'http://host.docker.internal:3090/api', 'api_key' => 'secret-key-123']);
    expect(\Illuminate\Support\Facades\DB::table('ai_services')->value('api_key'))->not->toContain('secret-key-123')
        ->and($service->fresh()->api_key)->toBe('secret-key-123')
        ->and($service->toArray())->not->toHaveKey('api_key');
    $service->update(['api_key' => 'new-key-456']);
    expect($service->fresh()->api_key)->toBe('new-key-456');
    $service->update(['api_key' => null]);
    expect($service->fresh()->api_key)->toBeNull();
});
