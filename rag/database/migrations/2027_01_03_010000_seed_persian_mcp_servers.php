<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        foreach ([
            // Direct, keyless Streamable HTTP (already used for law search).
            ['name' => 'دادرس؛ قوانین ایران', 'url' => 'https://mcp.dadrasai.com/mcp', 'enabled' => true],
            // Via mcpfarsi router; needs MCP_FARSI_API_KEY in rag/.env and
            // qavanin added in the mcpfarsi dashboard. Router exposes
            // search_tools/call_tool.
            ['name' => 'قوانین و مقررات ایران (روتر MCP فارسی)', 'url' => 'https://mcp.mcpfarsi.ir/mcp', 'enabled' => true],
            // Direct Streamable HTTP; needs CHISTARA_MCP_TOKEN (personal
            // token from hoghogh.ai settings) in rag/.env.
            ['name' => 'چیستارا؛ دستیار حقوقی', 'url' => 'https://hoghogh.ai/mcp', 'enabled' => true],
        ] as $server) {
            DB::table('mcp_servers')->updateOrInsert(
                ['url' => $server['url']],
                $server + ['command' => null, 'created_at' => $now, 'updated_at' => $now]
            );
        }
    }

    public function down(): void
    {
        DB::table('mcp_servers')->whereIn('url', [
            'https://mcp.dadrasai.com/mcp', 'https://mcp.mcpfarsi.ir/mcp', 'https://hoghogh.ai/mcp',
        ])->delete();
    }
};
