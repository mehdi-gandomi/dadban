<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
/** SDK scaffold: php artisan plugin:scaffold my_plugin
 *  Generates plugin class, lang fa/en and a test stub following PluginContract. */
class PluginScaffold extends Command
{
    protected $signature = 'plugin:scaffold {key} {--path=}';
    protected $description = 'Scaffold a new Danagoo plugin (SDK template)';
    public function handle(): int
    {
        $key = Str::snake($this->argument('key')); $class = Str::studly($key).'Plugin';
        $root = $this->option('path') ?: app_path('Plugins/'.Str::studly($key));
        File::ensureDirectoryExists($root);
        File::put("$root/$class.php", "<?php\nnamespace App\\Plugins\\".Str::studly($key).";\nuse App\\Models\\LegalSetting;\nuse App\\Models\\Organization;\nuse App\\Plugins\\PluginContract;\nclass $class implements PluginContract {\n public static function manifest(): array { return ['key'=>'$key','name'=>'plugins.$key.name','description'=>'plugins.$key.description','version'=>'0.1.0','dependencies'=>[],'settings'=>['enabled'=>'boolean'],'plan_feature'=>'$key','cost_factor'=>'per_use','extension_points'=>['inbound_message'],'default_enabled'=>false]; }\n public function health(Organization \$org, ?LegalSetting \$bot): array { return ['ok'=>true,'message'=>'plugins.health.ok']; }\n public function handle(string \$extensionPoint, array \$context): mixed { return null; } // fall back to core\n}\n");
        File::put("$root/lang-fa.php", "<?php return ['name'=>'$key','description'=>''];\n");
        File::put("$root/lang-en.php", "<?php return ['name'=>'$key','description'=>''];\n");
        File::put("$root/{$class}Test.php", "<?php // Pest stub: manifest contract, off-state, cross-tenant isolation.\n");
        File::put("$root/README.md", "# $key\nManifest, settings, migrations and tests live with the plugin. Default off; failure falls back to core.\n");
        $this->info("Plugin scaffolded at $root");
        return self::SUCCESS;
    }
}
