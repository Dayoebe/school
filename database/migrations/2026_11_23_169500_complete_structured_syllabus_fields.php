<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('syllabi', function (Blueprint $table): void {
            $table->text('prerequisites')->nullable()->after('scope_and_sequence');
            $table->text('teaching_methodology')->nullable()->after('prerequisites');
            $table->text('assessment_plan')->nullable()->after('teaching_methodology');
            $table->text('differentiation')->nullable()->after('learning_resources');
            $table->text('cross_curricular_links')->nullable()->after('differentiation');
            $table->text('homework_policy')->nullable()->after('cross_curricular_links');
            $table->text('references')->nullable()->after('homework_policy');
        });
    }

    public function down(): void
    {
        Schema::table('syllabi', fn (Blueprint $table) => $table->dropColumn([
            'prerequisites', 'teaching_methodology', 'assessment_plan', 'differentiation',
            'cross_curricular_links', 'homework_policy', 'references',
        ]));
    }
};
