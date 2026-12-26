<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AiService extends Model {
    protected $guarded = [];
    protected $hidden = ['api_key'];
    protected function casts(): array { return ['api_key' => 'encrypted', 'enabled' => 'boolean']; }
    public function config(): array {
        $defaults = config('legal.providers.'.$this->type, []);
        return ['url' => $this->base_url ?: ($defaults['url'] ?? null), 'key' => $this->api_key ?: ($defaults['key'] ?? null)];
    }
}
