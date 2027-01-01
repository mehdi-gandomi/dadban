<?php
namespace App\Console\Commands;
use App\Services\SelfHostedService;
use Illuminate\Console\Command;
class SelfHostedInstall extends Command
{
    protected $signature = 'self-hosted:install {--name=} {--email=} {--password=} {--org=} {--bot=} {--check} {--license=}';
    protected $description = 'First admin/org/bot for customer-server install, health check, offline license activation';
    public function handle(SelfHostedService $svc): int
    {
        if ($this->option('check')) {
            $h = $svc->health();
            $this->info("mode={$h['mode']} version={$h['version']} healthy=".($h['healthy'] ? 'yes' : 'no'));
            foreach ($h['checks'] as $c) $this->line(($c['ok'] ? 'OK  ' : 'FAIL').' '.$c['code']);
            return $h['healthy'] ? self::SUCCESS : self::FAILURE;
        }
        if ($this->option('license')) {
            $lic = $svc->activateLicense($this->option('license'));
            $this->info('license activated: '.$lic->plan);
            return self::SUCCESS;
        }
        foreach (['name','email','password','org'] as $o) {
            if (! $this->option($o)) { $this->error("--$o is required"); return self::FAILURE; }
        }
        $r = $svc->bootstrapFirstAdmin($this->option('name'), $this->option('email'),
            $this->option('password'), $this->option('org'), $this->option('bot'));
        $this->info($r['created'] ? 'installed: first admin, organization and bot created' : 'already installed: nothing changed');
        return self::SUCCESS;
    }
}
