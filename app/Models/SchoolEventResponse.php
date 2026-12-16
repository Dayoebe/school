<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolEventResponse extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_event_id', 'student_record_id', 'guardian_id', 'participation_status', 'consent_status',
        'consented_by', 'consented_at', 'emergency_contact_name', 'emergency_contact_phone',
        'emergency_contact_relationship', 'guardian_note', 'responded_at', 'attendance_status',
        'attendance_confirmed_by', 'attendance_confirmed_at',
    ];

    protected $casts = ['consented_at' => 'datetime', 'responded_at' => 'datetime', 'attendance_confirmed_at' => 'datetime'];

    public function event(): BelongsTo
    {
        return $this->belongsTo(SchoolEvent::class, 'school_event_id');
    }

    public function studentRecord(): BelongsTo
    {
        return $this->belongsTo(StudentRecord::class);
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(SchoolEventResponseHistory::class);
    }
}
