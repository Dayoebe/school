<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('timetables', function (Blueprint $table) {
            $table->string('status', 20)->default('draft')->after('my_class_id');
            $table->unsignedInteger('revision')->default(1)->after('status');
            $table->json('generation_settings')->nullable()->after('revision');
            $table->json('validation_report')->nullable()->after('generation_settings');
            $table->timestamp('published_at')->nullable()->after('validation_report');
            $table->foreignId('published_by')->nullable()->after('published_at');
            $table->index(['semester_id', 'status'], 'tt_sem_status_idx');
            $table->foreign('published_by', 'tt_publisher_fk')->references('id')->on('users')->nullOnDelete();
        });
        DB::table('timetables')->update(['status' => 'published', 'published_at' => now()]);

        Schema::table('timetable_time_slot_weekday', function (Blueprint $table) {
            $table->foreignId('teacher_id')->nullable()->after('timetable_time_slot_weekdayable_type');
            $table->boolean('is_locked')->default(false)->after('teacher_id');
            $table->string('source', 20)->default('manual')->after('is_locked');
            $table->uuid('block_uuid')->nullable()->after('source');
            $table->index(['teacher_id', 'weekday_id'], 'tt_cell_teacher_day_idx');
            $table->foreign('teacher_id', 'tt_cell_teacher_fk')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('timetable_subject_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id');
            $table->foreignId('semester_id');
            $table->foreignId('my_class_id');
            $table->foreignId('subject_id');
            $table->unsignedSmallInteger('weekly_periods')->default(0);
            $table->boolean('is_core')->default(false);
            $table->boolean('morning_priority')->default(false);
            $table->boolean('allow_double')->default(false);
            $table->unsignedSmallInteger('preferred_double_blocks')->default(0);
            $table->unsignedSmallInteger('max_per_day')->default(2);
            $table->json('avoid_weekday_ids')->nullable();
            $table->timestamps();
            $table->unique(['semester_id', 'my_class_id', 'subject_id'], 'tt_pref_unique');
            $table->index(['school_id', 'my_class_id'], 'tt_pref_school_class_idx');
            $table->foreign('school_id', 'tt_pref_school_fk')->references('id')->on('schools')->cascadeOnDelete();
            $table->foreign('semester_id', 'tt_pref_sem_fk')->references('id')->on('semesters')->cascadeOnDelete();
            $table->foreign('my_class_id', 'tt_pref_class_fk')->references('id')->on('my_classes')->cascadeOnDelete();
            $table->foreign('subject_id', 'tt_pref_subject_fk')->references('id')->on('subjects')->cascadeOnDelete();
        });

        Schema::create('teacher_timetable_availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id');
            $table->foreignId('teacher_id');
            $table->foreignId('weekday_id');
            $table->time('available_from')->nullable();
            $table->time('available_until')->nullable();
            $table->boolean('is_available')->default(true);
            $table->timestamps();
            $table->unique(['school_id', 'teacher_id', 'weekday_id'], 'tt_avail_unique');
            $table->foreign('school_id', 'tt_avail_school_fk')->references('id')->on('schools')->cascadeOnDelete();
            $table->foreign('teacher_id', 'tt_avail_teacher_fk')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('weekday_id', 'tt_avail_day_fk')->references('id')->on('weekdays')->cascadeOnDelete();
        });

        Schema::create('timetable_generation_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id');
            $table->foreignId('timetable_id');
            $table->foreignId('my_class_id');
            $table->foreignId('semester_id');
            $table->foreignId('created_by')->nullable();
            $table->string('mode', 30);
            $table->string('status', 30)->default('preview');
            $table->unsignedInteger('base_revision');
            $table->json('settings')->nullable();
            $table->json('proposed_cells')->nullable();
            $table->json('validation_report')->nullable();
            $table->json('previous_cells')->nullable();
            $table->timestamps();
            $table->index(['timetable_id', 'created_at'], 'tt_run_timetable_idx');
            $table->foreign('school_id', 'tt_run_school_fk')->references('id')->on('schools')->cascadeOnDelete();
            $table->foreign('timetable_id', 'tt_run_timetable_fk')->references('id')->on('timetables')->cascadeOnDelete();
            $table->foreign('my_class_id', 'tt_run_class_fk')->references('id')->on('my_classes')->cascadeOnDelete();
            $table->foreign('semester_id', 'tt_run_sem_fk')->references('id')->on('semesters')->cascadeOnDelete();
            $table->foreign('created_by', 'tt_run_user_fk')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_generation_runs');
        Schema::dropIfExists('teacher_timetable_availabilities');
        Schema::dropIfExists('timetable_subject_preferences');

        Schema::table('timetable_time_slot_weekday', function (Blueprint $table) {
            $table->dropForeign('tt_cell_teacher_fk');
            $table->dropIndex('tt_cell_teacher_day_idx');
            $table->dropColumn(['teacher_id', 'is_locked', 'source', 'block_uuid']);
        });

        Schema::table('timetables', function (Blueprint $table) {
            $table->dropForeign('tt_publisher_fk');
            $table->dropIndex('tt_sem_status_idx');
            $table->dropColumn(['status', 'revision', 'generation_settings', 'validation_report', 'published_at', 'published_by']);
        });
    }
};
