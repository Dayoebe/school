<?php

namespace App\Models;

use App\Services\CloudinaryImageStorage;
use App\Support\SchoolContext;
use App\Support\Username;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property ?int $school_id
 * @property string $name
 * @property ?string $email
 * @property bool $email_is_placeholder
 * @property bool $locked
 * @property ?Carbon $birthday
 * @property string $profile_photo_url
 * @property-read ?School $school
 * @property-read ?StudentRecord $studentRecord
 * @property-read ?StaffProfile $staffProfile
 * @property-read Collection<int, User> $parents
 */
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'username',
        'email',
        'email_is_placeholder',
        'password',
        'requires_password_change',
        'gender',
        'birthday',
        'birthday_is_private',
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
        'email_is_placeholder' => 'boolean',
        'requires_password_change' => 'boolean',
        'birthday' => 'date',
        'birthday_is_private' => 'boolean',
        'locked' => 'boolean',
    ];

    protected $appends = ['profile_photo_url'];

    public function setUsernameAttribute(?string $value): void
    {
        $this->attributes['username'] = Username::normalize($value);
    }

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
        return $query->whereHas('studentRecord', function ($q) {
            $q->active();
        });
    }

    /**
     * Scope to get only graduated students (Alumni)
     */
    public function scopeGraduatedStudents($query)
    {
        return $query->whereHas('studentRecord', function ($q) {
            $q->where('is_graduated', true);
        });
    }

    // Relationships
    /** @return BelongsTo<School, $this> */
    public function school(): BelongsTo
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

    public function guardianLinks(): HasMany
    {
        return $this->hasMany(ParentRecord::class, 'user_id');
    }

    public function guardianshipLinks(): HasMany
    {
        return $this->hasMany(ParentRecord::class, 'student_id');
    }

    /**
     * Get the teacher record for this user (if teacher)
     */
    public function teacherRecord()
    {
        return $this->hasOne(TeacherRecord::class);
    }

    /** @return HasOne<StaffProfile, $this> */
    public function staffProfile(): HasOne
    {
        return $this->hasOne(StaffProfile::class);
    }

    /** @return HasOne<StudentRecord, $this> */
    public function studentRecord(): HasOne
    {
        return $this->hasOne(StudentRecord::class);
    }

    public function resourceLoans(): HasMany
    {
        return $this->hasMany(SchoolResourceLoan::class, 'borrower_id');
    }

    public function feeInvoices()
    {
        return $this->hasMany(FeeInvoice::class, 'user_id');
    }

    /** @return BelongsToMany<User, $this> */
    public function parents(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'parent_records', 'student_id', 'user_id')
            ->withPivot([
                'relationship_type', 'is_primary_contact', 'receives_digest',
                'can_view_academics', 'can_view_attendance', 'can_view_portfolio', 'can_view_growth_timeline',
                'can_consent_events', 'can_consent_memory_book', 'active_from', 'active_until', 'verified_at', 'verified_by',
            ])
            ->withTimestamps();
    }

    public function guardians(): BelongsToMany
    {
        return $this->parents();
    }

    /** @return BelongsToMany<User, $this> */
    public function children(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'parent_records', 'user_id', 'student_id')
            ->withPivot([
                'relationship_type', 'is_primary_contact', 'receives_digest',
                'can_view_academics', 'can_view_attendance', 'can_view_portfolio', 'can_view_growth_timeline',
                'can_consent_events', 'can_consent_memory_book', 'active_from', 'active_until', 'verified_at', 'verified_by',
            ])
            ->withTimestamps();
    }

    public function wards(): BelongsToMany
    {
        return $this->children();
    }

    public function instructedClubs()
    {
        return $this->belongsToMany(Club::class, 'club_instructors', 'teacher_id', 'club_id')
            ->withPivot('is_lead')->withTimestamps();
    }

    public function clubs()
    {
        return $this->belongsToMany(Club::class, 'club_memberships', 'student_id', 'club_id')
            ->withPivot(['joined_on', 'status', 'added_by'])->withTimestamps();
    }

    public function behaviourReportsAsStudent()
    {
        return $this->hasMany(BehaviourReport::class, 'student_id');
    }

    public function behaviourReportsAsParent()
    {
        return $this->hasMany(BehaviourReport::class, 'parent_id');
    }

    public function behaviourReportsAsTeacher()
    {
        return $this->hasMany(BehaviourReport::class, 'teacher_id');
    }

    public function broadcastMessageRecipients()
    {
        return $this->hasMany(BroadcastMessageRecipient::class);
    }

    public function createdAssignments()
    {
        return $this->hasMany(Assignment::class, 'teacher_id');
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

    public function openLearningRecords()
    {
        return $this->hasMany(OpenLearningRecord::class);
    }

    public function recognitions()
    {
        return $this->hasMany(StudentRecognition::class, 'student_id');
    }

    public function birthdayDeliveries(): HasMany
    {
        return $this->hasMany(BirthdayEmailDelivery::class, 'celebrant_id');
    }

    // Profile Photo
    public function getProfilePhotoUrlAttribute()
    {
        return app(CloudinaryImageStorage::class)->url($this->profile_photo_path)
            ?: asset('images/default-avatar.png');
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
