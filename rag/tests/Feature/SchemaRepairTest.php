<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('recent tables and columns used by the code exist after migrations', function () {
    foreach (['ai_services', 'error_logs', 'mcp_servers', 'app_settings', 'knowledge_chunks'] as $table) {
        expect(Schema::hasTable($table))->toBeTrue("table {$table} is missing");
    }

    foreach (['chat_service_id', 'embedding_service_id', 'stream', 'embedding_provider', 'embedding_model', 'welcome'] as $column) {
        expect(Schema::hasColumn('legal_settings', $column))->toBeTrue("legal_settings.{$column} is missing");
    }

    foreach (['index_error', 'index_state', 'source_type', 'content_hash', 'synced_at', 'auto_sync'] as $column) {
        expect(Schema::hasColumn('legal_sources', $column))->toBeTrue("legal_sources.{$column} is missing");
    }
});

test('repair migration recreates missing recent schema', function () {
    // Simulate an install where the migrations were recorded as run but
    // the schema was never created ("Nothing to migrate" + missing table).
    Schema::table('legal_settings', function ($t) {
        $t->dropConstrainedForeignId('chat_service_id');
        $t->dropConstrainedForeignId('embedding_service_id');
    });
    Schema::dropIfExists('ai_services');
    Schema::dropIfExists('error_logs');
    Schema::table('legal_sources', fn ($t) => $t->dropColumn('index_error'));

    expect(Schema::hasTable('ai_services'))->toBeFalse()
        ->and(Schema::hasTable('error_logs'))->toBeFalse()
        ->and(Schema::hasColumn('legal_sources', 'index_error'))->toBeFalse();

    $migration = require database_path('migrations/2027_01_07_010000_repair_recent_schema.php');
    $migration->up();
    // Idempotent: running it again must not fail or duplicate anything.
    $migration->up();

    expect(Schema::hasTable('ai_services'))->toBeTrue()
        ->and(Schema::hasTable('error_logs'))->toBeTrue()
        ->and(Schema::hasColumn('legal_settings', 'chat_service_id'))->toBeTrue()
        ->and(Schema::hasColumn('legal_settings', 'embedding_service_id'))->toBeTrue()
        ->and(Schema::hasColumn('legal_sources', 'index_error'))->toBeTrue();
});
