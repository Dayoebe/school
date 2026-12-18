<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var array<string, callable(Blueprint): void> */
    private array $columns;

    public function __construct()
    {
        $this->columns = [
            'academic_year_id' => fn (Blueprint $table) => $table->foreignId('academic_year_id')->nullable(),
            'my_class_id' => fn (Blueprint $table) => $table->foreignId('my_class_id')->nullable(),
            'teacher_id' => fn (Blueprint $table) => $table->foreignId('teacher_id')->nullable(),
            'overview' => fn (Blueprint $table) => $table->text('overview')->nullable(),
            'aims' => fn (Blueprint $table) => $table->text('aims')->nullable(),
            'learning_outcomes' => fn (Blueprint $table) => $table->text('learning_outcomes')->nullable(),
            'scope_and_sequence' => fn (Blueprint $table) => $table->longText('scope_and_sequence')->nullable(),
            'prerequisites' => fn (Blueprint $table) => $table->text('prerequisites')->nullable(),
            'teaching_methodology' => fn (Blueprint $table) => $table->text('teaching_methodology')->nullable(),
            'assessment_plan' => fn (Blueprint $table) => $table->text('assessment_plan')->nullable(),
            'learning_resources' => fn (Blueprint $table) => $table->text('learning_resources')->nullable(),
            'differentiation' => fn (Blueprint $table) => $table->text('differentiation')->nullable(),
            'cross_curricular_links' => fn (Blueprint $table) => $table->text('cross_curricular_links')->nullable(),
            'homework_policy' => fn (Blueprint $table) => $table->text('homework_policy')->nullable(),
            'references' => fn (Blueprint $table) => $table->text('references')->nullable(),
            'is_published' => fn (Blueprint $table) => $table->boolean('is_published')->default(false),
            'published_at' => fn (Blueprint $table) => $table->timestamp('published_at')->nullable(),
        ];
    }

    public function up(): void
    {
        if (! Schema::hasTable('syllabi')) {
            return;
        }

        if (Schema::hasColumn('syllabi', 'file')) {
            DB::statement('ALTER TABLE syllabi MODIFY file VARCHAR(255) NULL');
        }

        foreach ($this->columns as $column => $definition) {
            if (Schema::hasColumn('syllabi', $column)) {
                continue;
            }

            Schema::table('syllabi', $definition);
        }

        $indexes = collect(Schema::getIndexes('syllabi'))->pluck('name');
        if (! $indexes->contains('syllabi_period_class_idx')) {
            Schema::table('syllabi', function (Blueprint $table): void {
                $table->index(
                    ['academic_year_id', 'semester_id', 'my_class_id'],
                    'syllabi_period_class_idx'
                );
            });
        }
    }

    public function down(): void
    {
        // This migration repairs a legacy table in place. Retain curriculum
        // content on rollback rather than destructively dropping shared data.
    }
};
