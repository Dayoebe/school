<?php

namespace Tests\Feature;

use App\Livewire\Dashboard\ResultPublicationManager;
use App\Livewire\Result\View\StudentResults;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FamilyResultVisibilityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_student_only_sees_results_that_are_both_approved_and_published(): void
    {
        $now = now();
        $suffix = Str::lower(Str::random(10));
        $schoolId = DB::table('schools')->insertGetId([
            'name' => 'Family Visibility School '.$suffix,
            'code' => 'FVS-'.Str::upper($suffix),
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
        $semesterId = DB::table('semesters')->insertGetId([
            'school_id' => $schoolId,
            'academic_year_id' => $academicYearId,
            'name' => 'First Term',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('schools')->where('id', $schoolId)->update([
            'academic_year_id' => $academicYearId,
            'semester_id' => $semesterId,
        ]);

        $classGroupId = DB::table('class_groups')->insertGetId([
            'school_id' => $schoolId,
            'name' => 'Current Classes',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $classId = DB::table('my_classes')->insertGetId([
            'class_group_id' => $classGroupId,
            'name' => 'JSS 1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $subjectId = DB::table('subjects')->insertGetId([
            'school_id' => $schoolId,
            'name' => 'Mathematics',
            'short_name' => 'MTH',
            'is_general' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('class_subject')->insert([
            'school_id' => $schoolId,
            'my_class_id' => $classId,
            'subject_id' => $subjectId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $student = User::query()->create([
            'school_id' => $schoolId,
            'name' => 'Visibility Student',
            'email' => 'visibility.'.$suffix.'@example.test',
        ]);
        $student->assignRole(Role::findOrCreate('student', 'web'));
        $parent = User::query()->create([
            'school_id' => $schoolId,
            'name' => 'Visibility Parent',
            'email' => 'visibility.parent.'.$suffix.'@example.test',
        ]);
        $parent->assignRole(Role::findOrCreate('parent', 'web'));
        $studentRecordId = DB::table('student_records')->insertGetId([
            'user_id' => $student->id,
            'my_class_id' => $classId,
            'admission_number' => 'FVS-'.$suffix,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('academic_year_student_record')->insert([
            'academic_year_id' => $academicYearId,
            'student_record_id' => $studentRecordId,
            'my_class_id' => $classId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('student_subject')->insert([
            'student_record_id' => $studentRecordId,
            'subject_id' => $subjectId,
            'my_class_id' => $classId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('parent_records')->insert([
            'user_id' => $parent->id,
            'student_id' => $student->id,
            'relationship_type' => 'parent',
            'can_view_academics' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $resultId = DB::table('results')->insertGetId([
            'student_record_id' => $studentRecordId,
            'subject_id' => $subjectId,
            'academic_year_id' => $academicYearId,
            'semester_id' => $semesterId,
            'exam_score' => 50,
            'total_score' => 80,
            'approved' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $publicationId = DB::table('result_publications')->insertGetId([
            'school_id' => $schoolId,
            'academic_year_id' => $academicYearId,
            'semester_id' => $semesterId,
            'period_key' => 'term:'.$semesterId,
            'published_at' => $now,
            'published_by' => $student->id,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $superAdmin = User::query()->create([
            'school_id' => $schoolId,
            'name' => 'Visibility Super Admin',
            'email' => 'visibility.admin.'.$suffix.'@example.test',
        ]);
        $superAdmin->assignRole(Role::findOrCreate('super-admin', 'web'));

        $pendingReadiness = Livewire::actingAs($superAdmin)
            ->test(ResultPublicationManager::class)
            ->get('termReadiness');

        $this->assertFalse($pendingReadiness['ready']);
        $this->assertSame(1, $pendingReadiness['pending_approval']);

        Livewire::actingAs($student)
            ->test(StudentResults::class)
            ->assertSet('resultPublished', true)
            ->assertSet('results', []);
        Livewire::actingAs($parent)
            ->test(StudentResults::class)
            ->call('viewStudent', $studentRecordId)
            ->assertSet('resultPublished', true)
            ->assertSet('results', []);

        DB::table('results')->where('id', $resultId)->update(['approved' => true]);
        DB::table('result_publications')->where('id', $publicationId)->update(['published_at' => null]);

        $approvedReadiness = Livewire::actingAs($superAdmin)
            ->test(ResultPublicationManager::class)
            ->get('termReadiness');

        $this->assertTrue($approvedReadiness['ready']);
        $this->assertSame(0, $approvedReadiness['pending_approval']);

        Livewire::actingAs($student)
            ->test(StudentResults::class)
            ->assertSet('resultPublished', false)
            ->assertSet('results', []);
        Livewire::actingAs($parent)
            ->test(StudentResults::class)
            ->call('viewStudent', $studentRecordId)
            ->assertSet('resultPublished', false)
            ->assertSet('results', []);

        DB::table('result_publications')->where('id', $publicationId)->update(['published_at' => $now]);

        $visibleResults = Livewire::actingAs($student)
            ->test(StudentResults::class)
            ->assertSet('resultPublished', true)
            ->get('results');

        $this->assertArrayHasKey($subjectId, $visibleResults);
        $this->assertSame(80.0, (float) $visibleResults[$subjectId]['total_score']);

        $parentVisibleResults = Livewire::actingAs($parent)
            ->test(StudentResults::class)
            ->call('viewStudent', $studentRecordId)
            ->assertSet('resultPublished', true)
            ->get('results');

        $this->assertArrayHasKey($subjectId, $parentVisibleResults);
        $this->assertSame(80.0, (float) $parentVisibleResults[$subjectId]['total_score']);
    }
}
