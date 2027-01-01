<?php

namespace App\Services;

use App\Models\LegalSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3 caches, opt-in per bot (rag_cache, default off = old path).
 *
 * Embedding cache key: organization + bot + provider + model +
 * content hash + normalization version. Freshness is the content
 * hash itself: duplicate text is never re-sent, changed text has a
 * different hash and can never return a stale vector, and unchanged
 * chunks of an edited source stay cached (cheaper re-index).
 *
 * Repeated-question cache key additionally carries the bot knowledge
 * version, which bumps on every source/qa/chunk change, so an edited
 * source never returns a stale answer. Every hit is recorded
 * (hits counter + last_hit_at).
 */
class KnowledgeCache
{
    public function enabled(LegalSetting $bot): bool
    {
        return (bool) ($bot->rag_cache ?? false) && Schema::hasTable('embedding_cache');
    }

    public function knowledgeVersion(LegalSetting $bot): int
    {
        return max(1, (int) ($bot->knowledge_version ?? 1));
    }

    public function bumpKnowledgeVersion(int $botId): void
    {
        if (Schema::hasColumn('legal_settings', 'knowledge_version')) {
            DB::table('legal_settings')->where('id', $botId)->increment('knowledge_version');
        }
    }

    public function contentHash(string $text): string
    {
        return hash('sha256', PersianText::normalize($text));
    }

    /** @return array<int, float>|null */
    public function embedding(LegalSetting $bot, string $text): ?array
    {
        if (! $this->enabled($bot)) {
            return null;
        }
        $row = DB::table('embedding_cache')
            ->where('bot_id', $bot->id)
            ->where('organization_id', $bot->organization_id)
            ->where('provider', $bot->embedding_provider)
            ->where('model', (string) $bot->embedding_model)
            ->where('content_hash', $this->contentHash($text))
            ->where('normalization_version', PersianText::VERSION)
            ->first();
        if (! $row) {
            return null;
        }
        DB::table('embedding_cache')->where('id', $row->id)
            ->update(['hits' => $row->hits + 1, 'last_hit_at' => now(), 'updated_at' => now()]);
        $vector = json_decode($row->vector, true);

        return is_array($vector) && $vector ? array_map('floatval', $vector) : null;
    }

    /** @param array<int, float> $vector */
    public function storeEmbedding(LegalSetting $bot, string $text, array $vector): void
    {
        if (! $this->enabled($bot)) {
            return;
        }
        DB::table('embedding_cache')->updateOrInsert(
            ['bot_id' => $bot->id, 'provider' => $bot->embedding_provider, 'model' => (string) $bot->embedding_model,
                'content_hash' => $this->contentHash($text), 'normalization_version' => PersianText::VERSION],
            ['organization_id' => $bot->organization_id, 'vector' => json_encode($vector),
                'updated_at' => now(), 'created_at' => now()]
        );
    }

    /** @return array{body: string, refs: array}|null */
    public function answer(LegalSetting $bot, string $question): ?array
    {
        if (! $this->enabled($bot) || ! Schema::hasTable('answer_cache')) {
            return null;
        }
        $row = DB::table('answer_cache')
            ->where('bot_id', $bot->id)
            ->where('organization_id', $bot->organization_id)
            ->where('provider', (string) $bot->provider)
            ->where('model', (string) $bot->model)
            ->where('question_hash', $this->contentHash($question))
            ->where('normalization_version', PersianText::VERSION)
            ->where('knowledge_version', $this->knowledgeVersion($bot))
            ->first();
        if (! $row) {
            return null;
        }
        DB::table('answer_cache')->where('id', $row->id)
            ->update(['hits' => $row->hits + 1, 'last_hit_at' => now(), 'updated_at' => now()]);

        return ['body' => $row->answer, 'refs' => json_decode((string) $row->refs, true) ?: []];
    }

    public function storeAnswer(LegalSetting $bot, string $question, string $body, array $refs): void
    {
        if (! $this->enabled($bot) || ! Schema::hasTable('answer_cache') || trim($body) === '' || ! $refs) {
            return;
        }
        DB::table('answer_cache')->updateOrInsert(
            ['bot_id' => $bot->id, 'provider' => (string) $bot->provider, 'model' => (string) $bot->model,
                'question_hash' => $this->contentHash($question), 'normalization_version' => PersianText::VERSION,
                'knowledge_version' => $this->knowledgeVersion($bot)],
            ['organization_id' => $bot->organization_id, 'answer' => $body,
                'refs' => json_encode($refs, JSON_UNESCAPED_UNICODE),
                'updated_at' => now(), 'created_at' => now()]
        );
    }

    /** Hit totals for the panel report. */
    public function stats(LegalSetting $bot): array
    {
        if (! Schema::hasTable('embedding_cache')) {
            return ['embedding_hits' => 0, 'answer_hits' => 0];
        }

        return [
            'embedding_hits' => (int) DB::table('embedding_cache')->where('bot_id', $bot->id)->sum('hits'),
            'answer_hits' => Schema::hasTable('answer_cache')
                ? (int) DB::table('answer_cache')->where('bot_id', $bot->id)->sum('hits') : 0,
        ];
    }
}
