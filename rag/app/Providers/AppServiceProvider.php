<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Stale Vite hot file guard: public/hot only exists while the Vite
        // dev server runs, and vite.config.js touches it every 10s as a
        // heartbeat. If it is older than 45s the dev server is gone (service
        // stopped, container killed, PC switched off) but @vite would still
        // point every page at the dead dev server, so socket.js never loads
        // and the widget stays on "connecting". Drop it and let the built
        // manifest in public/build serve the assets instead.
        $staleHot = public_path('hot');
        if (is_file($staleHot) && filemtime($staleHot) < time() - 45) {
            @unlink($staleHot);
        }

        $this->app->make(\Illuminate\Contracts\Debug\ExceptionHandler::class)
            ->reportable(fn (\Throwable $e) => app(\App\Services\ErrorRecorder::class)->record('app', $e));
        $record = function (string $status, $event) {
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('job_events')) {
                    \Illuminate\Support\Facades\DB::table('job_events')->insert([
                        'job' => $event->job->resolveName(), 'queue' => $event->job->getQueue(),
                        'status' => $status, 'attempts' => $event->job->attempts(),
                        'error' => isset($event->exception) ? mb_substr($event->exception->getMessage(), 0, 1000) : null,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            } catch (\Throwable) {
            }
        };
        \Illuminate\Support\Facades\Queue::before(fn ($e) => $record('running', $e));
        \Illuminate\Support\Facades\Queue::after(fn ($e) => $record('done', $e));
        \Illuminate\Support\Facades\Queue::failing(function ($e) use ($record) {
            $record('failed', $e);
            // Every queue failure lands in the panel error log too (IndexSource
            // already records its own embedding error, so skip the duplicate).
            if (isset($e->exception) && ! str_contains($e->job->resolveName(), 'IndexSource')) {
                app(\App\Services\ErrorRecorder::class)->record('queue', $e->exception, null, null, ['job' => $e->job->resolveName()]);
            }
        });
    }
}
