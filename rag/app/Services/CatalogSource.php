<?php

namespace App\Services;

use App\Models\LegalSetting;

/**
 * Price/catalog contract. Today: Digikala via mcpfarsi MCP (read-only).
 * Later the business's own shop API implements the same contract and
 * replaces or sits beside Digikala without touching the answer flow.
 *
 * Product shape: {title, price_toman: ?int, available: ?bool,
 * seller: ?string, url: ?string}
 */
interface CatalogSource
{
    /** @return array{ok: bool, message: string, products: array<int, array>, checked_at: string} */
    public function search(LegalSetting $bot, string $query, ?int $budgetToman = null): array;
}
