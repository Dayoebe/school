<?php

namespace App\Models\PersonalisedLearning;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class ObjectiveProgressEntry extends Model
{
    protected $table = 'pl_objective_progress_entries';

    protected $fillable = ['learning_objective_id', 'from_status', 'to_status', 'progress_percentage', 'evidence', 'evidence_url', 'recorded_by', 'recorded_at'];

    protected $casts = ['progress_percentage' => 'integer', 'recorded_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Objective progress evidence is immutable.'));
        static::deleting(fn () => throw new LogicException('Objective progress evidence cannot be deleted.'));
    }

    public function objective(): BelongsTo
    {
        return $this->belongsTo(LearningObjective::class, 'learning_objective_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
