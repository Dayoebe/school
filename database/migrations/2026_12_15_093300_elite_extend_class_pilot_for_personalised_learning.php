<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_pilot_sessions', function (Blueprint $table): void {
            $table->foreignId('learning_plan_id')->nullable()->after('student_record_id')->constrained('pl_learning_plans')->nullOnDelete();
            $table->foreignId('personalised_course_id')->nullable()->after('learning_plan_id')->constrained('pl_courses')->nullOnDelete();
            $table->foreignId('personalised_lesson_id')->nullable()->after('personalised_course_id')->constrained('pl_lessons')->nullOnDelete();
            $table->index(['learning_plan_id', 'last_activity_at'], 'class_pilot_sessions_plan_activity_index');
        });

        Schema::table('class_pilot_materials', function (Blueprint $table): void {
            $table->foreignId('learning_plan_id')->nullable()->after('subject_id')->constrained('pl_learning_plans')->nullOnDelete();
            $table->foreignId('personalised_course_id')->nullable()->after('learning_plan_id')->constrained('pl_courses')->nullOnDelete();
            $table->foreignId('course_module_id')->nullable()->after('personalised_course_id')->constrained('pl_course_modules')->nullOnDelete();
            $table->foreignId('personalised_lesson_id')->nullable()->after('course_module_id')->constrained('pl_lessons')->nullOnDelete();
            $table->foreignId('learning_objective_id')->nullable()->after('personalised_lesson_id')->constrained('pl_learning_objectives')->nullOnDelete();
            $table->text('review_notes')->nullable()->after('curriculum_sources');
            $table->index(['personalised_course_id', 'status'], 'class_pilot_materials_pl_course_status_index');
        });

        Schema::create('class_pilot_message_feedback', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('message_id')->constrained('class_pilot_messages')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('helpful');
            $table->text('comment')->nullable();
            $table->timestamps();
            $table->unique(['message_id', 'user_id']);
        });

        Schema::create('pl_ai_progress_suggestions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learning_plan_id')->constrained('pl_learning_plans')->restrictOnDelete();
            $table->foreignId('learning_objective_id')->nullable()->constrained('pl_learning_objectives')->nullOnDelete();
            $table->string('status', 30)->default('pending_review');
            $table->json('record_snapshot');
            $table->json('suggestions');
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'status', 'created_at'], 'pl_ai_suggestions_school_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pl_ai_progress_suggestions');
        Schema::dropIfExists('class_pilot_message_feedback');
        Schema::table('class_pilot_materials', function (Blueprint $table): void {
            $table->dropIndex('class_pilot_materials_pl_course_status_index');
            $table->dropConstrainedForeignId('learning_objective_id');
            $table->dropConstrainedForeignId('personalised_lesson_id');
            $table->dropConstrainedForeignId('course_module_id');
            $table->dropConstrainedForeignId('personalised_course_id');
            $table->dropConstrainedForeignId('learning_plan_id');
            $table->dropColumn('review_notes');
        });
        Schema::table('class_pilot_sessions', function (Blueprint $table): void {
            $table->dropIndex('class_pilot_sessions_plan_activity_index');
            $table->dropConstrainedForeignId('personalised_lesson_id');
            $table->dropConstrainedForeignId('personalised_course_id');
            $table->dropConstrainedForeignId('learning_plan_id');
        });
    }
};
