<?php

namespace Tests\Feature;

use App\Livewire\Events\FamilyEvents;
use App\Livewire\Events\ManageEvents;
use App\Livewire\Events\SchoolCalendar;
use App\Models\SchoolEvent;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\SchoolEventService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SchoolEventsWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_event_schema_has_explicit_consent_and_history_without_reminder_queue(): void
    {
        $this->assertTrue(Schema::hasTable('school_events'));
        $this->assertTrue(Schema::hasTable('school_event_responses'));
        $this->assertTrue(Schema::hasTable('school_event_response_histories'));
        $this->assertTrue(Schema::hasColumns('parent_records', ['can_consent_events', 'verified_at', 'verified_by']));
        $this->assertFalse(Schema::hasTable('school_event_reminder_deliveries'));
    }

    public function test_publish_creates_responses_only_for_active_students_in_target_classes(): void
    {
        [$schoolId, $classId] = $this->createSchoolAndClass('ELT', 'JSS1');
        [, $otherClassId] = $this->createClass($schoolId, 'JSS2');
        [$otherSchoolId, $outsiderClassId] = $this->createSchoolAndClass('OTH', 'JSS1');
        $manager = $this->createUser($schoolId, 'principal', 'Principal', ['manage school events']);
        $target = $this->createStudent($schoolId, $classId, 'Target Student');
        $this->createStudent($schoolId, $otherClassId, 'Other Class');
        $this->createStudent($otherSchoolId, $outsiderClassId, 'Other School');
        $event = $this->createEvent($schoolId, $manager);
        $event->classes()->attach($classId);

        app(SchoolEventService::class)->publish($event, $manager);

        $this->assertSame('published', $event->fresh()->status);
        $this->assertDatabaseCount('school_event_responses', 1);
        $this->assertDatabaseHas('school_event_responses', ['school_event_id' => $event->id, 'student_record_id' => $target->id]);
    }

    public function test_only_linked_verified_guardian_can_respond_for_a_child(): void
    {
        [$schoolId, $classId] = $this->createSchoolAndClass('ELT', 'JSS1');
        $manager = $this->createUser($schoolId, 'principal', 'Principal', ['manage school events']);
        $guardian = $this->createUser($schoolId, 'parent', 'Guardian', ['view family events']);
        $unrelated = $this->createUser($schoolId, 'parent', 'Unrelated', ['view family events']);
        $student = $this->createStudent($schoolId, $classId, 'Child');
        $this->linkGuardian($guardian, $student, false);
        $event = $this->createEvent($schoolId, $manager, ['requires_consent' => false]);
        app(SchoolEventService::class)->publish($event, $manager);
        $response = $event->responses()->firstOrFail();

        app(SchoolEventService::class)->respond($response, $guardian, ['participation_status' => 'attending']);
        $this->assertSame('attending', $response->fresh()->participation_status);

        $this->expectException(ValidationException::class);
        app(SchoolEventService::class)->respond($response, $unrelated, ['participation_status' => 'not_attending']);
    }

    public function test_consent_authority_and_emergency_contact_are_enforced(): void
    {
        [$schoolId, $classId] = $this->createSchoolAndClass('ELT', 'JSS1');
        $manager = $this->createUser($schoolId, 'principal', 'Principal', ['manage school events']);
        $guardian = $this->createUser($schoolId, 'parent', 'Guardian', ['view family events']);
        $student = $this->createStudent($schoolId, $classId, 'Child');
        $linkId = $this->linkGuardian($guardian, $student, false);
        $event = $this->createEvent($schoolId, $manager, ['requires_consent' => true, 'requires_emergency_contact' => true]);
        app(SchoolEventService::class)->publish($event, $manager);
        $response = $event->responses()->firstOrFail();

        try {
            app(SchoolEventService::class)->respond($response, $guardian, ['participation_status' => 'attending', 'consent_status' => 'granted']);
            $this->fail('Consent without delegated authority should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('consentStatus', $exception->errors());
        }

        DB::table('parent_records')->where('id', $linkId)->update(['can_consent_events' => true]);
        try {
            app(SchoolEventService::class)->respond($response, $guardian, ['participation_status' => 'attending', 'consent_status' => 'granted']);
            $this->fail('Missing emergency contact should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('emergencyContactName', $exception->errors());
        }

        app(SchoolEventService::class)->respond($response, $guardian, [
            'participation_status' => 'attending', 'consent_status' => 'granted',
            'emergency_contact_name' => 'Aunt Ada', 'emergency_contact_phone' => '08000000000',
            'emergency_contact_relationship' => 'Aunt',
        ]);
        $this->assertDatabaseHas('school_event_responses', ['id' => $response->id, 'consent_status' => 'granted', 'emergency_contact_name' => 'Aunt Ada']);
    }

    public function test_capacity_waitlists_later_response_and_each_change_is_traceable(): void
    {
        [$schoolId, $classId] = $this->createSchoolAndClass('ELT', 'JSS1');
        $manager = $this->createUser($schoolId, 'principal', 'Principal', ['manage school events']);
        $guardian = $this->createUser($schoolId, 'parent', 'Guardian', ['view family events']);
        $first = $this->createStudent($schoolId, $classId, 'First Child');
        $second = $this->createStudent($schoolId, $classId, 'Second Child');
        $this->linkGuardian($guardian, $first, false);
        $this->linkGuardian($guardian, $second, false);
        $event = $this->createEvent($schoolId, $manager, ['capacity' => 1]);
        app(SchoolEventService::class)->publish($event, $manager);

        $responses = $event->responses()->orderBy('student_record_id')->get();
        app(SchoolEventService::class)->respond($responses[0], $guardian, ['participation_status' => 'attending']);
        app(SchoolEventService::class)->respond($responses[1], $guardian, ['participation_status' => 'attending']);

        $this->assertSame('attending', $responses[0]->fresh()->participation_status);
        $this->assertSame('waitlisted', $responses[1]->fresh()->participation_status);
        $this->assertDatabaseCount('school_event_response_histories', 2);
    }

    public function test_cancellation_preserves_reason_and_attendance_waits_until_start(): void
    {
        [$schoolId, $classId] = $this->createSchoolAndClass('ELT', 'JSS1');
        $manager = $this->createUser($schoolId, 'principal', 'Principal', ['manage school events']);
        $this->createStudent($schoolId, $classId, 'Child');
        $event = $this->createEvent($schoolId, $manager);
        app(SchoolEventService::class)->publish($event, $manager);
        $response = $event->responses()->firstOrFail();

        try {
            app(SchoolEventService::class)->markAttendance($response, $manager, 'present');
            $this->fail('Future attendance should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('attendance', $exception->errors());
        }

        app(SchoolEventService::class)->cancel($event->fresh(), $manager, 'Unsafe weather conditions.');
        $this->assertDatabaseHas('school_events', ['id' => $event->id, 'status' => 'cancelled', 'cancellation_reason' => 'Unsafe weather conditions.']);
        $this->assertDatabaseHas('school_event_responses', ['id' => $response->id]);
    }

    public function test_workspaces_enforce_permissions_and_school_scope(): void
    {
        [$schoolId] = $this->createSchoolAndClass('ELT', 'JSS1');
        [$otherSchoolId] = $this->createSchoolAndClass('OTH', 'JSS1');
        $manager = $this->createUser($schoolId, 'principal', 'Principal', ['manage school events']);
        $outsider = $this->createUser($otherSchoolId, 'principal', 'Other Principal', ['manage school events']);
        $parent = $this->createUser($schoolId, 'parent', 'Parent', ['view family events']);
        $event = $this->createEvent($schoolId, $manager, ['title' => 'Elite Event']);
        $this->createEvent($otherSchoolId, $outsider, ['title' => 'Hidden Event']);

        Livewire::actingAs($manager)->test(ManageEvents::class)->assertSee($event->title)->assertDontSee('Hidden Event');
        Livewire::actingAs($parent)->test(FamilyEvents::class)->assertSee('Events and permission slips');
        Livewire::actingAs($parent)->test(ManageEvents::class)->assertForbidden();
    }

    public function test_calendar_shows_only_published_events_for_role_and_linked_class(): void
    {
        [$schoolId, $classId] = $this->createSchoolAndClass('ELT', 'JSS1');
        [, $otherClassId] = $this->createClass($schoolId, 'JSS2');
        $manager = $this->createUser($schoolId, 'principal', 'Principal', ['manage school events']);
        $parent = $this->createUser($schoolId, 'parent', 'Parent', ['view school events']);
        $child = $this->createStudent($schoolId, $classId, 'Child');
        $this->linkGuardian($parent, $child, false);

        $visible = $this->createEvent($schoolId, $manager, ['title' => 'Linked Class Event', 'status' => 'published', 'published_at' => now()]);
        $visible->classes()->attach($classId);
        $otherClass = $this->createEvent($schoolId, $manager, ['title' => 'Other Class Event', 'status' => 'published', 'published_at' => now()]);
        $otherClass->classes()->attach($otherClassId);
        $this->createEvent($schoolId, $manager, ['title' => 'Staff Event', 'status' => 'published', 'published_at' => now(), 'audiences' => ['staff']]);
        $this->createEvent($schoolId, $manager, ['title' => 'Draft Event']);

        Livewire::actingAs($parent)
            ->test(SchoolCalendar::class)
            ->assertSee('Linked Class Event')
            ->assertDontSee('Other Class Event')
            ->assertDontSee('Staff Event')
            ->assertDontSee('Draft Event');
    }

    private function createSchoolAndClass(string $initials, string $className): array
    {
        $schoolId = DB::table('schools')->insertGetId(['name' => $initials.' School', 'initials' => $initials, 'code' => $initials.'-'.uniqid(), 'created_at' => now(), 'updated_at' => now()]);
        [, $classId] = $this->createClass($schoolId, $className);

        return [$schoolId, $classId];
    }

    private function createClass(int $schoolId, string $className): array
    {
        $groupId = DB::table('class_groups')->insertGetId(['school_id' => $schoolId, 'name' => $className.' Group', 'created_at' => now(), 'updated_at' => now()]);
        $classId = DB::table('my_classes')->insertGetId(['class_group_id' => $groupId, 'name' => $className, 'created_at' => now(), 'updated_at' => now()]);

        return [$groupId, $classId];
    }

    private function createUser(int $schoolId, string $roleName, string $name, array $permissions = []): User
    {
        $role = Role::findOrCreate($roleName, 'web');
        foreach ($permissions as $permission) {
            $role->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $user = User::query()->create(['name' => $name, 'email' => uniqid('', true).'@example.test', 'password' => 'test-password', 'school_id' => $schoolId]);
        $user->assignRole($role);

        return $user;
    }

    private function createStudent(int $schoolId, int $classId, string $name): StudentRecord
    {
        $user = $this->createUser($schoolId, 'student', $name);

        return StudentRecord::query()->create(['user_id' => $user->id, 'my_class_id' => $classId, 'admission_number' => uniqid('ADM-'), 'admission_date' => now(), 'is_graduated' => false]);
    }

    private function linkGuardian(User $guardian, StudentRecord $student, bool $canConsent): int
    {
        return DB::table('parent_records')->insertGetId(['user_id' => $guardian->id, 'student_id' => $student->user_id, 'can_consent_events' => $canConsent, 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
    }

    private function createEvent(int $schoolId, User $manager, array $overrides = []): SchoolEvent
    {
        return SchoolEvent::query()->create(array_merge([
            'school_id' => $schoolId, 'title' => 'Founders Day', 'category' => 'celebration',
            'starts_at' => now()->addWeek(), 'audiences' => ['parent', 'student'], 'status' => 'draft',
            'requires_rsvp' => true, 'requires_consent' => false, 'requires_emergency_contact' => false,
            'response_deadline' => now()->addDays(5), 'created_by' => $manager->id,
        ], $overrides));
    }
}
