<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Profile extends Model
{
    protected $fillable = [
        'content_id',
        'full_name',
        'position',
        'department',
        'biography',
        'email',
        'phone',
    ];

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }
}
