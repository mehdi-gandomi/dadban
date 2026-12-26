<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Repair migration: on some installs the recent migrations were recorded
 * as run (so `migrate` says "Nothing to migrate") while their tables and
 * columns do not actually exist, e.g. after switching the database driver
 * from SQLite to Postgres. This migration is idempotent: it creates every
 * recent table/column that is missing and leaves existing ones untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_services')) {
            Schema::create('ai_services', function (Blueprint $t) {
                $t->id();
                $t->string('name');
                $t->string('type');
                $t->string('base_url')->nullable();
                $t->text('api_key')->nullable();
                $t->boolean('enabled')->default(true);
                $t->timestamps();
            });
        } else {
            $this->addMissingColumns('ai_services', [
                'name' => fn (Blueprint $t) => $t->string('name')->nullable(),
                'type' => fn (Blueprint $t) => $t->string('type')->nullable(),
                'base_url' => fn (Blueprint $t) => $t->string('base_url')->nullable(),
                'api_key' => fn (Blueprint $t) => $t->text('api_key')->nullable(),
                'enabled' => fn (Blueprint $t) => $t->boolean('enabled')->default(true),
            ]);
        }

        if (! Schema::hasTable('error_logs')) {
            Schema::create('error_logs', function (Blueprint $t) {
                $t->id();
                $t->string('level')->default('error');
                $t->string('area');
                $t->string('message');
                $t->text('detail')->nullable();
                $t->foreignId('bot_id')->nullable()->constrained('legal_settings')->nullOnDelete();
                $t->string('consultation_id')->nullable();
                $t->json('context')->nullable();
                $t->timestamps();
                $t->index(['area', 'created_at']);
                $t->index('bot_id');
            });
        } else {
            $this->addMissingColumns('error_logs', [
                'level' => fn (Blueprint $t) => $t->string('level')->default('error'),
                'area' => fn (Blueprint $t) => $t->string('area')->nullable(),
                'message' => fn (Blueprint $t) => $t->string('message')->nullable(),
                'detail' => fn (Blueprint $t) => $t->text('detail')->nullable(),
                'bot_id' => fn (Blueprint $t) => $t->foreignId('bot_id')->nullable()->constrained('legal_settings')->nullOnDelete(),
                'consultation_id' => fn (Blueprint $t) => $t->string('consultation_id')->nullable(),
                'context' => fn (Blueprint $t) => $t->json('context')->nullable(),
            ]);
        }

        if (! Schema::hasTable('mcp_servers')) {
            Schema::create('mcp_servers', function (Blueprint $t) {
                $t->id();
                $t->foreignId('bot_id')->nullable()->constrained('legal_settings')->nullOnDelete();
                $t->string('name');
                $t->string('url', 2000)->nullable();
                $t->string('command', 2000)->nullable();
                $t->boolean('enabled')->default(true);
                $t->json('tools')->nullable();
                $t->timestamp('last_tested_at')->nullable();
                $t->string('last_status')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('app_settings')) {
            Schema::create('app_settings', function (Blueprint $t) {
                $t->id();
                $t->string('key')->unique();
                $t->string('value')->nullable();
                $t->timestamps();
            });
        }

        if (Schema::hasTable('legal_settings')) {
            $this->addMissingColumns('legal_settings', [
                'stream' => fn (Blueprint $t) => $t->boolean('stream')->default(false),
                'embedding_provider' => fn (Blueprint $t) => $t->string('embedding_provider')->default('avalai'),
                'embedding_model' => fn (Blueprint $t) => $t->string('embedding_model')->nullable(),
                'welcome' => fn (Blueprint $t) => $t->string('welcome')->default('سلام، من ربات پاسخگوی دادبان هستم. سؤالتان را بپرسید.'),
                'chat_service_id' => fn (Blueprint $t) => $t->foreignId('chat_service_id')->nullable()->constrained('ai_services')->nullOnDelete(),
                'embedding_service_id' => fn (Blueprint $t) => $t->foreignId('embedding_service_id')->nullable()->constrained('ai_services')->nullOnDelete(),
            ]);
        }

        if (Schema::hasTable('legal_sources')) {
            $this->addMissingColumns('legal_sources', [
                'index_state' => fn (Blueprint $t) => $t->string('index_state')->default('off'),
                'revision' => fn (Blueprint $t) => $t->uuid('revision')->nullable(),
                'source_type' => fn (Blueprint $t) => $t->string('source_type')->default('manual'),
                'content_hash' => fn (Blueprint $t) => $t->string('content_hash')->nullable(),
                'synced_at' => fn (Blueprint $t) => $t->timestamp('synced_at')->nullable(),
                'auto_sync' => fn (Blueprint $t) => $t->boolean('auto_sync')->default(false),
                'index_error' => fn (Blueprint $t) => $t->text('index_error')->nullable(),
            ]);
        }
    }

    public function down(): void
    {
        // Repair migration: keep the schema on rollback.
    }

    /** @param array<string, callable(Blueprint): void> $columns */
    private function addMissingColumns(string $table, array $columns): void
    {
        foreach ($columns as $column => $definition) {
            if (! Schema::hasColumn($table, $column)) {
                Schema::table($table, $definition);
            }
        }
    }
};
