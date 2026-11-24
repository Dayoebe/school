<?php

namespace Tests\Feature;

use App\Services\ClassPilot\Exceptions\ClassPilotException;
use App\Services\ClassPilot\Manager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TeachingLearningModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_learning_and_reporting_tables_are_migrated_without_school_house_tables(): void
    {
        foreach ([
            'schemes_of_work', 'scheme_topics', 'class_pilot_materials', 'class_pilot_sessions',
            'open_learning_records', 'behaviour_reports', 'student_support_cases',
            'student_activity_records', 'student_portfolio_items',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected {$table} to exist.");
        }

        foreach (['school_houses', 'house_point_rules', 'house_point_awards', 'house_challenges'] as $table) {
            $this->assertFalse(Schema::hasTable($table), "Did not expect {$table} to exist.");
        }
    }

    public function test_open_learning_is_public_and_classpilot_requires_authentication(): void
    {
        $this->get('/open-learning')->assertOk();
        $this->get('/dashboard/class-pilot')->assertRedirect('/login');
    }

    public function test_ai_is_disabled_safely_when_no_provider_key_is_configured(): void
    {
        config()->set('class-pilot.enabled', false);

        $manager = app(Manager::class);
        $this->assertFalse($manager->configured());

        $this->expectException(ClassPilotException::class);
        $this->expectExceptionMessage('ClassPilot AI is disabled by the school administrator.');

        $manager->generate(new \App\Models\User(), 'tutor', ['question' => 'test'], [
            'grounded' => false,
            'text' => '',
            'sources' => [],
        ]);
    }
}
