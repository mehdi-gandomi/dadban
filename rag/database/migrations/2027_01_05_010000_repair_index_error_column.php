<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        // Repair: some installs recorded the original migration without the
        // column existing (e.g. ran against SQLite before switching to
        // Postgres), so migrate said "Nothing to migrate" while updates
        // failed with: column "index_error" does not exist.
        if (Schema::hasTable('legal_sources') && ! Schema::hasColumn('legal_sources', 'index_error')) {
            Schema::table('legal_sources', function (Blueprint $table) {
                $table->text('index_error')->nullable();
            });
        }
    }
    public function down(): void {
        // Repair migration: keep the column on rollback.
    }
};
