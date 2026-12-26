<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ErrorLog extends Model {
    protected $guarded = [];
    protected function casts(): array { return ['context' => 'array']; }
    public function bot() { return $this->belongsTo(LegalSetting::class, 'bot_id'); }
}
