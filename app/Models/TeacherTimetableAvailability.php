<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeacherTimetableAvailability extends Model
{
    protected $fillable = [
        'school_id', 'teacher_id', 'weekday_id', 'available_from', 'available_until', 'is_available',
    ];

    protected $casts = ['is_available' => 'boolean'];
}
