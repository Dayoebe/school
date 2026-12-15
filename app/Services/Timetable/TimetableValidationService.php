<?php

namespace App\Services\Timetable;

use App\Models\Subject;
use App\Models\TeacherTimetableAvailability;
use App\Models\Timetable;
use App\Models\TimetableSubjectPreference;
use Illuminate\Support\Facades\DB;

class TimetableValidationService
{
    public function validate(Timetable $timetable, array $cells, array $settings = []): array
    {
        $errors = [];
        $warnings = [];
        $suggestions = [];
        $checkAllocations = $settings['check_allocations'] ?? true;
        $policy = $settings['subject_clash_policy'] ?? 'same_year';

        $timetable->loadMissing(['timeSlots', 'myClass.classGroup']);
        $schoolId = (int) $timetable->myClass->classGroup->school_id;
        $slotMap = $timetable->timeSlots->keyBy('id');
        $subjectIds = DB::table('class_subject')
            ->where('school_id', $schoolId)
            ->where('my_class_id', $timetable->my_class_id)
            ->pluck('subject_id')->map(fn ($id) => (int) $id)->all();
        $subjectSet = array_fill_keys($subjectIds, true);
        $teacherAssignments = DB::table('subject_teacher')
            ->where('school_id', $schoolId)
            ->whereIn('subject_id', $subjectIds)
            ->get()
            ->groupBy(fn ($row) => $row->subject_id.'|'.$row->user_id);
        $availability = TeacherTimetableAvailability::query()
            ->where('school_id', $schoolId)
            ->get()->keyBy(fn ($row) => $row->teacher_id.'|'.$row->weekday_id);
        $references = $this->referenceCells($timetable, $schoolId);
        $this->detectReferenceConflicts($references, $policy, $warnings);
        $classYear = $this->yearKey((string) $timetable->myClass->name);
        $seen = [];
        $teacherSeen = [];
        $subjectDayCounts = [];

        foreach ($cells as $index => $cell) {
            $slotId = (int) ($cell['slot_id'] ?? 0);
            $weekdayId = (int) ($cell['weekday_id'] ?? 0);
            $subjectId = (int) ($cell['subject_id'] ?? 0);
            $teacherId = (int) ($cell['teacher_id'] ?? 0);
            $slot = $slotMap->get($slotId);
            $location = ['index' => $index, 'slot_id' => $slotId, 'weekday_id' => $weekdayId];
            $key = $weekdayId.'|'.$slotId;

            if (! $slot || $slot->is_break) {
                $errors[] = $this->issue('invalid_period', 'The allocation uses an invalid or break period.', $location);

                continue;
            }
            if (isset($seen[$key])) {
                $errors[] = $this->issue('duplicate_cell', 'More than one allocation occupies the same timetable cell.', $location);

                continue;
            }
            $seen[$key] = true;

            if (! isset($subjectSet[$subjectId])) {
                $errors[] = $this->issue('invalid_class_subject', 'The selected subject is not assigned to this class.', $location);

                continue;
            }
            if ($teacherId <= 0) {
                $errors[] = $this->issue('missing_teacher', 'No eligible teacher is assigned to this subject allocation.', $location);

                continue;
            }

            $assignment = $teacherAssignments->get($subjectId.'|'.$teacherId, collect())
                ->first(fn ($row) => (bool) $row->is_general || (int) $row->my_class_id === (int) $timetable->my_class_id);
            if (! $assignment) {
                $errors[] = $this->issue('invalid_teacher_subject', 'The selected teacher is not assigned to this subject and class.', $location);

                continue;
            }

            $availabilityRow = $availability->get($teacherId.'|'.$weekdayId);
            if ($availabilityRow && (! $availabilityRow->is_available
                || ($availabilityRow->available_from && $slot->start_time < substr($availabilityRow->available_from, 0, 5))
                || ($availabilityRow->available_until && $slot->stop_time > substr($availabilityRow->available_until, 0, 5)))) {
                $errors[] = $this->issue('teacher_unavailable', 'The selected teacher is unavailable during this period.', $location);
            }

            $teacherKey = $teacherId.'|'.$weekdayId.'|'.$slotId;
            if (isset($teacherSeen[$teacherKey])) {
                $errors[] = $this->issue('teacher_double_booked', 'The teacher is allocated more than once during this period.', $location);
            }
            $teacherSeen[$teacherKey] = true;

            foreach ($references as $reference) {
                if ((int) $reference->weekday_id !== $weekdayId || ! $this->overlaps($slot, $reference)) {
                    continue;
                }
                if ((int) $reference->teacher_id === $teacherId) {
                    $errors[] = $this->issue('teacher_double_booked', sprintf(
                        '%s is already assigned to %s during this period.',
                        $reference->teacher_name ?: 'This teacher',
                        $reference->class_name
                    ), $location);
                }
                if ($policy !== 'off' && (int) $reference->subject_id === $subjectId
                    && ($policy === 'all_school' || ($classYear && $classYear === $this->yearKey((string) $reference->class_name)))) {
                    $errors[] = $this->issue('parallel_subject_clash', sprintf(
                        '%s is already scheduled for %s during this period.',
                        $reference->subject_name,
                        $reference->class_name
                    ), $location);
                }
            }

            $subjectDayCounts[$subjectId][$weekdayId] = ($subjectDayCounts[$subjectId][$weekdayId] ?? 0) + 1;
        }

        $preferences = TimetableSubjectPreference::query()
            ->where('school_id', $schoolId)
            ->where('semester_id', $timetable->semester_id)
            ->where('my_class_id', $timetable->my_class_id)
            ->with('subject:id,name')
            ->get();
        $scheduledCounts = collect($cells)->groupBy('subject_id')->map->count();
        $allocationSummary = [];

        foreach ($preferences as $preference) {
            $scheduled = (int) ($scheduledCounts[$preference->subject_id] ?? 0);
            $remaining = max(0, $preference->weekly_periods - $scheduled);
            $allocationSummary[] = [
                'subject_id' => $preference->subject_id,
                'subject' => $preference->subject?->name ?: 'Subject #'.$preference->subject_id,
                'required' => $preference->weekly_periods,
                'scheduled' => $scheduled,
                'remaining' => $remaining,
            ];
            if ($scheduled > (int) $preference->weekly_periods) {
                $errors[] = $this->issue('weekly_allocation_exceeded', sprintf(
                    '%s is scheduled %d times but its weekly allocation is %d.',
                    $preference->subject?->name ?: 'This subject',
                    $scheduled,
                    $preference->weekly_periods
                ));
            } elseif ($checkAllocations && $scheduled !== (int) $preference->weekly_periods) {
                $errors[] = $this->issue('weekly_allocation_incomplete', sprintf(
                    '%s requires %d periods; %d are scheduled and %d remain.',
                    $preference->subject?->name ?: 'This subject',
                    $preference->weekly_periods,
                    $scheduled,
                    $remaining
                ));
            }
            foreach (($subjectDayCounts[$preference->subject_id] ?? []) as $count) {
                if ($count > max(1, (int) $preference->max_per_day)) {
                    $warnings[] = $this->issue('daily_subject_load', sprintf(
                        '%s appears %d times in one day.', $preference->subject?->name ?: 'A subject', $count
                    ));
                }
            }
        }

        $this->validateDoubleBlocks($cells, $slotMap, $errors);

        if ($checkAllocations && $preferences->where('weekly_periods', '>', 0)->isEmpty()) {
            $errors[] = $this->issue('missing_weekly_allocations', 'Configure at least one weekly subject allocation before generating or publishing.');
        }
        if (empty($errors) && $checkAllocations) {
            $suggestions[] = $this->issue('ready_to_publish', 'All mandatory timetable rules and weekly allocations are satisfied.');
        }

        return [
            'valid' => empty($errors),
            'errors' => $this->uniqueIssues($errors),
            'warnings' => $this->uniqueIssues($warnings),
            'suggestions' => $suggestions,
            'allocations' => $allocationSummary,
        ];
    }

