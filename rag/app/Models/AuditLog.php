<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AuditLog extends Model {
    protected $fillable = ['organization_id','user_id','action','subject_type','subject_id','meta'];
    protected $casts = ['meta' => 'array'];
    public static function record(string $action, ?int $organizationId = null, $subject = null, array $meta = []): self {
        return self::create([
            'organization_id' => $organizationId,
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? get_class($subject) : null,
            'subject_id' => $subject?->getKey(),
            'meta' => $meta ?: null,
        ]);
    }
}
