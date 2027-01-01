<?php

namespace App\Services;

use App\Models\LegalSetting;
use App\Models\LegalSource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Fair indexing queue (phase 3): a per-organization concurrency cap
 * so one customer's huge document cannot starve the others, and a
 * higher-plan priority queue. State lives in index_slots; the job
 * itself still runs on the normal Laravel queue (index / index-high).
 * Cancel/delete mid-index bumps the revision and removes partial
 * chunks, so no half-indexed source is ever searchable.
 */
class IndexFairQueue
{
    public function capFor(LegalSetting $bot): int
    {
        $cap = (int) config('legal.indexing.org_concurrency', 2);
        $org = $bot->organization;
        if ($org) {
            $planCap = app(Entitlements::class)->limit($org, 'index_concurrency');
            if ($planCap) {
                $cap = $planCap;
            }
        }

        return max(1, $cap);
    }

    /** Higher plans index first (plan sort / index_priority feature). */
    public function priorityFor(LegalSetting $bot): int
    {
        $org = $bot->organization;
        if (! $org) {
            return 0;
        }
        $plan = app(Entitlements::class)->planFor($org);
        if (! $plan) {
            return 0;
        }

        return $plan->allows('index_priority') || (int) $plan->sort >= 3 ? 1 : 0;
    }

    public function queueName(LegalSetting $bot): string
    {
        return $this->priorityFor($bot) > 0 ? 'index-high' : 'index';
    }

    public function register(LegalSource $source, LegalSetting $bot): void
    {
        if (! Schema::hasTable('index_slots')) {
            return;
        }
        DB::table('index_slots')->where('source_id', $source->id)
            ->whereIn('state', ['queued', 'running'])->update(['state' => 'cancelled', 'finished_at' => now()]);
        DB::table('index_slots')->insert([
            'organization_id' => $bot->organization_id, 'bot_id' => $bot->id, 'source_id' => $source->id,
            'revision' => $source->revision, 'priority' => $this->priorityFor($bot),
            'state' => 'queued', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function runningForOrg(?int $organizationId): int
    {
        if (! Schema::hasTable('index_slots')) {
            return 0;
        }

        return DB::table('index_slots')->where('organization_id', $organizationId)
            ->where('state', 'running')->count();
    }

    /**
     * Try to start indexing this source now. False = the org cap is
     * full; the caller releases the job back to the queue.
     */
    public function tryAcquire(LegalSource $source, LegalSetting $bot): bool
    {
        if (! Schema::hasTable('index_slots')) {
            return true;
        }

        return DB::transaction(function () use ($source, $bot) {
            $slot = DB::table('index_slots')->where('source_id', $source->id)
                ->where('revision', $source->revision)->whereIn('state', ['queued', 'running'])
                ->lockForUpdate()->first();
            if (! $slot) {
                return true; // legacy job without a slot: never block it
            }
            if ($slot->state === 'running') {
                return true; // retry of the same attempt
            }
            if ($this->runningForOrg($bot->organization_id) >= $this->capFor($bot)) {
                return false;
            }
            DB::table('index_slots')->where('id', $slot->id)
                ->update(['state' => 'running', 'started_at' => now(), 'updated_at' => now()]);

            return true;
        });
    }

    public function finish(LegalSource $source, string $state = 'done'): void
    {
        if (! Schema::hasTable('index_slots')) {
            return;
        }
        DB::table('index_slots')->where('source_id', $source->id)
            ->where('revision', $source->revision)->whereIn('state', ['queued', 'running'])
            ->update(['state' => $state, 'finished_at' => now(), 'updated_at' => now()]);
    }

    /**
     * Cancel indexing: revision bump makes a running job abort at its
     * next batch check, partial chunks are removed, state is explicit.
     */
    public function cancel(LegalSource $source): void
    {
        DB::transaction(function () use ($source) {
            DB::table('knowledge_chunks')->where('source_id', $source->id)->delete();
            $source->forceFill([
                'revision' => (string) Str::uuid(),
                'index_state' => 'cancelled', 'index_error' => null,
            ])->save();
            if (Schema::hasTable('index_slots')) {
                DB::table('index_slots')->where('source_id', $source->id)
                    ->whereIn('state', ['queued', 'running'])
                    ->update(['state' => 'cancelled', 'finished_at' => now(), 'updated_at' => now()]);
            }
        });
        app(KnowledgeCache::class)->bumpKnowledgeVersion($source->bot_id);
    }
}
