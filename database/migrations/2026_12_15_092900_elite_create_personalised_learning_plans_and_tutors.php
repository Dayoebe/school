<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pl_tutor_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('tutor_type', 20)->default('internal');
            $table->text('qualifications')->nullable();
            $table->unsignedSmallInteger('teaching_experience_years')->default(0);
            $table->text('specialisations')->nullable();
            $table->json('availability')->nullable();
            $table->unsignedSmallInteger('student_capacity')->default(10);
            $table->string('verification_status', 20)->default('pending');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'tutor_type', 'verification_status'], 'pl_tutors_school_type_status_index');
        });

        Schema::create('pl_tutor_subject', function (Blueprint $table): void {
            $table->foreignId('tutor_profile_id')->constrained('pl_tutor_profiles')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->primary(['tutor_profile_id', 'subject_id']);
        });

        Schema::create('pl_tutor_pathway', function (Blueprint $table): void {
            $table->foreignId('tutor_profile_id')->constrained('pl_tutor_profiles')->cascadeOnDelete();
            $table->foreignId('pathway_id')->constrained('pl_pathways')->cascadeOnDelete();
            $table->primary(['tutor_profile_id', 'pathway_id']);
        });

        Schema::create('pl_tutor_programme', function (Blueprint $table): void {
            $table->foreignId('tutor_profile_id')->constrained('pl_tutor_profiles')->cascadeOnDelete();
            $table->foreignId('programme_id')->constrained('pl_programmes')->cascadeOnDelete();
            $table->primary(['tutor_profile_id', 'programme_id']);
        });

        Schema::create('pl_learning_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrolment_id')->unique()->constrained('pl_enrolments')->restrictOnDelete();
            $table->foreignId('student_record_id')->constrained()->restrictOnDelete();
            $table->foreignId('pathway_id')->constrained('pl_pathways')->restrictOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->string('learning_area', 180)->nullable();
            $table->string('status', 30)->default('draft');
            $table->unsignedInteger('current_version')->default(1);
            $table->string('review_frequency', 60)->nullable();
            $table->date('start_date')->nullable();
            $table->date('target_completion_date')->nullable();
            $table->date('next_review_date')->nullable();
            $table->foreignId('primary_tutor_profile_id')->nullable()->constrained('pl_tutor_profiles')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'status', 'next_review_date'], 'pl_plans_status_review_index');
            $table->index(['student_record_id', 'status']);
            $table->index(['primary_tutor_profile_id', 'status'], 'pl_plans_primary_tutor_index');
        });

        Schema::create('pl_learning_plan_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learning_plan_id')->constrained('pl_learning_plans')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->longText('identified_learning_needs');
            $table->longText('recommended_teaching_approach');
            $table->longText('learning_resources')->nullable();
            $table->longText('learning_timetable')->nullable();
            $table->longText('assessment_criteria');
            $table->longText('expected_outcomes');
            $table->text('revision_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('effective_from');
            $table->timestamps();

            $table->unique(['learning_plan_id', 'version'], 'pl_plan_version_unique');
        });

        Schema::create('pl_learning_objectives', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learning_plan_id')->constrained('pl_learning_plans')->cascadeOnDelete();
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->text('target_outcome');
            $table->string('priority', 20)->default('medium');
            $table->date('target_date')->nullable();
            $table->string('progress_status', 30)->default('not_started');
            $table->string('assessment_method', 255)->nullable();
            $table->unsignedTinyInteger('progress_percentage')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['learning_plan_id', 'progress_status', 'priority'], 'pl_objectives_plan_status_index');
        });

        Schema::create('pl_objective_progress_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learning_objective_id')->constrained('pl_learning_objectives')->cascadeOnDelete();
            $table->string('from_status', 30);
            $table->string('to_status', 30);
            $table->unsignedTinyInteger('progress_percentage');
            $table->text('evidence');
            $table->string('evidence_url', 1000)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['learning_objective_id', 'recorded_at'], 'pl_objective_progress_timeline_index');
        });

        Schema::create('pl_baseline_assessments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learning_plan_id')->constrained('pl_learning_plans')->cascadeOnDelete();
            $table->string('assessment_type', 100);
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->longText('questions_or_criteria');
            $table->longText('student_performance');
            $table->decimal('score', 8, 2)->nullable();
            $table->decimal('maximum_score', 8, 2)->nullable();
            $table->longText('teacher_observations')->nullable();
            $table->date('assessment_date');
            $table->foreignId('assessed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['learning_plan_id', 'assessment_date'], 'pl_baselines_plan_date_index');
        });

        Schema::create('pl_progress_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learning_plan_id')->constrained('pl_learning_plans')->cascadeOnDelete();
            $table->unsignedInteger('plan_version');
            $table->longText('progress_made');
            $table->longText('objectives_achieved')->nullable();
            $table->longText('areas_for_attention')->nullable();
            $table->longText('recommended_changes')->nullable();
            $table->longText('teacher_comments')->nullable();
            $table->longText('parent_feedback')->nullable();
            $table->date('reviewed_on');
            $table->date('next_review_date')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['learning_plan_id', 'reviewed_on'], 'pl_progress_reviews_plan_date_index');
        });

        Schema::create('pl_tutor_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learning_plan_id')->constrained('pl_learning_plans')->cascadeOnDelete();
            $table->foreignId('tutor_profile_id')->constrained('pl_tutor_profiles')->restrictOnDelete();
            $table->string('role', 30)->default('primary');
            $table->string('assignment_type', 30)->default('one_to_one');
            $table->string('status', 20)->default('active');
            $table->decimal('weekly_hours', 5, 2)->nullable();
            $table->json('availability_snapshot')->nullable();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('end_reason')->nullable();
            $table->timestamps();

            $table->index(['learning_plan_id', 'status', 'role'], 'pl_tutor_assignments_plan_index');
            $table->index(['tutor_profile_id', 'status', 'starts_on'], 'pl_tutor_assignments_tutor_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pl_tutor_assignments');
        Schema::dropIfExists('pl_progress_reviews');
        Schema::dropIfExists('pl_baseline_assessments');
        Schema::dropIfExists('pl_objective_progress_entries');
        Schema::dropIfExists('pl_learning_objectives');
        Schema::dropIfExists('pl_learning_plan_versions');
        Schema::dropIfExists('pl_learning_plans');
        Schema::dropIfExists('pl_tutor_programme');
        Schema::dropIfExists('pl_tutor_pathway');
        Schema::dropIfExists('pl_tutor_subject');
        Schema::dropIfExists('pl_tutor_profiles');
    }
};
