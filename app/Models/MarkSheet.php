<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarkSheet extends Model
{
    protected $fillable = [
        'content_id',
        'student_name',
        'student_number',
        'programme',
        'course',
        'unit_code',
        'unit_title',
        'marks',
        'grade',
        'semester',
        'academic_year',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'marks' => 'float',
        ];
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }
}
