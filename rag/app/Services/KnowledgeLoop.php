<?php

namespace App\Services;

use App\Jobs\IndexSource;
use App\Models\CannedReply;
use App\Models\KnowledgeQa;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Models\UnansweredQuestion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3 knowledge loop: repeated unanswered questions, prepared
 * answer hit history, operator-answer-to-knowledge, and the document
 * lifecycle (archive vs delete, hit counters, chunk enable/disable).
 */
class KnowledgeLoop
{
    /** Record (or bump) an unanswered question with a derived topic. */
    public function recordUnanswered(LegalSetting $bot, string $question): void
    {
        if (! Schema::hasTable('unanswered_questions')) {
            return;
        }
        $normalized = PersianText::normalize($question);
        $row = UnansweredQuestion::firstOrNew(['bot_id' => $bot->id, 'normalized' => $normalized]);
        $row->question = $question;
        $row->hits = ($row->exists ? $row->hits : 0) + 1;
        $row->last_asked_at = now();
        if (Schema::hasColumn('unanswered_questions', 'topic')) {
            $row->topic = $this->topic($question);
            // Asked again after a fix: reopen so the manager sees it.
            if ($row->exists && ($row->status ?? 'open') === 'resolved') {
                $row->status = 'open';
                $row->resolved_at = null;
            }
        }
        $row->save();
    }

    /** Topic = the longest content words, deterministic, no model. */
    public function topic(string $question): string
    {
        $stop = ['است', 'چیست', 'چطور', 'چگونه', 'می‌شود', 'میشود', 'برای', 'این', 'آن', 'که', 'را', 'در', 'به', 'از', 'با', 'چه', 'آیا', 'من', 'شما'];
        $tokens = array_values(array_filter(PersianText::tokens($question),
            fn ($token) => mb_strlen($token) >= 3 && ! in_array($token, $stop, true)));
        usort($tokens, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));

