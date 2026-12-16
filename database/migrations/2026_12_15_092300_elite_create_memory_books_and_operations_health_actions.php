<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parent_records', function (Blueprint $table): void {
            $table->boolean('can_consent_memory_book')->default(false)->after('can_consent_events');
        });

        Schema::create('memory_book_editions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('edition_type', 20);
            $table->string('title', 180);
            $table->string('slug', 200);
            $table->string('cover_title', 180);
            $table->string('cover_subtitle', 255)->nullable();
            $table->string('cover_layout', 40)->default('classic');
            $table->string('default_page_layout', 40)->default('story');
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('archived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'slug']);
            $table->index(['school_id', 'academic_year_id', 'status'], 'memory_book_edition_status_idx');
        });

        Schema::create('memory_book_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('memory_book_edition_id')->constrained()->cascadeOnDelete();
            $table->string('source_type', 30);
            $table->unsignedBigInteger('source_id');
            $table->string('source_key', 160);
            $table->foreignId('student_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('media_asset_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('headline', 180);
            $table->text('body')->nullable();
            $table->string('caption', 500)->nullable();
            $table->date('source_date')->nullable();
            $table->json('source_snapshot');
            $table->string('editorial_status', 20)->default('candidate');
            $table->string('approval_status', 20)->default('pending');
            $table->boolean('consent_required')->default(false);
            $table->timestamp('consent_revalidated_at')->nullable();
            $table->foreignId('consent_revalidated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('page_number')->nullable();
            $table->string('page_layout', 40)->default('story');
            $table->unsignedInteger('position')->default(0);
            $table->foreignId('selected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('selected_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('editor_note')->nullable();
            $table->timestamps();
            $table->unique(['memory_book_edition_id', 'source_key'], 'memory_book_entry_source_unique');
            $table->index(['memory_book_edition_id', 'editorial_status', 'approval_status'], 'memory_book_entry_workflow_idx');
        });

        Schema::create('memory_book_consents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('memory_book_entry_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('guardian_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 20);
            $table->text('statement');
            $table->timestamp('responded_at');
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->unique(['memory_book_entry_id', 'guardian_id'], 'memory_book_entry_guardian_consent_unique');
        });

        Schema::create('operations_health_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('issue_fingerprint', 64);
            $table->string('issue_type', 60);
            $table->string('action', 30);
            $table->string('outcome', 20)->default('completed');
            $table->text('note')->nullable();
            $table->foreignId('acted_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('acted_at');
            $table->timestamps();
            $table->index(['school_id', 'issue_fingerprint', 'acted_at'], 'operations_health_action_issue_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operations_health_actions');
        Schema::dropIfExists('memory_book_consents');
        Schema::dropIfExists('memory_book_entries');
        Schema::dropIfExists('memory_book_editions');
        Schema::table('parent_records', fn (Blueprint $table) => $table->dropColumn('can_consent_memory_book'));
    }
};
