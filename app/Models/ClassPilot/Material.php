<?php

namespace App\Models\ClassPilot;

use App\Models\AcademicYear;
use App\Models\MyClass;
use App\Models\PersonalisedLearning\Course;
use App\Models\PersonalisedLearning\CourseModule;
use App\Models\PersonalisedLearning\LearningObjective;
use App\Models\PersonalisedLearning\LearningPlan;
use App\Models\PersonalisedLearning\Lesson;
use App\Models\School;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    protected $table = 'class_pilot_materials';

    protected $guarded = [];

    protected $casts = ['content' => 'array', 'curriculum_sources' => 'array', 'approved_at' => 'datetime'];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function schoolClass()
    {
        return $this->belongsTo(MyClass::class, 'my_class_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function sourceMaterial()
    {
        return $this->belongsTo(self::class, 'source_material_id');
    }

    public function revisions()
    {
        return $this->hasMany(self::class, 'source_material_id');
    }

    public function learningPlan()
    {
        return $this->belongsTo(LearningPlan::class);
    }

    public function personalisedCourse()
    {
        return $this->belongsTo(Course::class, 'personalised_course_id');
    }

    public function courseModule()
    {
        return $this->belongsTo(CourseModule::class);
    }

    public function personalisedLesson()
    {
        return $this->belongsTo(Lesson::class, 'personalised_lesson_id');
    }

    public function learningObjective()
    {
        return $this->belongsTo(LearningObjective::class);
    }
}
