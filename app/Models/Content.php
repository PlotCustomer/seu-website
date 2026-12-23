<?php

namespace App\Models;

use App\Support\ContentStatuses;
use App\Support\ContentTypes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Content extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'type',
        'status',
        'summary',
        'created_by',
        'updated_by',
        'approval_cycle',
        'current_approval_sequence',
        'submitted_at',
        'approved_at',
        'rejected_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'approval_cycle' => 'integer',
            'current_approval_sequence' => 'integer',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function markSheet(): HasOne
    {
        return $this->hasOne(MarkSheet::class);
    }

    public function pressRelease(): HasOne
    {
        return $this->hasOne(PressRelease::class);
    }

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    public function approvalSteps(): HasMany
    {
        return $this->hasMany(ContentApprovalStep::class)->orderBy('cycle')->orderBy('sequence');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class)->latest('id');
    }

    public function typeLabel(): string
    {
        return ContentTypes::label($this->type);
    }

    public function statusLabel(): string
    {
        return ContentStatuses::label($this->status);
    }

    public function detail(): Model
    {
        return match ($this->type) {
            ContentTypes::MARK_SHEET => $this->markSheet ?? new MarkSheet,
            ContentTypes::PRESS_RELEASE => $this->pressRelease ?? new PressRelease,
            ContentTypes::PROFILE => $this->profile ?? new Profile,
            default => throw new \InvalidArgumentException("Unsupported content type [{$this->type}]."),
        };
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [ContentStatuses::DRAFT, ContentStatuses::REJECTED], true);
    }

    public function isSubmitted(): bool
    {
        return $this->status === ContentStatuses::SUBMITTED;
    }

    public function isApproved(): bool
    {
        return $this->status === ContentStatuses::APPROVED;
    }

    public function isPubliclyVisible(): bool
    {
        return $this->isApproved() && in_array($this->type, [ContentTypes::PRESS_RELEASE, ContentTypes::PROFILE], true);
    }

    public function currentApprovalStep(?int $cycle = null): ?ContentApprovalStep
    {
        $cycle ??= $this->approval_cycle;

        if ($this->current_approval_sequence === null) {
            return null;
        }

        return $this->approvalSteps()
            ->where('cycle', $cycle)
            ->where('sequence', $this->current_approval_sequence)
            ->first();
    }

    public function latestApprovalCycleSteps()
    {
        return $this->approvalSteps()
            ->where('cycle', max(1, $this->approval_cycle))
            ->get();
    }
}
