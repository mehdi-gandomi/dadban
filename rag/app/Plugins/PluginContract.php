<?php
namespace App\Plugins;
use App\Models\LegalSetting;
use App\Models\Organization;
/**
 * Danagoo plugin SDK contract (internal plugins now, marketplace-ready later).
 * Every plugin ships a manifest: key, name (lang key), version, description,
 * dependencies, settings schema, plan entitlement feature, cost factor,
 * extension points and health check. Plugins run in-process, are installed
 * per organization/bot from the internal panel, default off, and any failure
 * must fall back to core behaviour without breaking the bot or its data.
 */
interface PluginContract
{
    public const EXTENSION_POINTS = ['inbound_message','outbound_message','knowledge','catalog','human_inbox','reports','panel_page'];
    public static function manifest(): array;
    public function health(Organization $org, ?LegalSetting $bot): array; // ['ok'=>bool,'message'=>lang-key]
    public function handle(string $extensionPoint, array $context): mixed;
}
