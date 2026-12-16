<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pl_assessment_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('pl_courses')->cascadeOnDelete();
            $table->foreignId('course_module_id')->nullable()->constrained('pl_course_modules')->nullOnDelete();
            $table->foreignId('lesson_id')->nullable()->constrained('pl_lessons')->nullOnDelete();
            $table->string('source_type', 30);
            $table->foreignId('assignment_id')->nullable()->constrained('assignments')->nullOnDelete();
            $table->foreignId('assessment_id')->nullable()->constrained('assessments')->nullOnDelete();
            $table->string('title', 255);
            $table->string('status', 20)->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['course_id', 'assignment_id'], 'pl_course_assignment_link_unique');
            $table->unique(['course_id', 'assessment_id'], 'pl_course_cbt_link_unique');
            $table->index(['school_id', 'source_type', 'status'], 'pl_assessment_links_school_source_index');
        });

        Schema::create('pl_assessment_link_objective', function (Blueprint $table): void {
            $table->foreignId('assessment_link_id')->constrained('pl_assessment_links')->cascadeOnDelete();
            $table->foreignId('learning_objective_id')->constrained('pl_learning_objectives')->cascadeOnDelete();
            $table->decimal('weight', 5, 2)->default(100);
            $table->timestamps();
            $table->primary(['assessment_link_id', 'learning_objective_id'], 'pl_assessment_objective_primary');
        });

        Schema::create('pl_assessment_evidence', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_link_id')->constrained('pl_assessment_links')->cascadeOnDelete();
            $table->foreignId('learning_objective_id')->constrained('pl_learning_objectives')->restrictOnDelete();
            $table->foreignId('student_record_id')->constrained()->restrictOnDelete();
            $table->string('source_attempt_key', 190);
            $table->unsignedInteger('attempt_number')->default(1);
            $table->decimal('score', 10, 2)->nullable();
            $table->decimal('maximum_score', 10, 2)->nullable();
            $table->decimal('percentage', 5, 2)->nullable();
            $table->string('status', 30);
            $table->text('feedback')->nullable();
            $table->json('evidence_snapshot')->nullable();
            $table->timestamp('assessed_at');
            $table->foreignId('synced_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['assessment_link_id', 'learning_objective_id', 'source_attempt_key'], 'pl_assessment_evidence_attempt_unique');
            $table->index(['student_record_id', 'learning_objective_id', 'assessed_at'], 'pl_assessment_evidence_student_objective_index');
        });

        Schema::create('pl_progress_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learning_plan_id')->constrained('pl_learning_plans')->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->string('title', 255);
            $table->date('period_starts_on');
            $table->date('period_ends_on');
            $table->longText('progress_summary');
            $table->longText('achievements')->nullable();
            $table->longText('areas_for_attention')->nullable();
            $table->longText('recommended_next_steps')->nullable();
            $table->longText('teacher_comments')->nullable();
            $table->longText('confidential_observations')->nullable();
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['learning_plan_id', 'version']);
            $table->index(['school_id', 'status', 'period_ends_on'], 'pl_progress_reports_status_period_index');
        });

        Schema::create('pl_progress_report_objectives', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('progress_report_id')->constrained('pl_progress_reports')->cascadeOnDelete();
            $table->foreignId('learning_objective_id')->nullable()->constrained('pl_learning_objectives')->nullOnDelete();
            $table->string('objective_title', 255);
            $table->string('progress_status', 30);
            $table->unsignedTinyInteger('progress_percentage')->default(0);
            $table->unsignedInteger('evidence_count')->default(0);
            $table->decimal('latest_assessment_percentage', 5, 2)->nullable();
            $table->text('evidence_summary')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pl_progress_report_objectives');
        Schema::dropIfExists('pl_progress_reports');
        Schema::dropIfExists('pl_assessment_evidence');
        Schema::dropIfExists('pl_assessment_link_objective');
        Schema::dropIfExists('pl_assessment_links');
    }
};
