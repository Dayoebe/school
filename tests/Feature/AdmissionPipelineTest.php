<?php

namespace Tests\Feature;

use App\Livewire\Admissions\ManageAdmissionRegistrations;
use App\Livewire\Admissions\PublicAdmissionForm;
use App\Models\AdmissionDocument;
use App\Models\AdmissionRegistration;
use App\Models\User;
use App\Services\AdmissionPipeline;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdmissionPipelineTest extends TestCase
{
    use RefreshDatabase;

    private array $context;

    protected function setUp(): void
    {
        parent::setUp();
        $this->context = $this->createSchoolContext('Elite Test College', 'ETC');
    }

    public function test_admission_pipeline_schema_is_additive(): void
    {
        foreach (['admission_documents', 'admission_interviews', 'admission_internal_notes', 'admission_fee_confirmations'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected {$table} to exist.");
        }

        foreach (['offered_at', 'acceptance_token_hash', 'accepted_at', 'enrolled_parent_id'] as $column) {
            $this->assertTrue(Schema::hasColumn('admission_registrations', $column), "Expected {$column} to exist.");
        }
    }

    public function test_complete_admission_lifecycle_uses_secure_offer_and_random_credentials(): void
    {
        $actor = $this->createUser($this->context['schoolId'], 'Admissions Officer');
        $admission = $this->createAdmission($this->context);
        $pipeline = app(AdmissionPipeline::class);

        $pipeline->markReviewed($admission, $actor, 'Documents checked.');
        $interview = $pipeline->scheduleInterview($admission->fresh(), $actor, [
            'scheduled_at' => now()->addDay(),
            'duration_minutes' => 45,
            'mode' => 'in_person',
            'location' => 'Admissions office',
        ]);
        $pipeline->completeInterview($interview, $actor, 'recommended', 'Ready for an offer.');
        $token = $pipeline->makeOffer($admission->fresh(), $actor, 'Conditional offer.', 14);

        $this->assertSame(64, strlen($token));
        $this->assertNotSame($token, $admission->fresh()->acceptance_token_hash);

        $this->post(route('admission.offer.accept', [$admission->reference_no, $token]), [
            'accepted_by_name' => 'Guardian One',
        ])->assertRedirect();

        $accepted = $admission->fresh();
        $this->assertSame('accepted', $accepted->status);
        $this->assertSame(hash('sha256', $token), $accepted->acceptance_token_hash);
        $this->get(route('admission.offer.show', [$admission->reference_no, 'invalid-token']))->assertNotFound();
        $this->get(route('admission.offer.show', [$admission->reference_no, $token]))->assertOk();

        $pipeline->confirmFee($accepted, $actor, [
            'amount' => '25000.00',
            'payment_method' => 'bank_transfer',
            'reference' => 'BANK-001',
        ]);
        $result = $pipeline->convertToStudentAndParent($accepted->fresh(), $actor);

        $this->assertSame('enrolled', $admission->fresh()->status);
        $this->assertNotSame('12345678', $result['studentPassword']);
        $this->assertNotSame('12345678', $result['parentPassword']);
        $this->assertTrue(Hash::check($result['studentPassword'], $result['student']->password));
        $this->assertTrue($result['student']->hasRole('student'));
        $this->assertTrue($result['parent']->hasRole('parent'));
        $this->assertDatabaseHas('parent_records', [
            'user_id' => $result['parent']->id,
            'student_id' => $result['student']->id,
        ]);
        $this->assertDatabaseHas('academic_year_student_record', [
            'academic_year_id' => $this->context['yearId'],
            'student_record_id' => $result['record']->id,
            'my_class_id' => $this->context['classId'],
        ]);
    }

    public function test_fee_and_enrollment_are_gated_by_offer_acceptance(): void
    {
        $actor = $this->createUser($this->context['schoolId'], 'Admissions Officer');
        $admission = $this->createAdmission($this->context);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('The offer must be accepted before confirming the admission fee.');

        app(AdmissionPipeline::class)->confirmFee($admission, $actor, [
            'amount' => 100,
            'payment_method' => 'cash',
        ]);
    }

    public function test_staff_cannot_process_another_schools_application(): void
    {
        $other = $this->createSchoolContext('Other School', 'OTH');
        $actor = $this->createUser($this->context['schoolId'], 'Elite Officer');
        $admission = $this->createAdmission($other);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Application and staff member must belong to the same school.');

        app(AdmissionPipeline::class)->markReviewed($admission, $actor);
    }

    public function test_internal_notes_are_append_only(): void
    {
        $actor = $this->createUser($this->context['schoolId'], 'Admissions Officer');
        $admission = $this->createAdmission($this->context);
        $note = app(AdmissionPipeline::class)->addInternalNote($admission, $actor, 'Original assessment note.');

        $this->expectException(\LogicException::class);
        $note->update(['note' => 'Changed note.']);
    }

    public function test_admissions_workspace_is_school_scoped(): void
    {
        $other = $this->createSchoolContext('Other School', 'OTH');
        $actor = $this->createUser($this->context['schoolId'], 'Elite Officer');
        $this->grantAdmissionPermissions($actor);
        $own = $this->createAdmission($this->context);
        $unrelated = $this->createAdmission($other);

        Livewire::actingAs($actor)
            ->test(ManageAdmissionRegistrations::class)
            ->assertSee($own->reference_no)
            ->assertDontSee($unrelated->reference_no);
    }

    public function test_private_document_download_rejects_another_school(): void
    {
        Storage::fake('local');
        $other = $this->createSchoolContext('Other School', 'OTH');
        $owner = $this->createUser($this->context['schoolId'], 'Elite Officer');
        $outsider = $this->createUser($other['schoolId'], 'Other Officer');
        $this->grantAdmissionPermissions($owner);
        $this->grantAdmissionPermissions($outsider);
        $admission = $this->createAdmission($this->context);
        Storage::disk('local')->put('admissions/test/document.pdf', 'private document');
        $document = AdmissionDocument::query()->create([
            'admission_registration_id' => $admission->id,
            'school_id' => $this->context['schoolId'],
            'category' => 'supporting',
            'original_name' => 'document.pdf',
            'path' => 'admissions/test/document.pdf',
            'disk' => 'local',
        ]);

        $this->actingAs($owner)->get(route('admissions.documents.download', $document))->assertOk();
        $this->actingAs($outsider)->get(route('admissions.documents.download', $document))->assertNotFound();
    }

    public function test_public_application_stores_supporting_document_privately(): void
    {
        Storage::fake('local');
        $upload = UploadedFile::fake()->create('report.pdf', 100, 'application/pdf');

        Livewire::test(PublicAdmissionForm::class)
            ->set('school_id', (string) $this->context['schoolId'])
            ->set('my_class_id', (string) $this->context['classId'])
            ->set('student_name', 'Applicant Student')
            ->set('student_email', 'applicant@example.test')
            ->set('gender', 'female')
            ->set('birthday', '2014-01-10')
            ->set('guardian_name', 'Applicant Guardian')
            ->set('guardian_phone', '08000000000')
            ->set('guardian_email', 'applicant-guardian@example.test')
            ->set('address', 'Applicant address')
            ->set('document', $upload)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('submitted', true);

        $document = AdmissionDocument::query()->sole();
        $this->assertSame('local', $document->disk);
        Storage::disk('local')->assertExists($document->path);
        $this->assertNull(AdmissionRegistration::query()->sole()->document_path);
    }

    private function createSchoolContext(string $name, string $initials): array
    {
        $schoolId = DB::table('schools')->insertGetId([
            'name' => $name,
            'initials' => $initials,
            'code' => $initials.'-'.uniqid(),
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
        DB::table('schools')->where('id', $schoolId)->update(['academic_year_id' => $yearId, 'semester_id' => $semesterId]);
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

        return compact('schoolId', 'yearId', 'semesterId', 'classId');
    }

    private function createUser(int $schoolId, string $name): User
    {
        $user = User::query()->create([
            'name' => $name,
            'email' => uniqid('staff-', true).'@example.test',
            'password' => 'a-random-test-password',
            'school_id' => $schoolId,
        ]);
        $user->assignRole(Role::findOrCreate('principal', 'web'));

        return $user;
    }

    private function grantAdmissionPermissions(User $user): void
    {
        $role = $user->roles()->firstOrFail();
        foreach (['read admission registration', 'review admission registration', 'approve admission registration', 'reject admission registration', 'update admission admin note', 'create student', 'create parent'] as $permission) {
            $role->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $user->unsetRelation('roles');
    }

    private function createAdmission(array $context): AdmissionRegistration
    {
        return AdmissionRegistration::query()->create([
            'school_id' => $context['schoolId'],
            'my_class_id' => $context['classId'],
            'reference_no' => 'ADM-'.uniqid(),
            'student_name' => 'New Student',
            'student_email' => uniqid('student-', true).'@example.test',
            'gender' => 'female',
            'birthday' => '2014-01-10',
            'guardian_name' => 'Guardian One',
            'guardian_phone' => '08000000000',
            'guardian_email' => uniqid('guardian-', true).'@example.test',
            'address' => 'Test address',
            'status' => 'pending',
        ]);
    }
}
