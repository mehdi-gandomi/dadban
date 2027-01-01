<?php

use App\Models\AppSetting;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Models\Organization;
use App\Models\User;
use App\Services\AnalyticsService;
use App\Services\BackupService;
use App\Services\Evaluator;
use App\Services\KnowledgeSync;
use App\Services\SewingBotTemplate;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('legal:admin {email}', function () {
    $email = $this->argument('email');
    if (! filter_var($email, FILTER_VALIDATE_EMAIL) || User::whereEmail($email)->exists()) {
        $this->error('Use a valid, unused email.');

        return 1;
    }
    $password = $this->secret('Password (12+ characters)');
    if (strlen((string) $password) < 12) {
        $this->error('Password too short');

        return 1;
    }
    $user = new User(['name' => 'مدیر', 'email' => $email, 'password' => $password]);
    $user->legal_admin = true;
    $user->save();
    $this->info('Created.');
});

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('dadban:health', function () {
    $checks = [];
    try {
        DB::select('select 1');
        $checks['database'] = 'ok';
    } catch (Throwable $e) {
        $checks['database'] = 'fail';
    }
    try {
        $checks['failed_jobs'] = DB::table('failed_jobs')->count();
    } catch (Throwable) {
        $checks['failed_jobs'] = 'unknown';
    }
    try {
        $checks['pending_jobs'] = DB::table('jobs')->count();
    } catch (Throwable) {
        $checks['pending_jobs'] = 'unknown';
    }
    $checks['reverb'] = env('REVERB_HOST') ? 'configured' : 'not-configured';
    $this->line(json_encode($checks, JSON_UNESCAPED_UNICODE));

    return $checks['database'] === 'ok' ? 0 : 1;
})->purpose('Health check: database, queue, Reverb config');

Artisan::command('dadban:backup {--path=}', function () {
    $dir = $this->option('path') ?: storage_path('app/backups');
    if (! is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $driver = DB::getDriverName();
    if ($driver === 'sqlite') {
        $src = config('database.connections.sqlite.database');
        $dst = $dir.'/dadban-'.now()->format('Ymd-His').'.sqlite';
        copy($src, $dst);
        $this->info($dst);

        return 0;
    }
    if ($driver === 'pgsql') {
        $dst = $dir.'/dadban-'.now()->format('Ymd-His').'.sql';
        $cmd = sprintf(
            'PGPASSWORD=%s pg_dump -h %s -p %s -U %s -d %s -f %s',
            escapeshellarg((string) config('database.connections.pgsql.password')),
            escapeshellarg((string) config('database.connections.pgsql.host')),
            escapeshellarg((string) config('database.connections.pgsql.port')),
            escapeshellarg((string) config('database.connections.pgsql.username')),
            escapeshellarg((string) config('database.connections.pgsql.database')),
            escapeshellarg($dst)
        );
        exec($cmd.' 2>&1', $out, $code);
        if ($code !== 0) {
            $this->error('pg_dump failed: '.implode(' ', $out));

            return 1;
        }
        $this->info($dst);

        return 0;
    }
    $this->error('For '.$driver.' use the provider backup tool; see docs/operations.md.');

    return 1;
})->purpose('Backup the database (SQLite file copy or pg_dump) with a timestamp');

Schedule::command('dadban:backup')->dailyAt('03:30');
Schedule::command('dadban:health')->everyFiveMinutes();

Artisan::command('dadban:evaluate {bot=1}', function () {
    $bot = LegalSetting::findOrFail($this->argument('bot'));
    $run = app(Evaluator::class)->run($bot);
    $this->line(json_encode($run, JSON_UNESCAPED_UNICODE));

    return 0;
})->purpose('Run cases.csv evaluation and report sourced/handoff/cost');

Artisan::command('dadban:sync-knowledge', function () {
    $changed = 0;
    foreach (LegalSource::where('auto_sync', true)->lazyById() as $source) {
        try {
            $changed += app(KnowledgeSync::class)->sync($source) ? 1 : 0;
        } catch (Throwable $e) {
            $this->warn($source->id.': '.$e->getMessage());
        }
    }
    $this->info("Changed: $changed");

    return 0;
})->purpose('Sync auto-sync knowledge sources and version changes');

Schedule::command('dadban:sync-knowledge')->hourly();

Artisan::command('dadban:weekly-report {org=1}', function () {
    $this->line(app(AnalyticsService::class)->weeklyReportText((int) $this->argument('org')));

    return 0;
})->purpose('Weekly manager report: resolution, cost, CSAT, knowledge gaps');

Artisan::command('dadban:weekly-exports', function () {
    $enabled = AppSetting::where('key', 'like', 'weekly_export.%')->where('value', '1')->pluck('key');
    foreach (Organization::cursor() as $org) {
        if (! $enabled->containsStrict('weekly_export.'.$org->id)) {
            continue;
        }

        $report = app(AnalyticsService::class)->report($org->id, 7);
        $path = 'reports/'.$org->id.'/weekly.json';
        if (! Storage::disk('local')->put($path, json_encode([
            'generated_at' => now()->toIso8601String(),
            'report' => $report,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE))) {
            throw new RuntimeException('Cannot store weekly report for organization '.$org->id);
        }
    }
});

Schedule::call(fn () => DB::table('channel_receipts')->where('created_at', '<', now()->subDays(7))->delete())->daily();

Schedule::command('dadban:weekly-exports')->weeklyOn(6, '08:00')->withoutOverlapping();

Artisan::command('dadban:sewing-bot {org=1}', function () {
    $org = Organization::findOrFail((int) $this->argument('org'));
    $bot = app(SewingBotTemplate::class)->create($org);
    $this->info(__('media.sewing_created').' #'.$bot->id.' '.$bot->name);

    return 0;
})->purpose('Create the sample sewing-machine guide bot (idempotent)');

Artisan::command('danagoo:subscriptions-sweep', function () {
    $changed = app(SubscriptionService::class)->sweep();
    $warnings = 0;
    foreach (Organization::where('billing_enforced', true)->cursor() as $org) {
        $warnings += count(app(SubscriptionService::class)->checkWarnings($org));
    }
    $this->info("changed={$changed} warnings={$warnings}");

    return 0;
})->purpose('Expire trials/subscriptions into grace and record usage warnings');
Schedule::command('danagoo:subscriptions-sweep')->daily()->withoutOverlapping();

Artisan::command('danagoo:backup', function () {
    $file = app(BackupService::class)->backup();
    $this->info($file);

    return 0;
})->purpose('Create a database backup with manifest');
Schedule::command('danagoo:backup')->dailyAt('03:30')->withoutOverlapping();
