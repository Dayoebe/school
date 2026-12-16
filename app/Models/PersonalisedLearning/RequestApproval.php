<?php

namespace App\Models\PersonalisedLearning;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class RequestApproval extends Model
{
    protected $table = 'pl_request_approvals';

    protected $fillable = ['learning_request_id', 'stage', 'decision', 'decided_by', 'comments', 'decided_at'];

    protected $casts = ['decided_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Approval records are immutable.'));
        static::deleting(fn () => throw new LogicException('Approval records cannot be deleted.'));
    }

    public function learningRequest(): BelongsTo
    {
        return $this->belongsTo(LearningRequest::class);
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
