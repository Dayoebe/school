<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DojoStudentBadge extends Model
{
    protected $fillable = ['dojo_badge_id', 'student_id', 'academic_year_id', 'awarded_by', 'source', 'reason', 'awarded_at', 'occurrence_key'];

    protected $casts = ['awarded_at' => 'datetime'];

    public function badge()
    {
        return $this->belongsTo(DojoBadge::class, 'dojo_badge_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id')->withTrashed();
    }
}
