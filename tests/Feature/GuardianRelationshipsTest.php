<?php

namespace Tests\Feature;

use App\Livewire\Parents\AssignStudentsToParent;
use App\Models\ParentRecord;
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

class GuardianRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_guardian_authority_schema_is_additive(): void
    {
        $this->assertTrue(Schema::hasColumns('parent_records', [
            'relationship_type', 'is_primary_contact', 'receives_digest', 'can_view_academics',
            'can_view_attendance', 'active_from', 'active_until',
        ]));
    }

    public function test_multiple_guardians_have_explicit_authority_and_only_first_is_primary(): void
    {
        [$schoolId, $classId] = $this->schoolAndClass('ELT');
        $manager = $this->user($schoolId, 'principal', 'Manager', ['update parent']);
        $mother = $this->user($schoolId, 'parent', 'Mother');
        $father = $this->user($schoolId, 'parent', 'Father');
        $student = $this->student($schoolId, $classId, 'Child');

        Livewire::actingAs($manager)->test(AssignStudentsToParent::class, ['parent' => $mother])
            ->set('relationshipType', 'mother')->set('receivesDigest', true)->set('canConsentEvents', true)
            ->call('assignStudent', $student->user_id)->assertHasNoErrors();
        Livewire::actingAs($manager)->test(AssignStudentsToParent::class, ['parent' => $father])
            ->set('relationshipType', 'father')->call('assignStudent', $student->user_id)->assertHasNoErrors();

        $this->assertDatabaseHas('parent_records', ['user_id' => $mother->id, 'student_id' => $student->user_id, 'relationship_type' => 'mother', 'is_primary_contact' => true, 'receives_digest' => true, 'can_consent_events' => true]);
        $this->assertDatabaseHas('parent_records', ['user_id' => $father->id, 'student_id' => $student->user_id, 'relationship_type' => 'father', 'is_primary_contact' => false]);
    }

    public function test_primary_contact_switch_is_atomic_and_school_scoped(): void
    {
        [$schoolId, $classId] = $this->schoolAndClass('ELT');
        $manager = $this->user($schoolId, 'principal', 'Manager', ['update parent']);
        $first = $this->user($schoolId, 'parent', 'First');
        $second = $this->user($schoolId, 'parent', 'Second');
        $student = $this->student($schoolId, $classId, 'Child');
        $this->link($first, $student, true);
        $this->link($second, $student, false);

        Livewire::actingAs($manager)->test(AssignStudentsToParent::class, ['parent' => $second])->call('makePrimary', $student->user_id);
        $this->assertFalse((bool) ParentRecord::query()->where('user_id', $first->id)->value('is_primary_contact'));
        $this->assertTrue((bool) ParentRecord::query()->where('user_id', $second->id)->value('is_primary_contact'));
    }

    public function test_deactivation_is_reversible_and_removes_family_access_without_deleting_history(): void
    {
        [$schoolId, $classId] = $this->schoolAndClass('ELT');
        $manager = $this->user($schoolId, 'principal', 'Manager', ['update parent']);
        $guardian = $this->user($schoolId, 'parent', 'Guardian');
        $student = $this->student($schoolId, $classId, 'Child');
        $link = $this->link($guardian, $student, true);

        Livewire::actingAs($manager)->test(AssignStudentsToParent::class, ['parent' => $guardian])->call('removeStudent', $student->user_id);
        $this->assertDatabaseHas('parent_records', ['id' => $link->id, 'is_primary_contact' => false]);
        $this->assertFalse($guardian->activeChildren()->whereKey($student->user_id)->exists());

        Livewire::actingAs($manager)->test(AssignStudentsToParent::class, ['parent' => $guardian])->call('reactivateStudent', $student->user_id);
        $this->assertTrue($guardian->activeChildren()->whereKey($student->user_id)->exists());
    }

    public function test_academic_authority_can_be_revoked_without_affecting_other_permissions(): void
    {
        [$schoolId, $classId] = $this->schoolAndClass('ELT');
        $manager = $this->user($schoolId, 'principal', 'Manager', ['update parent']);
        $guardian = $this->user($schoolId, 'parent', 'Guardian');
        $student = $this->student($schoolId, $classId, 'Child');
        $this->link($guardian, $student, true);

        Livewire::actingAs($manager)->test(AssignStudentsToParent::class, ['parent' => $guardian])
            ->call('toggleAuthority', $student->user_id, 'can_view_academics');
        $link = ParentRecord::query()->where('user_id', $guardian->id)->firstOrFail();
        $this->assertFalse($link->can_view_academics);
        $this->assertTrue($link->can_view_attendance);
        $this->assertFalse($guardian->activeChildren()->wherePivot('can_view_academics', true)->whereKey($student->user_id)->exists());
    }

    private function schoolAndClass(string $initials): array
    {
        $schoolId = DB::table('schools')->insertGetId(['name' => $initials.' School', 'initials' => $initials, 'code' => $initials.'-'.uniqid(), 'created_at' => now(), 'updated_at' => now()]);
        $groupId = DB::table('class_groups')->insertGetId(['school_id' => $schoolId, 'name' => 'Junior', 'created_at' => now(), 'updated_at' => now()]);
        $classId = DB::table('my_classes')->insertGetId(['class_group_id' => $groupId, 'name' => 'JSS1', 'created_at' => now(), 'updated_at' => now()]);

        return [$schoolId, $classId];
    }

    private function user(int $schoolId, string $roleName, string $name, array $permissions = []): User
    {
        $role = Role::findOrCreate($roleName, 'web');
        foreach ($permissions as $permission) {
            $role->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $user = User::query()->create(['name' => $name, 'email' => uniqid('', true).'@example.test', 'password' => 'test-password', 'school_id' => $schoolId]);
        $user->assignRole($role);

        return $user;
    }

    private function student(int $schoolId, int $classId, string $name): StudentRecord
    {
        $user = $this->user($schoolId, 'student', $name);

        return StudentRecord::query()->create(['user_id' => $user->id, 'my_class_id' => $classId, 'admission_number' => uniqid('ADM-'), 'admission_date' => now()]);
    }

    private function link(User $guardian, StudentRecord $student, bool $primary): ParentRecord
    {
        return ParentRecord::query()->create([
            'user_id' => $guardian->id, 'student_id' => $student->user_id, 'relationship_type' => 'guardian',
            'is_primary_contact' => $primary, 'can_view_academics' => true, 'can_view_attendance' => true,
            'verified_at' => now(),
        ]);
    }
}
