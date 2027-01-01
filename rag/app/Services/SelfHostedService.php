<?php
namespace App\Services;

use App\Models\LegalSetting;
use App\Models\Organization;
use App\Models\SelfHostedLicense;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Phase 6: customer-server (self-hosted) deployment of the same codebase.
 * Difference from cloud is deployment/domain/data/key/support only.
 * License verification is offline (HMAC); expiry never locks customer data,
 * it only blocks activating new add-ons.
 */
class SelfHostedService
{
    public function mode(): string { return (string) config('danagoo.deployment_mode', 'cloud'); }
    public function isSelfHosted(): bool { return $this->mode() === 'self_hosted'; }
    public function version(): string { return (string) config('danagoo.version', '1.0.0'); }

    private function secret(): string
    {
        return (string) (config('danagoo.license_secret') ?: config('app.key'));
    }

    /** Vendor side: issue a signed offline license key. */
    public function issueLicense(array $payload): string
    {
        $payload += ['plan' => 'self_hosted', 'addons' => [], 'issued_at' => now()->toIso8601String()];
        $body = rtrim(strtr(base64_encode(json_encode($payload, JSON_UNESCAPED_UNICODE)), '+/', '-_'), '=');
        return $body.'.'.hash_hmac('sha256', $body, $this->secret());
    }

    public function verifyLicenseKey(string $key): array
    {
        [$body, $sig] = array_pad(explode('.', trim($key), 2), 2, '');
        if ($body === '' || ! hash_equals(hash_hmac('sha256', $body, $this->secret()), $sig)) {
            throw new RuntimeException(__('selfhosted.license_invalid'));
        }
        $payload = json_decode(base64_decode(strtr($body, '-_', '+/')), true);
        if (! is_array($payload)) throw new RuntimeException(__('selfhosted.license_invalid'));
        return $payload;
    }

    /** Customer side: activate offline. Only the hash is stored. */
    public function activateLicense(string $key, ?Organization $org = null): SelfHostedLicense
    {
        $p = $this->verifyLicenseKey($key);
        if (! empty($p['organization_slug']) && $org && $p['organization_slug'] !== $org->slug) {
            throw new RuntimeException(__('selfhosted.license_wrong_org'));
        }
        return SelfHostedLicense::updateOrCreate(
            ['key_hash' => hash('sha256', trim($key))],
            ['organization_id' => $org?->id, 'customer_name' => $p['customer_name'] ?? null,
             'plan' => $p['plan'] ?? 'self_hosted', 'addons' => $p['addons'] ?? [],
             'status' => 'active', 'issued_at' => $p['issued_at'] ?? null,
             'expires_at' => $p['expires_at'] ?? null, 'activated_at' => now()]);
    }

    public function licenseStatus(?Organization $org = null): array
    {
        $lic = SelfHostedLicense::query()
            ->when($org, fn ($q) => $q->where(fn ($w) => $w->where('organization_id', $org->id)->orWhereNull('organization_id')))
            ->latest('id')->first();
        if (! $lic) return ['state' => 'none', 'data_access' => true, 'new_addons' => ! $this->isSelfHosted(), 'license' => null];
        $expired = $lic->isExpired();
        // Expiry never holds customer data hostage: reading/export/bot keep
        // working; only activating NEW add-ons is blocked.
        return ['state' => $expired ? 'expired' : 'active', 'data_access' => true,
                'new_addons' => ! $expired, 'license' => $lic,
                'addons' => $lic->addons ?? [], 'expires_at' => $lic->expires_at?->toIso8601String()];
    }

    public function canActivateAddon(string $addon, ?Organization $org = null): bool
    {
        if (! $this->isSelfHosted()) return true;
        $s = $this->licenseStatus($org);
        return $s['new_addons'] && in_array($addon, $s['addons'] ?? [], true);
    }

