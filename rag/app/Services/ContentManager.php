<?php

namespace App\Services;

use App\Jobs\IndexSource;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeQa;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Q&A and articles as first-class content, indexed through the same
 *  source/chunk pipeline as every other knowledge source. */
class ContentManager
{
    public static function slug(string $title, string $table, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'content-'.substr(hash('sha256', $title), 0, 8);
        $slug = $base;
        $n = 2;
        while (DB::table($table)->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }

    /** @param array{path:string,mime?:?string,name?:?string,type:string}|null $cover */
    public function saveArticle(LegalSetting $bot, array $data, ?KnowledgeArticle $article = null, ?array $cover = null): KnowledgeArticle
    {
        return DB::transaction(function () use ($bot, $data, $article, $cover) {
            $article ??= new KnowledgeArticle(['bot_id' => $bot->id]);
            $article->fill([
                'bot_id' => $bot->id,
                'title' => trim($data['title']),
                'slug' => ! empty($data['slug']) ? self::slug($data['slug'], 'knowledge_articles', $article->id) : ($article->slug ?: self::slug($data['title'], 'knowledge_articles', $article->id)),
                'summary' => $data['summary'] ?? null,
                'body' => trim($data['body']),
                'category' => $data['category'] ?? null,
                'tags' => $data['tags'] ?? null,
                'status' => ($data['status'] ?? 'draft') === 'published' ? 'published' : 'draft',
                'external_url' => $data['external_url'] ?? null,
            ])->save();

            $body = implode("\n\n", array_filter([
                __('media.article_label').': '.$article->title,
                $article->summary,
                $article->category ? __('media.tutorial_category').': '.$article->category : '',
                $article->tags ? __('media.tutorial_tags_label').': '.$article->tags : '',
                $article->body,
            ]));
            $source = LegalSource::where('article_id', $article->id)->where('source_type', 'article')->first()
                ?? new LegalSource(['bot_id' => $bot->id]);
            $changed = ! $source->exists || $source->body !== $body || $source->active !== ($article->status === 'published');
            $source->fill([
                'bot_id' => $bot->id, 'title' => $article->title, 'url' => $article->publicUrl(),
                'body' => $body, 'active' => $article->status === 'published', 'source_type' => 'article',
                'manual_tags' => $article->tags, 'manual_description' => $article->summary,
                'content_hash' => hash('sha256', $body), 'article_id' => $article->id,
            ])->save();
            if ($changed || $source->index_state !== 'ready') {
                IndexSource::schedule($source->fresh());
            }

            if ($cover) {
                $old = $article->cover_source_id;
                $coverSource = LegalSource::create([
                    'bot_id' => $bot->id, 'title' => $article->title, 'url' => $article->publicUrl(),
                    'body' => trim(($article->summary ?? '').' '.($article->tags ?? '')),
                    'active' => $article->status === 'published', 'source_type' => 'image',
                    'manual_tags' => $article->tags, 'manual_description' => $article->summary,
                    'media_mime' => $cover['mime'] ?? null,
                    'media_size' => is_file($cover['path']) ? filesize($cover['path']) : null,
                    'content_hash' => is_file($cover['path']) ? hash_file('sha256', $cover['path']) : null,
                    'article_id' => $article->id,
                ]);
                $ext = strtolower(pathinfo($cover['name'] ?? $cover['path'], PATHINFO_EXTENSION) ?: 'jpg');
                $dir = MediaIndexer::mediaDir($coverSource->id);
                @mkdir($dir, 0775, true);
                copy($cover['path'], $dir.'/original.'.$ext);
                $coverSource->update(['media_path' => 'knowledge-media/'.$coverSource->id.'/original.'.$ext]);
                $article->update(['cover_source_id' => $coverSource->id]);
                IndexSource::schedule($coverSource->fresh());
                if ($old && $old !== $coverSource->id) {
                    LegalSource::whereKey($old)->where('article_id', $article->id)->first()?->delete();
                }
            }
            LegalSource::where('article_id', $article->id)
                ->update(['active' => $article->status === 'published']);

            return $article->fresh(['sources', 'cover']);
        });
    }

    public function saveQa(LegalSetting $bot, array $data, ?KnowledgeQa $qa = null): KnowledgeQa
    {
        return DB::transaction(function () use ($bot, $data, $qa) {
            $qa ??= new KnowledgeQa(['bot_id' => $bot->id]);
            $qa->fill([
                'bot_id' => $bot->id,
                'question' => trim($data['question']),
                'variants' => $data['variants'] ?? null,
                'answer' => trim($data['answer']),
                'category' => $data['category'] ?? null,
                'tags' => $data['tags'] ?? null,
                'active' => $data['active'] ?? true,
                'related_article_id' => $data['related_article_id'] ?? null,
                'related_tutorial_id' => $data['related_tutorial_id'] ?? null,
                'related_url' => $data['related_url'] ?? null,
                'owner_id' => $data['owner_id'] ?? $qa->owner_id,
                'valid_until' => $data['valid_until'] ?? $qa->valid_until,
            ])->save();
            $body = implode("\n", array_filter([
                __('media.qa_question').': '.$qa->question,
                $qa->variants ? __('media.qa_variants').': '.$qa->variants : '',
                $qa->category ? __('media.tutorial_category').': '.$qa->category : '',
                $qa->tags ? __('media.tutorial_tags_label').': '.$qa->tags : '',
                __('media.qa_answer').': '.$qa->answer,
            ]));
            $source = LegalSource::where('qa_id', $qa->id)->first() ?? new LegalSource(['bot_id' => $bot->id]);
            $changed = ! $source->exists || $source->body !== $body || $source->active !== $qa->active;
            $source->fill([
                'bot_id' => $bot->id, 'title' => $qa->question, 'url' => $qa->related_url ?: '',
                'body' => $body, 'active' => $qa->active, 'source_type' => 'qa',
                'manual_tags' => $qa->tags, 'manual_description' => $qa->answer,
                'content_hash' => hash('sha256', $body), 'qa_id' => $qa->id,
            ])->save();
            if ($changed || $source->index_state !== 'ready') {
                IndexSource::schedule($source->fresh());
            }

            return $qa->fresh('sources');
        });
    }

    /** Import Q&A lines: question | answer | variants (variants optional).
     *  Accepts pasted text or extracted CSV/Excel text. */
    public function importQa(LegalSetting $bot, string $text): int
    {
        $count = 0;
        foreach (preg_split('/\R+/u', $text) ?: [] as $line) {
            $parts = array_map('trim', preg_split('/\s*[|\t]\s*/u', trim($line)) ?: []);
            if (count($parts) < 2 || $parts[0] === '' || $parts[1] === '') {
                continue;
            }
            $this->saveQa($bot, [
                'question' => $parts[0],
                'answer' => $parts[1],
                'variants' => $parts[2] ?? null,
                'active' => true,
            ]);
            $count++;
        }

        return $count;
    }

    public function deleteArticle(KnowledgeArticle $article): void
    {
        DB::transaction(function () use ($article) {
            LegalSource::where('article_id', $article->id)->get()->each->delete();
            $article->delete();
        });
    }

    public function deleteQa(KnowledgeQa $qa): void
    {
        DB::transaction(function () use ($qa) {
            LegalSource::where('qa_id', $qa->id)->get()->each->delete();
            $qa->delete();
        });
    }
}
