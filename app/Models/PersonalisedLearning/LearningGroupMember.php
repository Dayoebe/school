<?php

namespace App\Models\PersonalisedLearning;

use App\Models\StudentRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningGroupMember extends Model
{
    protected $table = 'pl_learning_group_members';

    protected $fillable = ['learning_group_id', 'learning_plan_id', 'student_record_id', 'status', 'added_by', 'joined_at', 'left_at'];

    protected $casts = ['joined_at' => 'datetime', 'left_at' => 'datetime'];

    public function group(): BelongsTo
    {
        return $this->belongsTo(LearningGroup::class, 'learning_group_id');
    }

    public function learningPlan(): BelongsTo
    {
        return $this->belongsTo(LearningPlan::class);
    }

    public function studentRecord(): BelongsTo
    {
        return $this->belongsTo(StudentRecord::class);
    }
}
