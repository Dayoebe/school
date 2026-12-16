<?php

namespace App\Models\PersonalisedLearning;

use App\Models\StudentRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class ParentConsent extends Model
{
    protected $table = 'pl_parent_consents';

    protected $fillable = ['learning_request_id', 'student_record_id', 'parent_id', 'version', 'decision', 'statement', 'terms_version', 'decided_at', 'ip_address', 'user_agent'];

    protected $casts = ['decided_at' => 'datetime', 'version' => 'integer'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Parent consent records are immutable.'));
        static::deleting(fn () => throw new LogicException('Parent consent records cannot be deleted.'));
    }

    public function learningRequest(): BelongsTo
    {
        return $this->belongsTo(LearningRequest::class);
    }

    public function studentRecord(): BelongsTo
    {
        return $this->belongsTo(StudentRecord::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_id');
    }
}