    public function currentCells(Timetable $timetable): array
    {
        return DB::table('timetable_time_slot_weekday as cell')
            ->join('timetable_time_slots as slot', 'slot.id', '=', 'cell.timetable_time_slot_id')
            ->where('slot.timetable_id', $timetable->id)
            ->where('cell.timetable_time_slot_weekdayable_type', Subject::class)
            ->orderBy('cell.weekday_id')->orderBy('slot.sort_order')
            ->get()->map(fn ($cell) => [
                'slot_id' => (int) $cell->timetable_time_slot_id,
                'weekday_id' => (int) $cell->weekday_id,
                'subject_id' => (int) $cell->timetable_time_slot_weekdayable_id,
                'teacher_id' => $cell->teacher_id ? (int) $cell->teacher_id : null,
                'is_locked' => (bool) $cell->is_locked,
                'source' => $cell->source ?: 'manual',
                'block_uuid' => $cell->block_uuid,
            ])->all();
    }

    protected function referenceCells(Timetable $timetable, int $schoolId)
    {
        return DB::table('timetable_time_slot_weekday as cell')
            ->join('timetable_time_slots as slot', 'slot.id', '=', 'cell.timetable_time_slot_id')
            ->join('timetables as timetable', 'timetable.id', '=', 'slot.timetable_id')
            ->join('my_classes as class', 'class.id', '=', 'timetable.my_class_id')
            ->join('class_groups as class_group', 'class_group.id', '=', 'class.class_group_id')
            ->leftJoin('users as teacher', 'teacher.id', '=', 'cell.teacher_id')
            ->leftJoin('subjects as subject', function ($join) {
                $join->on('subject.id', '=', 'cell.timetable_time_slot_weekdayable_id')
                    ->where('cell.timetable_time_slot_weekdayable_type', '=', Subject::class);
            })
            ->where('class_group.school_id', $schoolId)
            ->where('timetable.semester_id', $timetable->semester_id)
            ->where('timetable.id', '!=', $timetable->id)
            ->whereIn('timetable.status', ['draft', 'published'])
            ->select('cell.weekday_id', 'cell.teacher_id', 'slot.start_time', 'slot.stop_time',
                'timetable.my_class_id', 'class.name as class_name', 'subject.id as subject_id',
                'subject.name as subject_name', 'teacher.name as teacher_name')
            ->get();
    }

