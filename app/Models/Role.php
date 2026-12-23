<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = ['name', 'description'];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot(['scope_type', 'scope_value'])->withTimestamps();
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(ContentApproval::class);
    }

    public function delegations(): HasMany
    {
        return $this->hasMany(Delegation::class);
    }
}
