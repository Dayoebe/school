<?php

namespace App\Models\ClassPilot;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class MessageFeedback extends Model
{
    protected $table = 'class_pilot_message_feedback';

    protected $fillable = ['message_id', 'user_id', 'helpful', 'comment'];

    protected $casts = ['helpful' => 'boolean'];

    public function message()
    {
        return $this->belongsTo(Message::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
