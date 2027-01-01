<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class BackupService
{
    /** Create a backup file + manifest. SQLite: file copy. Postgres: pg_dump when available. */
    public function backup(?string $dir = null): string
    {
        $dir ??= config('danagoo.backup_path');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $stamp = now()->format('Ymd-His');
        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            $source = config('database.connections.sqlite.database');
            if ($source === ':memory:' || ! is_file($source)) {
                throw new RuntimeException('sqlite_file_not_found');
            }
            $target = $dir.'/danagoo-'.$stamp.'.sqlite';
            if (! copy($source, $target)) {
                throw new RuntimeException('backup_copy_failed');
            }
        } else {
            $target = $dir.'/danagoo-'.$stamp.'.sql';
            $cfg = config('database.connections.'.config('database.default'));
            $cmd = sprintf('PGPASSWORD=%s pg_dump -h %s -p %s -U %s %s > %s 2>/dev/null',
                escapeshellarg((string) ($cfg['password'] ?? '')), escapeshellarg((string) ($cfg['host'] ?? '127.0.0.1')),
                escapeshellarg((string) ($cfg['port'] ?? 5432)), escapeshellarg((string) ($cfg['username'] ?? '')),
                escapeshellarg((string) ($cfg['database'] ?? '')), escapeshellarg($target));
            exec($cmd, $out, $code);
            if ($code !== 0 || ! is_file($target) || filesize($target) === 0) {
                throw new RuntimeException('pg_dump_failed');
            }
        }
        file_put_contents($target.'.manifest.json', json_encode([
            'created_at' => now()->toIso8601String(), 'driver' => $driver, 'file' => basename($target),
            'organizations' => DB::table('organizations')->count(), 'bots' => DB::table('legal_settings')->count(),
        ], JSON_UNESCAPED_UNICODE));

        return $target;
    }

    /** Verify a sqlite backup opens and core tables are readable (restore test). */
    public function verifySqliteRestore(string $file): array
    {
        $pdo = new \PDO('sqlite:'.$file);
        $counts = [];
        foreach (['organizations', 'legal_settings', 'users'] as $table) {
            $counts[$table] = (int) $pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
        }

        return $counts;
    }
}
