<?php

namespace App\Support;

use App\Models\Content;
use App\Models\ContentApproval;
use App\Models\Delegation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;

class AuthorityService
{
    /**
     * Direct role assignments and active delegations for a user.
     *
     * @return Collection<int, array{role: string, scope_type: string, scope_value: ?string, source: string}>
     */
    public function authorities(User $user): Collection
    {
        $user->loadMissing('roles');

        $direct = $user->roles->map(function (Role $role) {
            $pivot = $role->pivot;

            return [
                'role' => $role->name,
                'scope_type' => $pivot->scope_type ?: 'institution',
                'scope_value' => $pivot->scope_value,
                'source' => 'assigned',
            ];
        });

        $delegated = Delegation::query()
            ->with('role')
            ->where('delegatee_id', $user->id)
            ->where('active', true)
            ->whereNull('revoked_at')
            ->whereDate('starts_at', '<=', now()->toDateString())
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhereDate('ends_at', '>=', now()->toDateString());
            })
            ->get()
            ->map(fn (Delegation $delegation) => [
                'role' => $delegation->role->name,
                'scope_type' => $delegation->scope_type,
                'scope_value' => $delegation->scope_value,
                'source' => 'delegated by '.$delegation->delegator?->name,
            ]);

        return $direct->concat($delegated);
    }

    public function hasRole(User $user, string $roleName, ?string $faculty = null, ?string $department = null): bool
    {
        return $this->authorities($user)->contains(function (array $authority) use ($roleName, $faculty, $department) {
            if ($authority['role'] !== $roleName) {
                return false;
            }

            return $this->scopeCovers($authority['scope_type'], $authority['scope_value'], $faculty, $department);
        });
    }

    public function scopeCovers(string $scopeType, ?string $scopeValue, ?string $faculty, ?string $department): bool
    {
        if ($scopeType === 'institution' || blank($scopeValue)) {
            return true;
        }

        if ($scopeType === 'faculty') {
            return filled($faculty) && strcasecmp((string) $scopeValue, (string) $faculty) === 0;
        }

        if ($scopeType === 'department') {
            return filled($department) && strcasecmp((string) $scopeValue, (string) $department) === 0;
        }

        return false;
    }

    public function canApprove(User $user, Content $content, ContentApproval $approval): bool
    {
        if ($approval->content_id !== $content->id) {
            return false;
        }

        if ($approval->round !== $content->current_round) {
            return false;
        }

        if (! in_array($content->status, ['submitted', 'in_review'], true)) {
            return false;
        }

        if ($approval->status !== 'pending' || $approval->level !== $content->current_level) {
            return false;
        }

        return $this->hasRole($user, $approval->role->name, $content->faculty, $content->department);
    }

    public function canCreateContent(User $user): bool
    {
        return $user->roles()->exists() || $this->authorities($user)->isNotEmpty();
    }

    public function canEditContent(User $user, Content $content): bool
    {
        if ($content->author_id === $user->id && in_array($content->status, ['draft', 'rejected'], true)) {
            return true;
        }

        foreach (['Vice Chancellor', 'Examination Registrar', 'Dean', 'Faculty Registrar', 'Head Of Department', 'Department Head'] as $role) {
            if ($this->hasRole($user, $role, $content->faculty, $content->department)) {
                return true;
            }
        }

        return false;
    }

    public function canViewContent(User $user, Content $content): bool
    {
        if ($content->author_id === $user->id) {
            return true;
        }

        if ($content->status === 'approved' && $content->published_at) {
            return true;
        }

        foreach (array_keys(config('cms.roles')) as $role) {
            if ($this->hasRole($user, $role, $content->faculty, $content->department)) {
                return true;
            }
        }

        return false;
    }

    public function canManageDelegations(User $user): bool
    {
        return $this->authorities($user)->isNotEmpty();
    }

    public function canViewAudit(User $user): bool
    {
        return $this->authorities($user)->isNotEmpty();
    }

    public function canManageTeam(User $user): bool
    {
        return $this->hasRole($user, 'Vice Chancellor');
    }
}
