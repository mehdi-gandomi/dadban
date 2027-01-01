<?php

namespace App\Models;

use App\Jobs\IndexSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LegalSetting extends Model
{
    protected $fillable = ['temperature', 'stream', 'embedding_provider', 'embedding_model', 'provider', 'model', 'dadras', 'name', 'color', 'welcome', 'origins', 'instructions', 'enabled', 'organization_id', 'chat_service_id', 'embedding_service_id', 'show_sources', 'external_search', 'vision_provider', 'vision_model', 'vision_service_id', 'business_name', 'support_phone', 'access_qa', 'access_articles', 'access_tutorials', 'access_knowledge', 'access_categories', 'access_catalog', 'catalog_woo_url', 'catalog_woo_key', 'catalog_woo_secret', 'llm_monthly_cap', 'voice_glossary', 'rag_hybrid', 'rag_rerank', 'rag_parent_context', 'rag_metadata_filter', 'rag_cache', 'rag_answer_history', 'rag_approx_index', 'rag_abstain_threshold', 'rag_python_extract', 'rag_local_embedding', 'rag_local_rerank', 'rag_graph', 'rag_graph_cost_cap', 'rag_graph_profile', 'engine_processing', 'engine_embedding', 'engine_search', 'mineru_tier', 'mineru_enabled', 'engine_fallback'];

    protected $casts = ['access_catalog' => 'boolean', 'llm_monthly_cap' => 'decimal:2', 'rag_hybrid' => 'boolean', 'rag_rerank' => 'boolean', 'rag_parent_context' => 'boolean', 'rag_metadata_filter' => 'boolean', 'rag_cache' => 'boolean', 'rag_answer_history' => 'boolean', 'rag_approx_index' => 'boolean', 'rag_abstain_threshold' => 'decimal:3', 'rag_python_extract' => 'boolean', 'rag_local_embedding' => 'boolean', 'rag_local_rerank' => 'boolean', 'rag_graph' => 'boolean', 'rag_graph_cost_cap' => 'decimal:2', 'knowledge_version' => 'integer', 'mineru_enabled' => 'boolean', 'engine_fallback' => 'boolean'];

    protected $attributes = ['show_sources' => true, 'external_search' => true, 'dadras' => false, 'welcome' => '', 'rag_hybrid' => false, 'rag_rerank' => false, 'rag_parent_context' => false, 'rag_metadata_filter' => false, 'rag_cache' => false, 'rag_answer_history' => false, 'rag_approx_index' => false, 'rag_python_extract' => false, 'rag_local_embedding' => false, 'rag_local_rerank' => false, 'rag_graph' => false, 'provider' => 'avalai', 'name' => 'دادبان', 'color' => '#18564c'];

    public function getWelcomeAttribute(?string $value): string
    {
        return $value ?: str_replace(__('ui.brand'), $this->name, __('ui.bot.welcome_default'));
    }

    protected static function booted(): void
    {
        static::updated(function (self $bot) {
            if ($bot->wasChanged(['embedding_provider', 'embedding_model'])) {
                LegalSource::where('bot_id', $bot->id)->eachById(fn ($source) => IndexSource::schedule($source));
            }
        });
    }

    public function canAccessContent(string $kind, ?string $category = null): bool
    {
        $allowed = match ($kind) {
            'qa' => $this->access_qa ?? false,
            'article' => $this->access_articles ?? false,
            'tutorial' => $this->access_tutorials ?? false,
            default => $this->access_knowledge ?? true,
        };
        if (! $allowed) {
            return false;
        }
        $categories = array_filter(array_map('trim', preg_split('/[,،\n]+/u', (string) $this->access_categories) ?: []));

        return ! $categories || $kind === 'knowledge' || ($category && in_array($category, $categories, true));
    }

    public function sources(): HasMany
    {
        return $this->hasMany(LegalSource::class, 'bot_id');
    }

    public function chatService(): BelongsTo
    {
        return $this->belongsTo(AiService::class, 'chat_service_id');
    }

    public function embeddingService(): BelongsTo
    {
        return $this->belongsTo(AiService::class, 'embedding_service_id');
    }

    public function visionService(): BelongsTo
    {
        return $this->belongsTo(AiService::class, 'vision_service_id');
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->where('organization_id', $user->ensureOrganization()->id);
    }

    public function scopeForOrganization(Builder $query, Organization|int $organization): Builder
    {
        return $query->where('organization_id', $organization instanceof Organization ? $organization->id : $organization);
    }

    public static function current(): self
    {
        if ($slug = config('app.demo_workspace')) {
            return static::whereHas('organization', fn ($org) => $org->where('slug', $slug))
                ->orderByDesc('enabled')->orderBy('id')->firstOrFail();
        }

        return self::find(1) ?? new self;
    }
}
