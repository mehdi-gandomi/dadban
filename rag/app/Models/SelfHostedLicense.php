<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SelfHostedLicense extends Model
{
    protected $fillable = ['organization_id','customer_name','plan','addons','key_hash','status','issued_at','expires_at','activated_at'];
    protected function casts(): array { return ['addons'=>'array','issued_at'=>'datetime','expires_at'=>'datetime','activated_at'=>'datetime']; }
    public function isExpired(): bool { return $this->expires_at !== null && $this->expires_at->isPast(); }
}
