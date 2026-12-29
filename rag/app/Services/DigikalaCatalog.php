<?php

namespace App\Services;

use App\Models\LegalSetting;
use App\Models\McpServer;

/**
 * Digikala prices through the mcpfarsi MCP router (unofficial server,
 * read-only tools only). Prices are Toman, cached up to 2 minutes by
 * the server, and may change; the answer says so explicitly. Without
 * MCP_FARSI_API_KEY or on any MCP error, returns ok=false and the
 * answer continues with no invented price.
 */
class DigikalaCatalog implements CatalogSource
{
    /** Read-only allowlist; account/cart/order tools never run. */
    public const TOOLS = ['dk_search', 'dk_find_cheapest', 'dk_best_for_budget', 'dk_product', 'dk_compare', 'dk_reviews', 'dk_price_history'];

    public function __construct(private McpClient $mcp) {}

    public function search(LegalSetting $bot, string $query, ?int $budgetToman = null): array
    {
        $checkedAt = now()->format('Y-m-d H:i');
        $server = McpServer::where('enabled', true)
            ->where(fn ($q) => $q->where('bot_id', $bot->id)->orWhereNull('bot_id'))
            ->where('name', 'like', '%دیجی‌کالا%')->first();
        if (! $server) {
            return ['ok' => false, 'message' => __('media.catalog_unavailable'), 'products' => [], 'checked_at' => $checkedAt];
        }
        if (! $this->mcp->keyConfigured($server)) {
            return ['ok' => false, 'message' => __('media.catalog_no_key'), 'products' => [], 'checked_at' => $checkedAt];
        }
        $tool = $budgetToman ? 'dk_best_for_budget' : 'dk_search';
        $arguments = array_filter([
            'query' => $query,
            'budget' => $budgetToman,
            'max_price' => $budgetToman,
            'limit' => 5,
        ], fn ($value) => $value !== null);
        try {
            $text = $this->mcp->callTool($server, $tool, $arguments);
            if ($text === null || trim($text) === '') {
                // Router pattern: call_tool wraps the real tool name.
                $text = $this->mcp->callTool($server, 'call_tool', ['name' => $tool, 'arguments' => $arguments]);
            }
        } catch (\Throwable $e) {
            app(ErrorRecorder::class)->record('mcp', $e, $bot->id, null, ['tool' => $tool]);
            $text = null;
        }
        if ($text === null || trim($text) === '') {
            return ['ok' => false, 'message' => __('media.catalog_unavailable'), 'products' => [], 'checked_at' => $checkedAt];
        }
        try {
            app(UsageRecorder::class)->record($bot, 'mcp', 'digikala', $tool);
        } catch (\Throwable) {
        }

        return ['ok' => true, 'message' => $text, 'products' => self::parseProducts($text), 'checked_at' => $checkedAt];
    }

    /** Best-effort product extraction from MCP JSON/text output. */
    public static function parseProducts(string $text): array
    {
        $data = json_decode($text, true);
        $rows = is_array($data) ? ($data['products'] ?? $data['results'] ?? $data['items'] ?? (array_is_list($data) ? $data : [])) : [];
        $products = [];
        foreach ((array) $rows as $row) {
            if (! is_array($row) || empty($row['title'] ?? $row['name'] ?? null)) {
                continue;
            }
            $products[] = [
                'title' => (string) ($row['title'] ?? $row['name']),
                'price_toman' => isset($row['price']) ? (int) preg_replace('/\D/', '', (string) $row['price']) : null,
                'available' => $row['available'] ?? $row['in_stock'] ?? null,
                'seller' => $row['seller'] ?? null,
                'url' => $row['url'] ?? $row['link'] ?? null,
            ];
        }

        return array_slice($products, 0, 5);
    }

    public static function budgetFromQuestion(string $question): ?int
    {
        $digits = strtr($question, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9']);
        if (preg_match('/(\d[\d,]{4,})\s*(تومان|تومن)/u', $digits, $m)) {
            return (int) str_replace(',', '', $m[1]);
        }
        if (preg_match('/(\d+(?:\.\d+)?)\s*میلیون/u', $digits, $m)) {
            return (int) ((float) $m[1] * 1000000);
        }

        return null;
    }
}
