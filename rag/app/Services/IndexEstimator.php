<?php

namespace App\Services;

use App\Models\LegalSetting;

/**
 * Pre-index estimate (phase 3): chunks, tokens, cost and time before
 * indexing starts, tied to the plan cap. Over-cap needs an explicit
 * manager confirmation in the panel; it never starts silently.
 */
class IndexEstimator
{
    /** @return array{chunks: int, tokens: int, cost: float, seconds: int, cap: ?float, month_cost: float, over_cap: bool} */
    public function estimate(LegalSetting $bot, string $title, string $body): array
    {
        $chunks = PersianChunker::chunks($body);
        $chars = array_sum(array_map(fn ($chunk) => mb_strlen($title) + 1 + mb_strlen($chunk), $chunks));
        // Persian text averages roughly 3 chars per token for the
        // embedding models in use; labelled approximate in the panel.
        $tokens = (int) ceil($chars / 3);
        $price = config('legal.prices.'.$bot->embedding_provider, []);
        $cost = $tokens * (float) ($price['embedding'] ?? 0) / 1000;
        $batch = max(1, (int) config('legal.indexing.batch', 32));
        $concurrency = max(1, min(8, (int) config('legal.indexing.concurrency', 4)));
        $batchSeconds = max(1, (int) config('legal.indexing.batch_seconds', 2));
        $seconds = (int) ceil(count($chunks) / $batch / $concurrency) * $batchSeconds;

        $cap = null;
        $monthCost = 0.0;
        $org = $bot->organization;
        if ($org) {
            $monthCost = (float) $org->monthCost();
            $planCap = app(Entitlements::class)->limit($org, 'index_cost_cap')
                ?? app(Entitlements::class)->limit($org, 'cost_cap');
            // A zero cap (BYOK plans) means token cost is the
            // customer's own key: no platform cap to cross.
            $cap = $planCap ? (float) $planCap : null;
        }
        if ($bot->llm_monthly_cap !== null && (float) $bot->llm_monthly_cap > 0) {
            $cap = $cap === null ? (float) $bot->llm_monthly_cap : min($cap, (float) $bot->llm_monthly_cap);
        }

        return [
            'chunks' => count($chunks),
            'tokens' => $tokens,
            'cost' => round($cost, 4),
            'seconds' => $seconds,
            'cap' => $cap,
            'month_cost' => round($monthCost, 4),
            'over_cap' => $cap !== null && $cost > 0 && ($monthCost + $cost) > $cap,
        ];
    }
}
