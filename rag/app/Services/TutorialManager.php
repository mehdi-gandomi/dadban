<?php

namespace App\Services;

use App\Jobs\IndexSource;
use App\Models\KnowledgeTutorial;
use App\Models\KnowledgeTutorialStep;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use Illuminate\Support\Facades\DB;

/**
 * One complete tutorial = ordered steps, each step owning its text
 * source plus image/video sources. All of them share tutorial_id and
 * step identity, so retrieval and answers keep the lesson together
 * instead of three unrelated sources that merely share a tag.
 */
class TutorialManager
{
    /**
     * @param  array{title:string,description?:?string,tags?:?string,category?:?string,model_name?:?string,active?:bool}  $data
     * @param  array<int,array{id?:?int,title:string,body:string,safety?:?string,video_start?:mixed,video_end?:mixed,media?:array<int,array{path:string,mime?:?string,name?:?string,type:string}>,remove_media_ids?:array<int,int>}>  $steps
     * @param  array{path:string,mime?:?string,name?:?string,type:string}|null  $mainVideo
     */
    public function save(LegalSetting $bot, array $data, array $steps, ?array $mainVideo = null, ?KnowledgeTutorial $tutorial = null): KnowledgeTutorial
    {
        return DB::transaction(function () use ($bot, $data, $steps, $mainVideo, $tutorial) {
            $tutorial ??= new KnowledgeTutorial(['bot_id' => $bot->id]);
            $tutorial->fill([
                'bot_id' => $bot->id,
                'title' => trim($data['title']),
                'description' => $data['description'] ?? null,
                'tags' => $data['tags'] ?? null,
                'category' => $data['category'] ?? null,
                'model_name' => $data['model_name'] ?? null,
                'active' => ($data['status'] ?? 'published') === 'published' && ($data['active'] ?? true),
                'status' => ($data['status'] ?? 'published') === 'published' ? 'published' : 'draft',
                'slug' => ! empty($data['slug']) ? ContentManager::slug($data['slug'], 'knowledge_tutorials', $tutorial->id) : ($tutorial->slug ?: ContentManager::slug($data['title'], 'knowledge_tutorials', $tutorial->id)),
            ])->save();

            if ($mainVideo) {
                $old = $tutorial->main_video_source_id;
                $source = $this->addMediaSource($bot, $tutorial, null, $mainVideo, $tutorial->title, $this->context($tutorial, null));
                $tutorial->update(['main_video_source_id' => $source->id]);
                if ($old && $old !== $source->id) {
                    LegalSource::whereKey($old)->where('tutorial_id', $tutorial->id)->first()?->delete();
                }
            }

            $keepStepIds = [];
            foreach (array_values($steps) as $index => $stepData) {
                $position = $index + 1;
                $step = ! empty($stepData['id'])
                    ? KnowledgeTutorialStep::where('tutorial_id', $tutorial->id)->findOrFail($stepData['id'])
                    : new KnowledgeTutorialStep(['tutorial_id' => $tutorial->id]);
                // Unique (tutorial, position): park edited steps first.
                $step->fill([
                    'tutorial_id' => $tutorial->id,
                    'position' => 10000 + $position,
                    'title' => trim($stepData['title']),
                    'body' => trim($stepData['body']),
                    'safety' => $stepData['safety'] ?? null,
                    'video_start' => $this->seconds($stepData['video_start'] ?? null),
                    'video_end' => $this->seconds($stepData['video_end'] ?? null),
                ])->save();
                $keepStepIds[] = $step->id;

                foreach ($stepData['remove_media_ids'] ?? [] as $sourceId) {
                    LegalSource::whereKey($sourceId)->where('tutorial_step_id', $step->id)
                        ->whereIn('source_type', ['image', 'video'])->first()?->delete();
                }
                $this->syncStepTextSource($bot, $tutorial, $step, $position);
                foreach ($stepData['media'] ?? [] as $media) {
                    $this->addMediaSource($bot, $tutorial, $step, $media,
                        $tutorial->title.' — '.$step->title,
                        $this->context($tutorial, $step), $position);
                }
            }

            // Removed steps lose their sources and files.
            $removed = KnowledgeTutorialStep::where('tutorial_id', $tutorial->id)
                ->whereNotIn('id', $keepStepIds ?: [0])->get();
            foreach ($removed as $step) {
                LegalSource::where('tutorial_step_id', $step->id)->get()->each->delete();
                $step->delete();
            }
            foreach (array_values($steps) as $index => $stepData) {
                $step = KnowledgeTutorialStep::find($keepStepIds[$index]);
                $step->update(['position' => $index + 1]);
                LegalSource::where('tutorial_step_id', $step->id)
                    ->update(['step_position' => $index + 1]);
            }
            LegalSource::where('tutorial_id', $tutorial->id)
                ->update(['active' => $tutorial->active]);

            return $tutorial->fresh(['steps.sources', 'sources']);
        });
    }