    /** First admin + organization + first bot. Idempotent: second run is a no-op. */
    public function bootstrapFirstAdmin(string $name, string $email, string $password, string $orgName, ?string $botName = null): array
    {
        if (User::query()->exists()) {
            return ['created' => false, 'reason' => 'already_installed',
                    'users' => User::count(), 'organizations' => Organization::count()];
        }
        return DB::transaction(function () use ($name, $email, $password, $orgName, $botName) {
            $user = User::create(['name' => $name, 'email' => $email, 'password' => Hash::make($password)]);
            $user->forceFill(['legal_admin' => true])->save();
            $org = Organization::firstOrCreate(['slug' => 'dadban'], ['name' => $orgName]);
            if ($org->name !== $orgName && ! $org->members()->exists()) $org->update(['name' => $orgName]);
            $user->organizations()->attach($org->id, ['role' => 'owner']);
            $bot = LegalSetting::where('organization_id', $org->id)->first()
                ?? LegalSetting::whereNull('organization_id')->first();
            if ($bot) { $bot->update(['organization_id' => $org->id]); }
            else $bot = LegalSetting::create(['name' => $botName ?: $orgName, 'organization_id' => $org->id,
                'provider' => 'avalai', 'model' => '', 'embedding_provider' => 'avalai', 'embedding_model' => '']);
            return ['created' => true, 'user_id' => $user->id, 'organization_id' => $org->id, 'bot_id' => $bot->id];
        });
    }

    /** Health + security checklist. Codes are translated in the panel. */
    public function health(): array
    {
        $checks = [];
        $add = function (string $code, bool $ok, bool $critical = true) use (&$checks) {
            $checks[] = ['code' => $code, 'ok' => $ok, 'critical' => $critical];
        };
        try { DB::select('select 1'); $add('database', true); } catch (\Throwable) { $add('database', false); }
        $add('debug_off', ! config('app.debug') || config('app.env') !== 'production');
        $add('https', str_starts_with((string) config('app.url'), 'https://') || config('app.env') !== 'production', false);
        $add('signup_closed', ! $this->isSelfHosted() || ! config('danagoo.signup_enabled'));
        $backup = (string) config('danagoo.backup_path');
        $add('backup_path', is_dir($backup) ? is_writable($backup) : is_writable(dirname($backup)), false);
        $add('queue', config('queue.default') !== 'sync', false);
        $add('license', $this->licenseStatus()['state'] !== 'none' || ! $this->isSelfHosted(), false);
        $add('worker_optional', true, false); // python worker down => Laravel fallback, product stays up
        return ['mode' => $this->mode(), 'version' => $this->version(), 'checks' => $checks,
                'healthy' => collect($checks)->where('critical', true)->every('ok')];
    }

    /** Controlled update: backup first + manifest so rollback is possible. */
    public function prepareUpdate(string $targetVersion): array
    {
        $dir = (string) config('danagoo.backup_path');
        if (! is_dir($dir)) mkdir($dir, 0775, true);
        $backupFile = null; $backupError = null;
        try { $backupFile = app(BackupService::class)->backup($dir); }
        catch (\Throwable $e) { $backupError = $e->getMessage(); }
        $manifest = ['from_version' => $this->version(), 'to_version' => $targetVersion,
            'backup_file' => $backupFile, 'backup_error' => $backupError,
            'prepared_at' => now()->toIso8601String(),
            'steps' => ['backup', 'pull_image', 'migrate_additive', 'health_check', 'rollback_if_failed']];
        file_put_contents($dir.'/update-manifest.json', json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        return $manifest;
    }

    public function rollbackInfo(): ?array
    {
        $file = config('danagoo.backup_path').'/update-manifest.json';
        return is_file($file) ? json_decode(file_get_contents($file), true) : null;
    }

    public function pricingStructure(): array { return (array) config('danagoo.self_hosted_pricing', []); }
    public function slaStructure(): array { return (array) config('danagoo.sla', []); }
}
