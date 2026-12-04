<?php

namespace Tests\Feature;

use App\Livewire\Resources\ManageSchoolResources;
use App\Models\SchoolResource;
use App\Models\SchoolResourceLoan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SchoolResourcesWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_resource_schema_and_private_inventory_defaults_are_available(): void
    {
        $this->assertTrue(Schema::hasTable('school_resources'));
        $this->assertTrue(Schema::hasTable('school_resource_loans'));

        $schoolId = $this->createSchool('ELT');
        $resource = SchoolResource::query()->create([
            'school_id' => $schoolId,
            'type' => 'library',
            'name' => 'Introductory Physics',
        ]);

        $this->assertSame(1, $resource->quantity);
        $this->assertSame(1, $resource->available_quantity);
        $this->assertSame('good', $resource->condition);
    }

    public function test_manager_creates_a_school_scoped_resource_with_matching_stock(): void
    {
        $schoolId = $this->createSchool('ELT');
        $manager = $this->createUser($schoolId, 'principal', 'Principal', ['read school resources', 'manage school resources']);

        Livewire::actingAs($manager)
            ->test(ManageSchoolResources::class)
            ->call('create')
            ->set('type', 'library')
            ->set('name', 'Things Fall Apart')
            ->set('code', 'ISBN-001')
            ->set('category', 'Literature')
            ->set('authorOrBrand', 'Chinua Achebe')
            ->set('quantity', 6)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('school_resources', [
            'school_id' => $schoolId,
            'name' => 'Things Fall Apart',
            'code' => 'ISBN-001',
            'quantity' => 6,
            'available_quantity' => 6,
            'created_by' => $manager->id,
        ]);
    }

    public function test_issue_is_atomic_and_rejects_cross_school_or_excess_borrowing(): void
    {
        $schoolId = $this->createSchool('ELT');
        $otherSchoolId = $this->createSchool('OTH');
        $manager = $this->createUser($schoolId, 'principal', 'Principal', ['read school resources', 'manage school resources']);
        $borrower = $this->createUser($schoolId, 'student', 'Borrower');
        $outsider = $this->createUser($otherSchoolId, 'student', 'Outsider');
        $resource = $this->createResource($schoolId, 3);

        Livewire::actingAs($manager)
            ->test(ManageSchoolResources::class)
            ->call('beginLoan', $resource->id)
            ->set('borrowerId', (string) $borrower->id)
            ->set('loanQuantity', 2)
            ->call('issue')
            ->assertHasNoErrors();

        $this->assertSame(1, $resource->fresh()->available_quantity);
        $this->assertDatabaseHas('school_resource_loans', [
            'school_id' => $schoolId,
            'school_resource_id' => $resource->id,
            'borrower_id' => $borrower->id,
            'quantity' => 2,
        ]);

        Livewire::actingAs($manager)
            ->test(ManageSchoolResources::class)
            ->call('beginLoan', $resource->id)
            ->set('borrowerId', (string) $outsider->id)
            ->set('loanQuantity', 1)
            ->call('issue')
            ->assertHasErrors(['borrowerId']);

        Livewire::actingAs($manager)
            ->test(ManageSchoolResources::class)
            ->call('beginLoan', $resource->id)
            ->set('borrowerId', (string) $borrower->id)
            ->set('loanQuantity', 2)
            ->call('issue')
            ->assertHasErrors(['loanQuantity']);

        $this->assertDatabaseCount('school_resource_loans', 1);
        $this->assertSame(1, $resource->fresh()->available_quantity);
    }

    public function test_stock_cannot_be_reduced_below_the_active_loan_quantity(): void
    {
        $schoolId = $this->createSchool('ELT');
        $manager = $this->createUser($schoolId, 'principal', 'Principal', ['read school resources', 'manage school resources']);
        $borrower = $this->createUser($schoolId, 'student', 'Borrower');
        $resource = $this->createResource($schoolId, 5);
        $this->createLoan($schoolId, $resource, $borrower, $manager, 3);
        $resource->update(['available_quantity' => 2]);

        Livewire::actingAs($manager)
            ->test(ManageSchoolResources::class)
            ->call('edit', $resource->id)
            ->set('quantity', 2)
            ->call('save')
            ->assertHasErrors(['quantity']);

        $this->assertSame(5, $resource->fresh()->quantity);
        $this->assertSame(2, $resource->fresh()->available_quantity);
    }

    public function test_return_restores_stock_once_and_records_condition(): void
    {
        $schoolId = $this->createSchool('ELT');
        $manager = $this->createUser($schoolId, 'principal', 'Principal', ['read school resources', 'manage school resources']);
        $borrower = $this->createUser($schoolId, 'student', 'Borrower');
        $resource = $this->createResource($schoolId, 4);
        $loan = $this->createLoan($schoolId, $resource, $borrower, $manager, 2);
        $resource->update(['available_quantity' => 2]);

        Livewire::actingAs($manager)
            ->test(ManageSchoolResources::class)
            ->call('beginReturn', $loan->id)
            ->set('returnCondition', 'fair')
            ->set('returnNotes', 'Cover shows normal wear.')
            ->call('recordReturn')
            ->assertHasNoErrors();

        $this->assertSame(4, $resource->fresh()->available_quantity);
        $this->assertDatabaseHas('school_resource_loans', [
            'id' => $loan->id,
            'condition_on_return' => 'fair',
            'received_by' => $manager->id,
            'notes' => 'Cover shows normal wear.',
        ]);
        $this->assertNotNull($loan->fresh()->returned_at);

        Livewire::actingAs($manager)
            ->test(ManageSchoolResources::class)
            ->set('returnLoanId', $loan->id)
            ->call('recordReturn')
            ->assertHasErrors(['returnLoanId']);

        $this->assertSame(4, $resource->fresh()->available_quantity);
    }

    public function test_archival_requires_return_and_preserves_loan_history(): void
    {
        $schoolId = $this->createSchool('ELT');
        $manager = $this->createUser($schoolId, 'principal', 'Principal', ['read school resources', 'manage school resources']);
        $borrower = $this->createUser($schoolId, 'student', 'Borrower');
        $resource = $this->createResource($schoolId, 1);
        $loan = $this->createLoan($schoolId, $resource, $borrower, $manager, 1);
        $resource->update(['available_quantity' => 0]);

        Livewire::actingAs($manager)
            ->test(ManageSchoolResources::class)
            ->call('archive', $resource->id)
            ->assertHasErrors(['archive']);
        $this->assertNotSoftDeleted('school_resources', ['id' => $resource->id]);

        $loan->update(['returned_at' => now(), 'received_by' => $manager->id, 'condition_on_return' => 'good']);
        $resource->update(['available_quantity' => 1]);

        Livewire::actingAs($manager)
            ->test(ManageSchoolResources::class)
            ->call('archive', $resource->id)
            ->assertHasNoErrors();

        $this->assertSoftDeleted('school_resources', ['id' => $resource->id]);
        $this->assertDatabaseHas('school_resource_loans', ['id' => $loan->id, 'school_resource_id' => $resource->id]);
        $this->assertSame($resource->name, $loan->fresh()->resource->name);
    }

    public function test_workspace_is_school_scoped_and_management_requires_dedicated_permission(): void
    {
        $schoolId = $this->createSchool('ELT');
        $otherSchoolId = $this->createSchool('OTH');
        $reader = $this->createUser($schoolId, 'principal', 'Reader', ['read school resources']);
        $outsiderResource = $this->createResource($otherSchoolId, 2, 'Other School Projector');
        $ownResource = $this->createResource($schoolId, 2, 'Elite Projector');

        Livewire::actingAs($reader)
            ->test(ManageSchoolResources::class)
            ->set('type', 'asset')
            ->assertSee($ownResource->name)
            ->assertDontSee($outsiderResource->name)
            ->call('create')
            ->assertForbidden();

        $user = $this->createUser($schoolId, 'teacher', 'Unauthorized Teacher');
        Livewire::actingAs($user)->test(ManageSchoolResources::class)->assertForbidden();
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

    private function createResource(int $schoolId, int $quantity, string $name = 'Science Textbook'): SchoolResource
    {
        return SchoolResource::query()->create([
            'school_id' => $schoolId,
            'type' => str_contains($name, 'Projector') ? 'asset' : 'library',
            'name' => $name,
            'condition' => 'good',
            'quantity' => $quantity,
            'available_quantity' => $quantity,
        ]);
    }

    private function createLoan(int $schoolId, SchoolResource $resource, User $borrower, User $manager, int $quantity): SchoolResourceLoan
    {
        return SchoolResourceLoan::query()->create([
            'school_id' => $schoolId,
            'school_resource_id' => $resource->id,
            'borrower_id' => $borrower->id,
            'quantity' => $quantity,
            'issued_at' => now(),
            'due_at' => now()->addWeek(),
            'issued_by' => $manager->id,
        ]);
    }
}
