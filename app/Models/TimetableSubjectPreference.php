<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TimetableSubjectPreference extends Model
{
    protected $fillable = [
        'school_id', 'semester_id', 'my_class_id', 'subject_id', 'weekly_periods',
        'is_core', 'morning_priority', 'allow_double', 'preferred_double_blocks',
        'max_per_day', 'avoid_weekday_ids',
    ];

    protected $casts = [
        'weekly_periods' => 'integer',
        'is_core' => 'boolean',
        'morning_priority' => 'boolean',
        'allow_double' => 'boolean',
        'preferred_double_blocks' => 'integer',
        'max_per_day' => 'integer',
        'avoid_weekday_ids' => 'array',
    ];

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }
}
