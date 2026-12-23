<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentApprovalStep extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'content_id',
        'cycle',
        'sequence',
        'label',
        'role_required',
        'status',
        'acted_by',
        'comments',
        'acted_at',
    ];

    protected function casts(): array
    {
        return [
            'cycle' => 'integer',
            'sequence' => 'integer',
            'acted_at' => 'datetime',
        ];
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acted_by');
    }
}
