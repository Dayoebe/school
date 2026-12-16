<?php

namespace Tests\Feature;

use App\Livewire\Assignments\AssignmentHub;
use App\Models\Assignment;
use App\Models\AssignmentAnswer;
use App\Models\AssignmentQuestion;
use App\Models\AssignmentSubmission;
use App\Models\StudentRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AssignmentsWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private array $context;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->context = $this->createSchoolContext();
    }

    public function test_assignment_schema_and_objective_marking_are_available(): void
    {
        foreach ([
            'assignments', 'assignment_recipients', 'assignment_questions',
            'assignment_submissions', 'assignment_answers', 'assignment_notification_deliveries',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected {$table} to exist.");
        }

        $question = new AssignmentQuestion([
            'question_type' => 'multiple_select',
            'correct_answers' => ['Lagos', 'Abuja'],
            'points' => 4,
        ]);

        $this->assertSame(['is_correct' => true, 'score' => 4.0], $question->mark([' abuja ', 'LAGOS']));
        $this->assertSame(['is_correct' => false, 'score' => 0.0], $question->mark(['Lagos']));
    }

    public function test_assigned_teacher_can_publish_structured_work_only_to_eligible_students(): void
    {
        $teacher = $this->createUser('teacher', ['view assignment', 'manage assignment', 'grade assignment']);
        $student = $this->createStudent('student');
        $this->assignTeacher($teacher);

        Livewire::actingAs($teacher)
            ->test(AssignmentHub::class)
            ->set('title', 'Nigeria and its capital')
            ->set('instructions', 'Choose the correct capital city.')
            ->set('classId', (string) $this->context['classId'])
            ->set('subjectId', (string) $this->context['subjectId'])
            ->set('dueAt', now()->addDay()->format('Y-m-d\TH:i'))
            ->set('questions', [[
                'type' => 'multiple_choice',
                'prompt' => 'What is the capital of Nigeria?',
                'options' => ['Lagos', 'Abuja'],
                'correct_answers' => ['Abuja'],
                'points' => 5,
                'explanation' => null,
                'is_required' => true,
            ]])
            ->call('createAssignment')
            ->assertHasNoErrors();

        $assignment = Assignment::query()->with(['questions', 'recipients'])->sole();
        $this->assertSame($teacher->id, $assignment->teacher_id);
        $this->assertSame('5.00', $assignment->max_score);
        $this->assertFalse($assignment->notifications_enabled);
        $this->assertSame([$student->studentRecord->id], $assignment->recipients->pluck('id')->all());
        $this->assertSame('multiple_choice', $assignment->questions->sole()->question_type);
    }

    public function test_teacher_cannot_publish_outside_their_class_and_subject_scope(): void
    {
        $teacher = $this->createUser('teacher', ['view assignment', 'manage assignment']);
        $this->createStudent('student');

        Livewire::actingAs($teacher)
            ->test(AssignmentHub::class)
            ->set('title', 'Out of scope work')
            ->set('instructions', 'This must not be published.')
            ->set('classId', (string) $this->context['classId'])
            ->set('subjectId', (string) $this->context['subjectId'])
            ->set('dueAt', now()->addDay()->format('Y-m-d\TH:i'))
            ->call('createAssignment')
            ->assertHasErrors(['classId']);

        $this->assertDatabaseCount('assignments', 0);
    }

    public function test_tampered_question_state_is_rejected_before_publication(): void
    {
        $teacher = $this->createUser('teacher', ['view assignment', 'manage assignment']);
        $this->createStudent('student');
        $this->assignTeacher($teacher);

        Livewire::actingAs($teacher)
            ->test(AssignmentHub::class)
            ->set('title', 'Invalid structured work')
            ->set('instructions', 'This must not be published.')
            ->set('classId', (string) $this->context['classId'])
            ->set('subjectId', (string) $this->context['subjectId'])
            ->set('dueAt', now()->addDay()->format('Y-m-d\TH:i'))
            ->set('questions', [[
                'type' => 'untrusted_type',
                'prompt' => 'Tampered question',
                'options' => null,
                'correct_answers' => null,
                'points' => 1,
                'explanation' => null,
                'is_required' => true,
            ]])
            ->call('createAssignment')
            ->assertHasErrors(['questions.0.type']);

        $this->assertDatabaseCount('assignments', 0);
    }

    public function test_student_submission_is_automatically_marked_and_cannot_be_seen_by_another_student(): void
    {
        $teacher = $this->createUser('teacher', ['view assignment', 'manage assignment', 'grade assignment']);
        $student = $this->createStudent('student');
        $otherStudent = $this->createStudent('student', 'Other Student');
        $assignment = $this->createAssignment($teacher, 'Objective revision');
        $assignment->recipients()->attach($student->studentRecord->id, ['assigned_at' => now()]);
        $question = $assignment->questions()->create([
            'question_type' => 'true_false',
            'prompt' => 'Abuja is the capital of Nigeria.',
            'options' => ['True', 'False'],
            'correct_answers' => ['True'],
            'points' => 3,
            'position' => 1,
            'is_required' => true,
        ]);

        Livewire::actingAs($student)
            ->test(AssignmentHub::class)
            ->call('selectAssignment', $assignment->id)
            ->set("studentAnswers.{$question->id}", 'True')
            ->call('submitAssignment')
            ->assertHasNoErrors();

        $submission = AssignmentSubmission::query()->with('answers')->sole();
        $this->assertSame('graded', $submission->status);
        $this->assertSame('3.00', $submission->score);
        $this->assertTrue($submission->answers->sole()->is_correct);

        Livewire::actingAs($otherStudent)
            ->test(AssignmentHub::class)
            ->assertDontSee('Objective revision');
    }

    public function test_teacher_can_manually_grade_an_essay_submission(): void
    {
        $teacher = $this->createUser('teacher', ['view assignment', 'manage assignment', 'grade assignment']);
        $student = $this->createStudent('student');
        $assignment = $this->createAssignment($teacher, 'Essay work');
        $assignment->recipients()->attach($student->studentRecord->id, ['assigned_at' => now()]);
        $question = $assignment->questions()->create([
            'question_type' => 'long_essay',
            'prompt' => 'Explain civic responsibility.',
            'points' => 10,
            'position' => 1,
            'is_required' => true,
        ]);
        $submission = AssignmentSubmission::query()->create([
            'assignment_id' => $assignment->id,
            'student_record_id' => $student->studentRecord->id,
            'status' => 'needs_review',
            'submitted_at' => now(),
        ]);
        $answer = AssignmentAnswer::query()->create([
            'assignment_submission_id' => $submission->id,
            'assignment_question_id' => $question->id,
            'answer' => ['A citizen should support the community.'],
        ]);

        Livewire::actingAs($teacher)
            ->test(AssignmentHub::class)
            ->call('beginGrading', $submission->id)
            ->set("manualAnswerScores.{$answer->id}", '8')
            ->set("manualAnswerFeedback.{$answer->id}", 'Clear explanation.')
            ->set('gradeFeedback', 'Good work.')
            ->call('saveGrade')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('assignment_submissions', [
            'id' => $submission->id,
            'status' => 'graded',
            'score' => 8,
            'graded_by' => $teacher->id,
            'feedback' => 'Good work.',
        ]);
        $this->assertDatabaseHas('assignment_answers', [
            'id' => $answer->id,
            'score' => 8,
            'feedback' => 'Clear explanation.',
        ]);
    }

    public function test_parent_sees_only_assignments_for_their_linked_child(): void
    {
        $teacher = $this->createUser('teacher', ['view assignment', 'manage assignment']);
        $parent = $this->createUser('parent', ['view assignment', 'view child assignment']);
        $child = $this->createStudent('student', 'Linked Child');
        $otherStudent = $this->createStudent('student', 'Unrelated Student');
        DB::table('parent_records')->insert([
            'user_id' => $parent->id,
            'student_id' => $child->id,
            'verified_at' => now(),
            'can_view_academics' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $visible = $this->createAssignment($teacher, 'Linked child homework');
        $visible->recipients()->attach($child->studentRecord->id, ['assigned_at' => now()]);
        $hidden = $this->createAssignment($teacher, 'Other learner homework');
        $hidden->recipients()->attach($otherStudent->studentRecord->id, ['assigned_at' => now()]);

        Livewire::actingAs($parent)
            ->test(AssignmentHub::class)
            ->assertSee('Linked child homework')
            ->assertDontSee('Other learner homework');
    }

    public function test_parent_requires_the_dedicated_child_assignment_permission(): void
    {
        $parent = $this->createUser('parent', ['view assignment']);

        Livewire::actingAs($parent)
            ->test(AssignmentHub::class)
            ->assertForbidden();
    }

    private function createSchoolContext(): array
    {
        $schoolId = DB::table('schools')->insertGetId([
            'name' => 'Elite Test College',
            'initials' => 'ETC',
            'code' => 'ETC-TEST',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $yearId = DB::table('academic_years')->insertGetId([
            'start_year' => 2026,
            'stop_year' => 2027,
            'school_id' => $schoolId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $semesterId = DB::table('semesters')->insertGetId([
            'name' => 'First Semester',
            'academic_year_id' => $yearId,
            'school_id' => $schoolId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('schools')->where('id', $schoolId)->update([
            'academic_year_id' => $yearId,
            'semester_id' => $semesterId,
        ]);
        $groupId = DB::table('class_groups')->insertGetId([
            'name' => 'Junior Secondary',
            'school_id' => $schoolId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $classId = DB::table('my_classes')->insertGetId([
            'name' => 'JSS1',
            'class_group_id' => $groupId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $subjectId = DB::table('subjects')->insertGetId([
            'name' => 'Civic Education',
            'short_name' => 'CIV',
            'school_id' => $schoolId,
            'is_legacy' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('class_subject')->insert([
            'subject_id' => $subjectId,
            'my_class_id' => $classId,
            'school_id' => $schoolId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return compact('schoolId', 'yearId', 'semesterId', 'classId', 'subjectId');
    }

    private function createUser(string $roleName, array $permissions, ?string $name = null): User
    {
        $role = Role::findOrCreate($roleName, 'web');
        foreach ($permissions as $permissionName) {
            $role->givePermissionTo(Permission::findOrCreate($permissionName, 'web'));
        }

        $user = User::query()->create([
            'name' => $name ?? ucfirst($roleName).' User',
            'email' => uniqid($roleName.'-', true).'@example.test',
            'password' => 'password',
            'school_id' => $this->context['schoolId'],
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function createStudent(string $roleName, string $name = 'Student User'): User
    {
        $student = $this->createUser($roleName, ['view assignment', 'submit assignment'], $name);
        StudentRecord::query()->create([
            'user_id' => $student->id,
            'admission_number' => uniqid('ADM-'),
            'admission_date' => now()->toDateString(),
            'my_class_id' => $this->context['classId'],
            'is_graduated' => false,
        ]);
        DB::table('academic_year_student_record')->insert([
            'academic_year_id' => $this->context['yearId'],
            'student_record_id' => $student->studentRecord->id,
            'my_class_id' => $this->context['classId'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('student_subject')->updateOrInsert(
            [
                'subject_id' => $this->context['subjectId'],
                'student_record_id' => $student->studentRecord->id,
            ],
            [
                'my_class_id' => $this->context['classId'],
                'created_at' => now(),
                'updated_at' => now(),
            ],
        );

        return $student->refresh();
    }

    private function assignTeacher(User $teacher): void
    {
        DB::table('subject_teacher')->insert([
            'subject_id' => $this->context['subjectId'],
            'user_id' => $teacher->id,
            'my_class_id' => $this->context['classId'],
            'school_id' => $this->context['schoolId'],
            'is_general' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createAssignment(User $teacher, string $title): Assignment
    {
        return Assignment::query()->create([
            'school_id' => $this->context['schoolId'],
            'academic_year_id' => $this->context['yearId'],
            'semester_id' => $this->context['semesterId'],
            'my_class_id' => $this->context['classId'],
            'subject_id' => $this->context['subjectId'],
            'teacher_id' => $teacher->id,
            'title' => $title,
            'instructions' => 'Complete this assignment.',
            'due_at' => now()->addDay(),
            'max_score' => 10,
            'published_at' => now(),
            'notifications_enabled' => false,
        ]);
    }
}
