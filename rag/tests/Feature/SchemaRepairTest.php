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

test('full schema repair covers every model column and the broken install', function () {
    $expected = [
        'users' => ['legal_admin'], 'organizations' => ['monthly_cost_cap', 'plan', 'trial_ends_at'],
        'memberships' => ['organization_id', 'user_id', 'role'],
        'legal_settings' => ['provider', 'model', 'dadras', 'origins', 'instructions', 'organization_id'],
        'legal_sources' => ['bot_id', 'title', 'url', 'body', 'active', 'revision'],
        'source_versions' => ['source_id', 'legal_source_id', 'title', 'body', 'content_hash', 'user_id'],
        'knowledge_chunks' => ['source_id', 'profile', 'excerpt', 'embedding'],
        'consultations' => ['bot_id', 'owner', 'state', 'operator_id', 'status', 'tags', 'channel', 'csat'],
        'legal_messages' => ['consultation_id', 'role', 'body', 'refs'],
        'internal_notes' => ['consultation_id', 'user_id', 'body'],
        'canned_replies' => ['organization_id', 'title', 'body'],
        'operator_presence' => ['user_id', 'available', 'max_open'],
        'answer_feedback' => ['message_id', 'helpful', 'note'],
        'evaluation_runs' => ['total', 'details'],
        'usage_events' => ['organization_id', 'bot_id', 'channel', 'provider', 'model', 'cost', 'consultation_id'],
        'audit_logs' => ['organization_id', 'user_id', 'action', 'subject_type', 'meta'],
        'connectors' => ['organization_id', 'type', 'base_url'],
        'connector_actions' => ['organization_id', 'action', 'idempotency_key', 'payload', 'result'],
        'customer_otps' => ['identity', 'code_hash', 'expires_at', 'verified_at'],
        'customers' => ['organization_id', 'phone', 'email'],
        'customer_identities' => ['customer_id', 'channel', 'external_id'],
        'invoices' => ['organization_id', 'plan', 'amount', 'status'],
        'app_settings' => ['key', 'value'],
        'mcp_servers' => ['bot_id', 'name', 'url', 'command', 'tools', 'last_status'],
        'ai_services' => ['name', 'type', 'base_url', 'api_key', 'enabled'],
        'error_logs' => ['level', 'area', 'message', 'detail', 'bot_id', 'context'],
    ];
    // Simulate Mehdi's install: source_versions exists without legal_source_id.
    if (Schema::hasColumn('source_versions', 'legal_source_id')) {
        Schema::table('source_versions', fn ($t) => $t->dropColumn('legal_source_id'));
    }
    Schema::dropIfExists('evaluation_runs');
    $migration = require database_path('migrations/2027_01_08_010000_repair_full_schema.php');
    $migration->up();
    $migration->up();
    foreach ($expected as $table => $columns) {
        expect(Schema::hasTable($table))->toBeTrue("table {$table} is missing");
        foreach ($columns as $column) {
            expect(Schema::hasColumn($table, $column))->toBeTrue("{$table}.{$column} is missing");
        }
    }
    // Relation uses source_id and sync version creation works.
    $bot = \App\Models\LegalSetting::create(['name' => 'دادبان']);
    $source = \App\Models\LegalSource::create(['bot_id' => $bot->id, 'title' => 'مستاجر', 'url' => 'https://qavanin.ir/', 'body' => 'متن', 'active' => true]);
    $version = $source->versions()->create(['title' => 'مستاجر', 'body' => 'متن', 'content_hash' => hash('sha256', 'متن')]);
    expect($version->source_id)->toBe($source->id);
});
