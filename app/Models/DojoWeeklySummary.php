<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;

class DojoWeeklySummary extends Model
{
    use InSchool;

    protected $fillable = ['school_id', 'student_id', 'my_class_id', 'academic_year_id', 'semester_id', 'week_start_date', 'week_closes_at', 'academic_points', 'behaviour_points', 'total_points', 'award_count', 'rank', 'calculated_at'];

    protected $casts = ['week_start_date' => 'date', 'week_closes_at' => 'datetime', 'calculated_at' => 'datetime'];

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id')->withTrashed();
    }

    public function schoolClass()
    {
        return $this->belongsTo(MyClass::class, 'my_class_id')->withTrashed();
    }
}
