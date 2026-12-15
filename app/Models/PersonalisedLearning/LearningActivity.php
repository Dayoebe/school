<?php

namespace App\Models\PersonalisedLearning;

use App\Models\Assignment;
use App\Models\MediaAsset;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningActivity extends Model
{
    public const TYPES = ['note' => 'Lesson note', 'video' => 'Video', 'document' => 'Document', 'image' => 'Image', 'link' => 'External link', 'exercise' => 'Exercise', 'quiz' => 'Quiz', 'assignment' => 'Assignment'];

    protected $table = 'pl_learning_activities';

    protected $fillable = ['lesson_id', 'activity_type', 'title', 'instructions', 'content', 'external_url', 'media_asset_id', 'assignment_id', 'download_allowed', 'sort_order'];

    protected $casts = ['download_allowed' => 'boolean', 'sort_order' => 'integer'];

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function mediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class);
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }
}
