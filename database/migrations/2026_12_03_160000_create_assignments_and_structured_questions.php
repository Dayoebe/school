<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained()->cascadeOnDelete();
            $table->foreignId('my_class_id')->constrained('my_classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->restrictOnDelete();
            $table->string('title');
            $table->text('instructions');
            $table->dateTime('due_at');
            $table->decimal('max_score', 8, 2)->unsigned()->nullable();
            $table->string('attachment_path', 2048)->nullable();
            $table->string('attachment_name')->nullable();
            $table->dateTime('published_at');
            $table->boolean('notifications_enabled')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'academic_year_id', 'semester_id']);
            $table->index(['my_class_id', 'subject_id', 'due_at']);
        });

        Schema::create('assignment_recipients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_record_id')->constrained()->cascadeOnDelete();
            $table->timestamp('assigned_at');
            $table->timestamps();
            $table->unique(['assignment_id', 'student_record_id']);
        });

        Schema::create('assignment_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->string('question_type', 30);
            $table->text('prompt');
            $table->json('options')->nullable();
            $table->json('correct_answers')->nullable();
            $table->decimal('points', 8, 2)->unsigned()->default(1);
            $table->text('explanation')->nullable();
            $table->unsignedInteger('position')->default(1);
            $table->boolean('is_required')->default(true);
            $table->timestamps();
            $table->index(['assignment_id', 'position']);
        });

        Schema::create('assignment_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_record_id')->constrained()->cascadeOnDelete();
            $table->text('response_text')->nullable();
            $table->string('attachment_path', 2048)->nullable();
            $table->string('attachment_name')->nullable();
            $table->string('status', 30)->default('submitted');
            $table->dateTime('submitted_at');
            $table->decimal('score', 8, 2)->unsigned()->nullable();
            $table->text('feedback')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('graded_at')->nullable();
            $table->timestamps();
            $table->unique(['assignment_id', 'student_record_id']);
            $table->index(['assignment_id', 'status']);
        });

        Schema::create('assignment_answers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assignment_submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assignment_question_id')->constrained()->cascadeOnDelete();
            $table->json('answer')->nullable();
            $table->decimal('score', 8, 2)->unsigned()->nullable();
            $table->boolean('is_correct')->nullable();
            $table->text('feedback')->nullable();
            $table->timestamps();
            $table->unique(['assignment_submission_id', 'assignment_question_id'], 'assignment_answer_unique');
        });

        Schema::create('assignment_notification_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->string('event', 40);
            $table->string('deduplication_key')->unique();
            $table->timestamp('sent_at');
            $table->timestamps();
            $table->index(['assignment_id', 'event']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignment_notification_deliveries');
        Schema::dropIfExists('assignment_answers');
        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('assignment_questions');
        Schema::dropIfExists('assignment_recipients');
        Schema::dropIfExists('assignments');
    }
};
