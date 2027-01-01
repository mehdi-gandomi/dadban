<?php

namespace App\Models;

use App\Services\HostUrl;
use Illuminate\Database\Eloquent\Model;

class AiService extends Model
{
    protected $guarded = [];

    protected $hidden = ['api_key'];

    protected function casts(): array
    {
        return ['api_key' => 'encrypted', 'enabled' => 'boolean', 'fallback_to_platform' => 'boolean', 'last_tested_at' => 'datetime', 'last_test_ok' => 'boolean'];
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function isCustomerKey(): bool
    {
        return ($this->key_owner ?? 'platform') === 'customer';
    }

    public function maskedKey(): ?string
    {
        return $this->api_key ? '••••••••' : null;
    }

    public function visibleToOrganization(?int $organizationId): bool
    {
        return $this->organization_id === null || (int) $this->organization_id === (int) $organizationId;
    }

    public function config(): array
    {
        $defaults = config('legal.providers.'.$this->type, []);

        return ['url' => HostUrl::resolve($this->base_url ?: ($defaults['url'] ?? null)), 'key' => $this->api_key ?: (($this->isCustomerKey() && ! $this->fallback_to_platform) ? null : ($defaults['key'] ?? null)), 'knowledge_collection_id' => $this->knowledge_collection_id ?: ($defaults['knowledge_collection_id'] ?? null)];
    }
}
