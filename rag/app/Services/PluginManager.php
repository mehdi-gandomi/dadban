<?php
namespace App\Services;
use App\Models\LegalSetting;
use App\Models\Organization;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
class PluginManager
{
    public function __construct(private PluginRegistry $registry) {}
    public function install(Organization $org, string $key, ?LegalSetting $bot = null, array $settings = []): array
    {
        $manifest = $this->registry->get($key) ?? throw new RuntimeException(__('plugins.errors.unknown'));
        if ($bot && $bot->organization_id !== $org->id) throw new RuntimeException(__('plugins.errors.cross_tenant'));
        foreach ($manifest['dependencies'] as $dep) {
            if (!$this->isEnabled($org, $dep, $bot)) throw new RuntimeException(__('plugins.errors.dependency', ['plugin'=>$dep]));
        }
        DB::table('plugin_installations')->updateOrInsert(
            ['organization_id'=>$org->id,'bot_id'=>$bot?->id,'plugin_key'=>$key],
            ['version'=>$manifest['version'],'enabled'=>false,'settings'=>json_encode($settings),
             'health'=>'installed','last_error'=>null,'updated_at'=>now(),'created_at'=>now()]);
        return $this->status($org, $key, $bot);
    }
    public function setEnabled(Organization $org, string $key, bool $enabled, ?LegalSetting $bot = null): array
    {
        $manifest = $this->registry->get($key) ?? throw new RuntimeException(__('plugins.errors.unknown'));
        if ($enabled && class_exists(Entitlements::class) && !app(Entitlements::class)->allows($org, $manifest['plan_feature'])) {
            throw new RuntimeException(__('plugins.errors.plan'));
        }
        if (!$this->row($org,$key,$bot)) $this->install($org,$key,$bot);
        DB::table('plugin_installations')->where('organization_id',$org->id)
            ->where('bot_id',$bot?->id)->where('plugin_key',$key)
            ->update(['enabled'=>$enabled,'health'=>$enabled?'ok':'disabled','updated_at'=>now()]);
        return $this->status($org,$key,$bot);
    }
    public function isEnabled(Organization $org, string $key, ?LegalSetting $bot = null): bool
    {
        return (bool) ($this->row($org,$key,$bot)?->enabled ?? false);
    }
    public function status(Organization $org, string $key, ?LegalSetting $bot = null): array
    {
        $row = $this->row($org,$key,$bot); $manifest = $this->registry->get($key);
        return ['key'=>$key,'installed'=>(bool)$row,'enabled'=>(bool)($row?->enabled ?? false),
            'version'=>$row?->version ?? $manifest['version'] ?? null,
            'health'=>$row?->health ?? 'not_installed','last_error'=>$row?->last_error,
            'cost_factor'=>$manifest['cost_factor'] ?? null,'plan_feature'=>$manifest['plan_feature'] ?? null];
    }
    /** Dispatch an extension point; plugin failure falls back to core (null). */
    public function dispatch(Organization $org, string $key, string $point, callable $handler, ?LegalSetting $bot = null): mixed
    {
        if (!$this->isEnabled($org,$key,$bot)) return null;
        $manifest = $this->registry->get($key);
        if (!in_array($point, $manifest['extension_points'], true)) return null;
        try { return $handler(); }
        catch (\Throwable $e) {
            DB::table('plugin_installations')->where('organization_id',$org->id)->where('bot_id',$bot?->id)
                ->where('plugin_key',$key)->update(['health'=>'error','last_error'=>__('plugins.errors.fallback'),'updated_at'=>now()]);
            return null;
        }
    }
    private function row(Organization $org, string $key, ?LegalSetting $bot): ?object
    {
        if (!Schema::hasTable('plugin_installations')) return null;
        return DB::table('plugin_installations')->where('organization_id',$org->id)
            ->where('bot_id',$bot?->id)->where('plugin_key',$key)->first();
    }
}
