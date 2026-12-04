<?php

namespace Tests\Feature;

use App\Livewire\Staff\ManageStaffDirectory;
use App\Models\StaffDepartment;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class StaffDirectoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_staff_directory_schema_is_additive_and_private_by_default(): void
    {
        $this->assertTrue(Schema::hasTable('staff_departments'));
        $this->assertTrue(Schema::hasTable('staff_profiles'));

        $schoolId = $this->createSchool('ELT');
        $teacher = $this->createUser($schoolId, 'teacher', 'Directory Teacher');
        $department = StaffDepartment::query()->create([
            'school_id' => $schoolId,
            'name' => 'Teaching Staff',
            'category' => 'teachers',
        ]);
        $profile = StaffProfile::query()->create([
            'school_id' => $schoolId,
            'user_id' => $teacher->id,
            'staff_department_id' => $department->id,
            'job_title' => 'Teacher',
        ]);

        $this->assertFalse($profile->is_public);
        $this->assertSame($teacher->id, $profile->user_id);
    }

    public function test_authorized_manager_links_an_existing_staff_account_without_mutating_identity(): void
    {
        $schoolId = $this->createSchool('ELT');
        $manager = $this->createUser($schoolId, 'principal', 'Principal', ['manage staff directory']);
        $teacher = $this->createUser($schoolId, 'teacher', 'Ada Teacher');
        $department = StaffDepartment::query()->create([
            'school_id' => $schoolId,
            'name' => 'Teaching Staff',
            'category' => 'teachers',
        ]);
        $originalEmail = $teacher->email;

        Livewire::actingAs($manager)
            ->test(ManageStaffDirectory::class)
            ->call('openProfileForm')
            ->set('userId', (string) $teacher->id)
            ->set('departmentId', (string) $department->id)
            ->set('jobTitle', 'Mathematics Teacher')
            ->set('bio', 'Supports thoughtful, evidence-based learning.')
            ->set('isPublic', true)
            ->call('saveProfile')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('staff_profiles', [
            'school_id' => $schoolId,
            'user_id' => $teacher->id,
            'job_title' => 'Mathematics Teacher',
            'is_public' => true,
        ]);
        $this->assertSame($originalEmail, $teacher->fresh()->email);
        $this->assertTrue($teacher->fresh()->hasRole('teacher'));

        $otherTeacher = $this->createUser($schoolId, 'teacher', 'Other Teacher');
        $profile = StaffProfile::query()->sole();
        Livewire::actingAs($manager)
            ->test(ManageStaffDirectory::class)
            ->call('editProfile', $profile->id)
            ->set('userId', (string) $otherTeacher->id)
            ->call('saveProfile')
            ->assertHasErrors(['userId']);
        $this->assertSame($teacher->id, $profile->fresh()->user_id);
    }

    public function test_manager_cannot_link_a_cross_school_or_non_staff_account(): void
    {
        $schoolId = $this->createSchool('ELT');
        $otherSchoolId = $this->createSchool('OTH');
        $manager = $this->createUser($schoolId, 'principal', 'Principal', ['manage staff directory']);
        $department = StaffDepartment::query()->create([
            'school_id' => $schoolId,
            'name' => 'Teaching Staff',
            'category' => 'teachers',
        ]);
        $crossSchoolTeacher = $this->createUser($otherSchoolId, 'teacher', 'Other Teacher');
        $student = $this->createUser($schoolId, 'student', 'Student Account');

        Livewire::actingAs($manager)
            ->test(ManageStaffDirectory::class)
            ->set('userId', (string) $crossSchoolTeacher->id)
            ->set('departmentId', (string) $department->id)
            ->set('jobTitle', 'Teacher')
            ->call('saveProfile')
            ->assertHasErrors(['userId']);

        Livewire::actingAs($manager)
            ->test(ManageStaffDirectory::class)
            ->set('userId', (string) $student->id)
            ->set('departmentId', (string) $department->id)
            ->set('jobTitle', 'Student')
            ->call('saveProfile')
            ->assertHasErrors(['userId']);

        $this->assertDatabaseCount('staff_profiles', 0);
    }

    public function test_public_team_shows_only_explicitly_published_active_profiles(): void
    {
        $schoolId = $this->createSchool('ELT');
        $department = StaffDepartment::query()->create([
            'school_id' => $schoolId,
            'name' => 'Teaching Staff',
            'category' => 'teachers',
        ]);
        $publishedUser = $this->createUser($schoolId, 'teacher', 'Published Teacher');
        $privateUser = $this->createUser($schoolId, 'teacher', 'Private Teacher');
        $published = $this->createProfile($schoolId, $department->id, $publishedUser, true);
        $private = $this->createProfile($schoolId, $department->id, $privateUser, false);

        $this->get(route('team', ['school_id' => $schoolId]))
            ->assertOk()
            ->assertSee('Published Teacher')
            ->assertDontSee('Private Teacher')
            ->assertDontSee($publishedUser->email);

        $this->get(route('team.profile', ['staffProfile' => $published->id, 'school_id' => $schoolId]))->assertOk()->assertSee('Published Teacher');
        $this->get(route('team.profile', ['staffProfile' => $private->id, 'school_id' => $schoolId]))->assertNotFound();

        $publishedUser->update(['locked' => true]);
        $this->get(route('team', ['school_id' => $schoolId]))->assertDontSee('Published Teacher');
        $this->get(route('team.profile', $published->id))->assertNotFound();

        $publishedUser->update(['locked' => false]);
        $department->update(['is_active' => false]);
        $this->get(route('team', ['school_id' => $schoolId]))->assertDontSee('Published Teacher');
        $this->get(route('team.profile', $published->id))->assertNotFound();
    }

    public function test_unauthorized_user_cannot_open_staff_management_workspace(): void
    {
        $schoolId = $this->createSchool('ELT');
        $teacher = $this->createUser($schoolId, 'teacher', 'Teacher');

        Livewire::actingAs($teacher)->test(ManageStaffDirectory::class)->assertForbidden();
    }

    private function createSchool(string $initials): int
    {
        return DB::table('schools')->insertGetId([
            'name' => $initials.' School',
            'initials' => $initials,
            'code' => $initials.'-'.uniqid(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createUser(int $schoolId, string $roleName, string $name, array $permissions = []): User
    {
        $role = Role::findOrCreate($roleName, 'web');
        foreach ($permissions as $permission) {
            $role->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        $user = User::query()->create([
            'name' => $name,
            'email' => uniqid(strtolower(str_replace(' ', '-', $name)).'-', true).'@example.test',
            'password' => 'test-password',
            'school_id' => $schoolId,
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function createProfile(int $schoolId, int $departmentId, User $user, bool $isPublic): StaffProfile
    {
        return StaffProfile::query()->create([
            'school_id' => $schoolId,
            'user_id' => $user->id,
            'staff_department_id' => $departmentId,
            'job_title' => 'Teacher',
            'is_public' => $isPublic,
        ]);
    }
}
