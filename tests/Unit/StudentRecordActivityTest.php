<?php

namespace Tests\Unit;

use App\Models\StudentRecord;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class StudentRecordActivityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_active_students_are_limited_to_current_instructional_class_members(): void
    {
        $now = now();
        $suffix = Str::lower(Str::random(10));

        $schoolId = DB::table('schools')->insertGetId([
            'name' => 'Activity Test School '.$suffix,
            'code' => 'ATS-'.Str::upper($suffix),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $academicYearId = DB::table('academic_years')->insertGetId([
            'school_id' => $schoolId,
            'start_year' => '2098',
            'stop_year' => '2099',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $classGroupId = DB::table('class_groups')->insertGetId([
            'school_id' => $schoolId,
            'name' => 'Current Classes',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $instructionalClassId = DB::table('my_classes')->insertGetId([
            'class_group_id' => $classGroupId,
            'name' => 'JSS 1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $transferredClassId = DB::table('my_classes')->insertGetId([
            'class_group_id' => $classGroupId,
            'name' => 'Transferred',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $records = collect([
            'active' => ['class_id' => $instructionalClassId, 'locked' => false, 'graduated' => false, 'status' => null],
            'expelled' => ['class_id' => $instructionalClassId, 'locked' => false, 'graduated' => false, 'status' => 'expelled'],
            'transferred_status' => ['class_id' => $instructionalClassId, 'locked' => false, 'graduated' => false, 'status' => 'transferred'],
            'transferred_class' => ['class_id' => $transferredClassId, 'locked' => false, 'graduated' => false, 'status' => null],
            'alumni' => ['class_id' => $instructionalClassId, 'locked' => false, 'graduated' => true, 'status' => null],
            'locked' => ['class_id' => $instructionalClassId, 'locked' => true, 'graduated' => false, 'status' => null],
        ])->map(function (array $state, string $label) use ($academicYearId, $now, $schoolId, $suffix): int {
            $userId = DB::table('users')->insertGetId([
                'school_id' => $schoolId,
                'name' => Str::headline($label).' Student',
                'email' => $label.'.'.$suffix.'@example.test',
                'locked' => $state['locked'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $recordId = DB::table('student_records')->insertGetId([
                'user_id' => $userId,
                'my_class_id' => $state['class_id'],
                'is_graduated' => $state['graduated'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('academic_year_student_record')->insert([
                'academic_year_id' => $academicYearId,
                'student_record_id' => $recordId,
                'my_class_id' => $state['class_id'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($state['status']) {
                DB::table('student_period_statuses')->insert([
                    'school_id' => $schoolId,
                    'student_record_id' => $recordId,
                    'academic_year_id' => $academicYearId,
                    'status' => $state['status'],
                    'reason' => 'Activity test',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            return $recordId;
        });

        $activeIds = StudentRecord::activeStudentRecordIdsForSchoolAcademicYear($schoolId, $academicYearId);

        $this->assertSame([$records['active']], $activeIds->all());
    }
}
