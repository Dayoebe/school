<?php

namespace App\Services;

use App\Models\Assessment\Assessment;
use App\Models\Result;
use App\Models\StudentRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CbtResultImporter
{
    private const TARGET_MAXIMUMS = Result::SCORE_MAXIMUMS;

    public function import(Assessment $assessment, string $target, int $importedBy): array
    {
        if (! array_key_exists($target, self::TARGET_MAXIMUMS)) {
            throw ValidationException::withMessages(['importTarget' => 'Choose a valid result column.']);
        }

        if (! $assessment->results_published_at) {
            throw ValidationException::withMessages(['importTarget' => 'Publish the CBT results before transferring them.']);
        }

        if (! $assessment->academic_year_id || ! $assessment->semester_id || ! $assessment->course_id || ! $assessment->lesson_id) {
            throw ValidationException::withMessages(['importTarget' => 'This assessment is missing its class, subject, session, or term.']);
        }

        $assessment->loadMissing(['course.classGroup', 'questions:id,assessment_id,points', 'studentAnswers']);
        $maxPoints = (float) $assessment->questions->sum('points');

        if ($maxPoints <= 0) {
            throw ValidationException::withMessages(['importTarget' => 'This assessment has no scorable questions.']);
        }

        $submitted = $assessment->studentAnswers
            ->whereNotNull('submitted_at')
            ->groupBy('user_id');
        $activeStudentIds = StudentRecord::activeStudentRecordIdsForSchoolAcademicYear(
            $assessment->course?->classGroup?->school_id,
            $assessment->academic_year_id,
            $assessment->course_id
        );
        $studentRecords = StudentRecord::withoutGlobalScope('notGraduated')
            ->whereIn('id', $activeStudentIds)
            ->whereIn('user_id', $submitted->keys())
            ->get()
            ->keyBy('user_id');
        $maximum = self::TARGET_MAXIMUMS[$target];
        $imported = 0;
        $skipped = 0;

        DB::transaction(function () use ($assessment, $submitted, $studentRecords, $target, $maximum, $maxPoints, $importedBy, &$imported, &$skipped) {
            foreach ($submitted as $userId => $answers) {
                $student = $studentRecords->get((int) $userId);

                if (! $student || ! $student->studentSubjects()->whereKey($assessment->lesson_id)->exists()) {
                    $skipped++;

                    continue;
                }

                $best = $answers
                    ->groupBy('attempt_number')
                    ->map(function ($attemptAnswers, $attemptNumber) use ($maxPoints) {
                        $percentage = min(100, round(((float) $attemptAnswers->sum('points_earned') / $maxPoints) * 100, 2));

                        return ['attempt' => (int) $attemptNumber, 'percentage' => $percentage];
                    })
                    ->sortByDesc('percentage')
                    ->first();

                if (! $best) {
                    $skipped++;

                    continue;
                }

                $scaled = round(($best['percentage'] / 100) * $maximum, 2);
                $result = Result::firstOrNew([
                    'student_record_id' => $student->id,
                    'subject_id' => $assessment->lesson_id,
                    'academic_year_id' => $assessment->academic_year_id,
                    'semester_id' => $assessment->semester_id,
                ]);
                $result->{$target} = $scaled;
                $result->total_score = Result::calculateTotal(
                    $result->ca1_score,
                    $result->ca2_score,
                    $result->ca3_score,
                    $result->ca4_score,
                    $result->exam_score
                );
                $result->save();

                DB::table('cbt_result_imports')->updateOrInsert(
                    [
                        'assessment_id' => $assessment->id,
                        'student_record_id' => $student->id,
                        'score_column' => $target,
                    ],
                    [
                        'result_id' => $result->id,
                        'imported_by' => $importedBy,
                        'attempt_number' => $best['attempt'],
                        'percentage_score' => $best['percentage'],
                        'scaled_score' => $scaled,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );

                $imported++;
            }
        });

        return compact('imported', 'skipped');
    }
}
