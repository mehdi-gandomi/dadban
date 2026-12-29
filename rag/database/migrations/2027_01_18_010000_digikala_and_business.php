<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Digikala (unofficial, read-only) as the fourth default MCP server via
 *  the mcpfarsi router, plus editable business/support fields per bot.
 *  Idempotent. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('legal_settings')) {
            Schema::table('legal_settings', function (Blueprint $t) {
                if (! Schema::hasColumn('legal_settings', 'business_name')) {
                    $t->string('business_name')->nullable();
                }
                if (! Schema::hasColumn('legal_settings', 'support_phone')) {
                    $t->string('support_phone')->nullable();
                }
            });
        }
        if (Schema::hasTable('mcp_servers')) {
            // Read-only price/search tools only; account/cart/order tools
            // are never enabled. Needs MCP_FARSI_API_KEY in rag/.env and
            // digikala added in the mcpfarsi dashboard (free: 50 runs/mo).
            DB::table('mcp_servers')->updateOrInsert(
                ['name' => 'دیجی‌کالا؛ قیمت و مقایسه (فقط خواندنی)'],
                [
                    'url' => 'https://mcp.mcpfarsi.ir/mcp',
                    'command' => null,
                    'enabled' => true,
                    'tools' => json_encode(array_map(
                        fn ($tool) => ['name' => $tool, 'description' => 'read-only'],
                        ['dk_search', 'dk_find_cheapest', 'dk_best_for_budget', 'dk_product', 'dk_compare', 'dk_reviews', 'dk_price_history']
                    ), JSON_UNESCAPED_UNICODE),
                    'created_at' => now(), 'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        // Additive only.
    }
};
