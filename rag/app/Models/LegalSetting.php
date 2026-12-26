<?php

namespace App\Models;

use App\Jobs\IndexSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LegalSetting extends Model
{
    protected $fillable = ['stream', 'embedding_provider', 'embedding_model', 'provider', 'model', 'dadras', 'name', 'color', 'welcome', 'origins', 'instructions', 'enabled', 'organization_id', 'chat_service_id', 'embedding_service_id', 'show_sources'];

    protected $attributes = ['show_sources' => true, 'dadras' => true, 'provider' => 'avalai', 'name' => 'دادبان', 'color' => '#18564c'];

    public function getWelcomeAttribute(?string $value): string
    {
        return $value ?: __('ui.bot.welcome_default');
    }

    protected static function booted(): void
    {
        static::updated(function (self $bot) {
            if ($bot->wasChanged(['embedding_provider', 'embedding_model'])) {
                LegalSource::where('bot_id', $bot->id)->eachById(fn ($source) => IndexSource::schedule($source));
            }
        });
    }

    public function sources(): HasMany
    {
        return $this->hasMany(LegalSource::class, 'bot_id');
    }

    public function chatService(): BelongsTo { return $this->belongsTo(AiService::class, 'chat_service_id'); }
    public function embeddingService(): BelongsTo { return $this->belongsTo(AiService::class, 'embedding_service_id'); }
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function scopeForOrganization(Builder $query, Organization|int $organization): Builder
    {
        return $query->where('organization_id', $organization instanceof Organization ? $organization->id : $organization);
    }

    public static function current(): self
    {
        return self::find(1) ?? new self;
    }
}
