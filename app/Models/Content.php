<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Content extends Model
{
    protected $fillable = [
        'title',
        'type',
        'status',
        'summary',
        'body',
        'fields',
        'faculty',
        'department',
        'author_id',
        'current_level',
        'current_round',
        'submitted_at',
        'approved_at',
        'rejected_at',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'fields' => 'array',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(ContentApproval::class)->orderBy('round')->orderBy('level');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class)->latest('id');
    }

    public function typeLabel(): string
    {
        return config('cms.content_types.'.$this->type.'.label', str($this->type)->replace('_', ' ')->title());
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'draft' => 'Draft',
            'submitted' => 'Submitted',
            'in_review' => 'In review',
            'approved' => 'Approved',
            'rejected' => 'Returned for changes',
            default => ucfirst($this->status),
        };
    }

    public function statusTone(): string
    {
        return match ($this->status) {
            'draft' => 'neutral',
            'submitted', 'in_review' => 'warning',
            'approved' => 'success',
            'rejected' => 'danger',
            default => 'neutral',
        };
    }

    public function currentApproval(): ?ContentApproval
    {
        return $this->approvals
            ->where('round', $this->current_round)
            ->where('level', $this->current_level)
            ->first();
    }

    public function currentRoundApprovals()
    {
        return $this->approvals
            ->where('round', $this->current_round)
            ->sortBy('level')
            ->values();
    }

    public function field(string $key, mixed $default = null): mixed
    {
        return data_get($this->fields ?? [], $key, $default);
    }
}
