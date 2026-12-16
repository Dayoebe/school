<?php

namespace App\Models\PersonalisedLearning;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class RequestStatusHistory extends Model
{
    protected $table = 'pl_request_status_histories';

    protected $fillable = ['learning_request_id', 'from_status', 'to_status', 'changed_by', 'comment', 'is_parent_visible', 'occurred_at'];

    protected $casts = ['is_parent_visible' => 'boolean', 'occurred_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Request status history is immutable.'));
        static::deleting(fn () => throw new LogicException('Request status history cannot be deleted.'));
    }

    public function learningRequest(): BelongsTo
    {
        return $this->belongsTo(LearningRequest::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
