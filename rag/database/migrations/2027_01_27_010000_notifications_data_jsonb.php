<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Filament database notifications query notifications.data with the
// PostgreSQL ->> operator, so the column must be jsonb, not text.
// Existing installs created it as text; convert in place, keeping
// valid JSON rows and replacing anything unparsable with {}.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notifications') || ! Schema::hasColumn('notifications', 'data')) {
            return;
        }
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }
        $type = DB::selectOne(
            "select data_type from information_schema.columns where table_name = 'notifications' and column_name = 'data'"
        )?->data_type;
        if ($type === 'jsonb') {
            return;
        }
        DB::statement(<<<'SQL'
            DO $$
            DECLARE r record;
            BEGIN
                FOR r IN SELECT id, data FROM notifications WHERE data IS NOT NULL LOOP
                    BEGIN
                        PERFORM r.data::jsonb;
                    EXCEPTION WHEN others THEN
                        UPDATE notifications SET data = '{}' WHERE id = r.id;
                    END;
                END LOOP;
            END $$;
            SQL);
        DB::statement("UPDATE notifications SET data = '{}' WHERE data IS NULL OR btrim(data) = ''");
        DB::statement('ALTER TABLE notifications ALTER COLUMN data TYPE jsonb USING data::jsonb');
    }

    public function down(): void
    {
        if (Schema::hasTable('notifications') && DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE notifications ALTER COLUMN data TYPE text USING data::text');
        }
    }
};
