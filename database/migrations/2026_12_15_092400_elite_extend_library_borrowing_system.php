<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_resources', function (Blueprint $table): void {
            $table->text('description')->nullable()->after('author_or_brand');
            $table->string('cover_image_path', 2048)->nullable()->after('description');
            $table->timestamp('archived_at')->nullable()->after('notes');
            $table->foreignId('archived_by')->nullable()->after('archived_at')->constrained('users')->nullOnDelete();
            $table->index(['school_id', 'type', 'archived_at'], 'resources_school_type_archive_index');
        });

        Schema::table('school_resource_loans', function (Blueprint $table): void {
            $table->string('status', 24)->default('borrowed')->after('quantity');
            $table->dateTime('requested_at')->nullable()->after('status');
            $table->dateTime('approved_at')->nullable()->after('requested_at');
            $table->foreignId('approved_by')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
            $table->dateTime('rejected_at')->nullable()->after('approved_by');
            $table->foreignId('rejected_by')->nullable()->after('rejected_at')->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable()->after('rejected_by');
            $table->dateTime('issued_at')->nullable()->change();
            $table->index(['status', 'due_at'], 'resource_loans_status_due_index');
        });

        DB::table('school_resource_loans')->whereNotNull('returned_at')->update(['status' => 'returned']);
        DB::table('school_resource_loans')->whereNull('returned_at')->update(['status' => 'borrowed']);

        Schema::create('library_borrowing_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('maximum_active_books')->default(3);
            $table->unsignedSmallInteger('default_loan_days')->default(14);
            $table->boolean('student_requests_enabled')->default(true);
            $table->boolean('requests_require_approval')->default(true);
            $table->boolean('overdue_notifications_enabled')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('library_loan_notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_resource_loan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recipient_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 40);
            $table->string('deduplication_key')->unique();
            $table->string('title');
            $table->text('message');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['recipient_id', 'read_at', 'created_at'], 'library_notifications_recipient_index');
        });

        $permission = Permission::findOrCreate('request library books', 'web');
        Role::query()->where('name', 'student')->where('guard_name', 'web')->first()?->givePermissionTo($permission);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('library_loan_notifications');
        Schema::dropIfExists('library_borrowing_settings');

        Schema::table('school_resource_loans', function (Blueprint $table): void {
            $table->dropIndex('resource_loans_status_due_index');
            $table->dropForeign(['approved_by']);
            $table->dropForeign(['rejected_by']);
            $table->dropColumn(['status', 'requested_at', 'approved_at', 'approved_by', 'rejected_at', 'rejected_by', 'rejection_reason']);
        });

        Schema::table('school_resources', function (Blueprint $table): void {
            $table->dropIndex('resources_school_type_archive_index');
            $table->dropForeign(['archived_by']);
            $table->dropColumn(['description', 'cover_image_path', 'archived_at', 'archived_by']);
        });

        Permission::query()->where('name', 'request library books')->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
