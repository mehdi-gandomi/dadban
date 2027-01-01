<?php

namespace App\Services;

use App\Models\LegalSetting;
use App\Models\LegalSource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Manual metadata filters (phase 3, opt-in per bot, default off).
 * The bot manager defines fields (device model, category, branch,
 * validity date...) and puts values on sources by hand — no model
 * guesses a filter. At question time a filter applies only when the
 * question literally contains a known field value (deterministic),
 * or when the panel retrieval test passes filters explicitly.
 * The filter is applied inside the retrieval query scope.
 */
class MetadataFilter
{
    public function enabled(LegalSetting $bot): bool
    {
        return (bool) ($bot->rag_metadata_filter ?? false) && Schema::hasTable('knowledge_metadata_fields');
    }

    public function defineField(LegalSetting $bot, string $key, string $label, string $type = 'text'): int
    {
        $key = trim(preg_replace('/[^\p{L}\p{N}_-]+/u', '_', PersianText::normalize($key)), '_');
        DB::table('knowledge_metadata_fields')->updateOrInsert(
            ['bot_id' => $bot->id, 'key' => $key],
            ['label' => $label, 'field_type' => $type === 'date' ? 'date' : 'text',
                'updated_at' => now(), 'created_at' => now()]
        );

        return (int) DB::table('knowledge_metadata_fields')->where('bot_id', $bot->id)->where('key', $key)->value('id');
    }

    public function fields(LegalSetting $bot): array
    {
        if (! Schema::hasTable('knowledge_metadata_fields')) {
            return [];
        }

        return DB::table('knowledge_metadata_fields')->where('bot_id', $bot->id)->orderBy('id')
            ->get()->map(fn ($row) => (array) $row)->all();
    }

    /** Set (or clear with empty value) one source value, tenant-checked. */
    public function setSourceValue(LegalSetting $bot, int $sourceId, string $fieldKey, string $value): bool
    {
        $field = DB::table('knowledge_metadata_fields')->where('bot_id', $bot->id)->where('key', $fieldKey)->first();
        $source = LegalSource::where('bot_id', $bot->id)->find($sourceId);
        if (! $field || ! $source) {
            return false;
        }
        if (trim($value) === '') {
            DB::table('source_metadata_values')->where('source_id', $sourceId)->where('field_id', $field->id)->delete();

            return true;
        }
        DB::table('source_metadata_values')->updateOrInsert(
            ['source_id' => $sourceId, 'field_id' => $field->id],
            ['value' => trim($value), 'normalized_value' => PersianText::normalize($value),
                'updated_at' => now(), 'created_at' => now()]
        );

        return true;
    }

    /** @return array<string, string> field key => value */
    public function sourceValues(int $sourceId): array
    {
        if (! Schema::hasTable('source_metadata_values')) {
            return [];
        }

        return DB::table('source_metadata_values as v')
            ->join('knowledge_metadata_fields as f', 'f.id', '=', 'v.field_id')
            ->where('v.source_id', $sourceId)
            ->pluck('v.value', 'f.key')->all();
    }

    /**
     * Deterministic detection: a text field filters only when the
     * normalized question contains one of its known values.
     *
     * @return array<string, string> field key => value
     */
    public function detect(LegalSetting $bot, string $question): array
    {
        if (! $this->enabled($bot)) {
            return [];
        }
        $normalized = PersianText::normalize($question);
        $filters = [];
        $rows = DB::table('source_metadata_values as v')
            ->join('knowledge_metadata_fields as f', 'f.id', '=', 'v.field_id')
            ->join('legal_sources as s', 's.id', '=', 'v.source_id')
            ->where('f.bot_id', $bot->id)->where('s.bot_id', $bot->id)
            ->where('f.field_type', 'text')
            ->select('f.key', 'v.value', 'v.normalized_value')->distinct()->get();
        foreach ($rows as $row) {
            if ($row->normalized_value !== '' && str_contains($normalized, $row->normalized_value)
                && ! isset($filters[$row->key])) {
                $filters[$row->key] = $row->value;
            }
        }

        return $filters;
    }

    /**
     * Apply filters inside a retrieval query over legal_sources as s.
     * Date fields: a source whose validity date passed is excluded
     * while the feature is on (the unfiltered fallback still applies
     * when that empties the result, and it is flagged, never silent).
     */
    public function apply($query, LegalSetting $bot, array $filters): void
    {
        foreach ($filters as $key => $value) {
            $query->whereExists(function ($exists) use ($bot, $key, $value) {
                $exists->select(DB::raw(1))->from('source_metadata_values as mv')
                    ->join('knowledge_metadata_fields as mf', 'mf.id', '=', 'mv.field_id')
                    ->whereColumn('mv.source_id', 's.id')
                    ->where('mf.bot_id', $bot->id)->where('mf.key', $key)
                    ->where('mv.normalized_value', PersianText::normalize((string) $value));
            });
        }
        if ($this->enabled($bot)) {
            $query->whereNotExists(function ($exists) use ($bot) {
                $exists->select(DB::raw(1))->from('source_metadata_values as ev')
                    ->join('knowledge_metadata_fields as ef', 'ef.id', '=', 'ev.field_id')
                    ->whereColumn('ev.source_id', 's.id')
                    ->where('ef.bot_id', $bot->id)->where('ef.field_type', 'date')
                    ->where('ev.value', '<', now()->toDateString());
            });
        }
    }
}
