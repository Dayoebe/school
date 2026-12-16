<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('intervention_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('indicator', 40);
            $table->string('operator', 8)->default('>=');
            $table->decimal('threshold', 10, 2);
            $table->unsignedSmallInteger('lookback_days')->default(30);
            $table->unsignedSmallInteger('minimum_expected_records')->default(1);
            $table->string('severity', 20)->default('medium');
            $table->text('explanation');
            $table->boolean('active')->default(true);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['school_id', 'name']);
        });

        Schema::create('student_intervention_alerts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('intervention_rule_id')->constrained()->restrictOnDelete();
            $table->string('severity', 20);
            $table->decimal('observed_value', 10, 2);
            $table->boolean('data_complete')->default(false);
            $table->json('evidence');
            $table->json('missing_data')->nullable();
            $table->string('status', 20)->default('new');
            $table->string('fingerprint', 64)->unique();
            $table->timestamp('detected_at');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->text('dismissal_reason')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'status', 'severity'], 'intervention_alert_status_idx');
            $table->index(['student_id', 'detected_at'], 'intervention_alert_student_idx');
        });

        Schema::create('intervention_follow_ups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_intervention_alert_id')->constrained()->restrictOnDelete();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->string('title', 180);
            $table->text('notes')->nullable();
            $table->date('due_on');
            $table->string('status', 20)->default('pending');
            $table->timestamp('escalated_at')->nullable();
            $table->foreignId('escalated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['owner_id', 'status', 'due_on'], 'intervention_followup_owner_idx');
        });

        Schema::create('intervention_alert_updates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_intervention_alert_id')->constrained()->restrictOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->string('event', 30);
            $table->text('note');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intervention_alert_updates');
        Schema::dropIfExists('intervention_follow_ups');
        Schema::dropIfExists('student_intervention_alerts');
        Schema::dropIfExists('intervention_rules');
    }
};
