<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pl_courses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('programme_id')->constrained('pl_programmes')->restrictOnDelete();
            $table->foreignId('pathway_id')->constrained('pl_pathways')->restrictOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('instructor_profile_id')->nullable()->constrained('pl_tutor_profiles')->nullOnDelete();
            $table->foreignId('cover_media_asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->string('code', 50);
            $table->string('title', 200);
            $table->string('slug', 230);
            $table->longText('description');
            $table->string('learning_area', 180)->nullable();
            $table->string('difficulty', 30)->default('foundation');
            $table->longText('learning_objectives');
            $table->longText('prerequisites')->nullable();
            $table->unsignedInteger('estimated_duration_minutes')->nullable();
            $table->string('pricing_type', 20)->default('programme');
            $table->decimal('price', 12, 2)->nullable();
            $table->char('currency', 3)->default('NGN');
            $table->string('status', 30)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['school_id', 'code']);
            $table->unique(['school_id', 'slug']);
            $table->index(['school_id', 'status', 'programme_id'], 'pl_courses_school_status_programme_index');
        });

        Schema::create('pl_course_class', function (Blueprint $table): void {
            $table->foreignId('course_id')->constrained('pl_courses')->cascadeOnDelete();
            $table->foreignId('my_class_id')->constrained()->cascadeOnDelete();
            $table->primary(['course_id', 'my_class_id']);
        });

        Schema::create('pl_course_modules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained('pl_courses')->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['course_id', 'sort_order']);
        });

        Schema::create('pl_lessons', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_module_id')->constrained('pl_course_modules')->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('summary')->nullable();
            $table->longText('content')->nullable();
            $table->longText('learning_objectives')->nullable();
            $table->string('delivery_method', 30)->default('self_paced');
            $table->unsignedInteger('estimated_duration_minutes')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status', 30)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['course_module_id', 'sort_order']);
        });

        Schema::create('pl_learning_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lesson_id')->constrained('pl_lessons')->cascadeOnDelete();
            $table->string('activity_type', 30);
            $table->string('title', 200);
            $table->longText('instructions')->nullable();
            $table->longText('content')->nullable();
            $table->string('external_url', 1000)->nullable();
            $table->foreignId('media_asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->foreignId('assignment_id')->nullable()->constrained('assignments')->nullOnDelete();
            $table->boolean('download_allowed')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['lesson_id', 'sort_order']);
        });

        Schema::create('pl_course_enrolments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('pl_courses')->restrictOnDelete();
            $table->foreignId('learning_plan_id')->constrained('pl_learning_plans')->restrictOnDelete();
            $table->string('status', 20)->default('active');
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['course_id', 'learning_plan_id']);
            $table->index(['school_id', 'status']);
        });

        Schema::create('pl_learning_groups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('programme_id')->constrained('pl_programmes')->restrictOnDelete();
            $table->foreignId('course_id')->constrained('pl_courses')->restrictOnDelete();
            $table->foreignId('pathway_id')->constrained('pl_pathways')->restrictOnDelete();
            $table->foreignId('tutor_profile_id')->constrained('pl_tutor_profiles')->restrictOnDelete();
            $table->string('name', 180);
            $table->unsignedSmallInteger('maximum_capacity')->default(10);
            $table->string('delivery_method', 30);
            $table->text('schedule_summary')->nullable();
            $table->string('status', 20)->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['school_id', 'name']);
            $table->index(['tutor_profile_id', 'status']);
        });

        Schema::create('pl_learning_group_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learning_group_id')->constrained('pl_learning_groups')->cascadeOnDelete();
            $table->foreignId('learning_plan_id')->constrained('pl_learning_plans')->restrictOnDelete();
            $table->foreignId('student_record_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('active');
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('joined_at');
            $table->timestamp('left_at')->nullable();
            $table->timestamps();
            $table->unique(['learning_group_id', 'student_record_id'], 'pl_group_student_unique');
            $table->index(['learning_plan_id', 'status']);
        });

        Schema::create('pl_learning_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('pl_courses')->restrictOnDelete();
            $table->foreignId('lesson_id')->nullable()->constrained('pl_lessons')->nullOnDelete();
            $table->foreignId('learning_plan_id')->nullable()->constrained('pl_learning_plans')->restrictOnDelete();
            $table->foreignId('learning_group_id')->nullable()->constrained('pl_learning_groups')->restrictOnDelete();
            $table->foreignId('tutor_profile_id')->constrained('pl_tutor_profiles')->restrictOnDelete();
            $table->string('delivery_method', 30);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('timezone', 60)->default('Africa/Lagos');
            $table->string('venue', 255)->nullable();
            $table->string('meeting_url', 1000)->nullable();
            $table->longText('objectives');
            $table->longText('observations')->nullable();
            $table->string('status', 20)->default('scheduled');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['tutor_profile_id', 'starts_at', 'ends_at'], 'pl_sessions_tutor_schedule_index');
            $table->index(['learning_plan_id', 'starts_at'], 'pl_sessions_plan_schedule_index');
            $table->index(['learning_group_id', 'starts_at'], 'pl_sessions_group_schedule_index');
        });

        Schema::create('pl_session_attendance', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learning_session_id')->constrained('pl_learning_sessions')->cascadeOnDelete();
            $table->foreignId('student_record_id')->constrained()->restrictOnDelete();
            $table->string('status', 20);
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recorded_at');
            $table->timestamps();
            $table->unique(['learning_session_id', 'student_record_id'], 'pl_session_student_attendance_unique');
        });

        Schema::create('pl_lesson_progress', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained('pl_lessons')->cascadeOnDelete();
            $table->foreignId('student_record_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('not_started');
            $table->unsignedTinyInteger('progress_percentage')->default(0);
            $table->unsignedInteger('video_position_seconds')->default(0);
            $table->text('bookmark')->nullable();
            $table->timestamp('last_accessed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['lesson_id', 'student_record_id']);
            $table->index(['school_id', 'student_record_id', 'status'], 'pl_lesson_progress_student_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pl_lesson_progress');
        Schema::dropIfExists('pl_session_attendance');
        Schema::dropIfExists('pl_learning_sessions');
        Schema::dropIfExists('pl_learning_group_members');
        Schema::dropIfExists('pl_learning_groups');
        Schema::dropIfExists('pl_course_enrolments');
        Schema::dropIfExists('pl_learning_activities');
        Schema::dropIfExists('pl_lessons');
        Schema::dropIfExists('pl_course_modules');
        Schema::dropIfExists('pl_course_class');
        Schema::dropIfExists('pl_courses');
    }
};
