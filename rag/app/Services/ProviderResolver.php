<?php

namespace App\Services;

use App\Models\AiService;
use App\Models\LegalSetting;

/**
 * BYOK resolution order for a bot + purpose (chat|embedding|vision):
 * bot customer key -> org customer key -> explicitly assigned service ->
 * platform env config. A service owned by another organization is never
 * used. Customer keys never silently fall back to the platform key;
 * fallback happens only when the customer enabled it on that service.
 */
class ProviderResolver
{
    public function resolve(LegalSetting $bot, string $purpose, ?string $providerType = null): ?AiService
    {
        $assigned = match ($purpose) {
            'embedding' => $bot->embeddingService,
            'vision' => $bot->visionService,
            default => $bot->chatService,
        };
        if ($assigned && ! $assigned->visibleToOrganization($bot->organization_id)) {
            $assigned = null;
        }
        if ($assigned?->isCustomerKey()) {
            return $assigned;
        }
        $customer = AiService::query()->where('organization_id', $bot->organization_id)
            ->where('key_owner', 'customer')->where('enabled', true)
            ->whereIn('purpose', [$purpose, 'any'])
            ->when($providerType, fn ($q) => $q->where('type', $providerType))
            ->orderByRaw('bot_id IS NULL')->orderByDesc('id')->first();
        // Bot-specific override wins over org-wide; a bot_id for another bot is excluded.
        if ($customer && $customer->bot_id && (int) $customer->bot_id !== (int) $bot->id) {
            $customer = AiService::query()->where('organization_id', $bot->organization_id)
                ->where('key_owner', 'customer')->where('enabled', true)->whereNull('bot_id')
                ->whereIn('purpose', [$purpose, 'any'])
                ->when($providerType, fn ($q) => $q->where('type', $providerType))
                ->orderByDesc('id')->first();
        }

        return $customer ?? $assigned;
    }

    public function keyOwner(LegalSetting $bot, string $purpose, ?string $providerType = null): string
    {
        $service = $this->resolve($bot, $purpose, $providerType);

        return $service?->isCustomerKey() && $service->api_key ? 'customer' : 'platform';
    }
}
