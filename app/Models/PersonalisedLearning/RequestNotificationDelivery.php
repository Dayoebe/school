<?php

namespace App\Models\PersonalisedLearning;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequestNotificationDelivery extends Model
{
    protected $table = 'pl_request_notification_deliveries';

    protected $fillable = ['learning_request_id', 'recipient_id', 'event', 'channel', 'deduplication_key', 'status', 'failure_message', 'sent_at'];

    protected $casts = ['sent_at' => 'datetime'];

    public function learningRequest(): BelongsTo
    {
        return $this->belongsTo(LearningRequest::class);
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }
}
