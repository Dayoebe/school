<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolEventResponseHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['school_id', 'school_event_response_id', 'actor_id', 'action', 'snapshot'];

    protected $casts = ['snapshot' => 'array'];
}
