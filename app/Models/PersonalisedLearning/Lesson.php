<?php

namespace App\Models\PersonalisedLearning;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lesson extends Model
{
    use SoftDeletes;

    public const STATUSES = Course::STATUSES;

    public const DELIVERY_METHODS = Programme::DELIVERY_METHODS;

    protected $table = 'pl_lessons';

    protected $fillable = ['course_module_id', 'title', 'summary', 'content', 'learning_objectives', 'delivery_method', 'estimated_duration_minutes', 'sort_order', 'status', 'created_by', 'updated_by', 'reviewed_by', 'reviewed_at', 'published_at'];

    protected $casts = ['estimated_duration_minutes' => 'integer', 'sort_order' => 'integer', 'reviewed_at' => 'datetime', 'published_at' => 'datetime'];

    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'course_module_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(LearningActivity::class)->orderBy('sort_order');
    }

    public function progress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }
}