        return implode(' ', array_slice(array_unique($tokens), 0, 3));
    }

    /** Repeated unanswered, most asked first. */
    public function unanswered(LegalSetting $bot, int $limit = 50)
    {
        if (! Schema::hasTable('unanswered_questions')) {
            return collect();
        }

        return UnansweredQuestion::where('bot_id', $bot->id)
            ->when(Schema::hasColumn('unanswered_questions', 'status'),
                fn ($q) => $q->where('status', 'open'))
            ->orderByDesc('hits')->orderByDesc('last_asked_at')->limit($limit)->get();
    }

    /** Manager adds a prepared answer straight from the unanswered list. */
    public function createQaFromUnanswered(LegalSetting $bot, int $unansweredId, string $answer, ?User $owner = null): ?KnowledgeQa
    {
        $row = UnansweredQuestion::where('bot_id', $bot->id)->find($unansweredId);
        if (! $row || trim($answer) === '') {
            return null;
        }
        $qa = app(ContentManager::class)->saveQa($bot, [
            'question' => $row->question, 'answer' => $answer, 'active' => true,
            'owner_id' => $owner?->id,
        ]);
        $this->markResolved($row, $owner, qaId: $qa->id);

        return $qa;
    }

    /** Manager adds a knowledge source straight from the unanswered list. */
    public function addSourceFromUnanswered(LegalSetting $bot, int $unansweredId, string $title, string $body, ?User $actor = null): ?LegalSource
    {
        $row = UnansweredQuestion::where('bot_id', $bot->id)->find($unansweredId);
        if (! $row || trim($body) === '') {
            return null;
        }
        $source = LegalSource::create([
            'bot_id' => $bot->id, 'title' => $title !== '' ? $title : mb_substr($row->question, 0, 180),
            'url' => '', 'body' => $body, 'active' => true, 'source_type' => 'text',
            'content_hash' => hash('sha256', $body),
        ]);
        IndexSource::schedule($source);
        $this->markResolved($row, $actor, sourceId: $source->id);

        return $source;
    }

    private function markResolved(UnansweredQuestion $row, ?User $actor, ?int $qaId = null, ?int $sourceId = null): void
    {
        if (! Schema::hasColumn('unanswered_questions', 'status')) {
            return;
        }
        $row->forceFill([
            'status' => 'resolved', 'resolved_at' => now(), 'resolved_by' => $actor?->id,
            'resolution_qa_id' => $qaId, 'resolution_source_id' => $sourceId,
        ])->save();
    }

    /**
     * Retest the same question after a fix: retrieval only, no LLM
     * cost. Resolved only when a source actually comes back.
     *
     * @return array{refs: array, resolved: bool}
     */
    public function retest(LegalSetting $bot, int $unansweredId, ?User $actor = null): array
    {
        $row = UnansweredQuestion::where('bot_id', $bot->id)->findOrFail($unansweredId);
        $result = app(VectorSearch::class)->findDetailed($bot, $row->question, 5, preview: true);
        $resolved = $result['refs'] !== [];
        if ($resolved) {
            $this->markResolved($row, $actor,
                qaId: $result['refs'][0]['qa_id'] ?? null,
                sourceId: $result['refs'][0]['source_id'] ?? null);
        }

        return ['refs' => $result['refs'], 'resolved' => $resolved];
    }

    /**
     * Operator corrected answer -> prepared Q&A (inbox improve flow).
     * Creates a real KnowledgeQa with owner, indexed like any qa.
     */
    public function saveOperatorAnswer(LegalSetting $bot, string $question, string $answer, ?User $owner = null): KnowledgeQa
    {
        return app(ContentManager::class)->saveQa($bot, [
            'question' => $question, 'answer' => $answer, 'active' => true,
            'owner_id' => $owner?->id,
        ]);
    }

    // ---- Prepared-answer hit history (opt-in: rag_answer_history) ----

    public function historyEnabled(LegalSetting $bot): bool
    {
        return (bool) ($bot->rag_answer_history ?? false) && Schema::hasTable('prepared_answer_hits');
    }

    public function recordQaHit(LegalSetting $bot, KnowledgeQa $qa, float $similarity, string $question): void
    {
        if (! $this->historyEnabled($bot)) {
            return;
        }
        DB::table('prepared_answer_hits')->insert([
            'bot_id' => $bot->id, 'qa_id' => $qa->id, 'similarity' => round(max(0, min(1, $similarity)), 4),
            'question_hash' => hash('sha256', PersianText::normalize($question)),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        if (Schema::hasColumn('knowledge_qas', 'hit_count')) {
            DB::table('knowledge_qas')->where('id', $qa->id)
                ->update(['hit_count' => DB::raw('hit_count + 1'), 'last_hit_at' => now()]);
        }
    }

    public function recordCannedHit(LegalSetting $bot, CannedReply $canned): void
    {
        if (! $this->historyEnabled($bot)) {
            return;
        }
        DB::table('prepared_answer_hits')->insert([
            'bot_id' => $bot->id, 'canned_reply_id' => $canned->id, 'similarity' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        if (Schema::hasColumn('canned_replies', 'hit_count')) {
            DB::table('canned_replies')->where('id', $canned->id)
                ->update(['hit_count' => DB::raw('hit_count + 1'), 'last_hit_at' => now()]);
        }
    }

    /** Most-used prepared answers for this bot. */
    public function mostUsedQa(LegalSetting $bot, int $limit = 10)
    {
        if (! Schema::hasColumn('knowledge_qas', 'hit_count')) {
            return collect();
        }

        return KnowledgeQa::where('bot_id', $bot->id)->where('hit_count', '>', 0)
            ->orderByDesc('hit_count')->limit($limit)->get();
    }

    /** Repeated unanswered questions that still have no prepared answer. */
    public function unansweredWithoutQa(LegalSetting $bot, int $limit = 20)
    {
        $qaQuestions = KnowledgeQa::where('bot_id', $bot->id)->pluck('question')
            ->map(fn ($q) => PersianText::normalize($q))->all();

        return $this->unanswered($bot, 100)
            ->filter(fn ($row) => $row->hits >= 2 && ! in_array($row->normalized, $qaQuestions, true))
            ->take($limit)->values();
    }

    // ---- Document lifecycle ----

    /** Archive is separate from delete: reason, actor and time kept. */
    public function archive(LegalSource $source, string $reason, ?User $actor = null): void
    {
        $source->forceFill([
            'active' => false,
            'archived_at' => Schema::hasColumn('legal_sources', 'archived_at') ? now() : null,
            'archive_reason' => $reason !== '' ? $reason : null,
            'archived_by' => $actor?->id,
        ])->save();
        app(KnowledgeCache::class)->bumpKnowledgeVersion($source->bot_id);
    }

    public function unarchive(LegalSource $source): void
    {
        $source->forceFill(['active' => true, 'archived_at' => null, 'archive_reason' => null, 'archived_by' => null])->save();
        app(KnowledgeCache::class)->bumpKnowledgeVersion($source->bot_id);
        IndexSource::schedule($source->fresh());
    }

    /** Enable/disable one chunk; search excludes it immediately. */
    public function setChunkEnabled(LegalSetting $bot, int $chunkId, bool $enabled): bool
    {
        if (! Schema::hasColumn('knowledge_chunks', 'enabled')) {
            return false;
        }
        $updated = DB::table('knowledge_chunks as k')
            ->join('legal_sources as s', 's.id', '=', 'k.source_id')
            ->where('k.id', $chunkId)->where('s.bot_id', $bot->id)
            ->update(['k.enabled' => $enabled]);
        if ($updated) {
            app(KnowledgeCache::class)->bumpKnowledgeVersion($bot->id);
        }

        return (bool) $updated;
    }

    /** Source + chunk hit counters from real (non-preview) retrieval. */
    public function recordHits(array $refs): void
    {
        if (! Schema::hasColumn('knowledge_chunks', 'hit_count')) {
            return;
        }
        $chunkIds = array_values(array_unique(array_filter(array_column($refs, 'chunk_id'))));
        $sourceIds = array_values(array_unique(array_filter(array_column($refs, 'source_id'))));
        if ($chunkIds) {
            DB::table('knowledge_chunks')->whereIn('id', $chunkIds)
                ->update(['hit_count' => DB::raw('hit_count + 1')]);
        }
        if ($sourceIds && Schema::hasColumn('legal_sources', 'hit_count')) {
            DB::table('legal_sources')->whereIn('id', $sourceIds)
                ->update(['hit_count' => DB::raw('hit_count + 1')]);
        }
    }
}
