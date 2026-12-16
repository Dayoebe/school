<?php

namespace App\Models;

use App\Support\SchoolContext;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'gender',
        'birthday',
        'phone',
        'address',
        'blood_group',
        'religion',
        'nationality',
        'state',
        'city',
        'school_id',
        'locked',
        'profile_photo_path',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'birthday' => 'date', 
        'locked' => 'boolean',
    ];

    protected $appends = ['profile_photo_url'];

    // Scopes
    public function scopeStudents($query)
    {
        return $query->role('student');
    }

    public function scopeTeachers($query)
    {
        return $query->role('teacher');
    }

    public function scopeParents($query)
    {
        return $query->role('parent');
    }

    public function scopeInSchool($query, $schoolId = null)
    {
        $schoolId = $schoolId ?? SchoolContext::id();

        if ($schoolId === null) {
            if (SchoolContext::hasAuthenticatedUserWithoutSchool()) {
                return $query->whereRaw('1 = 0');
            }

            return $query;
        }

        return $query->where('school_id', $schoolId);
    }

    /**
     * Scope to get only active (non-graduated) students
     */
    public function scopeActiveStudents($query)
    {
        return $query->whereHas('studentRecord', function($q) {
            $q->active();
        });
    }

    /**
     * Scope to get only graduated students (Alumni)
     */
    public function scopeGraduatedStudents($query)
    {
        return $query->whereHas('studentRecord', function($q) {
            $q->where('is_graduated', true);
        });
    }

    // Relationships
    public function school()
    {
        return $this->belongsTo(School::class);
    }
    public function subjects()
{
    return $this->belongsToMany(Subject::class, 'subject_teacher', 'user_id', 'subject_id')
        ->withPivot('my_class_id', 'school_id', 'is_general')
        ->withTimestamps();
}

public function teachingSubjects()
{
    return $this->subjects();
}

// Add these relationship methods to your User.php model:

/**
 * Get the account application for this user (if applicant)
 */
public function accountApplication()
{
    return $this->hasOne(AccountApplication::class);
}

/**
 * Get the parent record for this user (if parent)
 */
public function parentRecord()
{
    return $this->hasOne(ParentRecord::class);
}

/**
 * Get the teacher record for this user (if teacher)
 */
    public function teacherRecord()
    {
        return $this->hasOne(TeacherRecord::class);
    }

    public function staffProfile()
    {
        return $this->hasOne(StaffProfile::class);
    }

    public function resourceLoans()
    {
        return $this->hasMany(SchoolResourceLoan::class, 'borrower_id');
    }
    public function studentRecord()
    {
        return $this->hasOne(StudentRecord::class);
    }

    public function feeInvoices()
    {
        return $this->hasMany(FeeInvoice::class, 'user_id'); 
    }

    public function parents()
    {
        return $this->belongsToMany(User::class, 'parent_records', 'student_id', 'user_id')
            ->withPivot(['relationship_type', 'is_primary_contact', 'receives_digest', 'can_view_academics', 'can_view_attendance', 'can_view_portfolio', 'can_view_growth_timeline', 'can_consent_events', 'active_from', 'active_until', 'verified_at', 'verified_by']);
    }

    public function children()
    {
        return $this->belongsToMany(User::class, 'parent_records', 'user_id', 'student_id')
            ->withPivot(['relationship_type', 'is_primary_contact', 'receives_digest', 'can_view_academics', 'can_view_attendance', 'can_view_portfolio', 'can_view_growth_timeline', 'can_consent_events', 'active_from', 'active_until', 'verified_at', 'verified_by']);
    }

    public function activeChildren()
    {
        return $this->children()
            ->whereNotNull('parent_records.verified_at')
            ->where(fn ($query) => $query->whereNull('parent_records.active_from')->orWhereDate('parent_records.active_from', '<=', today()))
            ->where(fn ($query) => $query->whereNull('parent_records.active_until')->orWhereDate('parent_records.active_until', '>=', today()));
    }

    public function broadcastMessageRecipients()
    {
        return $this->hasMany(BroadcastMessageRecipient::class);
    }

    public function receivedBroadcastMessages()
    {
        return $this->belongsToMany(
            BroadcastMessage::class,
            'broadcast_message_recipients',
            'user_id',
            'broadcast_message_id'
        )->withPivot([
            'channels',
            'portal_delivered_at',
            'email_delivered_at',
            'sms_delivered_at',
            'sms_status',
        ]);
    }

    // Profile Photo
    public function getProfilePhotoUrlAttribute()
    {
        return $this->profile_photo_path
            ? asset('storage/' . $this->profile_photo_path)
            : asset('images/default-avatar.png');
    }

    // Helper Methods
    public function isStudent(): bool
    {
        return $this->hasRole('student');
    }

    public function isTeacher(): bool
    {
        return $this->hasRole('teacher');
    }

    public function isParent(): bool
    {
        return $this->hasRole('parent');
    }

    public function isAdmin(): bool
    {
        return $this->hasAnyRole(['admin', 'super-admin', 'super_admin']);
    }

    /**
     * Get the home route based on user role
     */
    public function getHomeRoute(): string
    {
        return 'dashboard';
    }
}
