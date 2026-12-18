<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property-read ?MyClass $baseClass
 */
class StudentRecord extends Model
{
    protected $appends = ['student_subjects_count'];

    use HasFactory;

    protected $fillable = [
        'admission_number',
        'admission_date',
        'my_class_id',
        'section_id',
        'user_id',
        'is_graduated',
    ];

    protected $casts = [
        'admission_date' => 'datetime:Y-m-d',
        'is_graduated' => 'boolean',
    ];

    /**
     * Get the graduation record for this student
     */
    public function graduation(): HasOne
    {
        return $this->hasOne(Graduation::class);
    }

    public function periodStatuses(): HasMany
    {
        return $this->hasMany(StudentPeriodStatus::class);
    }

    /** @return BelongsTo<MyClass, $this> */
    public function baseClass()
    {
        return $this->belongsTo(MyClass::class, 'my_class_id');
    }

    /**
     * Check if student is graduated
     */
    public function isGraduated(): bool
    {
        return $this->is_graduated === true;
    }

    /**
     * Get graduation details if exists
     */
    public function getGraduationDetails()
    {
        return $this->graduation()
            ->with(['academicYear', 'graduationClass', 'graduationSection'])
            ->first();
    }

    /**
     * Scope to include only non-graduated students
     */
    public function scopeActive($query)
    {
        $schoolId = auth()->user()?->school_id;
        $academicYearId = auth()->user()?->school?->academic_year_id;

        if (! $schoolId) {
            return $query->where('is_graduated', false)
                ->whereHas('user', fn ($query) => $query->where('locked', false))
                ->whereHas('baseClass', function ($query) {
                    $query->instructional();
                });
        }

        $activeStudentRecordIds = static::activeStudentRecordIdsForSchoolAcademicYear($schoolId, $academicYearId);

        if ($activeStudentRecordIds->isEmpty()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('student_records.id', $activeStudentRecordIds);
    }

    /**
     * Scope to include only graduated students (Alumni)
     */
    public function scopeGraduated($query)
    {
        return $query->where('is_graduated', true);
    }

    public function isActiveStudent(): bool
    {
        if ($this->is_graduated) {
            return false;
        }

        if ($this->user?->locked) {
            return false;
        }

        $academicYearId = auth()->user()?->school?->academic_year_id;
        $effectiveClass = $academicYearId
            ? $this->getClassForYear($academicYearId)
            : null;

        if ($academicYearId && $this->periodStatuses()
            ->where('academic_year_id', $academicYearId)
            ->whereIn('status', StudentPeriodStatus::EXCLUDED_STATUSES)
            ->exists()) {
            return false;
        }

        return ($effectiveClass ?? $this->baseClass)?->isInstructional() === true;
    }

    public static function activeStudentRecordIdsForSchoolAcademicYear(
        ?int $schoolId,
        ?int $academicYearId = null,
        ?int $classId = null,
        ?int $sectionId = null,
        bool $includeGraduated = false
    ): Collection {
        if (! $schoolId) {
            return collect();
        }

        $instructionalClassIds = MyClass::query()
            ->whereHas('classGroup', function ($query) use ($schoolId) {
                $query->where('school_id', $schoolId);
            })
            ->instructional()
            ->pluck('my_classes.id')
            ->map(fn ($id) => (int) $id)
            ->values();

        if ($instructionalClassIds->isEmpty()) {
            return collect();
        }

        $query = DB::table('student_records as sr')
            ->join('users as u', 'u.id', '=', 'sr.user_id')
            ->where('u.school_id', $schoolId)
            ->where('u.locked', false)
            ->whereNull('u.deleted_at')
            ->when(! $includeGraduated, fn ($query) => $query->where('sr.is_graduated', false));

        if ($academicYearId) {
            $query->leftJoin('academic_year_student_record as aysr', function ($join) use ($academicYearId) {
                $join->on('aysr.student_record_id', '=', 'sr.id')
                    ->where('aysr.academic_year_id', '=', $academicYearId);
            });

            $query->whereNotExists(function ($statusQuery) use ($schoolId, $academicYearId) {
                $statusQuery->selectRaw('1')
                    ->from('student_period_statuses as sps')
                    ->whereColumn('sps.student_record_id', 'sr.id')
                    ->where('sps.school_id', $schoolId)
                    ->where('sps.academic_year_id', $academicYearId)
                    ->whereIn('sps.status', StudentPeriodStatus::EXCLUDED_STATUSES);
            });

            $query->where(function ($query) use ($instructionalClassIds) {
                $query->where(function ($q) use ($instructionalClassIds) {
                    $q->whereNotNull('aysr.my_class_id')
                        ->whereIn('aysr.my_class_id', $instructionalClassIds);
                })->orWhere(function ($q) use ($instructionalClassIds) {
                    $q->whereNull('aysr.my_class_id')
                        ->whereIn('sr.my_class_id', $instructionalClassIds);
                });
            });

            if ($classId) {
                $query->where(function ($query) use ($classId) {
                    $query->where(function ($q) use ($classId) {
                        $q->whereNotNull('aysr.my_class_id')
                            ->where('aysr.my_class_id', $classId);
                    })->orWhere(function ($q) use ($classId) {
                        $q->whereNull('aysr.my_class_id')
                            ->where('sr.my_class_id', $classId);
                    });
                });
            }

            if ($sectionId) {
                $query->where(function ($query) use ($sectionId) {
                    $query->where(function ($q) use ($sectionId) {
                        $q->whereNotNull('aysr.my_class_id')
                            ->where('aysr.section_id', $sectionId);
                    })->orWhere(function ($q) use ($sectionId) {
                        $q->whereNull('aysr.my_class_id')
                            ->where('sr.section_id', $sectionId);
                    });
                });
            }
        } else {
            $query->whereIn('sr.my_class_id', $instructionalClassIds)
                ->when($classId, fn ($q) => $q->where('sr.my_class_id', $classId))
                ->when($sectionId, fn ($q) => $q->where('sr.section_id', $sectionId));
        }

        return $query->distinct()
            ->pluck('sr.id')
            ->map(fn ($id) => (int) $id)
            ->values();
    }

    public function myClass()
    {
        // Get current academic year
        $currentYearId = auth()->user()?->school?->academic_year_id;

        if ($currentYearId) {
            // Check if there's a record in the pivot table
            $pivot = \DB::table('academic_year_student_record')
                ->where('student_record_id', $this->id)
                ->where('academic_year_id', $currentYearId)
                ->first();

            if ($pivot) {
                return $this->belongsTo(MyClass::class, 'my_class_id')->where('id', $pivot->my_class_id);
            }
        }

        // Fallback to original relationship
        return $this->belongsTo(MyClass::class);
    }

    public function section()
    {
        // Get current academic year
        $currentYearId = auth()->user()?->school?->academic_year_id;

        if ($currentYearId) {
            // Check if there's a record in the pivot table
            $pivot = \DB::table('academic_year_student_record')
                ->where('student_record_id', $this->id)
                ->where('academic_year_id', $currentYearId)
                ->first();

            if ($pivot && $pivot->section_id) {
                return $this->belongsTo(Section::class, 'section_id')->where('id', $pivot->section_id);
            }
        }

        // Fallback to original relationship
        return $this->belongsTo(Section::class);
    }

    public function getAcademicYearClassAttribute()
    {
        $currentYearId = auth()->user()?->school?->academic_year_id;

        if (! $currentYearId) {
            return $this->myClass;
        }

        $pivot = \DB::table('academic_year_student_record')
            ->where('student_record_id', $this->id)
            ->where('academic_year_id', $currentYearId)
            ->first();

        return $pivot ? MyClass::find($pivot->my_class_id) : $this->myClass;
    }

    public function getAcademicYearSectionAttribute()
    {
        $currentYearId = auth()->user()?->school?->academic_year_id;

        if (! $currentYearId) {
            return $this->section;
        }

        $pivot = \DB::table('academic_year_student_record')
            ->where('student_record_id', $this->id)
            ->where('academic_year_id', $currentYearId)
            ->first();

        return $pivot && $pivot->section_id ? Section::find($pivot->section_id) : $this->section;
    }

    public function getClassForYear($academicYearId)
    {
        $pivot = \DB::table('academic_year_student_record')
            ->where('student_record_id', $this->id)
            ->where('academic_year_id', $academicYearId)
            ->first();

        return $pivot ? MyClass::find($pivot->my_class_id) : $this->myClass;
    }

    public function getSectionForYear($academicYearId)
    {
        $pivot = \DB::table('academic_year_student_record')
            ->where('student_record_id', $this->id)
            ->where('academic_year_id', $academicYearId)
            ->first();

        return $pivot && $pivot->section_id ? Section::find($pivot->section_id) : $this->section;
    }

    public function assignSubjectsAutomatically()
    {
        if (! $this->my_class_id) {
            $this->studentSubjects()->detach();

            return;
        }

        $class = MyClass::query()->with('subjects')->find($this->my_class_id);
        $subjectIds = $class?->subjects?->pluck('id') ?? collect();

        if ($subjectIds->isEmpty()) {
            $subjectIds = Subject::query()
                ->where('my_class_id', $this->my_class_id)
                ->with('sections')
                ->when($this->section_id, function ($query) {
                    $query->where(function ($q) {
                        $q->where('is_general', true)
                            ->orWhereHas('sections', function ($sectionQuery) {
                                $sectionQuery->where('sections.id', $this->section_id);
                            });
                    });
                })
                ->pluck('id');
        }

        $this->studentSubjects()->sync(
            $subjectIds
                ->unique()
                ->mapWithKeys(fn ($subjectId) => [
                    $subjectId => [
                        'my_class_id' => $this->my_class_id,
                        'section_id' => $this->section_id,
                    ],
                ])
                ->all()
        );
    }

    public function getClassForAcademicYear($academicYearId)
    {
        $record = $this->academicYears()
            ->where('academic_year_id', $academicYearId)
            ->first();

        return $record ? MyClass::find($record->pivot->my_class_id) : null;
    }

    public function getSectionForAcademicYear($academicYearId)
    {
        $record = $this->academicYears()
            ->where('academic_year_id', $academicYearId)
            ->first();

        return $record && $record->pivot->section_id
            ? Section::find($record->pivot->section_id)
            : null;
    }

    public function getAllAcademicYearRecords()
    {
        $records = $this->academicYears()
            ->with(['semesters'])
            ->orderBy('start_year', 'desc')
            ->get();

        $classIds = $records->pluck('pivot.my_class_id')->unique();
        $sectionIds = $records->pluck('pivot.section_id')->filter()->unique();

        $classes = MyClass::whereIn('id', $classIds)->get()->keyBy('id');
        $sections = Section::whereIn('id', $sectionIds)->get()->keyBy('id');

        return $records->map(function ($year) use ($classes, $sections) {
            return [
                'academic_year' => $year,
                'class' => $classes->get($year->pivot->my_class_id),
                'section' => $year->pivot->section_id ? $sections->get($year->pivot->section_id) : null,
            ];
        });
    }

    public function wasInClassDuringYear($classId, $academicYearId)
    {
        return $this->academicYears()
            ->where('academic_year_id', $academicYearId)
            ->wherePivot('my_class_id', '=', $classId)
            ->exists();
    }

    public function getResultsForAcademicYear($academicYearId)
    {
        return $this->results()
            ->whereHas('semester', function ($q) use ($academicYearId) {
                $q->where('academic_year_id', $academicYearId);
            })
            ->with(['semester', 'subject', 'exam'])
            ->get();
    }

    public function getAcademicHistory()
    {
        return $this->academicYears()
            ->with(['semesters.exams'])
            ->orderBy('start_year', 'asc')
            ->get()
            ->map(function ($year) {
                $classInfo = MyClass::find($year->pivot->my_class_id);
                $sectionInfo = $year->pivot->section_id ? Section::find($year->pivot->section_id) : null;

                return [
                    'year' => $year->name,
                    'year_id' => $year->id,
                    'class' => $classInfo?->name,
                    'section' => $sectionInfo?->name,
                    'semesters' => $year->semesters->count(),
                    'was_promoted' => $this->wasPromotedInYear($year->id),
                    'was_graduated' => $this->wasGraduatedInYear($year->id),
                ];
            });
    }

    public function wasPromotedInYear($academicYearId)
    {
        return Promotion::where('academic_year_id', $academicYearId)
            ->where(function ($query) {
                $query->whereJsonContains('students', $this->user_id)
                    ->orWhereJsonContains('students', (string) $this->user_id);
            })
            ->exists();
    }

    /**
     * Check if student was graduated in a specific academic year
     */
    public function wasGraduatedInYear($academicYearId)
    {
        return $this->graduation()
            ->where('academic_year_id', $academicYearId)
            ->exists();
    }

    public function getPromotionForYear($academicYearId)
    {
        return Promotion::where('academic_year_id', $academicYearId)
            ->where(function ($query) {
                $query->whereJsonContains('students', $this->user_id)
                    ->orWhereJsonContains('students', (string) $this->user_id);
            })
            ->with(['oldClass', 'newClass', 'oldSection', 'newSection'])
            ->first();
    }

    public function getTermReportsForYear($academicYearId)
    {
        return $this->termReports()
            ->where('academic_year_id', $academicYearId)
            ->with(['semester'])
            ->orderBy('semester_id')
            ->get();
    }

    public function hasRecordsForAcademicYear($academicYearId)
    {
        return $this->academicYears()
            ->where('academic_year_id', $academicYearId)
            ->exists();
    }

    public function getSubjectsForAcademicYear($academicYearId)
    {
        $record = $this->academicYears()
            ->where('academic_year_id', $academicYearId)
            ->first();

        if (! $record) {
            return collect();
        }

        $classId = $record->pivot->my_class_id;
        $sectionId = $record->pivot->section_id;

        $query = Subject::query()
            ->where('is_legacy', false)
            ->whereHas('classes', fn ($query) => $query->where('my_classes.id', $classId));

        if ($sectionId) {
            $query->where(function ($q) use ($sectionId) {
                $q->where('is_general', true)
                    ->orWhereHas('sections', function ($q) use ($sectionId) {
                        $q->where('sections.id', $sectionId);
                    });
            });
        }

        return $query->get();
    }

    public function getStudentSubjectsCountAttribute()
    {
        return $this->studentSubjects->count();
    }

    public function getSubjectsListAttribute()
    {
        return $this->studentSubjects
            ->pluck('name')
            ->join(', ');
    }

    public function studentSubjects()
    {
        return $this->belongsToMany(
            Subject::class,
            'student_subject',
            'student_record_id',
            'subject_id'
        )->withPivot('my_class_id', 'section_id');
    }

    public function assignments(): BelongsToMany
    {
        return $this->belongsToMany(Assignment::class, 'assignment_recipients')
            ->withPivot('assigned_at')
            ->withTimestamps();
    }

    public function assignmentSubmissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    public function getFilteredSubjects()
    {
        return $this->currentClassSubjectsQuery()
            ->orderBy('subjects.name')
            ->get();
    }

    public function currentClassSubjectsQuery()
    {
        $academicYearId = auth()->user()?->school?->academic_year_id;
        $class = $academicYearId ? $this->getClassForYear($academicYearId) : null;
        $class ??= $this->baseClass;

        return $class
            ? $class->subjects()
            : Subject::query()->whereRaw('1 = 0');
    }

    protected static function booted()
    {
        static::addGlobalScope('notGraduated', function (Builder $builder) {
            $builder->where('is_graduated', 0);
        });

        static::created(function ($studentRecord) {
            $studentRecord->assignSubjectsAutomatically();
        });

        static::updated(function ($studentRecord) {
            if ($studentRecord->wasChanged(['my_class_id', 'section_id'])) {
                $studentRecord->assignSubjectsAutomatically();
            }
        });
    }

    public function getAdmissionDateAttribute($value)
    {
        return Carbon::parse($value)->format('Y-m-d');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function academicYears(): BelongsToMany
    {
        return $this->belongsToMany(AcademicYear::class)
            ->as('studentAcademicYearBasedRecords')
            ->using(AcademicYearStudentRecord::class)
            ->withPivot('my_class_id', 'section_id');
    }

    public function result()
    {
        return $this->belongsTo(Result::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function currentAcademicYear()
    {
        return $this->academicYears()->wherePivot('academic_year_id', '=', $this->user->school->academicYear->id);
    }

    public function results()
    {
        return $this->hasMany(Result::class);
    }

    public function termReports()
    {
        return $this->hasMany(TermReport::class);
    }

    public function termReportFor($academicYearId, $semesterId)
    {
        return $this->termReports()
            ->where('academic_year_id', $academicYearId)
            ->where('semester_id', $semesterId)
            ->first();
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function disciplineIncidents(): HasMany
    {
        return $this->hasMany(DisciplineIncident::class);
    }

    public function scopeWithActiveUser($query)
    {
        return $query->whereHas('user', function ($q) {
            $q->whereNull('deleted_at');
        })->with(['user' => function ($query) {
            $query->whereNull('deleted_at');
        }]);
    }

    public function scopeOrderByName($query)
    {
        return $query->select('student_records.*')
            ->join('users', 'student_records.user_id', '=', 'users.id')
            ->whereNull('users.deleted_at')
            ->orderBy('users.name');
    }
}
