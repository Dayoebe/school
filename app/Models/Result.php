<?php

namespace App\Models;

use App\Services\AuditTrail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class Result extends Model
{
    use HasFactory;

    public const CONTINUOUS_ASSESSMENT_FIELDS = [
        'ca1_score',
        'ca2_score',
        'ca3_score',
        'ca4_score',
    ];

    public const SCORE_MAXIMUMS = [
        'ca1_score' => 10,
        'ca2_score' => 10,
        'ca3_score' => 10,
        'ca4_score' => 10,
        'exam_score' => 60,
    ];

    protected $fillable = [
        'student_record_id',
        'subject_id',
        'academic_year_id',
        'semester_id',
        'ca1_score',
        'ca2_score',
        'ca3_score',
        'ca4_score',
        'exam_score',
        'total_score',
        'subject_position',
        'teacher_comment',
        'approved',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($result) {
            self::validateSubjectEnrollment($result);
            self::validateAndCalculateScores($result);
        });

        static::updating(function ($result) {
            if ($result->isDirty(['student_record_id', 'subject_id'])) {
                self::validateSubjectEnrollment($result);
            }

            self::validateAndCalculateScores($result);
        });

        static::created(fn (self $result) => $result->recordMarkAudit('marks.created', []));
        static::updated(function (self $result): void {
            $fields = array_intersect(array_keys($result->getChanges()), self::auditedFields());
            if ($fields !== []) {
                $result->recordMarkAudit('marks.updated', $fields);
            }
        });
        static::deleted(fn (self $result) => $result->recordMarkAudit('marks.deleted', self::auditedFields()));
    }

    public static function calculateTotal(mixed $ca1, mixed $ca2, mixed $ca3, mixed $ca4, mixed $exam): float
    {
        return round(
            (float) ($ca1 ?? 0)
            + (float) ($ca2 ?? 0)
            + (float) ($ca3 ?? 0)
            + (float) ($ca4 ?? 0)
            + (float) ($exam ?? 0),
            2
        );
    }

    protected static function validateAndCalculateScores(Result $result): void
    {
        $labels = [
            'ca1_score' => 'CA 1',
            'ca2_score' => 'CA 2',
            'ca3_score' => 'CA 3',
            'ca4_score' => 'CA 4',
            'exam_score' => 'Exam',
        ];

        foreach (self::SCORE_MAXIMUMS as $column => $maximum) {
            $score = $result->{$column};

            if ($score === null || $score === '') {
                continue;
            }

            if (! is_numeric($score) || (float) $score < 0 || (float) $score > $maximum) {
                throw ValidationException::withMessages([
                    $column => "{$labels[$column]} score must be between 0 and {$maximum}.",
                ]);
            }
        }

        $result->total_score = self::calculateTotal(
            $result->ca1_score,
            $result->ca2_score,
            $result->ca3_score,
            $result->ca4_score,
            $result->exam_score
        );
    }

    protected static function validateSubjectEnrollment($result)
    {
        $student = StudentRecord::find($result->student_record_id);

        if (! $student) {
            throw new \Exception('Student record not found');
        }

        // Check if student is enrolled in this subject
        $isEnrolled = $student->studentSubjects()
            ->where('subject_id', $result->subject_id)
            ->exists();

        if (! $isEnrolled) {
            $subject = Subject::find($result->subject_id);
            $subjectName = $subject ? $subject->name : 'Unknown Subject';
            throw new \Exception("Student not enrolled in {$subjectName}");
        }
    }

    public static function rules(): array
    {
        return [
            'student_record_id' => 'required|exists:student_records,id',
            'subject_id' => 'required|exists:subjects,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'semester_id' => 'required|exists:semesters,id',
        ];
    }

    public static function validateSubjectAssignment(StudentRecord $student, Subject $subject)
    {
        // Check if subject exists in student's class
        $classSubjects = Subject::query()
            ->where('is_legacy', false)
            ->whereHas('classes', fn ($query) => $query->where('my_classes.id', $student->my_class_id))
            ->pluck('id');

        if (! $classSubjects->contains($subject->id)) {
            throw new \Exception("Subject {$subject->name} not assigned to class {$student->myClass->name}");
        }

        // Check if student is enrolled in this subject
        if (! $student->studentSubjects->contains($subject->id)) {
            throw new \Exception("Student not enrolled in subject {$subject->name}");
        }

        return true;
    }

    public function studentRecord()
    {
        return $this->belongsTo(StudentRecord::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function validate()
    {
        if (! $this->studentRecord || ! $this->academicYearId || ! $this->semesterId) {
            session()->flash('error', 'Invalid student record, academic year, or semester.');

            return false;
        }

        return true;
    }

    public function student()
    {
        return $this->belongsTo(StudentRecord::class, 'student_record_id')
            ->withoutGlobalScope('notGraduated');
    }

    public function continuousAssessmentScores(): array
    {
        return collect(self::CONTINUOUS_ASSESSMENT_FIELDS)
            ->map(fn (string $field) => $this->getAttribute($field))
            ->filter(fn (mixed $score) => $score !== null)
            ->values()
            ->all();
    }

    private static function auditedFields(): array
    {
        return ['ca1_score', 'ca2_score', 'ca3_score', 'ca4_score', 'exam_score', 'total_score', 'teacher_comment', 'approved'];
    }

    private function recordMarkAudit(string $event, array $fields): void
    {
        $this->loadMissing(['studentRecord.user', 'subject']);
        $student = $this->studentRecord?->user;
        $selectedFields = $fields === [] ? self::auditedFields() : $fields;
        $oldValues = $event === 'marks.created' ? null : collect($selectedFields)
            ->mapWithKeys(fn (string $field) => [$field => $this->getRawOriginal($field)])
            ->all();
        $newValues = $event === 'marks.deleted' ? null : collect($selectedFields)
            ->mapWithKeys(fn (string $field) => [$field => $this->getAttribute($field)])
            ->all();

        app(AuditTrail::class)->record(
            $student?->school_id,
            'results',
            $event,
            match ($event) {
                'marks.created' => 'Result marks were entered.',
                'marks.deleted' => 'A result record was deleted.',
                default => 'Result marks or approval details were changed.',
            },
            $this,
            $oldValues,
            $newValues,
            [
                'student_record_id' => $this->student_record_id,
                'subject_id' => $this->subject_id,
                'academic_year_id' => $this->academic_year_id,
                'semester_id' => $this->semester_id,
            ],
            subjectLabel: trim(($student?->name ?: 'Student').' · '.($this->subject?->name ?: 'Subject')),
        );
    }
}
