<?php

namespace App\Services;

use App\Models\McpServer;
use Illuminate\Support\Facades\Http;

/** Minimal MCP client over Streamable HTTP (JSON-RPC tools/list and tools/call). */
class McpClient
{
    /** Env key name this server needs, or null when keyless. */
    public function keyName(McpServer $server): ?string
    {
        return match (true) {
            str_contains((string) $server->url, 'mcpfarsi.ir') => 'MCP_FARSI_API_KEY',
            str_contains((string) $server->url, 'hoghogh.ai') => 'CHISTARA_MCP_TOKEN',
            default => null,
        };
    }

    public function keyConfigured(McpServer $server): bool
    {
        return match ($this->keyName($server)) {
            'MCP_FARSI_API_KEY' => (bool) config('legal.mcp.mcpfarsi_key'),
            'CHISTARA_MCP_TOKEN' => (bool) config('legal.mcp.chistara_token'),
            default => true,
        };
    }

    private function request(McpServer $server)
    {
        $request = Http::timeout(20)->connectTimeout(5)->accept('application/json, text/event-stream');
        $token = match ($this->keyName($server)) {
            'MCP_FARSI_API_KEY' => config('legal.mcp.mcpfarsi_key'),
            'CHISTARA_MCP_TOKEN' => config('legal.mcp.chistara_token'),
            default => null,
        };

        return $token ? $request->withToken($token) : $request;
    }

    /** @return array{ok: bool, message: string, tools: array<int, array{name: string, description: ?string}>} */
    public function testConnection(McpServer $server): array
    {
        if (! $server->url) {
            return ['ok' => false, 'message' => __('ui.mcp_client.s1'), 'tools' => []];
        }
        $started = microtime(true);
        try {
            if (! $this->keyConfigured($server)) {
                return ['ok' => false, 'message' => __('ui.mcp_client.s2').$this->keyName($server).__('ui.mcp_client.s3'), 'tools' => []];
            }
            $response = $this->request($server)
                ->post($server->url, ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list', 'params' => new \stdClass])
                ->throw();
            $payload = $this->decode($response->body());
            $tools = collect($payload['result']['tools'] ?? [])
                ->map(fn ($tool) => ['name' => $tool['name'] ?? '', 'description' => $tool['description'] ?? null])
                ->filter(fn ($tool) => $tool['name'] !== '')->values()->all();
            $latency = (int) round((microtime(true) - $started) * 1000);
            $server->update(['tools' => $tools, 'last_tested_at' => now(), 'last_status' => 'ok']);

            return ['ok' => true, 'message' => __('ui.mcp_client.s4').count($tools).__('ui.mcp_client.tools_found')." ({$latency}ms).", 'tools' => $tools];
        } catch (\Throwable $e) {
            $server->update(['last_tested_at' => now(), 'last_status' => 'error']);

            return ['ok' => false, 'message' => __('ui.mcp_client.s5').$e->getMessage(), 'tools' => []];
        }
    }

    /** Call one tool on an enabled server attached to the bot (or global). */
    public function callTool(McpServer $server, string $tool, array $arguments = []): ?string
    {
        if (! $server->enabled || ! $server->url) {
            return null;
        }
        $response = $this->request($server)
            ->post($server->url, ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/call',
                'params' => ['name' => $tool, 'arguments' => $arguments ?: new \stdClass]])
            ->throw();
        $result = $this->decode($response->body())['result'] ?? null;
        if (! $result || ($result['isError'] ?? false)) {
            return null;
        }

        return $result['content'][0]['text'] ?? null;
    }

    private function decode(string $body): array
    {
        $json = json_decode($body, true);
        if (is_array($json)) {
            return $json;
        }
        // Streamable HTTP may answer as SSE: take the last data: line.
        foreach (array_reverse(preg_split('/\r?\n/', $body)) as $line) {
            if (str_starts_with($line, 'data:')) {
                return json_decode(trim(substr($line, 5)), true) ?? [];
            }
        }

        return [];
    }
}
