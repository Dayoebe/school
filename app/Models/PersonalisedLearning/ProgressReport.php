<?php

namespace App\Models\PersonalisedLearning;

use App\Models\User;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgressReport extends Model
{
    use InSchool;

    public const STATUSES = ['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'];

    protected $table = 'pl_progress_reports';

    protected $fillable = ['school_id', 'learning_plan_id', 'version', 'title', 'period_starts_on', 'period_ends_on', 'progress_summary', 'achievements', 'areas_for_attention', 'recommended_next_steps', 'teacher_comments', 'confidential_observations', 'status', 'created_by', 'published_by', 'published_at'];

    protected $casts = ['version' => 'integer', 'period_starts_on' => 'date', 'period_ends_on' => 'date', 'published_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(function (ProgressReport $report): void {
            if ($report->getOriginal('status') === 'published') {
                throw new \LogicException('Published progress reports are immutable.');
            }
        });
        static::deleting(function (ProgressReport $report): void {
            if ($report->status === 'published') {
                throw new \LogicException('Published progress reports are immutable.');
            }
        });
    }

    public function learningPlan(): BelongsTo
    {
        return $this->belongsTo(LearningPlan::class);
    }

    public function objectives(): HasMany
    {
        return $this->hasMany(ProgressReportObjective::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
