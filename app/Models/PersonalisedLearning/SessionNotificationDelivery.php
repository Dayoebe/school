<?php

namespace App\Models\PersonalisedLearning;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SessionNotificationDelivery extends Model
{
    protected $table = 'pl_session_notification_deliveries';

    protected $fillable = ['learning_session_id', 'recipient_id', 'event', 'deduplication_key', 'sent_at'];

    protected $casts = ['sent_at' => 'datetime'];

    public function session(): BelongsTo
    {
        return $this->belongsTo(LearningSession::class, 'learning_session_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }
}
