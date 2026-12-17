<?php

namespace App\Livewire\Timetable;

use App\Models\CustomTimetableItem;
use App\Models\MyClass;
use App\Models\Subject;
use App\Models\TeacherTimetableAvailability;
use App\Models\Timetable;
use App\Models\TimetableGenerationRun;
use App\Models\TimetableSubjectPreference;
use App\Models\TimetableTimeSlot;
use App\Models\Weekday;
use App\Services\Timetable\TimetableGenerationService;
use App\Services\Timetable\TimetablePreferenceInterpreter;
use App\Services\Timetable\TimetableValidationService;
use App\Traits\ResolvesRestrictedTeacherAssignments;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class ManageTimetables extends Component
{
    use ResolvesRestrictedTeacherAssignments;

    public $mode = 'list';

    // Filters
    public $selectedClass = '';

    public $search = '';

    // Timetable form
    public $timetableId;

    public $name = '';

    public $description = '';

    public $my_class_id = '';

    public $schoolDayStartsAt = '08:00';

    public $lessonDuration = 40;

    public $lessonCount = 8;

    public $shortBreakAfter = 3;

    public $shortBreakDuration = 20;

    public $lunchAfter = 6;

    public $lunchDuration = 40;

    // Building timetable
    public $selectedTimeSlot;

    public $selectedWeekday;

    public $recordType = 'subject';

    public $recordId;

    public $selectedTeacherId;

    public $eligibleTeachers;

    public string $generationMode = '';

    public bool $morningPriority = true;

    public string $subjectClashPolicy = 'same_year';

    public int $generationSearchLimit = 2500;

    public string $preferenceInstructions = '';

    public ?string $preferenceExplanation = null;

    public array $subjectPreferences = [];

    public array $generationPreview = [];

    public array $generationValidation = [];

    public array $unscheduledSubjects = [];

    public array $periodSuggestions = [];

    public array $teacherAvailability = [];

    public ?int $moveSourceSlotId = null;

    public ?int $moveSourceWeekdayId = null;

    public ?int $generationRunId = null;

    public ?int $previewBaseRevision = null;

    public ?int $loadedRevision = null;

    public $startTime = '';

    public $stopTime = '';

    public $editingTimeSlotId;

    public $timeSlotLabel = '';

    public bool $timeSlotIsBreak = false;

    // Custom item form
    public $customItemId;

    public $customItemName = '';

    // Collections
    public $classes;

    public $timetables;

    public $timeSlots;

    public $weekdays;

    public $subjects;

    public $customItems;

    public $currentTimetable;

    public $teacherNames;

    public $activeSemesterId = null;

    public bool $canReadTimetable = false;

    public bool $canCreateTimetable = false;

    public bool $canUpdateTimetable = false;

    public bool $canDeleteTimetable = false;

    public bool $canReadCustomItems = false;

    public bool $canCreateCustomItems = false;

    public bool $canUpdateCustomItems = false;

    public bool $canDeleteCustomItems = false;

    protected $queryString = [
        'mode' => ['except' => 'list'],
        'selectedClass' => ['except' => ''],
    ];

    public function mount()
    {
        $this->activeSemesterId = auth()->user()->school?->semester_id;
        $this->hydratePermissionFlags();
        $this->loadClasses();
        $this->loadWeekdays();
        $this->loadCustomItems();
        $this->eligibleTeachers = collect();
        $this->teacherNames = collect();
        $this->hydrateModeFromRoute();

        $classFromQuery = request()->query('class');
        if ($classFromQuery && $this->classExistsInScope((int) $classFromQuery)) {
            $this->selectedClass = (int) $classFromQuery;
        }

        if (auth()->user()->hasRole('student') && auth()->user()->studentRecord) {
            $record = auth()->user()->studentRecord;
            $this->selectedClass = $record->getClassForYear(auth()->user()->school?->academic_year_id)?->id ?? $record->my_class_id;
        } elseif (! $this->selectedClass && $this->classes->isNotEmpty()) {
            $this->selectedClass = $this->classes->first()->id;
        } elseif ($this->selectedClass && ! $this->classExistsInScope((int) $this->selectedClass)) {
            $this->selectedClass = '';
        }

        if ($this->selectedClass) {
            $this->loadTimetables();
        } else {
            $this->timetables = collect();
        }

        if (! $this->modeIsAllowed($this->mode)) {
            $this->mode = 'list';
        }

        if (in_array($this->mode, ['edit', 'build'], true)) {
            $this->mode = 'list';
            $this->timetableId = null;
        }

        $this->openFamilyTimetable();
    }

    public function loadClasses()
    {
        if (auth()->user()->hasRole('student')) {
            $record = auth()->user()->studentRecord;
            $studentClass = $record?->getClassForYear(auth()->user()->school?->academic_year_id) ?? $record?->baseClass;
            if ($studentClass && MyClass::whereHas('classGroup', function ($q) {
                $q->where('school_id', auth()->user()->school_id);
            })->where('id', $studentClass->id)->exists()) {
                $this->classes = collect([$studentClass]);
            } else {
                $this->classes = collect();
            }
        } elseif (auth()->user()->hasRole('parent')) {
            $records = auth()->user()->children()
                ->where('users.school_id', auth()->user()->school_id)
                ->with('studentRecord')
                ->get()
                ->pluck('studentRecord')
                ->filter();
            $academicYearId = auth()->user()->school?->academic_year_id;
            $classIds = $records->map(fn ($record) => $record->getClassForYear($academicYearId)?->id ?? $record->my_class_id)->filter()->unique();

            $this->classes = MyClass::query()
                ->whereIn('id', $classIds)
                ->whereHas('classGroup', fn ($query) => $query->where('school_id', auth()->user()->school_id))
                ->orderBy('name')
                ->get();
        } else {
            $query = MyClass::whereHas('classGroup', function ($q) {
                $q->where('school_id', auth()->user()->school_id);
            });

            if ($this->isRestrictedTeacher()) {
                $classIds = $this->restrictedTeacherAllClassIds();

                if ($classIds->isEmpty()) {
                    $this->classes = collect();

                    return;
                }

                $query->whereIn('my_classes.id', $classIds);
            }

            $this->classes = $query->orderBy('name')->get();
        }
    }

    public function loadTimetables()
    {
        if (! $this->selectedClass || ! $this->activeSemesterId) {
            $this->timetables = collect();

            return;
        }

        $this->timetables = $this->timetableQueryForSchool()
            ->where('my_class_id', $this->selectedClass)
            ->with(['timeSlots', 'myClass'])
            ->latest()
            ->get();
    }

    public function loadWeekdays()
    {
        $this->weekdays = Weekday::all();
        if ($this->weekdays->isNotEmpty()) {
            $this->selectedWeekday = $this->weekdays->first()->id;
        }
    }

    public function loadCustomItems()
    {
        $this->customItems = CustomTimetableItem::query()
            ->orderBy('name')
            ->get();
    }

    public function loadTimetableForBuilding($timetableId)
    {
        $this->ensureCan(['read timetable', 'update timetable']);

        $this->currentTimetable = $this->timetableQueryForSchool()
            ->with(['timeSlots.weekdays', 'myClass.subjects', 'myClass.classGroup'])
            ->findOrFail($timetableId);

        $this->timeSlots = $this->currentTimetable->timeSlots
            ->sortBy(fn ($slot) => sprintf('%05d-%s', $slot->sort_order, $slot->start_time));
        $this->subjects = $this->currentTimetable->myClass->subjects;
        $this->loadedRevision = (int) $this->currentTimetable->revision;
        $this->teacherNames = DB::table('users')->where('school_id', auth()->user()->school_id)->pluck('name', 'id');
        $this->loadSubjectPreferences();
        $this->loadTeacherAvailability();
        $this->loadEligibleTeachers();
        $this->clearGenerationPreview();

        if ($this->timeSlots->isNotEmpty()) {
            $this->selectedTimeSlot = $this->timeSlots->firstWhere('is_break', false)?->id;
        }
    }

    public function updatedSelectedClass()
    {
        if (auth()->user()->hasRole('student')) {
            $record = auth()->user()->studentRecord;
            $this->selectedClass = $record?->getClassForYear(auth()->user()->school?->academic_year_id)?->id ?? $record?->my_class_id ?? '';
        } elseif ($this->selectedClass && ! $this->classExistsInScope((int) $this->selectedClass)) {
            $this->selectedClass = '';
        }

        $this->loadTimetables();
        $this->openFamilyTimetable();
    }

    protected function openFamilyTimetable(): void
    {
        if (! auth()->user()->hasAnyRole(['student', 'parent']) || $this->canUpdateTimetable) {
            return;
        }

        $timetable = $this->timetables?->first();

        if (! $timetable) {
            $this->mode = 'list';
            $this->timetableId = null;
            $this->currentTimetable = null;

            return;
        }

        $this->mode = 'build';
        $this->timetableId = $timetable->id;
        $this->loadTimetableForBuilding($timetable->id);
    }

    public function updatedRecordType()
    {
        $this->recordId = null;
        $this->selectedTeacherId = null;
        $this->loadEligibleTeachers();
    }

    public function updatedRecordId(): void
    {
        $this->selectedTeacherId = null;
        $this->loadEligibleTeachers();
    }

    // Mode switching
    public function switchMode($mode, $timetableId = null)
    {
        if (! $this->modeIsAllowed($mode)) {
            return;
        }

        if (in_array($mode, ['edit', 'build'], true) && ! $timetableId) {
            $this->mode = 'list';
            $this->timetableId = null;
            $this->loadTimetables();

            return;
        }

        $this->mode = $mode;
        $this->timetableId = $timetableId;
        $this->resetValidation();

        if ($mode === 'edit' && $timetableId) {
            $this->loadTimetableForEdit($timetableId);
        } elseif ($mode === 'build' && $timetableId) {
            $this->loadTimetableForBuilding($timetableId);
        } elseif ($mode === 'create') {
            $this->resetTimetableForm();
            $this->my_class_id = $this->selectedClass ?: '';
        } elseif ($mode === 'custom-items') {
            $this->resetCustomItemForm();
            $this->loadCustomItems();
        } else {
            $this->loadTimetables();
        }
    }

    public function loadTimetableForEdit($timetableId)
    {
        $timetable = $this->timetableQueryForSchool()->findOrFail($timetableId);
        $this->ensureCan(['update timetable']);

        $this->timetableId = $timetable->id;
        $this->name = $timetable->name;
        $this->description = $timetable->description;
        $this->my_class_id = $timetable->my_class_id;
    }

    // Timetable CRUD
    public function createTimetable()
    {
        $this->ensureCan(['create timetable']);

        if (! $this->activeSemesterId) {
            session()->flash('error', 'Set an active term before creating a timetable.');

            return;
        }

        $this->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('timetables', 'name')->where(function ($query) {
                    $query->where('my_class_id', $this->my_class_id)
                        ->where('semester_id', $this->activeSemesterId);
                }),
            ],
            'description' => 'nullable|string',
            'my_class_id' => 'required|exists:my_classes,id',
            'schoolDayStartsAt' => 'required|date_format:H:i',
            'lessonDuration' => 'required|integer|min:20|max:120',
            'lessonCount' => 'required|integer|min:1|max:12',
            'shortBreakAfter' => 'nullable|integer|min:1|lt:lessonCount',
            'shortBreakDuration' => 'nullable|required_with:shortBreakAfter|integer|min:5|max:60',
            'lunchAfter' => 'nullable|integer|min:1|lt:lessonCount|different:shortBreakAfter',
            'lunchDuration' => 'nullable|required_with:lunchAfter|integer|min:10|max:120',
        ]);

        if (! $this->classExistsInScope((int) $this->my_class_id)) {
            session()->flash('error', 'Selected class is not valid for your school');

            return;
        }

        $timetable = DB::transaction(function () {
            $timetable = Timetable::create([
                'name' => $this->name,
                'description' => $this->description,
                'my_class_id' => $this->my_class_id,
                'semester_id' => $this->activeSemesterId,
            ]);

            foreach ($this->generatedSchedulePreview() as $index => $slot) {
                $timetable->timeSlots()->create([
                    'label' => $slot['label'],
                    'start_time' => $slot['start'],
                    'stop_time' => $slot['stop'],
                    'is_break' => $slot['is_break'],
                    'sort_order' => $index + 1,
                ]);
            }

            return $timetable;
        });

        session()->flash('success', 'Timetable created successfully');
        $this->switchMode('build', $timetable->id);
    }

    public function updateTimetable()
    {
        $this->ensureCan(['update timetable']);

        $timetable = $this->timetableQueryForSchool()->findOrFail($this->timetableId);

        $this->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('timetables', 'name')
                    ->ignore($timetable->id)
                    ->where(function ($query) use ($timetable) {
                        $query->where('my_class_id', $timetable->my_class_id)
                            ->where('semester_id', $timetable->semester_id);
                    }),
            ],
            'description' => 'nullable|string',
        ]);

        $timetable->update([
            'name' => $this->name,
            'description' => $this->description,
            'revision' => $timetable->revision + 1,
        ]);

        session()->flash('success', 'Timetable updated successfully');
        $this->switchMode('list');
    }

    public function deleteTimetable($timetableId)
    {
        $this->ensureCan(['delete timetable']);

        $timetable = $this->timetableQueryForSchool()->findOrFail($timetableId);

        $timetable->delete();

        session()->flash('success', 'Timetable deleted successfully');
        $this->loadTimetables();
    }

    // Time slots
    public function createTimeSlot()
    {
        $this->ensureCan(['update timetable']);

        $this->validate([
            'startTime' => 'required|date_format:H:i',
            'stopTime' => 'required|date_format:H:i|after:startTime',
        ]);

        $timetable = $this->timetableQueryForSchool()->findOrFail($this->timetableId);

        $hasOverlap = TimetableTimeSlot::query()
            ->where('timetable_id', $timetable->id)
            ->where('start_time', '<', $this->stopTime)
            ->where('stop_time', '>', $this->startTime)
            ->exists();

        if ($hasOverlap) {
            session()->flash('error', 'Time slot overlaps with an existing slot.');

            return;
        }

        TimetableTimeSlot::create([
            'start_time' => $this->startTime,
            'stop_time' => $this->stopTime,
            'timetable_id' => $timetable->id,
            'label' => 'Period '.($timetable->timeSlots()->where('is_break', false)->count() + 1),
            'sort_order' => ($timetable->timeSlots()->max('sort_order') ?? 0) + 1,
        ]);
        $timetable->increment('revision');

        $this->reset(['startTime', 'stopTime']);

        session()->flash('success', 'Time slot created successfully');
        $this->loadTimetableForBuilding($this->timetableId);
    }

    public function deleteTimeSlot($timeSlotId)
    {
        $this->ensureCan(['update timetable']);

        $timeSlot = TimetableTimeSlot::whereHas('timetable.myClass.classGroup', function ($query) {
            $query->where('school_id', auth()->user()->school_id);
        })->where('timetable_id', $this->timetableId)
            ->findOrFail($timeSlotId);

        $parentTimetableId = $timeSlot->timetable_id;
        $timeSlot->delete();
        Timetable::whereKey($parentTimetableId)->increment('revision');

        session()->flash('success', 'Time slot deleted successfully');
        $this->loadTimetableForBuilding($this->timetableId);
    }

    public function editTimeSlot($timeSlotId): void
    {
        $this->ensureCan(['update timetable']);

        $slot = TimetableTimeSlot::whereHas('timetable.myClass.classGroup', function ($query) {
            $query->where('school_id', auth()->user()->school_id);
        })->where('timetable_id', $this->timetableId)->findOrFail($timeSlotId);

        $this->editingTimeSlotId = $slot->id;
        $this->timeSlotLabel = $slot->label ?: 'Lesson period';
        $this->startTime = $slot->start_time;
        $this->stopTime = $slot->stop_time;
        $this->timeSlotIsBreak = (bool) $slot->is_break;
        $this->resetValidation();
    }

    public function updateTimeSlot(): void
    {
        $this->ensureCan(['update timetable']);

        $this->validate([
            'timeSlotLabel' => 'required|string|max:80',
            'startTime' => 'required|date_format:H:i',
            'stopTime' => 'required|date_format:H:i|after:startTime',
            'timeSlotIsBreak' => 'boolean',
        ]);

        $slot = TimetableTimeSlot::whereHas('timetable.myClass.classGroup', function ($query) {
            $query->where('school_id', auth()->user()->school_id);
        })->where('timetable_id', $this->timetableId)->findOrFail($this->editingTimeSlotId);

        $hasOverlap = TimetableTimeSlot::query()
            ->where('timetable_id', $slot->timetable_id)
            ->where('id', '!=', $slot->id)
            ->where('start_time', '<', $this->stopTime)
            ->where('stop_time', '>', $this->startTime)
            ->exists();

        if ($hasOverlap) {
            $this->addError('startTime', 'This time overlaps another period.');

            return;
        }

        $slot->update([
            'label' => trim($this->timeSlotLabel),
            'start_time' => $this->startTime,
            'stop_time' => $this->stopTime,
            'is_break' => $this->timeSlotIsBreak,
        ]);

        if ($this->timeSlotIsBreak) {
            $slot->weekdays()->detach();
        }
        $slot->timetable()->increment('revision');

        $this->cancelTimeSlotEdit();
        $this->loadTimetableForBuilding($this->timetableId);
        session()->flash('success', 'Period updated successfully.');
    }

    public function cancelTimeSlotEdit(): void
    {
        $this->reset(['editingTimeSlotId', 'timeSlotLabel', 'startTime', 'stopTime']);
        $this->timeSlotIsBreak = false;
        $this->resetValidation();
    }

    // Timetable records
    public function attachRecord()
    {
        $this->ensureCan(['update timetable']);

        $this->validate([
            'selectedTimeSlot' => 'required|exists:timetable_time_slots,id',
            'selectedWeekday' => 'required|exists:weekdays,id',
            'recordType' => 'required|in:subject,customTimetableItem',
            'selectedTeacherId' => $this->recordType === 'subject' && $this->recordId ? 'required|integer|exists:users,id' : 'nullable',
        ]);

        $timeSlot = TimetableTimeSlot::whereHas('timetable.myClass.classGroup', function ($query) {
            $query->where('school_id', auth()->user()->school_id);
        })->where('is_break', false)->findOrFail($this->selectedTimeSlot);

        if ((int) $timeSlot->timetable_id !== (int) $this->timetableId) {
            session()->flash('error', 'Selected time slot does not belong to the current timetable.');

            return;
        }

        // Attach new record if ID provided
        if ($this->recordId) {
            $isValidRecord = false;
            $type = $this->recordType == 'subject'
                ? 'App\Models\Subject'
                : 'App\Models\CustomTimetableItem';

            if ($this->recordType === 'subject') {
                $isValidRecord = DB::table('subjects')
                    ->where('id', $this->recordId)
                    ->where('school_id', auth()->user()->school_id)
                    ->where(function ($query) use ($timeSlot) {
                        $query->where('my_class_id', $timeSlot->timetable->my_class_id)
                            ->orWhereExists(function ($subQuery) use ($timeSlot) {
                                $subQuery->select(DB::raw(1))
                                    ->from('class_subject')
                                    ->whereColumn('class_subject.subject_id', 'subjects.id')
                                    ->where('class_subject.my_class_id', $timeSlot->timetable->my_class_id)
                                    ->where('class_subject.school_id', auth()->user()->school_id);
                            });
                    })
                    ->exists();
            } else {
                $isValidRecord = CustomTimetableItem::query()
                    ->where('id', $this->recordId)
                    ->exists();
            }

            if (! $isValidRecord) {
                session()->flash('error', 'Selected record is not valid for your current school/class.');

                return;
            }

            $existing = DB::table('timetable_time_slot_weekday')
                ->where('timetable_time_slot_id', $timeSlot->id)
                ->where('weekday_id', $this->selectedWeekday)->first();
            if ($existing?->is_locked) {
                session()->flash('error', 'Unlock this approved period before changing it.');

                return;
            }

            if ($this->recordType === 'subject') {
                $candidate = app(TimetableValidationService::class)->currentCells($this->currentTimetable);
                $candidate = collect($candidate)->reject(fn ($cell) => (int) $cell['slot_id'] === (int) $timeSlot->id
                    && (int) $cell['weekday_id'] === (int) $this->selectedWeekday)->values()->all();
                $candidate[] = [
                    'slot_id' => (int) $timeSlot->id,
                    'weekday_id' => (int) $this->selectedWeekday,
                    'subject_id' => (int) $this->recordId,
                    'teacher_id' => (int) $this->selectedTeacherId,
                    'is_locked' => false,
                    'source' => 'manual',
                    'block_uuid' => null,
                ];
                $validation = app(TimetableValidationService::class)->validate(
                    $this->currentTimetable,
                    $candidate,
                    $this->generationSettings() + ['check_allocations' => false]
                );
                if (! $validation['valid']) {
                    session()->flash('error', $validation['errors'][0]['message']);
                    $this->generationValidation = $validation;

                    return;
                }
            }

            DB::transaction(function () use ($timeSlot, $type) {
                $timetable = $this->timetableQueryForSchool()->lockForUpdate()->findOrFail($this->timetableId);
                $this->assertLoadedRevision($timetable);
                $timeSlot->weekdays()->detach($this->selectedWeekday);
                $timeSlot->weekdays()->attach($this->selectedWeekday, [
                    'timetable_time_slot_weekdayable_id' => $this->recordId,
                    'timetable_time_slot_weekdayable_type' => $type,
                    'teacher_id' => $this->recordType === 'subject' ? $this->selectedTeacherId : null,
                    'is_locked' => false,
                    'source' => 'manual',
                ]);
                $timetable->update(['revision' => $timetable->revision + 1, 'status' => 'draft', 'published_at' => null, 'published_by' => null]);
            });
        } else {
            // Blank selection clears the cell.
            $existing = DB::table('timetable_time_slot_weekday')
                ->where('timetable_time_slot_id', $timeSlot->id)->where('weekday_id', $this->selectedWeekday)->first();
            if ($existing?->is_locked) {
                session()->flash('error', 'Unlock this approved period before removing it.');

                return;
            }
            DB::transaction(function () use ($timeSlot) {
                $timetable = $this->timetableQueryForSchool()->lockForUpdate()->findOrFail($this->timetableId);
                $this->assertLoadedRevision($timetable);
                $timeSlot->weekdays()->detach($this->selectedWeekday);
                $timetable->update(['revision' => $timetable->revision + 1, 'status' => 'draft', 'published_at' => null, 'published_by' => null]);
            });
        }

        session()->flash('success', 'Record updated successfully');
        $this->loadTimetableForBuilding($this->timetableId);
    }

    public function selectCell($timeSlotId, $weekdayId)
    {
        if (! $this->canUpdateTimetable) {
            return;
        }

        if ($this->moveSourceSlotId && ($this->moveSourceSlotId !== (int) $timeSlotId || $this->moveSourceWeekdayId !== (int) $weekdayId)) {
            $this->moveOrSwapCell((int) $timeSlotId, (int) $weekdayId);

            return;
        }

        $exists = TimetableTimeSlot::query()
            ->where('id', $timeSlotId)
            ->where('timetable_id', $this->timetableId)
            ->where('is_break', false)
            ->exists();

        if (! $exists) {
            return;
        }

        $this->selectedTimeSlot = $timeSlotId;
        $this->selectedWeekday = $weekdayId;

        $slot = $this->currentTimetable?->timeSlots->firstWhere('id', (int) $timeSlotId);
        $record = $slot?->weekdays->firstWhere('id', (int) $weekdayId)?->timetableRecord;

        if ($record) {
            $this->recordType = $record->timetable_time_slot_weekdayable_type === Subject::class
                ? 'subject'
                : 'customTimetableItem';
            $this->recordId = $record->timetable_time_slot_weekdayable_id;
            $this->selectedTeacherId = $record->teacher_id;
        } else {
            $this->recordType = 'subject';
            $this->recordId = null;
            $this->selectedTeacherId = null;
        }

        $this->loadEligibleTeachers();
        $this->periodSuggestions = [];

        $this->dispatch('scroll-to-form');
    }

    public function loadEligibleTeachers(): void
    {
        if ($this->recordType !== 'subject' || ! $this->recordId || ! $this->currentTimetable) {
            $this->eligibleTeachers = collect();

            return;
        }

        $this->eligibleTeachers = DB::table('subject_teacher as assignment')
            ->join('users', 'users.id', '=', 'assignment.user_id')
            ->where('assignment.school_id', auth()->user()->school_id)
            ->where('assignment.subject_id', $this->recordId)
            ->where(fn ($query) => $query->where('assignment.my_class_id', $this->currentTimetable->my_class_id)
                ->orWhere('assignment.is_general', true))
            ->select('users.id', 'users.name')->distinct()->orderBy('users.name')->get();
    }

    public function loadSubjectPreferences(): void
    {
        if (! $this->currentTimetable || ! $this->subjects) {
            $this->subjectPreferences = [];

            return;
        }

        $saved = TimetableSubjectPreference::query()
            ->where('school_id', auth()->user()->school_id)
            ->where('semester_id', $this->currentTimetable->semester_id)
            ->where('my_class_id', $this->currentTimetable->my_class_id)
            ->get()->keyBy('subject_id');
        $this->subjectPreferences = $this->subjects->map(function ($subject) use ($saved) {
            $preference = $saved->get($subject->id);

            return [
                'subject_id' => (int) $subject->id,
                'name' => $subject->name,
                'weekly_periods' => (int) ($preference?->weekly_periods ?? 0),
                'is_core' => (bool) ($preference?->is_core ?? false),
                'morning_priority' => (bool) ($preference?->morning_priority ?? false),
                'allow_double' => (bool) ($preference?->allow_double ?? false),
                'preferred_double_blocks' => (int) ($preference?->preferred_double_blocks ?? 0),
                'max_per_day' => (int) ($preference?->max_per_day ?? 2),
                'avoid_weekday_ids' => $preference?->avoid_weekday_ids ?? [],
            ];
        })->values()->all();
    }

    public function loadTeacherAvailability(): void
    {
        if (! $this->currentTimetable) {
            $this->teacherAvailability = [];

            return;
        }
        $teacherIds = DB::table('subject_teacher as assignment')
            ->join('class_subject as class_subject', function ($join) {
                $join->on('class_subject.subject_id', '=', 'assignment.subject_id')
                    ->where('class_subject.my_class_id', '=', $this->currentTimetable->my_class_id);
            })
            ->where('assignment.school_id', auth()->user()->school_id)
            ->where(fn ($query) => $query->where('assignment.my_class_id', $this->currentTimetable->my_class_id)
                ->orWhere('assignment.is_general', true))
            ->pluck('assignment.user_id')->unique();
        $teachers = DB::table('users')->whereIn('id', $teacherIds)->orderBy('name')->get(['id', 'name']);
        $saved = TeacherTimetableAvailability::where('school_id', auth()->user()->school_id)
            ->whereIn('teacher_id', $teacherIds)->get()->keyBy(fn ($row) => $row->teacher_id.'|'.$row->weekday_id);
        $rows = [];
        foreach ($teachers as $teacher) {
            foreach ($this->weekdays as $day) {
                $row = $saved->get($teacher->id.'|'.$day->id);
                $rows[] = [
                    'teacher_id' => (int) $teacher->id, 'teacher' => $teacher->name,
                    'weekday_id' => (int) $day->id, 'weekday' => $day->name,
                    'is_available' => (bool) ($row?->is_available ?? true),
                    'available_from' => $row?->available_from ? substr($row->available_from, 0, 5) : '',
                    'available_until' => $row?->available_until ? substr($row->available_until, 0, 5) : '',
                ];
            }
        }
        $this->teacherAvailability = $rows;
    }

    public function saveTeacherAvailability(): void
    {
        $this->ensureCan(['update timetable']);
        $this->validate([
            'teacherAvailability.*.is_available' => 'boolean',
            'teacherAvailability.*.available_from' => 'nullable|date_format:H:i',
            'teacherAvailability.*.available_until' => 'nullable|date_format:H:i',
        ]);
        try {
            DB::transaction(function () {
                foreach ($this->teacherAvailability as $row) {
                    if ($row['available_from'] && $row['available_until'] && $row['available_until'] <= $row['available_from']) {
                        throw new \RuntimeException($row['teacher'].' has an invalid availability range on '.$row['weekday'].'.');
                    }
                    TeacherTimetableAvailability::updateOrCreate([
                        'school_id' => auth()->user()->school_id,
                        'teacher_id' => (int) $row['teacher_id'],
                        'weekday_id' => (int) $row['weekday_id'],
                    ], [
                        'is_available' => (bool) $row['is_available'],
                        'available_from' => $row['available_from'] ?: null,
                        'available_until' => $row['available_until'] ?: null,
                    ]);
                }
            });
        } catch (\RuntimeException $exception) {
            session()->flash('error', $exception->getMessage());

            return;
        }
        $this->clearGenerationPreview();
        session()->flash('success', 'Teacher availability saved and will be enforced by generation and manual validation.');
    }

    public function saveSubjectPreferences(): void
    {
        $this->ensureCan(['update timetable']);
        $this->validate([
            'subjectPreferences.*.weekly_periods' => 'required|integer|min:0|max:20',
            'subjectPreferences.*.preferred_double_blocks' => 'required|integer|min:0|max:10',
            'subjectPreferences.*.max_per_day' => 'required|integer|min:1|max:8',
            'subjectPreferences.*.is_core' => 'boolean',
            'subjectPreferences.*.morning_priority' => 'boolean',
            'subjectPreferences.*.allow_double' => 'boolean',
        ]);
        $timetable = $this->timetableQueryForSchool()->findOrFail($this->timetableId);
        $validSubjects = DB::table('class_subject')->where('school_id', auth()->user()->school_id)
            ->where('my_class_id', $timetable->my_class_id)->pluck('subject_id')->map(fn ($id) => (int) $id)->all();

        DB::transaction(function () use ($timetable, $validSubjects) {
            foreach ($this->subjectPreferences as $preference) {
                if (! in_array((int) $preference['subject_id'], $validSubjects, true)) {
                    continue;
                }
                TimetableSubjectPreference::updateOrCreate([
                    'semester_id' => $timetable->semester_id,
                    'my_class_id' => $timetable->my_class_id,
                    'subject_id' => (int) $preference['subject_id'],
                ], [
                    'school_id' => auth()->user()->school_id,
                    'weekly_periods' => (int) $preference['weekly_periods'],
                    'is_core' => (bool) $preference['is_core'],
                    'morning_priority' => (bool) $preference['morning_priority'],
                    'allow_double' => (bool) $preference['allow_double'],
                    'preferred_double_blocks' => (bool) $preference['allow_double'] ? (int) $preference['preferred_double_blocks'] : 0,
                    'max_per_day' => (int) $preference['max_per_day'],
                    'avoid_weekday_ids' => array_values(array_map('intval', $preference['avoid_weekday_ids'] ?? [])),
                ]);
            }
        });
        $this->clearGenerationPreview();
        session()->flash('success', 'Weekly allocations and scheduling preferences saved.');
    }

    public function interpretPreferenceInstructions(TimetablePreferenceInterpreter $interpreter): void
    {
        $this->ensureCan(['update timetable']);
        $result = $interpreter->interpret(
            $this->preferenceInstructions,
            collect($this->subjectPreferences)->map(fn ($subject) => ['id' => $subject['subject_id'], 'name' => $subject['name']])->all(),
            $this->weekdays->pluck('name')->all()
        );
        $dayIds = $this->weekdays->mapWithKeys(fn ($day) => [strtolower($day->name) => (int) $day->id]);
        foreach ($result['preferences'] as $interpreted) {
            foreach ($this->subjectPreferences as &$preference) {
                if ((int) $preference['subject_id'] !== (int) $interpreted['subject_id']) {
                    continue;
                }
                $preference['morning_priority'] = (bool) $interpreted['morning_priority'];
                $preference['allow_double'] = (bool) $interpreted['allow_double'];
                $preference['avoid_weekday_ids'] = collect($interpreted['avoid_weekday_names'])
                    ->map(fn ($name) => $dayIds->get(strtolower($name)))->filter()->values()->all();
            }
            unset($preference);
        }
        $this->preferenceExplanation = $result['explanation'];
        session()->flash('success', $result['used_ai']
            ? 'AI interpreted the instructions. Review and save the proposed preferences.'
            : 'Instructions were interpreted locally because AI was unavailable. Review and save them.');
    }

    public function generateSmartTimetable(TimetableGenerationService $generator): void
    {
        $this->ensureCan(['update timetable']);
        $this->validate([
            'generationMode' => 'required|in:replace,preserve_locked,fill_empty',
            'subjectClashPolicy' => 'required|in:off,same_year,all_school',
            'generationSearchLimit' => 'required|integer|min:100|max:10000',
        ]);
        $timetable = $this->timetableQueryForSchool()->with(['timeSlots', 'myClass.classGroup'])->findOrFail($this->timetableId);
        $result = $generator->generate($timetable, $this->generationMode, $this->generationSettings());
        $this->generationPreview = $result['cells'];
        $this->generationValidation = $result['validation'];
        $this->unscheduledSubjects = $result['unscheduled'];
        $this->previewBaseRevision = (int) $timetable->revision;
        $run = TimetableGenerationRun::create([
            'school_id' => auth()->user()->school_id,
            'timetable_id' => $timetable->id,
            'my_class_id' => $timetable->my_class_id,
            'semester_id' => $timetable->semester_id,
            'created_by' => auth()->id(),
            'mode' => $this->generationMode,
            'status' => 'preview',
            'base_revision' => $timetable->revision,
            'settings' => $this->generationSettings(),
            'proposed_cells' => $this->generationPreview,
            'validation_report' => $this->generationValidation + ['unscheduled' => $this->unscheduledSubjects],
            'previous_cells' => app(TimetableValidationService::class)->currentCells($timetable),
        ]);
        $this->generationRunId = $run->id;
        session()->flash($result['complete'] ? 'success' : 'error', $result['complete']
            ? 'A complete valid proposal is ready. Review it before saving.'
            : 'A safe partial proposal is ready. Review the unscheduled report; it cannot be published until fixed.');
    }

    public function saveGenerationDraft(): void
    {
        $this->ensureCan(['update timetable']);
        if (! $this->generationRunId || $this->previewBaseRevision === null) {
            session()->flash('error', 'Generate and review a proposal before saving.');

            return;
        }

        try {
            DB::transaction(function () {
                $timetable = $this->timetableQueryForSchool()->lockForUpdate()->findOrFail($this->timetableId);
                if ((int) $timetable->revision !== (int) $this->previewBaseRevision) {
                    throw new \RuntimeException('This timetable changed after the preview was generated. Generate a fresh proposal to avoid overwriting another administrator’s work.');
                }
                $slotIds = $timetable->timeSlots()->pluck('id');
                if ($this->generationMode === 'replace') {
                    DB::table('timetable_time_slot_weekday')->whereIn('timetable_time_slot_id', $slotIds)->delete();
                } elseif ($this->generationMode === 'preserve_locked') {
                    DB::table('timetable_time_slot_weekday')->whereIn('timetable_time_slot_id', $slotIds)->where('is_locked', false)->delete();
                }
                foreach ($this->generationPreview as $cell) {
                    if (($cell['source'] ?? 'generated') !== 'generated') {
                        continue;
                    }
                    DB::table('timetable_time_slot_weekday')->updateOrInsert([
                        'timetable_time_slot_id' => (int) $cell['slot_id'],
                        'weekday_id' => (int) $cell['weekday_id'],
                    ], [
                        'timetable_time_slot_weekdayable_id' => (int) $cell['subject_id'],
                        'timetable_time_slot_weekdayable_type' => Subject::class,
                        'teacher_id' => (int) $cell['teacher_id'],
                        'is_locked' => (bool) ($cell['is_locked'] ?? false),
                        'source' => 'generated',
                        'block_uuid' => $cell['block_uuid'] ?? null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
                $timetable->update([
                    'status' => 'draft',
                    'revision' => $timetable->revision + 1,
                    'generation_settings' => $this->generationSettings(),
                    'validation_report' => $this->generationValidation + ['unscheduled' => $this->unscheduledSubjects],
                    'published_at' => null,
                    'published_by' => null,
                ]);
                TimetableGenerationRun::where('id', $this->generationRunId)->where('timetable_id', $timetable->id)
                    ->update(['status' => 'saved']);
            });
        } catch (\RuntimeException $exception) {
            session()->flash('error', $exception->getMessage());

            return;
        }
        $this->loadTimetableForBuilding($this->timetableId);
        session()->flash('success', 'The selected class proposal was saved as a draft. No other class was modified.');
    }

    public function validateCurrentTimetable(TimetableValidationService $validator): void
    {
        $timetable = $this->timetableQueryForSchool()->with(['timeSlots', 'myClass.classGroup'])->findOrFail($this->timetableId);
        $this->generationValidation = $validator->validate($timetable, $validator->currentCells($timetable), $this->generationSettings());
        $timetable->update(['validation_report' => $this->generationValidation]);
        session()->flash($this->generationValidation['valid'] ? 'success' : 'error', $this->generationValidation['valid']
            ? 'The timetable passes all mandatory validation rules.'
            : 'Validation found mandatory conflicts. Review the report below.');
    }

    public function publishTimetable(TimetableValidationService $validator): void
    {
        $this->ensureCan(['update timetable']);
        try {
            DB::transaction(function () use ($validator) {
                $timetable = $this->timetableQueryForSchool()->lockForUpdate()->with(['timeSlots', 'myClass.classGroup'])->findOrFail($this->timetableId);
                $report = $validator->validate($timetable, $validator->currentCells($timetable), $this->generationSettings());
                $this->generationValidation = $report;
                if (! $report['valid']) {
                    throw new \RuntimeException('Publishing is blocked because mandatory timetable errors or incomplete weekly allocations remain.');
                }
                $timetable->update([
                    'status' => 'published', 'published_at' => now(), 'published_by' => auth()->id(),
                    'revision' => $timetable->revision + 1, 'validation_report' => $report,
                ]);
            });
        } catch (\RuntimeException $exception) {
            session()->flash('error', $exception->getMessage());

            return;
        }
        $this->loadTimetableForBuilding($this->timetableId);
        session()->flash('success', 'Timetable published successfully.');
    }

    public function suggestSubjects(TimetableGenerationService $generator): void
    {
        $this->ensureCan(['update timetable']);
        if (! $this->selectedTimeSlot || ! $this->selectedWeekday) {
            return;
        }
        $this->periodSuggestions = $generator->suggestions(
            $this->currentTimetable,
            (int) $this->selectedWeekday,
            (int) $this->selectedTimeSlot,
            $this->generationSettings()
        );
        if (empty($this->periodSuggestions)) {
            session()->flash('error', 'No subject and teacher combination can use this period without violating a mandatory rule.');
        }
    }

    public function acceptSuggestion(int $subjectId, int $teacherId): void
    {
        $match = collect($this->periodSuggestions)->first(fn ($suggestion) => (int) $suggestion['subject_id'] === $subjectId
            && (int) $suggestion['teacher_id'] === $teacherId);
        if (! $match) {
            abort(422);
        }
        $this->recordType = 'subject';
        $this->recordId = $subjectId;
        $this->selectedTeacherId = $teacherId;
        $this->attachRecord();
        $this->periodSuggestions = [];
    }

    public function toggleCellLock(int $timeSlotId, int $weekdayId): void
    {
        $this->ensureCan(['update timetable']);
        DB::transaction(function () use ($timeSlotId, $weekdayId) {
            $timetable = $this->timetableQueryForSchool()->lockForUpdate()->findOrFail($this->timetableId);
            $this->assertLoadedRevision($timetable);
            $slot = $timetable->timeSlots()->whereKey($timeSlotId)->where('is_break', false)->firstOrFail();
            $cell = DB::table('timetable_time_slot_weekday')->where('timetable_time_slot_id', $slot->id)
                ->where('weekday_id', $weekdayId)->lockForUpdate()->first();
            if (! $cell) {
                return;
            }
            DB::table('timetable_time_slot_weekday')->where('id', $cell->id)
                ->update(['is_locked' => ! $cell->is_locked, 'updated_at' => now()]);
            $timetable->update(['revision' => $timetable->revision + 1]);
        });
        $this->loadTimetableForBuilding($this->timetableId);
    }

    public function beginMoveOrSwap(): void
    {
        $this->ensureCan(['update timetable']);
        $exists = DB::table('timetable_time_slot_weekday')->where('timetable_time_slot_id', $this->selectedTimeSlot)
            ->where('weekday_id', $this->selectedWeekday)->exists();
        if (! $exists) {
            session()->flash('error', 'Select an occupied cell before starting a move or swap.');

            return;
        }
        $this->moveSourceSlotId = (int) $this->selectedTimeSlot;
        $this->moveSourceWeekdayId = (int) $this->selectedWeekday;
        session()->flash('success', 'Move/swap mode is active. Click the destination cell in the timetable grid.');
    }

    public function cancelMoveOrSwap(): void
    {
        $this->moveSourceSlotId = null;
        $this->moveSourceWeekdayId = null;
    }

    protected function moveOrSwapCell(int $targetSlotId, int $targetWeekdayId): void
    {
        $this->ensureCan(['update timetable']);
        $sourceSlotId = $this->moveSourceSlotId;
        $sourceWeekdayId = $this->moveSourceWeekdayId;
        $timetable = $this->timetableQueryForSchool()->with(['timeSlots', 'myClass.classGroup'])->findOrFail($this->timetableId);
        abort_unless($timetable->timeSlots->contains('id', $targetSlotId), 422);
        $source = DB::table('timetable_time_slot_weekday')->where('timetable_time_slot_id', $sourceSlotId)->where('weekday_id', $sourceWeekdayId)->first();
        $target = DB::table('timetable_time_slot_weekday')->where('timetable_time_slot_id', $targetSlotId)->where('weekday_id', $targetWeekdayId)->first();
        if (! $source || $source->is_locked || $target?->is_locked) {
            session()->flash('error', 'Locked or missing cells cannot be moved or swapped.');
            $this->cancelMoveOrSwap();

            return;
        }

        $proposal = app(TimetableValidationService::class)->currentCells($timetable);
        foreach ($proposal as &$cell) {
            if ((int) $cell['slot_id'] === $sourceSlotId && (int) $cell['weekday_id'] === $sourceWeekdayId) {
                $cell['slot_id'] = $targetSlotId;
                $cell['weekday_id'] = $targetWeekdayId;
            } elseif ($target && (int) $cell['slot_id'] === $targetSlotId && (int) $cell['weekday_id'] === $targetWeekdayId) {
                $cell['slot_id'] = $sourceSlotId;
                $cell['weekday_id'] = $sourceWeekdayId;
            }
        }
        unset($cell);
        $validation = app(TimetableValidationService::class)->validate($timetable, $proposal, $this->generationSettings() + ['check_allocations' => false]);
        if (! $validation['valid']) {
            session()->flash('error', $validation['errors'][0]['message']);
            $this->generationValidation = $validation;
            $this->cancelMoveOrSwap();

            return;
        }

        DB::transaction(function () use ($timetable, $source, $target, $sourceSlotId, $sourceWeekdayId, $targetSlotId, $targetWeekdayId) {
            $lockedTimetable = $this->timetableQueryForSchool()->lockForUpdate()->findOrFail($timetable->id);
            $this->assertLoadedRevision($lockedTimetable);
            DB::table('timetable_time_slot_weekday')->whereIn('id', array_filter([$source->id, $target?->id]))->delete();
            $this->insertMovedCell($source, $targetSlotId, $targetWeekdayId);
            if ($target) {
                $this->insertMovedCell($target, $sourceSlotId, $sourceWeekdayId);
            }
            $lockedTimetable->update(['revision' => $lockedTimetable->revision + 1, 'status' => 'draft', 'published_at' => null, 'published_by' => null]);
        });
        $this->cancelMoveOrSwap();
        $this->loadTimetableForBuilding($this->timetableId);
        session()->flash('success', $target ? 'Periods swapped successfully.' : 'Period moved successfully.');
    }

    protected function insertMovedCell(object $cell, int $slotId, int $weekdayId): void
    {
        DB::table('timetable_time_slot_weekday')->insert([
            'timetable_time_slot_id' => $slotId, 'weekday_id' => $weekdayId,
            'timetable_time_slot_weekdayable_id' => $cell->timetable_time_slot_weekdayable_id,
            'timetable_time_slot_weekdayable_type' => $cell->timetable_time_slot_weekdayable_type,
            'teacher_id' => $cell->teacher_id, 'is_locked' => false, 'source' => 'manual',
            'block_uuid' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function clearGenerationPreview(): void
    {
        $this->generationPreview = [];
        $this->generationValidation = [];
        $this->unscheduledSubjects = [];
        $this->generationRunId = null;
        $this->previewBaseRevision = null;
    }

    protected function generationSettings(): array
    {
        return [
            'morning_priority' => $this->morningPriority,
            'subject_clash_policy' => $this->subjectClashPolicy,
            'search_limit' => $this->generationSearchLimit,
        ];
    }

    protected function assertLoadedRevision(Timetable $timetable): void
    {
        if ($this->loadedRevision !== null && (int) $timetable->revision !== $this->loadedRevision) {
            throw ValidationException::withMessages([
                'timetableRevision' => 'Another administrator changed this timetable. Reload it before applying your change.',
            ]);
        }
    }

    // Custom timetable items
    public function saveCustomItem()
    {
        $isEditing = ! empty($this->customItemId);

        $this->ensureCan($isEditing
            ? ['update custom timetable items', 'update custom timetable item']
            : ['create custom timetable items', 'create custom timetable item']
        );

        $validated = $this->validate([
            'customItemName' => [
                'required',
                'string',
                'max:255',
                Rule::unique('custom_timetable_items', 'name')
                    ->where(fn ($query) => $query->where('school_id', auth()->user()->school_id))
                    ->ignore($this->customItemId),
            ],
        ]);

        if ($isEditing) {
            $item = CustomTimetableItem::query()->findOrFail($this->customItemId);
            $item->update(['name' => $validated['customItemName']]);
            session()->flash('success', 'Custom item updated successfully');
        } else {
            CustomTimetableItem::create([
                'name' => $validated['customItemName'],
                'school_id' => auth()->user()->school_id,
            ]);
            session()->flash('success', 'Custom item created successfully');
        }

        $this->resetCustomItemForm();
        $this->loadCustomItems();
    }

    public function editCustomItem($customItemId)
    {
        $this->ensureCan(['update custom timetable items', 'update custom timetable item']);

        $item = CustomTimetableItem::query()->findOrFail($customItemId);

        $this->customItemId = $item->id;
        $this->customItemName = $item->name;
        $this->mode = 'custom-items';
    }

    public function cancelCustomItemEdit()
    {
        $this->resetCustomItemForm();
    }

    public function deleteCustomItem($customItemId)
    {
        $this->ensureCan(['delete custom timetable items', 'delete custom timetable item']);

        $item = CustomTimetableItem::query()->findOrFail($customItemId);

        DB::table('timetable_time_slot_weekday')
            ->where('timetable_time_slot_weekdayable_type', CustomTimetableItem::class)
            ->where('timetable_time_slot_weekdayable_id', $item->id)
            ->delete();

        $item->delete();

        if ((int) $this->customItemId === (int) $item->id) {
            $this->resetCustomItemForm();
        }

        $this->loadCustomItems();
        session()->flash('success', 'Custom item deleted successfully');
    }

    // Helpers
    public function resetTimetableForm()
    {
        $this->reset(['timetableId', 'name', 'description', 'my_class_id']);
        $this->schoolDayStartsAt = '08:00';
        $this->lessonDuration = 40;
        $this->lessonCount = 8;
        $this->shortBreakAfter = 3;
        $this->shortBreakDuration = 20;
        $this->lunchAfter = 6;
        $this->lunchDuration = 40;
    }

    public function generatedSchedulePreview(): array
    {
        try {
            $cursor = Carbon::createFromFormat('H:i', $this->schoolDayStartsAt ?: '08:00');
        } catch (\Throwable) {
            $cursor = Carbon::createFromFormat('H:i', '08:00');
        }
        $slots = [];
        $lessonCount = max(1, min(12, (int) $this->lessonCount));

        for ($period = 1; $period <= $lessonCount; $period++) {
            if ($period > 1 && (int) $this->shortBreakAfter === $period - 1) {
                $slots[] = $this->makePreviewSlot($cursor, (int) $this->shortBreakDuration, 'Short break', true);
            }

            if ($period > 1 && (int) $this->lunchAfter === $period - 1) {
                $slots[] = $this->makePreviewSlot($cursor, (int) $this->lunchDuration, 'Lunch break', true);
            }

            $slots[] = $this->makePreviewSlot($cursor, max(20, (int) $this->lessonDuration), 'Period '.$period, false);
        }

        return $slots;
    }

    protected function makePreviewSlot(Carbon &$cursor, int $minutes, string $label, bool $isBreak): array
    {
        $start = $cursor->format('H:i');
        $cursor = $cursor->copy()->addMinutes(max(1, $minutes));

        return ['label' => $label, 'start' => $start, 'stop' => $cursor->format('H:i'), 'is_break' => $isBreak];
    }

    public function resetCustomItemForm()
    {
        $this->reset(['customItemId', 'customItemName']);
    }

    protected function classExistsInScope(int $classId): bool
    {
        return $this->classes?->contains('id', $classId) ?? false;
    }

    protected function timetableQueryForSchool()
    {
        if (! $this->activeSemesterId) {
            return Timetable::query()->whereRaw('1 = 0');
        }

        $query = Timetable::whereHas('myClass.classGroup', function ($query) {
            $query->where('school_id', auth()->user()->school_id);
        })->where('semester_id', $this->activeSemesterId);

        if (auth()->user()->hasAnyRole(['student', 'parent'])) {
            $query->whereIn('my_class_id', $this->classes?->pluck('id') ?? collect());
            $query->where('status', 'published');
        }

        if ($this->isRestrictedTeacher()) {
            $classIds = $this->restrictedTeacherAllClassIds();

            if ($classIds->isEmpty()) {
                return Timetable::query()->whereRaw('1 = 0');
            }

            $query->whereIn('my_class_id', $classIds);
        }

        return $query;
    }

    protected function hydrateModeFromRoute(): void
    {
        $routeName = request()->route()?->getName();

        if ($routeName === 'timetables.create') {
            $this->mode = 'create';

            return;
        }

        if (in_array($routeName, ['custom-timetable-items.index', 'custom-timetable-items.create'], true)) {
            $this->mode = 'custom-items';

            return;
        }

        if (! in_array($this->mode, ['list', 'create', 'edit', 'build', 'custom-items'], true)) {
            $this->mode = 'list';
        }
    }

    protected function hydratePermissionFlags(): void
    {
        $this->canReadTimetable = $this->canAnyPermission(['read timetable']);
        $this->canCreateTimetable = $this->canAnyPermission(['create timetable']);
        $this->canUpdateTimetable = $this->canAnyPermission(['update timetable']);
        $this->canDeleteTimetable = $this->canAnyPermission(['delete timetable']);

        $this->canReadCustomItems = $this->canAnyPermission(['read custom timetable items', 'read custom timetable item']);
        $this->canCreateCustomItems = $this->canAnyPermission(['create custom timetable items', 'create custom timetable item']);
        $this->canUpdateCustomItems = $this->canAnyPermission(['update custom timetable items', 'update custom timetable item']);
        $this->canDeleteCustomItems = $this->canAnyPermission(['delete custom timetable items', 'delete custom timetable item']);

        if ($this->isRestrictedTeacher()) {
            $this->canCreateTimetable = false;
            $this->canUpdateTimetable = false;
            $this->canDeleteTimetable = false;
            $this->canReadCustomItems = false;
            $this->canCreateCustomItems = false;
            $this->canUpdateCustomItems = false;
            $this->canDeleteCustomItems = false;
        }
    }

    protected function canAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (auth()->user()->can($permission)) {
                return true;
            }
        }

        return false;
    }

    protected function modeIsAllowed(string $mode): bool
    {
        return match ($mode) {
            'list' => $this->canReadTimetable,
            'create' => $this->canCreateTimetable,
            'edit' => $this->canUpdateTimetable,
            'build' => $this->canReadTimetable || $this->canUpdateTimetable,
            'custom-items' => $this->canReadCustomItems || $this->canCreateCustomItems || $this->canUpdateCustomItems || $this->canDeleteCustomItems,
            default => false,
        };
    }

    protected function ensureCan(array $permissions): void
    {
        foreach ($permissions as $permission) {
            if (auth()->user()->can($permission)) {
                return;
            }
        }

        abort(403);
    }

    public function render()
    {
        $pageTitle = auth()->user()->hasAnyRole(['student', 'parent']) ? 'View Timetable' : 'Manage Timetables';

        return view('livewire.timetable.manage-timetables')
            ->layout('layouts.dashboard', [
                'breadcrumbs' => [
                    ['href' => route('dashboard'), 'text' => 'Dashboard'],
                    ['href' => route('timetables.index'), 'text' => $pageTitle, 'active' => true],
                ],
            ])
            ->title($pageTitle);
    }
}
