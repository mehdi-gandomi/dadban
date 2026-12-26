<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    /** Columns that hold long Persian messages/values and overflowed varchar(255) on Postgres. */
    private array $columns = [
        'error_logs' => ['message', 'consultation_id'],
        'legal_sources' => ['title', 'index_error'],
        'legal_settings' => ['welcome'],
        'app_settings' => ['value'],
    ];
    public function up(): void {
        foreach ($this->columns as $table => $columns) {
            if (! Schema::hasTable($table)) { continue; }
            foreach ($columns as $column) {
                if (! Schema::hasColumn($table, $column)) { continue; }
                $driver = Schema::getConnection()->getDriverName();
                if ($driver === 'pgsql') {
                    // Idempotent: altering text to text is a no-op success.
                    DB::statement("ALTER TABLE \"{$table}\" ALTER COLUMN \"{$column}\" TYPE text");
                } elseif ($driver === 'sqlite') {
                    if (Schema::getColumnType($table, $column) !== 'text') {
                        Schema::table($table, fn (Blueprint $t) => $t->text($column)->nullable()->change());
                    }
                } else {
                    Schema::table($table, fn (Blueprint $t) => $t->text($column)->nullable()->change());
                }
            }
        }
    }
    public function down(): void {
        // Intentionally not narrowed back: long messages would be truncated.
    }
};