    public function delete(KnowledgeTutorial $tutorial): void
    {
        DB::transaction(function () use ($tutorial) {
            LegalSource::where('tutorial_id', $tutorial->id)->get()->each->delete();
            KnowledgeTutorialStep::where('tutorial_id', $tutorial->id)->delete();
            $tutorial->delete();
        });
    }

    public function retry(KnowledgeTutorial $tutorial): int
    {
        $count = 0;
        foreach (LegalSource::where('tutorial_id', $tutorial->id)->get() as $source) {
            if ($source->index_state !== 'ready') {
                IndexSource::schedule($source, resume: $source->index_state === 'failed');
                $count++;
            }
        }

        return $count;
    }

    private function syncStepTextSource(LegalSetting $bot, KnowledgeTutorial $tutorial, KnowledgeTutorialStep $step, int $position): void
    {
        $body = $this->context($tutorial, $step, $position);
        $source = LegalSource::where('tutorial_step_id', $step->id)
            ->where('source_type', 'tutorial_step')->first();
        $changed = ! $source || $source->body !== $body || $source->title !== $tutorial->title.' — '.$step->title;
        $source ??= new LegalSource(['bot_id' => $bot->id]);
        $source->fill([
            'bot_id' => $bot->id,
            'title' => $tutorial->title.' — '.$step->title,
            'url' => '',
            'body' => $body,
            'active' => $tutorial->active,
            'source_type' => 'tutorial_step',
            'manual_tags' => $tutorial->tags,
            'manual_description' => $step->body,
            'content_hash' => hash('sha256', $body),
            'tutorial_id' => $tutorial->id,
            'tutorial_step_id' => $step->id,
            'step_position' => $position,
        ])->save();
        if ($changed || $source->index_state !== 'ready') {
            IndexSource::schedule($source->fresh());
        }
    }

    /** @param array{path:string,mime?:?string,name?:?string,type:string} $media */
    private function addMediaSource(LegalSetting $bot, KnowledgeTutorial $tutorial, ?KnowledgeTutorialStep $step, array $media, string $title, string $description, ?int $position = null): LegalSource
    {
        $type = $media['type'] === 'video' ? 'video' : 'image';
        $source = LegalSource::create([
            'bot_id' => $bot->id,
            'title' => $title,
            'url' => '',
            'body' => $description,
            'active' => $tutorial->active,
            'source_type' => $type,
            'manual_tags' => $tutorial->tags,
            'manual_description' => $description,
            'media_mime' => $media['mime'] ?? null,
            'media_size' => is_file($media['path']) ? filesize($media['path']) : null,
            'content_hash' => is_file($media['path']) ? hash_file('sha256', $media['path']) : null,
            'tutorial_id' => $tutorial->id,
            'tutorial_step_id' => $step?->id,
            'step_position' => $position,
            'media_meta' => json_encode(array_filter([
                'tutorial_id' => $tutorial->id,
                'tutorial_step_id' => $step?->id,
                'step_position' => $position,
                'range_start' => $type === 'video' ? $step?->video_start : null,
                'range_end' => $type === 'video' ? $step?->video_end : null,
            ], fn ($v) => $v !== null), JSON_UNESCAPED_UNICODE),
        ]);
        $ext = strtolower(pathinfo($media['name'] ?? $media['path'], PATHINFO_EXTENSION) ?: ($type === 'video' ? 'mp4' : 'jpg'));
        $dir = MediaIndexer::mediaDir($source->id);
        @mkdir($dir, 0775, true);
        copy($media['path'], $dir.'/original.'.$ext);
        $source->update(['media_path' => 'knowledge-media/'.$source->id.'/original.'.$ext]);
        IndexSource::schedule($source->fresh());

        return $source->fresh();
    }

    public function context(KnowledgeTutorial $tutorial, ?KnowledgeTutorialStep $step, ?int $position = null): string
    {
        $lines = array_filter([
            __('media.tutorial_label').': '.$tutorial->title,
            $tutorial->description ? __('media.tutorial_goal').': '.$tutorial->description : '',
            $tutorial->tags ? __('media.tutorial_tags_label').': '.$tutorial->tags : '',
            $tutorial->category ? __('media.tutorial_category').': '.$tutorial->category : '',
            $tutorial->model_name ? __('media.tutorial_model').': '.$tutorial->model_name : '',
            $step ? __('media.tutorial_step_label', ['number' => $position ?? $step->position]).': '.$step->title : '',
            $step?->body,
            $step?->safety ? __('media.tutorial_safety_label').': '.$step->safety : '',
        ], fn ($line) => trim((string) $line) !== '');

        return implode("\n", $lines);
    }

    private function seconds(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_string($value) && preg_match('/^(\d+):([0-5]?\d)$/', trim($value), $m)) {
            return (float) ($m[1] * 60 + $m[2]);
        }

        return is_numeric($value) ? max(0, (float) $value) : null;
    }
}
