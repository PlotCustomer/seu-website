<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Content;
use App\Models\User;
use Illuminate\Support\Arr;

class AuditLogger
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function log(?Content $content, ?User $actor, string $action, array $details = [], ?string $ip = null): AuditLog
    {
        $ip ??= app()->bound('request') ? request()->ip() : null;

        return AuditLog::create([
            'content_id' => $content?->id,
            'actor_id' => $actor?->id,
            'action' => $action,
            'actor_role' => $actor?->role,
            'details' => Arr::whereNotNull($details),
            'ip_address' => $ip,
        ]);
    }
}
