<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parent_records', function (Blueprint $table): void {
            $table->boolean('can_consent_events')->default(false)->after('can_view_growth_timeline');
            $table->timestamp('verified_at')->nullable()->after('can_consent_events');
            $table->foreignId('verified_by')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
        });

        DB::table('parent_records')->whereNull('verified_at')->update([
            'verified_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)'),
        ]);

        Schema::create('school_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->string('category', 40)->default('school_event');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->boolean('all_day')->default(false);
            $table->string('location', 180)->nullable();
            $table->json('audiences');
            $table->string('status', 20)->default('draft');
            $table->unsignedInteger('capacity')->nullable();
            $table->boolean('requires_rsvp')->default(true);
            $table->boolean('requires_consent')->default(false);
            $table->boolean('requires_emergency_contact')->default(false);
            $table->dateTime('response_deadline')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['school_id', 'status', 'starts_at'], 'events_school_status_start_idx');
        });

        Schema::create('school_event_classes', function (Blueprint $table): void {
            $table->foreignId('school_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('my_class_id')->constrained()->restrictOnDelete();
            $table->primary(['school_event_id', 'my_class_id'], 'event_class_primary');
        });

        Schema::create('school_event_responses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_record_id')->constrained()->restrictOnDelete();
            $table->foreignId('guardian_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('participation_status', 20)->default('pending');
            $table->string('consent_status', 20)->default('not_required');
            $table->foreignId('consented_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('consented_at')->nullable();
            $table->string('emergency_contact_name', 180)->nullable();
            $table->string('emergency_contact_phone', 50)->nullable();
            $table->string('emergency_contact_relationship', 80)->nullable();
            $table->text('guardian_note')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->string('attendance_status', 20)->nullable();
            $table->foreignId('attendance_confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('attendance_confirmed_at')->nullable();
            $table->timestamps();
            $table->unique(['school_event_id', 'student_record_id'], 'event_student_response_unique');
        });

        Schema::create('school_event_response_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_event_response_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40);
            $table->json('snapshot');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['school_id', 'created_at'], 'event_history_school_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_event_response_histories');
        Schema::dropIfExists('school_event_responses');
        Schema::dropIfExists('school_event_classes');
        Schema::dropIfExists('school_events');
        Schema::table('parent_records', function (Blueprint $table): void {
            $table->dropForeign(['verified_by']);
            $table->dropColumn(['can_consent_events', 'verified_at', 'verified_by']);
        });
    }
};
