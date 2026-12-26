<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Full schema repair. Some installs recorded migrations as run while the
 * tables/columns were never created (driver switch, hidden bind mount),
 * so `migrate` said "Nothing to migrate" and runtime queries failed,
 * e.g. source_versions.legal_source_id missing during source sync.
 * Idempotent: creates every missing app table/column, touches nothing else.
 */
return new class extends Migration
{
    /** @var array<string, array<string, string>> table => column => blueprint method */
    private array $columns = [
        'users' => ['name' => 'string', 'email' => 'string', 'email_verified_at' => 'timestamp', 'password' => 'string', 'remember_token' => 'string', 'legal_admin' => 'boolean'],
        'organizations' => ['name' => 'string', 'slug' => 'string', 'monthly_cost_cap' => 'decimal', 'usage_alert_percent' => 'unsignedTinyInteger', 'plan' => 'string', 'monthly_conversation_quota' => 'unsignedInteger', 'trial_ends_at' => 'timestamp', 'plan_renews_at' => 'timestamp'],
        'memberships' => ['organization_id' => 'foreignId', 'user_id' => 'foreignId', 'role' => 'string'],
        'ai_services' => ['name' => 'string', 'type' => 'string', 'base_url' => 'string', 'api_key' => 'text', 'enabled' => 'boolean'],
        'legal_settings' => ['instructions' => 'text', 'enabled' => 'boolean', 'name' => 'string', 'color' => 'string', 'welcome' => 'string', 'origins' => 'text', 'dadras' => 'boolean', 'provider' => 'string', 'model' => 'string', 'stream' => 'boolean', 'embedding_model' => 'string', 'embedding_provider' => 'string', 'organization_id' => 'foreignId', 'chat_service_id' => 'foreignId', 'embedding_service_id' => 'foreignId'],
        'legal_sources' => ['bot_id' => 'foreignId', 'title' => 'string', 'url' => 'text', 'body' => 'longText', 'active' => 'boolean', 'index_state' => 'string', 'revision' => 'uuid', 'source_type' => 'string', 'content_hash' => 'string', 'synced_at' => 'timestamp', 'auto_sync' => 'boolean', 'index_error' => 'text'],
        'source_versions' => ['source_id' => 'foreignId', 'legal_source_id' => 'foreignId', 'title' => 'string', 'body' => 'longText', 'content_hash' => 'string', 'user_id' => 'foreignId'],
        'knowledge_chunks' => ['source_id' => 'foreignId', 'profile' => 'string', 'excerpt' => 'text'],
        'consultations' => ['bot_id' => 'foreignId', 'owner' => 'string', 'title' => 'string', 'state' => 'string', 'operator_id' => 'foreignId', 'status' => 'string', 'priority' => 'string', 'tags' => 'json', 'channel' => 'string', 'handoff_reason' => 'string', 'summary' => 'text', 'assigned_at' => 'timestamp', 'first_response_at' => 'timestamp', 'resolved_at' => 'timestamp', 'sla_due_at' => 'timestamp', 'csat' => 'unsignedTinyInteger'],
        'legal_messages' => ['consultation_id' => 'uuid', 'role' => 'string', 'body' => 'text', 'refs' => 'json'],
        'internal_notes' => ['consultation_id' => 'uuid', 'user_id' => 'foreignId', 'body' => 'text'],
        'canned_replies' => ['organization_id' => 'foreignId', 'title' => 'string', 'body' => 'text'],
        'operator_presence' => ['available' => 'boolean', 'max_open' => 'unsignedInteger', 'last_seen_at' => 'timestamp'],
        'answer_feedback' => ['message_id' => 'foreignId', 'helpful' => 'boolean', 'note' => 'text'],
        'evaluation_runs' => ['total' => 'unsignedInteger', 'answered_with_source' => 'unsignedInteger', 'correct_handoff' => 'unsignedInteger', 'cost' => 'decimal', 'details' => 'json'],
        'usage_events' => ['organization_id' => 'foreignId', 'bot_id' => 'foreignId', 'channel' => 'string', 'provider' => 'string', 'model' => 'string', 'input_tokens' => 'unsignedInteger', 'output_tokens' => 'unsignedInteger', 'embedding_tokens' => 'unsignedInteger', 'cost' => 'decimal', 'currency' => 'string', 'meta' => 'json', 'consultation_id' => 'uuid'],
        'audit_logs' => ['organization_id' => 'foreignId', 'user_id' => 'foreignId', 'action' => 'string', 'subject_type' => 'string', 'subject_id' => 'string', 'meta' => 'json'],
        'connectors' => ['organization_id' => 'foreignId', 'type' => 'string', 'base_url' => 'string', 'enabled' => 'boolean'],
        'connector_actions' => ['organization_id' => 'foreignId', 'action' => 'string', 'idempotency_key' => 'string', 'status' => 'string', 'payload' => 'json', 'result' => 'json'],
        'customer_otps' => ['identity' => 'string', 'code_hash' => 'string', 'expires_at' => 'timestamp', 'verified_at' => 'timestamp'],
        'customers' => ['organization_id' => 'foreignId', 'phone' => 'string', 'email' => 'string', 'name' => 'string'],
        'customer_identities' => ['customer_id' => 'foreignId', 'channel' => 'string', 'external_id' => 'string'],
        'invoices' => ['organization_id' => 'foreignId', 'plan' => 'string', 'amount' => 'decimal', 'status' => 'string', 'period_start' => 'timestamp', 'period_end' => 'timestamp'],
        'app_settings' => ['key' => 'string', 'value' => 'string'],
        'mcp_servers' => ['bot_id' => 'foreignId', 'name' => 'string', 'url' => 'text', 'command' => 'text', 'enabled' => 'boolean', 'tools' => 'json', 'last_tested_at' => 'timestamp', 'last_status' => 'string'],
        'job_events' => ['job' => 'string', 'queue' => 'string', 'status' => 'string', 'attempts' => 'unsignedInteger', 'error' => 'text'],
        'error_logs' => ['level' => 'string', 'area' => 'string', 'message' => 'string', 'detail' => 'text', 'bot_id' => 'foreignId', 'consultation_id' => 'string', 'context' => 'json'],
    ];

    public function up(): void
    {
        foreach ($this->columns as $table => $columns) {
            if (! Schema::hasTable($table)) {
                Schema::create($table, function (Blueprint $t) use ($table, $columns) {
                    if ($table === 'consultations') {
                        $t->uuid('id')->primary();
                    } elseif ($table === 'operator_presence') {
                        $t->foreignId('user_id')->primary();
                    } else {
                        $t->id();
                    }
                    foreach ($columns as $column => $method) {
                        $this->define($t, $column, $method);
                    }
                    if ($table === 'knowledge_chunks' && DB::getDriverName() !== 'pgsql') {
                        $t->json('embedding')->nullable();
                    }
                    $t->timestamps();
                });
                if ($table === 'knowledge_chunks' && DB::getDriverName() === 'pgsql') {
                    DB::statement('CREATE EXTENSION IF NOT EXISTS vector');
                    DB::statement('ALTER TABLE knowledge_chunks ADD COLUMN IF NOT EXISTS embedding vector');
                }
                continue;
            }
            foreach ($columns as $column => $method) {
                if (! Schema::hasColumn($table, $column)) {
                    Schema::table($table, fn (Blueprint $t) => $this->define($t, $column, $method));
                }
            }
            if (! Schema::hasColumn($table, 'created_at')) {
                Schema::table($table, fn (Blueprint $t) => $t->timestamps());
            }
        }

        // Keep the two source-version foreign keys in agreement.
        if (Schema::hasColumn('source_versions', 'source_id') && Schema::hasColumn('source_versions', 'legal_source_id')) {
            DB::table('source_versions')->whereNull('legal_source_id')->whereNotNull('source_id')
                ->update(['legal_source_id' => DB::raw('source_id')]);
            DB::table('source_versions')->whereNull('source_id')->whereNotNull('legal_source_id')
                ->update(['source_id' => DB::raw('legal_source_id')]);
        }
    }

    public function down(): void
    {
        // Repair migration: keep the schema on rollback.
    }

    private function define(Blueprint $t, string $column, string $method): void
    {
        match ($method) {
            'foreignId' => $t->unsignedBigInteger($column)->nullable()->index(),
            'decimal' => $t->decimal($column, 14, 6)->nullable(),
            'boolean' => $t->boolean($column)->default(false),
            default => $t->{$method}($column)->nullable(),
        };
    }
};
