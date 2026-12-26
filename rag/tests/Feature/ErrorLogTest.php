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

test('long persian embedding error message is recorded, not lost to varchar overflow', function () {
    $long = str_repeat('خطا در بردارسازی منبع با سرویس AvalAI و مدل embedding؛ علت محتمل شبکه یا اعتبار است. ', 20);
    expect(mb_strlen($long))->toBeGreaterThan(255);
    app(ErrorRecorder::class)->record('embedding', new RuntimeException(str_repeat('cURL error 28 timeout ', 40)), null, null, ['source_id' => 1, 'message' => $long]);
    $log = ErrorLog::first();
    expect($log)->not->toBeNull()
        ->and($log->area)->toBe('embedding')
        ->and(mb_strlen($log->message))->toBeGreaterThan(255)
        ->and($log->context['source_id'])->toBe(1);
});

test('widen migration is idempotent and message column becomes text', function () {
    $migration = require database_path('migrations/2027_01_10_010000_widen_error_message_columns.php');
    $migration->up();
    $migration->up();
    expect(\Illuminate\Support\Facades\Schema::getColumnType('error_logs', 'message'))->toBe('text');
});

test('error recorder falls back to a minimal row when full insert fails', function () {
    // A bot_id that violates the foreign key makes the full insert fail;
    // the fallback minimal row must still land in the panel log.
    app(ErrorRecorder::class)->record('queue', new RuntimeException('boom'), 999999, null, ['message' => 'خطای صف']);
    $log = ErrorLog::first();
    expect($log)->not->toBeNull()->and($log->area)->toBe('queue')->and($log->detail)->toContain('boom');
});


test('default log channel is daily and timezone is Tehran', function () {
    expect(config('logging.default'))->toBe('daily')
        ->and(config('app.timezone'))->toBe('Asia/Tehran')
        ->and(config('logging.channels.daily.driver'))->toBe('daily');
});
