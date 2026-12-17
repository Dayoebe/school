<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_lifecycle_history_repairs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_record_id');
            $table->unsignedBigInteger('academic_year_id');
            $table->unsignedBigInteger('promotion_id');
            $table->unsignedBigInteger('lifecycle_class_id');
            $table->unsignedBigInteger('restored_class_id');
            $table->unsignedBigInteger('lifecycle_section_id')->nullable();
            $table->unsignedBigInteger('restored_section_id')->nullable();
            $table->unsignedBigInteger('base_class_id_before')->nullable();
            $table->unsignedBigInteger('base_section_id_before')->nullable();
            $table->boolean('status_created')->default(false);
            $table->timestamps();

            $table->unique(
                ['student_record_id', 'academic_year_id'],
                'student_lifecycle_repair_student_year_unique'
            );
        });

        $lifecycleClasses = DB::table('my_classes')
            ->get(['id', 'name'])
            ->mapWithKeys(function ($class) {
                $status = $this->lifecycleStatus($class->name);

                return $status ? [(int) $class->id => $status] : [];
            });

        if ($lifecycleClasses->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($lifecycleClasses) {
            $promotions = DB::table('promotions')
                ->whereIn('new_class_id', $lifecycleClasses->keys())
                ->orderBy('id')
                ->get();

            foreach ($promotions as $promotion) {
                $snapshots = json_decode((string) $promotion->student_snapshots, true);

                if (! is_array($snapshots)) {
                    continue;
                }

                foreach ($snapshots as $snapshot) {
                    $studentRecordId = (int) ($snapshot['student_record_id'] ?? 0);
                    $restoredClassId = (int) ($snapshot['previous_target_class_id'] ?? 0);
                    $restoredSectionId = $snapshot['previous_target_section_id'] ?? null;

                    if (! $studentRecordId || ! $restoredClassId) {
                        continue;
                    }

                    $placement = DB::table('academic_year_student_record')
                        ->where('student_record_id', $studentRecordId)
                        ->where('academic_year_id', $promotion->academic_year_id)
                        ->lockForUpdate()
                        ->first();

                    if (! $placement || (int) $placement->my_class_id !== (int) $promotion->new_class_id) {
                        continue;
                    }

                    $studentRecord = DB::table('student_records')
                        ->where('id', $studentRecordId)
                        ->lockForUpdate()
                        ->first();

                    $statusAlreadyExisted = DB::table('student_period_statuses')
                        ->where('student_record_id', $studentRecordId)
                        ->where('academic_year_id', $promotion->academic_year_id)
                        ->exists();

                    DB::table('student_lifecycle_history_repairs')->insert([
                        'student_record_id' => $studentRecordId,
                        'academic_year_id' => $promotion->academic_year_id,
                        'promotion_id' => $promotion->id,
                        'lifecycle_class_id' => $promotion->new_class_id,
                        'restored_class_id' => $restoredClassId,
                        'lifecycle_section_id' => $placement->section_id,
                        'restored_section_id' => $restoredSectionId,
                        'base_class_id_before' => $studentRecord?->my_class_id,
                        'base_section_id_before' => $studentRecord?->section_id,
                        'status_created' => ! $statusAlreadyExisted && $lifecycleClasses[$promotion->new_class_id] !== 'alumni',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    DB::table('academic_year_student_record')
                        ->where('student_record_id', $studentRecordId)
                        ->where('academic_year_id', $promotion->academic_year_id)
                        ->update([
                            'my_class_id' => $restoredClassId,
                            'section_id' => $restoredSectionId,
                            'updated_at' => now(),
                        ]);

                    if ($studentRecord && (int) $studentRecord->my_class_id === (int) $promotion->new_class_id) {
                        DB::table('student_records')
                            ->where('id', $studentRecordId)
                            ->update([
                                'my_class_id' => $restoredClassId,
                                'section_id' => $restoredSectionId,
                                'updated_at' => now(),
                            ]);
                    }

                    $status = $lifecycleClasses[$promotion->new_class_id];

                    if ($status !== 'alumni') {
                        DB::table('student_period_statuses')->updateOrInsert(
                            [
                                'student_record_id' => $studentRecordId,
                                'academic_year_id' => $promotion->academic_year_id,
                            ],
                            [
                                'school_id' => $promotion->school_id,
                                'semester_id' => null,
                                'status' => $status,
                                'reason' => 'Converted from legacy lifecycle class placement.',
                                'notes' => 'Original academic class restored from promotion snapshot #'.$promotion->id.'.',
                                'recorded_by' => null,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]
                        );
                    }
                }
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('student_lifecycle_history_repairs')) {
            return;
        }

        DB::transaction(function () {
            DB::table('student_lifecycle_history_repairs')
                ->orderByDesc('id')
                ->get()
                ->each(function ($repair) {
                    DB::table('academic_year_student_record')
                        ->where('student_record_id', $repair->student_record_id)
                        ->where('academic_year_id', $repair->academic_year_id)
                        ->where('my_class_id', $repair->restored_class_id)
                        ->update([
                            'my_class_id' => $repair->lifecycle_class_id,
                            'section_id' => $repair->lifecycle_section_id,
                            'updated_at' => now(),
                        ]);

                    DB::table('student_records')
                        ->where('id', $repair->student_record_id)
                        ->where('my_class_id', $repair->restored_class_id)
                        ->update([
                            'my_class_id' => $repair->base_class_id_before,
                            'section_id' => $repair->base_section_id_before,
                            'updated_at' => now(),
                        ]);

                    if ($repair->status_created) {
                        DB::table('student_period_statuses')
                            ->where('student_record_id', $repair->student_record_id)
                            ->where('academic_year_id', $repair->academic_year_id)
                            ->where('notes', 'Original academic class restored from promotion snapshot #'.$repair->promotion_id.'.')
                            ->delete();
                    }
                });
        });

        Schema::drop('student_lifecycle_history_repairs');
    }

    private function lifecycleStatus(?string $name): ?string
    {
        $normalized = preg_replace('/[^A-Z0-9]/', '', strtoupper(trim((string) $name))) ?? '';

        if (str_starts_with($normalized, 'ALUMNI')) {
            return 'alumni';
        }

        return match ($normalized) {
            'DROPOUT', 'WITHDRAWN' => 'withdrawn',
            'EXPEL', 'EXPELLED' => 'expelled',
            'TRANSFER', 'TRANSFERRED' => 'transferred',
            default => null,
        };
    }
};
