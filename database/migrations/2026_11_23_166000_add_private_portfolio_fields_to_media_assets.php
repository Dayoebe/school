<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_assets', function (Blueprint $table): void {
            $table->foreignId('subject_user_id')->nullable()->after('school_id')->constrained('users')->nullOnDelete();
            $table->string('visibility', 24)->default('public')->after('usage_area');
            $table->string('original_name')->nullable()->after('alt_text');
            $table->string('checksum_sha256', 64)->nullable()->after('file_size');
            $table->index(['school_id', 'visibility'], 'media_assets_school_visibility_index');
            $table->index(['subject_user_id', 'visibility'], 'media_assets_subject_visibility_index');
        });
    }

    public function down(): void
    {
        Schema::table('media_assets', function (Blueprint $table): void {
            $table->dropIndex('media_assets_school_visibility_index');
            $table->dropIndex('media_assets_subject_visibility_index');
            $table->dropConstrainedForeignId('subject_user_id');
            $table->dropColumn(['visibility', 'original_name', 'checksum_sha256']);
        });
    }
};
