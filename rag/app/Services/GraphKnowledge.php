<?php

namespace App\Services;

use App\Models\LegalSetting;
use App\Models\LegalSource;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Optional per-bot knowledge-graph add-on (phase 4). Data stays in our
 * PostgreSQL with org+bot boundary; worker extraction is stateless.
 * Default OFF; synthetic pilot showed no gain, so enabling needs the
 * real paid pilot verdict first. Every claim anchors to a source chunk;
 * entity summaries are never evidence. No bypass-retrieval mode exists.
 */
class GraphKnowledge
{
    public function enabled(LegalSetting $bot): bool
    {
        return (bool) ($bot->rag_graph ?? false);
    }

    /** Fake-token estimate before build; cap enforced before spending. */
    public function estimate(LegalSetting $bot): array
    {
        $chars = (int) LegalSource::where('bot_id', $bot->id)->where('active', true)
            ->sum(DB::raw('LENGTH(body)'));
        $est = round($chars / 1000 * 0.01, 2); // placeholder unit, configurable later

        return ['chars' => $chars, 'estimated_cost' => $est,
            'cost_cap' => $bot->rag_graph_cost_cap,
            'within_cap' => $bot->rag_graph_cost_cap === null || $est <= (float) $bot->rag_graph_cost_cap];
    }

    public function build(LegalSetting $bot): array
    {
        if (! $this->enabled($bot)) {
            throw new RuntimeException('graph add-on is off for this bot');
        }
        $est = $this->estimate($bot);
        $runId = DB::table('knowledge_graph_runs')->insertGetId([
            'organization_id' => $bot->organization_id, 'bot_id' => $bot->id,
            'state' => 'running', 'estimated_cost' => $est['estimated_cost'],
            'created_at' => now(), 'updated_at' => now()]);
        if (! $est['within_cap']) {
            DB::table('knowledge_graph_runs')->where('id', $runId)
                ->update(['state' => 'stopped_cost_cap', 'updated_at' => now()]);
            throw new RuntimeException('graph cost cap reached before build');
        }
        $entities = $relations = 0;
        foreach (LegalSource::where('bot_id', $bot->id)->where('active', true)->lazyById(25) as $source) {
            [$e, $r] = $this->syncSource($bot, $source);
            $entities += $e;
            $relations += $r;
        }
        DB::table('knowledge_graph_runs')->where('id', $runId)
            ->update(['state' => 'done', 'spent_cost' => $est['estimated_cost'], 'updated_at' => now()]);

        return ['entities' => $entities, 'relations' => $relations, 'run_id' => $runId];
    }

    /** Rebuild one source; edit/delete sync is immediate, dedupe by hash. */
    public function syncSource(LegalSetting $bot, LegalSource $source): array
    {
        $hash = hash('sha256', (string) $source->body);
        $existing = DB::table('knowledge_graph_entities')
            ->where('bot_id', $bot->id)->where('source_id', $source->id)
            ->where('source_hash', $hash)->exists();
        if ($existing) {
            return [0, 0]; // duplicate content: no re-extraction cost
        }
        $this->forgetSource($bot, $source->id);
        if (! $source->active) {
            return [0, 0];
        }
        $chunks = PersianChunker::chunks((string) $source->body);
        try {
            $graph = app(PythonWorker::class)->call($bot, '/graph/extract', [
                'chunks' => $chunks, 'profile' => $bot->rag_graph_profile ?? 'generic']);
        } catch (\Throwable $e) {
            app(ErrorRecorder::class)->record('graph-worker', $e);
            $graph = $this->localExtract($chunks); // fallback: Laravel path
        }
        $now = now();
        $eRows = [];
        foreach ($graph['entities'] ?? [] as $ent) {
            foreach ($ent['chunks'] ?? [0] as $ci) {
                $eRows[] = ['organization_id' => $bot->organization_id, 'bot_id' => $bot->id,
                    'source_id' => $source->id, 'name' => $ent['name'], 'type' => $ent['type'] ?? 'term',
                    'chunk_index' => (int) $ci, 'source_hash' => $hash,
                    'created_at' => $now, 'updated_at' => $now];
            }
        }
        $rRows = array_map(fn ($r) => ['organization_id' => $bot->organization_id,
            'bot_id' => $bot->id, 'source_id' => $source->id, 'from_name' => $r['from'],
            'to_name' => $r['to'], 'relation' => $r['relation'] ?? 'co_occurs',
            'chunk_index' => (int) ($r['chunk_index'] ?? 0), 'source_hash' => $hash,
            'created_at' => $now, 'updated_at' => $now], $graph['relations'] ?? []);
        if ($eRows) {
            DB::table('knowledge_graph_entities')->insert($eRows);
        }
        if ($rRows) {
            DB::table('knowledge_graph_relations')->insert($rRows);
        }

        return [count($eRows), count($rRows)];
    }

    public function forgetSource(LegalSetting $bot, int $sourceId): void
    {
        foreach (['knowledge_graph_entities', 'knowledge_graph_relations'] as $t) {
            DB::table($t)->where('bot_id', $bot->id)->where('source_id', $sourceId)->delete();
        }
    }

    /** 1-hop expansion: chunk anchors only, tenant-scoped in query. */
    public function expand(LegalSetting $bot, string $query): array
    {
        if (! $this->enabled($bot)) {
            return [];
        }

        return DB::table('knowledge_graph_entities')
            ->where('bot_id', $bot->id)
            ->where('organization_id', $bot->organization_id)
            ->whereRaw('? LIKE \'%\' || name || \'%\'', [$query])
            ->limit(20)->get(['source_id', 'chunk_index', 'name'])
            ->map(fn ($r) => ['source_id' => $r->source_id, 'chunk_index' => $r->chunk_index,
                'entity' => $r->name])->all();
    }

    public function status(LegalSetting $bot): array
    {
        return ['enabled' => $this->enabled($bot),
            'entities' => DB::table('knowledge_graph_entities')->where('bot_id', $bot->id)->count(),
            'relations' => DB::table('knowledge_graph_relations')->where('bot_id', $bot->id)->count(),
            'last_run' => DB::table('knowledge_graph_runs')->where('bot_id', $bot->id)
                ->latest('id')->first(),
            'estimate' => $this->estimate($bot)];
    }

    private function localExtract(array $chunks): array
    {
        $entities = [];
        $relations = [];
        foreach ($chunks as $ci => $chunk) {
            $found = [];
            if (preg_match_all('/ماده\s*[0-9۰-۹]+|«([^»]{2,60})»/u', $chunk, $m)) {
                foreach ($m[0] as $i => $full) {
                    $name = trim($m[1][$i] ?: $full);
                    $entities[$name] = ['name' => $name, 'type' => 'term', 'chunks' => [$ci]];
                    $found[] = $name;
                }
            }
            foreach ($found as $a) {
                foreach ($found as $b) {
                    if ($a < $b) {
                        $relations[] = ['from' => $a, 'to' => $b, 'relation' => 'co_occurs', 'chunk_index' => $ci];
                    }
                }
            }
        }

        return ['entities' => array_values($entities), 'relations' => $relations];
    }
}
