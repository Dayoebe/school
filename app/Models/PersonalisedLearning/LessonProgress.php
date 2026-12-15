<?php

namespace App\Models\PersonalisedLearning;

use App\Models\StudentRecord;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonProgress extends Model
{
    use InSchool;

    public const STATUSES = ['not_started' => 'Not started', 'in_progress' => 'In progress', 'completed' => 'Completed'];

    protected $table = 'pl_lesson_progress';

    protected $fillable = ['school_id', 'lesson_id', 'student_record_id', 'status', 'progress_percentage', 'video_position_seconds', 'bookmark', 'last_accessed_at', 'completed_at'];

    protected $casts = ['progress_percentage' => 'integer', 'video_position_seconds' => 'integer', 'last_accessed_at' => 'datetime', 'completed_at' => 'datetime'];

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function studentRecord(): BelongsTo
    {
        return $this->belongsTo(StudentRecord::class);
    }
}
