<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'action',
        'auditable_type',
        'auditable_id',
        'content_id',
        'metadata',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            'content.created' => 'Content created',
            'content.updated' => 'Content updated',
            'content.deleted' => 'Content deleted',
            'content.submitted' => 'Submitted for approval',
            'content.approved' => 'Approval granted',
            'content.rejected' => 'Returned for changes',
            'delegation.created' => 'Authority delegated',
            'delegation.revoked' => 'Delegation revoked',
            'user.role_assigned' => 'Role assigned',
            default => ucfirst(str_replace(['.', '_'], ' ', $this->action)),
        };
    }
}
