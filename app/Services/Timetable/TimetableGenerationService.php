<?php

namespace App\Services\Timetable;

use App\Models\Subject;
use App\Models\TeacherTimetableAvailability;
use App\Models\Timetable;
use App\Models\TimetableSubjectPreference;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TimetableGenerationService
{
    protected int $nodes = 0;

    protected int $limit = 2500;

    protected array $best = [];

    protected array $context = [];

    public function __construct(protected TimetableValidationService $validator) {}

    public function generate(Timetable $timetable, string $mode, array $settings = []): array
    {
        if (! in_array($mode, ['replace', 'preserve_locked', 'fill_empty'], true)) {
            throw new \InvalidArgumentException('Choose a valid regeneration mode.');
        }

        $this->nodes = 0;
        $this->best = [];
        $this->limit = max(100, min(10000, (int) ($settings['search_limit'] ?? 2500)));
        $timetable->loadMissing(['timeSlots', 'myClass.classGroup']);
        $schoolId = (int) $timetable->myClass->classGroup->school_id;
        $preferences = TimetableSubjectPreference::query()
            ->where('school_id', $schoolId)
            ->where('semester_id', $timetable->semester_id)
            ->where('my_class_id', $timetable->my_class_id)
            ->where('weekly_periods', '>', 0)
            ->with('subject:id,name')
            ->get();
        $allCurrent = $this->allCurrentCells($timetable);
        $fixedRows = match ($mode) {
            'preserve_locked' => $allCurrent->where('is_locked', true),
            'fill_empty' => $allCurrent,
            default => collect(),
        };
        $fixedSubjects = $fixedRows->where('record_type', Subject::class)->map(fn ($cell) => $this->proposalCell($cell))->values()->all();
        $fixedOccupancy = $fixedRows->mapWithKeys(fn ($cell) => [$cell->weekday_id.'|'.$cell->slot_id => true])->all();
        $fixedCounts = collect($fixedSubjects)->groupBy('subject_id')->map->count()->all();
        $tasks = [];
        $preflight = [];

        foreach ($preferences as $preference) {
            $remaining = max(0, (int) $preference->weekly_periods - (int) ($fixedCounts[$preference->subject_id] ?? 0));
            $teachers = $this->eligibleTeacherIds($schoolId, (int) $timetable->my_class_id, (int) $preference->subject_id);
            if (empty($teachers) && $remaining > 0) {
                $preflight[] = [
                    'subject_id' => $preference->subject_id,
                    'subject' => $preference->subject?->name ?: 'Subject #'.$preference->subject_id,
                    'required' => (int) $preference->weekly_periods,
                    'scheduled' => (int) ($fixedCounts[$preference->subject_id] ?? 0),
                    'remaining' => $remaining,
                    'reason' => 'No eligible teacher is assigned to this subject and class.',
                ];
            }
            $doubleBlocks = $preference->allow_double
                ? min((int) $preference->preferred_double_blocks, intdiv($remaining, 2)) : 0;
            for ($i = 0; $i < $doubleBlocks; $i++) {
                $tasks[] = $this->task($preference, $teachers, 2);
                $remaining -= 2;
            }
            while ($remaining-- > 0) {
                $tasks[] = $this->task($preference, $teachers, 1);
            }
        }

        if (($settings['morning_priority'] ?? true) === false) {
            foreach ($tasks as &$task) {
                $task['morning_priority'] = false;
            }
            unset($task);
        }

        usort($tasks, fn ($a, $b) => [$a['teacher_count'], -$a['size'], -$a['required']]
            <=> [$b['teacher_count'], -$b['size'], -$b['required']]);
        $this->context = $this->buildContext($timetable, $settings, $fixedOccupancy);
        $this->best = $fixedSubjects;
        $this->search($tasks, 0, $fixedSubjects, $fixedOccupancy, $this->dailyCounts($fixedSubjects));

        $validation = $this->validator->validate($timetable, $this->best, $settings + ['check_allocations' => true]);
        $scheduledCounts = collect($this->best)->groupBy('subject_id')->map->count();
        $unscheduled = $preferences->map(function ($preference) use ($scheduledCounts, $preflight) {
            $scheduled = (int) ($scheduledCounts[$preference->subject_id] ?? 0);
            $remaining = max(0, (int) $preference->weekly_periods - $scheduled);
            if ($remaining === 0) {
                return null;
            }
            $known = collect($preflight)->firstWhere('subject_id', $preference->subject_id);

            return [
                'subject_id' => $preference->subject_id,
                'subject' => $preference->subject?->name ?: 'Subject #'.$preference->subject_id,
                'required' => (int) $preference->weekly_periods,
                'scheduled' => $scheduled,
                'remaining' => $remaining,
                'reason' => $known['reason'] ?? ($this->nodes >= $this->limit
                    ? 'The safe search limit was reached before a valid placement was found.'
                    : 'No remaining period satisfies all teacher, availability, clash, lock and subject rules.'),
            ];
        })->filter()->values()->all();

        return [
            'cells' => $this->best,
            'validation' => $validation,
            'unscheduled' => $unscheduled,
            'complete' => empty($unscheduled) && $validation['valid'],
            'nodes_examined' => $this->nodes,
            'search_limited' => $this->nodes >= $this->limit,
        ];
    }

    public function suggestions(Timetable $timetable, int $weekdayId, int $slotId, array $settings = []): array
    {
        $timetable->loadMissing(['timeSlots', 'myClass.classGroup']);
        $slot = $timetable->timeSlots->firstWhere('id', $slotId);
        if (! $slot || $slot->is_break) {
            return [];
        }

        $schoolId = (int) $timetable->myClass->classGroup->school_id;
        $current = $this->validator->currentCells($timetable);
        $counts = collect($current)->groupBy('subject_id')->map->count();
        $this->context = $this->buildContext($timetable, $settings, []);
        $preferences = TimetableSubjectPreference::query()
            ->where('school_id', $schoolId)->where('semester_id', $timetable->semester_id)
            ->where('my_class_id', $timetable->my_class_id)->where('weekly_periods', '>', 0)
            ->with('subject:id,name')->get();
        $suggestions = [];

        foreach ($preferences as $preference) {
            $remaining = (int) $preference->weekly_periods - (int) ($counts[$preference->subject_id] ?? 0);
            if ($remaining <= 0) {
                continue;
            }
            foreach ($this->eligibleTeacherIds($schoolId, (int) $timetable->my_class_id, (int) $preference->subject_id) as $teacherId) {
                $candidate = [[
                    'slot_id' => $slotId, 'weekday_id' => $weekdayId,
                    'subject_id' => (int) $preference->subject_id, 'teacher_id' => $teacherId,
                ]];
                if (! $this->canPlace($candidate, $current, [], $preference->toArray())) {
                    continue;
                }
                $teacherName = DB::table('users')->where('id', $teacherId)->value('name');
                $reason = $preference->morning_priority && $slot->sort_order <= 3
                    ? 'Core or morning-priority subject with allocation remaining.'
                    : 'Allocation remains and all mandatory constraints pass.';
                $suggestions[] = [
                    'subject_id' => (int) $preference->subject_id,
                    'subject' => $preference->subject?->name,
                    'teacher_id' => $teacherId,
                    'teacher' => $teacherName,
                    'remaining' => $remaining,
                    'reason' => $reason,
                    'score' => ($preference->is_core ? 30 : 0) + ($preference->morning_priority && $slot->sort_order <= 3 ? 30 : 0),
                ];
            }
        }

        return collect($suggestions)->sortByDesc('score')->take(8)->values()->all();
    }

    protected function search(array $tasks, int $index, array $placements, array $occupancy, array $daily): void
    {
        if ($this->nodes++ >= $this->limit) {
            return;
        }
        if (count($placements) > count($this->best)) {
            $this->best = $placements;
        }
        if ($index >= count($tasks)) {
            return;
        }

        $task = $tasks[$index];
        foreach ($this->candidates($task, $occupancy, $daily) as $candidate) {
            if (! $this->canPlace($candidate, $placements, $occupancy, $task)) {
                continue;
            }
            $nextPlacements = $placements;
            $nextOccupancy = $occupancy;
            $nextDaily = $daily;
            $blockUuid = $task['size'] === 2 ? (string) Str::uuid() : null;
            foreach ($candidate as $cell) {
                $cell['is_locked'] = false;
                $cell['source'] = 'generated';
                $cell['block_uuid'] = $blockUuid;
                $nextPlacements[] = $cell;
                $nextOccupancy[$cell['weekday_id'].'|'.$cell['slot_id']] = true;
                $nextDaily[$cell['subject_id']][$cell['weekday_id']] = ($nextDaily[$cell['subject_id']][$cell['weekday_id']] ?? 0) + 1;
            }
            $this->search($tasks, $index + 1, $nextPlacements, $nextOccupancy, $nextDaily);
            if ($this->nodes >= $this->limit) {
                return;
            }
        }

        $this->search($tasks, $index + 1, $placements, $occupancy, $daily);
    }

    protected function candidates(array $task, array $occupancy, array $daily): array
    {
        $candidates = [];
        foreach ($this->context['weekdays'] as $weekdayId) {
            if (in_array($weekdayId, $task['avoid_weekday_ids'], true)) {
                continue;
            }
            if (($daily[$task['subject_id']][$weekdayId] ?? 0) + $task['size'] > $task['max_per_day']) {
                continue;
            }
            foreach ($this->context['slots'] as $index => $slot) {
                $block = [$slot];
                if ($task['size'] === 2) {
                    $next = $this->context['slots'][$index + 1] ?? null;
                    if (! $next || $slot->stop_time !== $next->start_time) {
                        continue;
                    }
                    $block[] = $next;
                }
                if (collect($block)->contains(fn ($item) => isset($occupancy[$weekdayId.'|'.$item->id]))) {
                    continue;
                }
                foreach ($task['teachers'] as $teacherId) {
                    $cells = collect($block)->map(fn ($item) => [
                        'slot_id' => (int) $item->id, 'weekday_id' => (int) $weekdayId,
                        'subject_id' => $task['subject_id'], 'teacher_id' => (int) $teacherId,
                    ])->all();
                    $score = ($task['morning_priority'] ? 100 - ((int) $slot->sort_order * 12) : 0)
                        - (($daily[$task['subject_id']][$weekdayId] ?? 0) * 25);
                    $candidates[] = ['cells' => $cells, 'score' => $score];
                }
            }
        }

        return collect($candidates)->sortByDesc('score')->pluck('cells')->all();
    }

    protected function canPlace(array $candidate, array $placements, array $occupancy, array $task): bool
    {
        foreach ($candidate as $cell) {
            $slot = $this->context['slot_map'][$cell['slot_id']] ?? null;
            if (! $slot || isset($occupancy[$cell['weekday_id'].'|'.$cell['slot_id']])) {
                return false;
            }
            $availability = $this->context['availability'][$cell['teacher_id'].'|'.$cell['weekday_id']] ?? null;
            if ($availability && (! $availability->is_available
                || ($availability->available_from && $slot->start_time < substr($availability->available_from, 0, 5))
                || ($availability->available_until && $slot->stop_time > substr($availability->available_until, 0, 5)))) {
                return false;
            }
            foreach ($placements as $placed) {
                if ((int) $placed['weekday_id'] === (int) $cell['weekday_id']
                    && (int) ($placed['teacher_id'] ?? 0) === (int) $cell['teacher_id']
                    && (int) $placed['slot_id'] === (int) $cell['slot_id']) {
                    return false;
                }
            }
            foreach ($this->context['references'] as $reference) {
                if ((int) $reference->weekday_id !== (int) $cell['weekday_id']
                    || ! ($slot->start_time < substr($reference->stop_time, 0, 5) && $slot->stop_time > substr($reference->start_time, 0, 5))) {
                    continue;
                }
                if ((int) $reference->teacher_id === (int) $cell['teacher_id']) {
                    return false;
                }
                if ($this->context['policy'] !== 'off' && (int) $reference->subject_id === (int) $cell['subject_id']
                    && ($this->context['policy'] === 'all_school'
                        || ($this->context['year'] && $this->context['year'] === $this->yearKey((string) $reference->class_name)))) {
                    return false;
                }
            }
        }

        return true;
    }

    protected function buildContext(Timetable $timetable, array $settings, array $fixedOccupancy): array
    {
        $schoolId = (int) $timetable->myClass->classGroup->school_id;
        $slots = $timetable->timeSlots->where('is_break', false)->sortBy('sort_order')->values();
        $references = DB::table('timetable_time_slot_weekday as cell')
            ->join('timetable_time_slots as slot', 'slot.id', '=', 'cell.timetable_time_slot_id')
            ->join('timetables as timetable', 'timetable.id', '=', 'slot.timetable_id')
            ->join('my_classes as class', 'class.id', '=', 'timetable.my_class_id')
            ->join('class_groups as class_group', 'class_group.id', '=', 'class.class_group_id')
            ->where('class_group.school_id', $schoolId)->where('timetable.semester_id', $timetable->semester_id)
            ->where('timetable.id', '!=', $timetable->id)->whereIn('timetable.status', ['draft', 'published'])
            ->select('cell.weekday_id', 'cell.teacher_id', 'cell.timetable_time_slot_weekdayable_id as subject_id',
                'cell.timetable_time_slot_weekdayable_type as record_type', 'slot.start_time', 'slot.stop_time', 'class.name as class_name')
            ->get()->filter(fn ($row) => $row->record_type === Subject::class)->values();

        return [
            'slots' => $slots,
            'slot_map' => $slots->keyBy('id')->all(),
            'weekdays' => DB::table('weekdays')->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all(),
            'references' => $references,
            'availability' => TeacherTimetableAvailability::where('school_id', $schoolId)->get()
                ->keyBy(fn ($row) => $row->teacher_id.'|'.$row->weekday_id)->all(),
            'policy' => $settings['subject_clash_policy'] ?? 'same_year',
            'year' => $this->yearKey((string) $timetable->myClass->name),
            'fixed' => $fixedOccupancy,
        ];
    }

    protected function allCurrentCells(Timetable $timetable)
    {
        return DB::table('timetable_time_slot_weekday as cell')
            ->join('timetable_time_slots as slot', 'slot.id', '=', 'cell.timetable_time_slot_id')
            ->where('slot.timetable_id', $timetable->id)
            ->select('cell.*', 'cell.timetable_time_slot_weekdayable_type as record_type',
                'cell.timetable_time_slot_weekdayable_id as record_id', 'slot.id as slot_id')
            ->get();
    }

    protected function proposalCell($cell): array
    {
        return [
            'slot_id' => (int) $cell->slot_id, 'weekday_id' => (int) $cell->weekday_id,
            'subject_id' => (int) $cell->record_id, 'teacher_id' => $cell->teacher_id ? (int) $cell->teacher_id : null,
            'is_locked' => (bool) $cell->is_locked, 'source' => $cell->source ?: 'manual', 'block_uuid' => $cell->block_uuid,
        ];
    }

    protected function task($preference, array $teachers, int $size): array
    {
        return [
            'subject_id' => (int) $preference->subject_id,
            'subject' => $preference->subject?->name,
            'teachers' => $teachers,
            'teacher_count' => count($teachers),
            'size' => $size,
            'required' => (int) $preference->weekly_periods,
            'morning_priority' => (bool) $preference->morning_priority,
            'max_per_day' => max($size, (int) $preference->max_per_day),
            'avoid_weekday_ids' => array_map('intval', $preference->avoid_weekday_ids ?? []),
        ];
    }

    protected function eligibleTeacherIds(int $schoolId, int $classId, int $subjectId): array
    {
        return DB::table('subject_teacher')->where('school_id', $schoolId)->where('subject_id', $subjectId)
            ->where(fn ($query) => $query->where('my_class_id', $classId)->orWhere('is_general', true))
            ->pluck('user_id')->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    protected function dailyCounts(array $cells): array
    {
        $counts = [];
        foreach ($cells as $cell) {
            $counts[$cell['subject_id']][$cell['weekday_id']] = ($counts[$cell['subject_id']][$cell['weekday_id']] ?? 0) + 1;
        }

        return $counts;
    }

    protected function yearKey(string $name): ?string
    {
        return preg_match('/\byear\s*(\d+)\b/i', $name, $matches) ? 'year-'.(int) $matches[1] : null;
    }
}
