<?php
namespace App\Models;
use App\Services\HostUrl;
use Illuminate\Database\Eloquent\Model;
class AiService extends Model {
    protected $guarded = [];
    protected $hidden = ['api_key'];
    protected function casts(): array { return ['api_key' => 'encrypted', 'enabled' => 'boolean']; }
    public function config(): array {
        $defaults = config('legal.providers.'.$this->type, []);
        return ['url' => HostUrl::resolve($this->base_url ?: ($defaults['url'] ?? null)), 'key' => $this->api_key ?: ($defaults['key'] ?? null), 'knowledge_collection_id' => $this->knowledge_collection_id ?: ($defaults['knowledge_collection_id'] ?? null)];
    }
}
