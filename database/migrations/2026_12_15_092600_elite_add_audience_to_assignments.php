<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $table): void {
            $table->string('audience_type', 20)->default('class')->after('subject_id');
            $table->string('audience_name', 100)->nullable()->after('audience_type');
            $table->index(['school_id', 'audience_type'], 'assignments_school_audience_index');
        });
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table): void {
            $table->dropIndex('assignments_school_audience_index');
            $table->dropColumn(['audience_type', 'audience_name']);
        });
    }
};
