<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PressRelease extends Model
{
    protected $fillable = [
        'content_id',
        'headline',
        'body',
        'release_date',
        'location',
        'contact_name',
        'contact_email',
    ];

    protected function casts(): array
    {
        return [
            'release_date' => 'date',
        ];
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }
}
