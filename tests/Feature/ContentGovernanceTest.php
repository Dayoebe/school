<?php

namespace Tests\Feature;

use App\Livewire\Gallery\ManageGallery;
use App\Models\GalleryCategory;
use App\Models\GalleryItem;
use App\Models\User;
use App\Services\ContentApprovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use LogicException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ContentGovernanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_schema_preserves_existing_gallery_visibility_and_adds_review_history(): void
    {
        $this->assertTrue(Schema::hasTable('content_reviews'));
        $this->assertTrue(Schema::hasColumns('gallery_items', ['review_status', 'deleted_at']));
        [$schoolId, $category] = $this->schoolAndCategory('ELT');
        $item = $this->createItem($schoolId, $category, 'Existing public item');
        $this->assertSame('approved', $item->refresh()->review_status);
    }

    public function test_new_gallery_item_is_draft_and_not_public_until_reviewed(): void
    {
        [$schoolId, $category] = $this->schoolAndCategory('ELT');
        $manager = $this->createUser($schoolId, 'principal', 'Publisher', ['manage gallery']);

        Livewire::actingAs($manager)->test(ManageGallery::class)
            ->set('itemTitle', 'Robotics Showcase')
            ->set('itemMediaUrl', 'https://example.test/robotics.jpg')
            ->set('itemCategoryId', (string) $category->id)
            ->set('itemIsActive', true)
            ->call('saveItem')->assertHasNoErrors();

        $this->assertDatabaseHas('gallery_items', ['school_id' => $schoolId, 'title' => 'Robotics Showcase', 'review_status' => 'draft']);
        $this->get('/gallery')->assertDontSee('Robotics Showcase')->assertDontSee('STEM Innovation Fair');
    }

    public function test_submission_is_idempotent_versioned_and_cannot_be_self_approved(): void
    {
        [$schoolId, $category] = $this->schoolAndCategory('ELT');
        $submitter = $this->createUser($schoolId, 'principal', 'Submitter', ['manage gallery', 'moderate community content']);
        $item = $this->createItem($schoolId, $category, 'Draft', ['review_status' => 'draft']);
        $service = app(ContentApprovalService::class);

        $first = $service->submit($item, $submitter, 'public_gallery', ['title' => $item->title]);
        $second = $service->submit($item->fresh(), $submitter, 'public_gallery', ['title' => $item->title]);
        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, $first->submission_version);
        $this->assertSame('pending', $item->fresh()->review_status);

        $this->expectException(ValidationException::class);
        $service->decide($first, $submitter, 'approved');
    }

    public function test_independent_approval_publishes_and_decided_review_is_immutable(): void
    {
        [$schoolId, $category] = $this->schoolAndCategory('ELT');
        $submitter = $this->createUser($schoolId, 'teacher', 'Submitter', ['manage gallery']);
        $reviewer = $this->createUser($schoolId, 'principal', 'Reviewer', ['moderate community content']);
        $item = $this->createItem($schoolId, $category, 'Approved story', ['review_status' => 'draft']);
        $service = app(ContentApprovalService::class);
        $review = $service->submit($item, $submitter, 'public_gallery', ['title' => $item->title]);

        $service->decide($review, $reviewer, 'approved');
        $this->assertSame('approved', $item->fresh()->review_status);
        $this->get('/gallery')->assertSee('Approved story');

        $this->expectException(LogicException::class);
        $review->fresh()->update(['decision_note' => 'Changed later']);
    }

    public function test_rejection_requires_note_and_cross_school_review_is_denied(): void
    {
        [$schoolId, $category] = $this->schoolAndCategory('ELT');
        [$otherSchoolId] = $this->schoolAndCategory('OTH');
        $submitter = $this->createUser($schoolId, 'teacher', 'Submitter', ['manage gallery']);
        $reviewer = $this->createUser($schoolId, 'principal', 'Reviewer', ['moderate community content']);
        $outsider = $this->createUser($otherSchoolId, 'principal', 'Outsider', ['moderate community content']);
        $item = $this->createItem($schoolId, $category, 'Needs work', ['review_status' => 'draft']);
        $review = app(ContentApprovalService::class)->submit($item, $submitter, 'public_gallery');

        foreach ([[$reviewer, ''], [$outsider, 'Wrong school']] as [$actor, $note]) {
            try {
                app(ContentApprovalService::class)->decide($review, $actor, 'rejected', $note);
                $this->fail('Invalid review decision should fail.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('review', $exception->errors());
            }
        }
        app(ContentApprovalService::class)->decide($review, $reviewer, 'rejected', 'Replace the image and clarify the caption.');
        $this->assertSame('rejected', $item->fresh()->review_status);
    }

    public function test_editing_approved_item_returns_it_to_draft_and_pending_item_cannot_be_archived(): void
    {
        [$schoolId, $category] = $this->schoolAndCategory('ELT');
        $manager = $this->createUser($schoolId, 'principal', 'Publisher', ['manage gallery']);
        $item = $this->createItem($schoolId, $category, 'Published item');

        Livewire::actingAs($manager)->test(ManageGallery::class)
            ->call('editItem', $item->id)->set('itemCaption', 'Revised caption')->call('saveItem')->assertHasNoErrors();
        $this->assertSame('draft', $item->fresh()->review_status);

        $review = app(ContentApprovalService::class)->submit($item->fresh(), $manager, 'public_gallery');
        Livewire::actingAs($manager)->test(ManageGallery::class)->call('deleteItem', $item->id)->assertHasErrors(['review']);
        $this->assertNotSoftDeleted('gallery_items', ['id' => $item->id]);
        $this->assertDatabaseHas('content_reviews', ['id' => $review->id, 'status' => 'pending']);
    }

    private function schoolAndCategory(string $initials): array
    {
        $schoolId = DB::table('schools')->insertGetId(['name' => $initials.' School', 'initials' => $initials, 'code' => $initials.'-'.uniqid(), 'created_at' => now(), 'updated_at' => now()]);
        $category = GalleryCategory::query()->create(['school_id' => $schoolId, 'name' => 'Events', 'slug' => 'events-'.strtolower($initials), 'color' => 'blue', 'is_active' => true]);

        return [$schoolId, $category];
    }

    private function createUser(int $schoolId, string $roleName, string $name, array $permissions): User
    {
        $role = Role::findOrCreate($roleName, 'web');
        foreach ($permissions as $permission) {
            $role->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $user = User::query()->create(['name' => $name, 'email' => uniqid('', true).'@example.test', 'password' => 'test-password', 'school_id' => $schoolId]);
        $user->assignRole($role);

        return $user;
    }

    private function createItem(int $schoolId, GalleryCategory $category, string $title, array $overrides = []): GalleryItem
    {
        return GalleryItem::query()->create(array_merge([
            'school_id' => $schoolId, 'gallery_category_id' => $category->id, 'title' => $title,
            'media_url' => 'https://example.test/'.uniqid().'.jpg', 'is_active' => true,
        ], $overrides));
    }
}
