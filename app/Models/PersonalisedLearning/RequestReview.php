<?php

namespace App\Models\PersonalisedLearning;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class RequestReview extends Model
{
    protected $table = 'pl_request_reviews';

    protected $fillable = ['learning_request_id', 'reviewer_id', 'recommendation', 'comments', 'confidential_notes', 'proposed_plan_summary', 'next_action_on'];

    protected $casts = ['next_action_on' => 'date'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Request review records are immutable.'));
        static::deleting(fn () => throw new LogicException('Request review records cannot be deleted.'));
    }

    public function learningRequest(): BelongsTo
    {
        return $this->belongsTo(LearningRequest::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
