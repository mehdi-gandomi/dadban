<?php

namespace App\Services;

use App\Models\LegalSetting;
use App\Models\UsageEvent;

/**
 * Records model usage and cost per organization/bot/channel so spend
 * caps and cost-per-resolution can be reported. Recording must never
 * break answering: callers may ignore failures.
 */
class UsageRecorder
{
    public function record(
        LegalSetting $bot,
        string $channel,
        ?string $provider,
        ?string $model,
        int $inputTokens = 0,
        int $outputTokens = 0,
        int $embeddingTokens = 0,
        float $cost = 0.0,
        array $meta = [],
        ?string $consultationId = null,
    ): ?UsageEvent {
        if (! $bot->organization_id) {
            return null;
        }

        return UsageEvent::create([
            'organization_id' => $bot->organization_id,
            'bot_id' => $bot->id,
            'channel' => $channel,
            'provider' => $provider,
            'model' => $model,
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'embedding_tokens' => $embeddingTokens,
            'cost' => $cost,
            'meta' => $meta ?: null,
            'consultation_id' => $consultationId,
        ]);
    }
}
