<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'dojo_settings', 'dojo_categories', 'dojo_category_teacher', 'dojo_awards',
            'dojo_point_transactions', 'dojo_badges', 'dojo_student_badges',
            'dojo_weekly_summaries', 'dojo_weekly_winners',
        ];
        $existing = array_values(array_filter($tables, fn (string $table): bool => Schema::hasTable($table)));

        if (count($existing) === count($tables)) {
            return;
        }

        $resumeFromWeeklyWinners = count($existing) === count($tables) - 1
            && ! Schema::hasTable('dojo_weekly_winners');
        if ($existing !== [] && ! $resumeFromWeeklyWinners) {
            throw new RuntimeException('A partial Watersprings Dojo schema was found in an unexpected state; no tables were changed.');
        }

        if (! $resumeFromWeeklyWinners) {
            Schema::create('dojo_settings', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->unique()->constrained()->cascadeOnDelete();
                $table->unsignedTinyInteger('week_starts_on')->default(1);
                $table->time('week_starts_at')->default('00:00:00');
                $table->unsignedTinyInteger('week_closes_on')->default(5);
                $table->time('week_closes_at')->default('17:00:00');
                $table->unsignedSmallInteger('minimum_weekly_points')->default(5);
                $table->boolean('prevent_consecutive_wins')->default(false);
                $table->boolean('show_score_publicly')->default(true);
                $table->unsignedSmallInteger('significant_notification_points')->default(10);
                $table->timestamps();
            });

            Schema::create('dojo_categories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->string('name', 140);
                $table->string('group', 20);
                $table->unsignedSmallInteger('default_points');
                $table->text('description')->nullable();
                $table->boolean('active')->default(true);
                $table->boolean('requires_review')->default(false);
                $table->boolean('restricted_to_selected_teachers')->default(false);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->unique(['school_id', 'name']);
                $table->index(['school_id', 'group', 'active']);
            });

            Schema::create('dojo_category_teacher', function (Blueprint $table): void {
                $table->foreignId('dojo_category_id')->constrained()->cascadeOnDelete();
                $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
                $table->primary(['dojo_category_id', 'teacher_id']);
            });

            Schema::create('dojo_awards', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
                $table->foreignId('awarded_by')->constrained('users')->restrictOnDelete();
                $table->foreignId('dojo_category_id')->constrained()->restrictOnDelete();
                $table->foreignId('my_class_id')->constrained('my_classes')->restrictOnDelete();
                $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
                $table->foreignId('semester_id')->nullable()->constrained()->restrictOnDelete();
                $table->foreignId('school_house_id')->nullable()->constrained()->nullOnDelete();
                $table->string('kind', 20)->default('award');
                $table->unsignedSmallInteger('points');
                $table->string('reason', 600);
                $table->string('evidence_path', 1000)->nullable();
                $table->timestamp('awarded_at');
                $table->string('status', 20)->default('approved');
                $table->string('deduplication_key', 64)->unique();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('review_note')->nullable();
                $table->foreignId('corrects_award_id')->nullable()->constrained('dojo_awards')->restrictOnDelete();
                $table->timestamps();
                $table->index(['school_id', 'status', 'awarded_at']);
                $table->index(['student_id', 'academic_year_id', 'semester_id']);
                $table->index(['my_class_id', 'awarded_at', 'status']);
            });

            Schema::create('dojo_point_transactions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('dojo_award_id')->unique()->constrained()->restrictOnDelete();
                $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
                $table->foreignId('dojo_category_id')->constrained()->restrictOnDelete();
                $table->foreignId('my_class_id')->constrained('my_classes')->restrictOnDelete();
                $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
                $table->foreignId('semester_id')->nullable()->constrained()->restrictOnDelete();
                $table->foreignId('school_house_id')->nullable()->constrained()->nullOnDelete();
                $table->integer('points');
                $table->string('group', 20);
                $table->timestamp('occurred_at');
                $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
                $table->foreignId('corrects_transaction_id')->nullable()->constrained('dojo_point_transactions')->restrictOnDelete();
                $table->timestamps();
                $table->index(['student_id', 'occurred_at']);
                $table->index(['my_class_id', 'occurred_at']);
                $table->index(['school_house_id', 'academic_year_id', 'semester_id'], 'dojo_house_ranking_idx');
            });

            Schema::create('dojo_badges', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->string('name', 140);
                $table->string('icon', 80)->default('fa-medal');
                $table->string('colour', 20)->default('#0f766e');
                $table->text('description')->nullable();
                $table->string('group', 20)->nullable();
                $table->unsignedInteger('minimum_points')->nullable();
                $table->boolean('recurring')->default(false);
                $table->boolean('active')->default(true);
                $table->timestamps();
                $table->unique(['school_id', 'name']);
            });

            Schema::create('dojo_student_badges', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('dojo_badge_id')->constrained()->restrictOnDelete();
                $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
                $table->foreignId('academic_year_id')->nullable()->constrained()->restrictOnDelete();
                $table->foreignId('awarded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('source', 30)->default('automatic');
                $table->string('reason', 600)->nullable();
                $table->timestamp('awarded_at');
                $table->string('occurrence_key', 100);
                $table->timestamps();
                $table->unique(['dojo_badge_id', 'student_id', 'occurrence_key'], 'dojo_student_badge_occurrence_unique');
            });

            Schema::create('dojo_weekly_summaries', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
                $table->foreignId('my_class_id')->constrained('my_classes')->restrictOnDelete();
                $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
                $table->foreignId('semester_id')->nullable()->constrained()->restrictOnDelete();
                $table->date('week_start_date');
                $table->dateTime('week_closes_at');
                $table->integer('academic_points')->default(0);
                $table->integer('behaviour_points')->default(0);
                $table->integer('total_points')->default(0);
                $table->unsignedInteger('award_count')->default(0);
                $table->unsignedInteger('rank')->nullable();
                $table->timestamp('calculated_at');
                $table->timestamps();
                $table->unique(['school_id', 'my_class_id', 'student_id', 'week_start_date'], 'dojo_weekly_student_unique');
                $table->index(
                    ['my_class_id', 'week_start_date', 'total_points'],
                    'dojo_weekly_class_points_idx',
                );
            });
        }

        Schema::create('dojo_weekly_winners', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('my_class_id')->constrained('my_classes')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('week_start_date');
            $table->dateTime('week_closes_at');
            $table->foreignId('proposed_student_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('selected_student_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->integer('winning_points')->default(0);
            $table->json('tied_student_ids')->nullable();
            $table->string('status', 24)->default('proposed');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->text('override_reason')->nullable();
            $table->foreignId('student_recognition_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['school_id', 'my_class_id', 'week_start_date'], 'dojo_weekly_class_unique');
            $table->index(['school_id', 'status', 'week_start_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dojo_weekly_winners');
        Schema::dropIfExists('dojo_weekly_summaries');
        Schema::dropIfExists('dojo_student_badges');
        Schema::dropIfExists('dojo_badges');
        Schema::dropIfExists('dojo_point_transactions');
        Schema::dropIfExists('dojo_awards');
        Schema::dropIfExists('dojo_category_teacher');
        Schema::dropIfExists('dojo_categories');
        Schema::dropIfExists('dojo_settings');
    }
};
