<?php

namespace Tests\Feature;

use App\Helpers\ScoreValidator;
use App\Livewire\Layouts\Menu;
use App\Models\Result;
use App\Models\User;
use App\Services\ClassPilot\Exceptions\ClassPilotException;
use App\Services\ClassPilot\Manager;
use App\Support\PermissionMatrix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TeachingLearningModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_learning_and_school_life_tables_are_migrated(): void
    {
        foreach ([
            'schemes_of_work', 'scheme_topics', 'class_pilot_materials', 'class_pilot_sessions',
            'open_learning_records', 'behaviour_reports', 'student_support_cases',
            'student_activity_records', 'student_portfolio_items',
            'school_houses', 'house_point_rules', 'house_point_awards', 'house_challenges',
            'dojo_awards', 'dojo_weekly_summaries', 'clubs', 'club_activities',
            'appointment_availability_slots', 'parent_teacher_appointments',
            'transport_routes', 'student_transport_assignments',
            'student_recognitions', 'birthday_settings', 'parent_digest_settings',
            'memory_book_editions', 'audit_events', 'fee_payment_transactions',
            'pl_programmes', 'pl_learning_requests', 'timetable_subject_preferences',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected {$table} to exist.");
        }
    }

    public function test_open_learning_is_public_and_classpilot_requires_authentication(): void
    {
        $this->get('/open-learning')->assertOk();
        $this->get('/dashboard/class-pilot')->assertRedirect('/login');
    }

    public function test_classpilot_is_discoverable_in_the_learning_menu_for_authorised_school_roles(): void
    {
        $schoolId = DB::table('schools')->insertGetId([
            'name' => 'Elite Test College',
            'code' => 'ETC-'.uniqid(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        foreach (PermissionMatrix::permissions() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $expectedMenuItems = [
            'principal' => ['ClassPilot AI', 'Personalised Learning', 'Appointments', 'Birthdays', 'Student Recognition', 'Weekly Digest Delivery', 'Clubs & Activities', 'House Points', 'Dojo Points & Awards', 'School Memory Book', 'Transport & Pickup', 'Operations Health', 'Audit Log'],
            'admin' => ['ClassPilot AI', 'Personalised Learning', 'Appointments', 'Birthdays', 'Student Recognition', 'Weekly Digest Delivery', 'Clubs & Activities', 'House Points', 'Dojo Points & Awards', 'School Memory Book', 'Transport & Pickup', 'Operations Health', 'Audit Log'],
            'teacher' => ['ClassPilot AI', 'Personalised Learning', 'Appointments', 'Birthdays', 'Student Recognition', 'Clubs & Activities', 'House Points', 'Dojo Points & Awards', 'School Memory Book'],
            'student' => ['ClassPilot AI', 'Personalised Learning', 'Birthdays', 'Clubs & Activities', 'House Points', 'Dojo Points & Awards', 'School Memory Book'],
            'parent' => ['ClassPilot AI', 'Personalised Learning', 'Appointments', 'Family Events', 'Weekly Family Digest', 'Birthdays', 'Clubs & Activities', 'House Points', 'Dojo Points & Awards', 'School Memory Book', 'Transport & Pickup'],
        ];

        foreach ($expectedMenuItems as $roleName => $items) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions(PermissionMatrix::allPermissionsForRole($roleName));
            $user = User::query()->create([
                'name' => "ClassPilot {$roleName}",
                'email' => uniqid('classpilot-'.$roleName.'-', true).'@example.test',
                'password' => 'test-password',
                'school_id' => $schoolId,
            ]);
            $user->assignRole($role);

            $menu = Livewire::actingAs($user)->test(Menu::class);
            foreach ($items as $item) {
                $menu->assertSee($item);
            }
        }
    }

    public function test_school_life_family_finance_and_personalised_learning_routes_are_registered(): void
    {
        foreach ([
            'appointments.index',
            'birthdays.index',
            'clubs.index',
            'dojo.index',
            'house-points.index',
            'library.borrowing',
            'memory-books.index',
            'operations-health.index',
            'parent-digest.index',
            'parent-digest.manage',
            'personalised-learning.index',
            'personalised-learning.requests',
            'personalised-learning.plans',
            'personalised-learning.tutors',
            'personalised-learning.courses',
            'personalised-learning.delivery',
            'personalised-learning.progress',
            'personalised-learning.ai',
            'recognitions.index',
            'recognitions.public',
            'transport.index',
            'fee-payments.index',
            'audit-log.index',
        ] as $routeName) {
            $this->assertTrue(
                Route::has($routeName),
                "Expected the {$routeName} route to be registered.",
            );
        }
    }

    public function test_new_feature_permissions_are_available_to_their_roles(): void
    {
        $catalog = PermissionMatrix::permissions();
        $roles = PermissionMatrix::roles();

        foreach ([
            'manage parent teacher appointments',
            'manage school transport',
            'view house points',
            'manage houses',
            'view dojo',
            'view memory book',
            'view personalised learning',
            'manage personalised learning programmes',
            'read student recognition',
            'view birthdays',
            'manage parent digest',
            'view audit log',
            'view operations health centre',
            'view clubs',
        ] as $permission) {
            $this->assertContains($permission, $catalog);
        }

        $this->assertContains('manage school transport', $roles['principal']);
        $this->assertContains('book parent teacher appointment', $roles['parent']);
        $this->assertContains('view clubs', $roles['student']);
        $this->assertContains('deliver personalised learning', $roles['external-tutor']);
    }

    public function test_ai_is_disabled_safely_when_no_provider_key_is_configured(): void
    {
        config()->set('class-pilot.enabled', false);

        $manager = app(Manager::class);
        $this->assertFalse($manager->configured());

        $this->expectException(ClassPilotException::class);
        $this->expectExceptionMessage('ClassPilot AI is disabled by the school administrator.');

        $manager->generate(new User, 'tutor', ['question' => 'test'], [
            'grounded' => false,
            'text' => '',
            'sources' => [],
        ]);
    }

    public function test_result_consumers_retain_elites_four_part_continuous_assessment(): void
    {
        $result = new Result([
            'ca1_score' => 10,
            'ca2_score' => 0,
            'ca3_score' => 8,
            'ca4_score' => 9,
            'exam_score' => 60,
        ]);

        $this->assertSame(
            ['ca1_score', 'ca2_score', 'ca3_score', 'ca4_score'],
            Result::CONTINUOUS_ASSESSMENT_FIELDS,
        );
        $this->assertSame([10, 0, 8, 9], $result->continuousAssessmentScores());
        $this->assertSame(87, ScoreValidator::calculateTotal(10, 0, 8, 9, 60));
    }
}
