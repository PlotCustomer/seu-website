<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Delegation extends Model
{
    protected $fillable = [
        'delegator_id',
        'delegatee_id',
        'role_id',
        'scope_type',
        'scope_value',
        'starts_at',
        'ends_at',
        'active',
        'reason',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'ends_at' => 'date',
            'active' => 'boolean',
            'revoked_at' => 'datetime',
        ];
    }

    public function delegator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegator_id');
    }

    public function delegatee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegatee_id');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function isCurrentlyActive(): bool
    {
        if (! $this->active || $this->revoked_at !== null) {
            return false;
        }

        $today = today();

        return $this->starts_at->lte($today)
            && ($this->ends_at === null || $this->ends_at->gte($today));
    }
}