    protected function validateDoubleBlocks(array $cells, $slotMap, array &$errors): void
    {
        foreach (collect($cells)->filter(fn ($cell) => ! empty($cell['block_uuid']))->groupBy('block_uuid') as $block) {
            if ($block->count() !== 2 || $block->pluck('weekday_id')->unique()->count() !== 1
                || $block->pluck('subject_id')->unique()->count() !== 1) {
                $errors[] = $this->issue('invalid_double_block', 'A double-period block must contain exactly two adjacent periods for one subject.');

                continue;
            }
            $slots = $block->map(fn ($cell) => $slotMap->get((int) $cell['slot_id']))->filter()->sortBy('sort_order')->values();
            if ($slots->count() !== 2 || $slots[0]->stop_time !== $slots[1]->start_time) {
                $errors[] = $this->issue('non_adjacent_double_block', 'A configured double period is separated by another period or a break.');
            }
        }
    }

    protected function detectReferenceConflicts($references, string $policy, array &$warnings): void
    {
        $count = $references->count();
        for ($leftIndex = 0; $leftIndex < $count; $leftIndex++) {
            for ($rightIndex = $leftIndex + 1; $rightIndex < $count; $rightIndex++) {
                $left = $references[$leftIndex];
                $right = $references[$rightIndex];
                if ((int) $left->my_class_id === (int) $right->my_class_id
                    || (int) $left->weekday_id !== (int) $right->weekday_id
                    || ! ($left->start_time < $right->stop_time && $left->stop_time > $right->start_time)) {
                    continue;
                }
                if ($left->teacher_id && (int) $left->teacher_id === (int) $right->teacher_id) {
                    $warnings[] = $this->issue('existing_teacher_conflict', sprintf(
                        'Pre-existing conflict: %s is scheduled for both %s and %s at the same time.',
                        $left->teacher_name ?: 'A teacher', $left->class_name, $right->class_name
                    ));
                }
                if ($policy !== 'off' && $left->subject_id && (int) $left->subject_id === (int) $right->subject_id
                    && ($policy === 'all_school' || ($this->yearKey((string) $left->class_name)
                        && $this->yearKey((string) $left->class_name) === $this->yearKey((string) $right->class_name)))) {
                    $warnings[] = $this->issue('existing_subject_conflict', sprintf(
                        'Pre-existing conflict: %s is scheduled for both %s and %s at the same time.',
                        $left->subject_name, $left->class_name, $right->class_name
                    ));
                }
            }
        }
    }

    protected function overlaps($slot, $other): bool
    {
        return $slot->start_time < substr($other->stop_time, 0, 5)
            && $slot->stop_time > substr($other->start_time, 0, 5);
    }

    protected function yearKey(string $name): ?string
    {
        return preg_match('/\byear\s*(\d+)\b/i', $name, $matches) ? 'year-'.(int) $matches[1] : null;
    }

    protected function issue(string $code, string $message, array $context = []): array
    {
        return compact('code', 'message') + $context;
    }

    protected function uniqueIssues(array $issues): array
    {
        return collect($issues)->unique(fn ($issue) => $issue['code'].'|'.$issue['message'].'|'.($issue['slot_id'] ?? '').'|'.($issue['weekday_id'] ?? ''))->values()->all();
    }
}
