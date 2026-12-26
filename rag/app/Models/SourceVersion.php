<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SourceVersion extends Model { protected $fillable=['source_id','legal_source_id','title','body','content_hash','user_id']; }
