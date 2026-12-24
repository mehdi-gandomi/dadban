<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Write actions: propose first, explicit customer confirmation, idempotent execution. */
class ActionService
{
    public function propose(int $organizationId, string $action, array $payload, string $idempotencyKey): array
    {
        $existing = DB::table('connector_actions')->where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return (array) $existing;
        }
        $id = DB::table('connector_actions')->insertGetId([
            'organization_id' => $organizationId,
            'action' => $action,
            'idempotency_key' => $idempotencyKey,
            'status' => 'proposed',
            'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return (array) DB::table('connector_actions')->find($id);
    }

    public function confirm(string $idempotencyKey, callable $execute): array
    {
        return DB::transaction(function () use ($idempotencyKey, $execute) {
            $row = DB::table('connector_actions')->where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
            if (! $row) {
                throw new RuntimeException('Action not found');
            }
            if ($row->status === 'done') {
                return (array) $row;
            }
            $result = $execute(json_decode($row->payload, true) ?? []);
            DB::table('connector_actions')->where('id', $row->id)->update([
                'status' => 'done',
                'result' => json_encode($result, JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ]);

            return (array) DB::table('connector_actions')->find($row->id);
        });
    }
}
