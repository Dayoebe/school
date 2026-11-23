<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('student_activity_records', 'eligible_house_points')) {
            Schema::table('student_activity_records', fn (Blueprint $table) => $table->dropColumn('eligible_house_points'));
        }
    }

    public function down(): void
    {
        Schema::table('student_activity_records', fn (Blueprint $table) => $table->boolean('eligible_house_points')->default(false));
    }
};
