<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;

class DojoSetting extends Model
{
    use InSchool;

    protected $fillable = ['school_id', 'week_starts_on', 'week_starts_at', 'week_closes_on', 'week_closes_at', 'minimum_weekly_points', 'prevent_consecutive_wins', 'show_score_publicly', 'significant_notification_points'];

    protected $casts = [
        'week_starts_on' => 'integer',
        'week_closes_on' => 'integer',
        'minimum_weekly_points' => 'integer',
        'significant_notification_points' => 'integer',
        'prevent_consecutive_wins' => 'boolean',
        'show_score_publicly' => 'boolean',
    ];
}
