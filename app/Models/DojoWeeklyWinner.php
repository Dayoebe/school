<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;

class DojoWeeklyWinner extends Model
{
    use InSchool;

    protected $fillable = ['school_id', 'my_class_id', 'academic_year_id', 'semester_id', 'week_start_date', 'week_closes_at', 'proposed_student_id', 'selected_student_id', 'winning_points', 'tied_student_ids', 'status', 'reviewed_by', 'reviewed_at', 'review_note', 'override_reason', 'student_recognition_id'];

    protected $casts = ['week_start_date' => 'date', 'week_closes_at' => 'datetime', 'tied_student_ids' => 'array', 'reviewed_at' => 'datetime'];

    public function schoolClass()
    {
        return $this->belongsTo(MyClass::class, 'my_class_id')->withTrashed();
    }

    public function proposedStudent()
    {
        return $this->belongsTo(User::class, 'proposed_student_id')->withTrashed();
    }

    public function selectedStudent()
    {
        return $this->belongsTo(User::class, 'selected_student_id')->withTrashed();
    }

    public function recognition()
    {
        return $this->belongsTo(StudentRecognition::class, 'student_recognition_id');
    }
}
