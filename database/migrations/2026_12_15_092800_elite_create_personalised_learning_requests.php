<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pl_learning_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_record_id')->constrained()->restrictOnDelete();
            $table->foreignId('programme_id')->nullable()->constrained('pl_programmes')->nullOnDelete();
            $table->foreignId('pathway_id')->constrained('pl_pathways')->restrictOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->string('requester_type', 20);
            $table->string('status', 40)->default('draft');
            $table->string('learning_area', 180)->nullable();
            $table->text('reason');
            $table->text('learning_needs')->nullable();
            $table->text('interests')->nullable();
            $table->json('preferred_delivery_methods')->nullable();
            $table->text('recommended_intervention')->nullable();
            $table->text('suggested_objectives')->nullable();
            $table->text('confidential_observations')->nullable();
            $table->text('additional_comments')->nullable();
            $table->text('school_feedback')->nullable();
            $table->text('proposed_plan_summary')->nullable();
            $table->foreignId('assigned_coordinator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('current_reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('requires_parent_consent')->default(true);
            $table->boolean('requires_coordinator_approval')->default(true);
            $table->boolean('requires_admin_approval')->default(false);
            $table->boolean('requires_financial_clearance')->default(false);
            $table->decimal('quoted_fee', 12, 2)->unsigned()->nullable();
            $table->string('currency', 3)->default('NGN');
            $table->string('financial_status', 30)->default('not_required');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('review_started_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'status', 'created_at'], 'pl_requests_status_index');
            $table->index(['student_record_id', 'status']);
            $table->index(['requested_by', 'requester_type']);
            $table->index(['programme_id', 'status']);
            $table->index(['assigned_coordinator_id', 'status'], 'pl_requests_coordinator_index');
        });

        Schema::create('pl_request_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learning_request_id')->constrained('pl_learning_requests')->cascadeOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('comment')->nullable();
            $table->boolean('is_parent_visible')->default(true);
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['learning_request_id', 'occurred_at'], 'pl_request_history_timeline_index');
        });

        Schema::create('pl_request_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learning_request_id')->constrained('pl_learning_requests')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->string('recommendation', 40);
            $table->text('comments')->nullable();
            $table->text('confidential_notes')->nullable();
            $table->text('proposed_plan_summary')->nullable();
            $table->date('next_action_on')->nullable();
            $table->timestamps();

            $table->index(['learning_request_id', 'created_at']);
        });

        Schema::create('pl_parent_consents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learning_request_id')->constrained('pl_learning_requests')->cascadeOnDelete();
            $table->foreignId('student_record_id')->constrained()->restrictOnDelete();
            $table->foreignId('parent_id')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('version');
            $table->string('decision', 20);
            $table->text('statement');
            $table->string('terms_version', 30)->default('1.0');
            $table->timestamp('decided_at');
            $table->ipAddress('ip_address')->nullable();
            $table->string('user_agent', 1000)->nullable();
            $table->timestamps();

            $table->unique(['learning_request_id', 'parent_id', 'version'], 'pl_parent_consent_version_unique');
            $table->index(['learning_request_id', 'decision', 'decided_at'], 'pl_parent_consent_latest_index');
        });

        Schema::create('pl_request_approvals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learning_request_id')->constrained('pl_learning_requests')->cascadeOnDelete();
            $table->string('stage', 30);
            $table->string('decision', 20);
            $table->foreignId('decided_by')->constrained('users')->restrictOnDelete();
            $table->text('comments')->nullable();
            $table->timestamp('decided_at');
            $table->timestamps();

            $table->index(['learning_request_id', 'stage', 'decided_at'], 'pl_request_approval_stage_index');
        });

        Schema::create('pl_enrolments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learning_request_id')->unique()->constrained('pl_learning_requests')->restrictOnDelete();
            $table->foreignId('student_record_id')->constrained()->restrictOnDelete();
            $table->foreignId('programme_id')->nullable()->constrained('pl_programmes')->nullOnDelete();
            $table->foreignId('pathway_id')->constrained('pl_pathways')->restrictOnDelete();
            $table->string('status', 30)->default('approved');
            $table->json('approval_snapshot')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('enrolled_at');
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'status', 'programme_id']);
            $table->index(['student_record_id', 'status']);
        });

        Schema::create('pl_request_notification_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learning_request_id')->constrained('pl_learning_requests')->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->string('event', 60);
            $table->string('channel', 20)->default('email');
            $table->string('deduplication_key', 190)->unique();
            $table->string('status', 20)->default('pending');
            $table->text('failure_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['learning_request_id', 'event'], 'pl_request_delivery_event_index');
            $table->index(['recipient_id', 'status'], 'pl_request_delivery_recipient_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pl_request_notification_deliveries');
        Schema::dropIfExists('pl_enrolments');
        Schema::dropIfExists('pl_request_approvals');
        Schema::dropIfExists('pl_parent_consents');
        Schema::dropIfExists('pl_request_reviews');
        Schema::dropIfExists('pl_request_status_histories');
        Schema::dropIfExists('pl_learning_requests');
    }
};
