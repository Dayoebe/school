<?php

namespace App\Livewire\Students;

use App\Models\AcademicYear;
use App\Models\Graduation;
use App\Models\MyClass;
use App\Models\Section;
use App\Models\StudentPeriodStatus;
use App\Models\StudentRecord;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class FormerStudents extends Component
{
    use WithPagination;

    private const FORMER_STATUSES = ['withdrawn', 'transferred', 'expelled', 'inactive'];

    public string $search = '';

    public string $status = 'all';

    public string $academicYearId = '';

    public int $perPage = 25;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function updatingAcademicYearId(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'status', 'academicYearId']);
        $this->resetPage();
    }

    public function render()
    {
        $events = $this->formerStudentEvents();
        $page = $this->getPage();

        $records = new LengthAwarePaginator(
            $events->forPage($page, $this->perPage)->values(),
            $events->count(),
            $this->perPage,
            $page,
            ['path' => request()->url(), 'pageName' => 'page']
        );

        return view('livewire.students.former-students', [
            'records' => $records,
            'academicYears' => AcademicYear::query()
                ->where('school_id', auth()->user()->school_id)
                ->orderByDesc('start_year')
                ->get(),
            'summary' => $this->summary(),
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    private function formerStudentEvents(): Collection
    {
        $events = collect();

        if (in_array($this->status, ['all', 'graduated'], true)) {
            $events = $events
                ->concat($this->graduationEvents())
                ->concat($this->legacyGraduationEvents());
        }

        if ($this->status !== 'graduated') {
            $events = $events->concat($this->periodStatusEvents());
        }

        return $events
            ->sortByDesc(fn (array $event) => $event['event_date']?->getTimestamp() ?? 0)
            ->values();
    }

    private function graduationEvents(): Collection
    {
        return Graduation::query()
            ->where('school_id', auth()->user()->school_id)
            ->when($this->academicYearId !== '', fn ($query) => $query->where('academic_year_id', $this->academicYearId))
            ->when($this->search !== '', function ($query) {
                $search = '%'.trim($this->search).'%';

                $query->whereHas('studentRecord', function ($studentQuery) use ($search) {
                    $studentQuery->where('admission_number', 'like', $search)
                        ->orWhereHas('user', fn ($userQuery) => $userQuery->withTrashed()->where('name', 'like', $search));
                });
            })
            ->with([
                'studentRecord.user' => fn ($query) => $query->withTrashed(),
                'academicYear',
                'graduationClass' => fn ($query) => $query->withTrashed(),
                'graduationSection',
            ])
            ->get()
            ->map(function (Graduation $graduation) {
                $studentRecord = $graduation->studentRecord;
                $user = $studentRecord?->user;

                return [
                    'key' => 'graduation-'.$graduation->id,
                    'student_record_id' => $studentRecord?->id,
                    'user_id' => $user?->id,
                    'user_deleted' => $user?->trashed() ?? false,
                    'name' => $user?->name ?? 'Student record unavailable',
                    'admission_number' => $studentRecord?->admission_number,
                    'status' => 'graduated',
                    'status_label' => 'Graduated',
                    'academic_year' => $graduation->academicYear?->name,
                    'semester' => null,
                    'last_class' => $graduation->graduationClass?->name,
                    'last_section' => $graduation->graduationSection?->name,
                    'event_date' => $graduation->graduation_date,
                    'date_label' => 'Graduated on',
                    'reason' => $graduation->remarks,
                    'certificate_number' => $graduation->certificate_number,
                    'recorded_by' => null,
                ];
            });
    }

    private function periodStatusEvents(): Collection
    {
        $statuses = StudentPeriodStatus::query()
            ->where('school_id', auth()->user()->school_id)
            ->whereIn('status', self::FORMER_STATUSES)
            ->when($this->status !== 'all', fn ($query) => $query->where('status', $this->status))
            ->when($this->academicYearId !== '', fn ($query) => $query->where('academic_year_id', $this->academicYearId))
            ->when($this->search !== '', function ($query) {
                $search = '%'.trim($this->search).'%';

                $query->whereHas('studentRecord', function ($studentQuery) use ($search) {
                    $studentQuery->where('admission_number', 'like', $search)
                        ->orWhereHas('user', fn ($userQuery) => $userQuery->withTrashed()->where('name', 'like', $search));
                });
            })
            ->with([
                'studentRecord.user' => fn ($query) => $query->withTrashed(),
                'studentRecord.baseClass' => fn ($query) => $query->withTrashed(),
                'academicYear',
                'semester',
                'recorder' => fn ($query) => $query->withTrashed(),
            ])
            ->get();

        if ($statuses->isEmpty()) {
            return collect();
        }

        $placements = DB::table('academic_year_student_record')
            ->whereIn('student_record_id', $statuses->pluck('student_record_id')->unique())
            ->whereIn('academic_year_id', $statuses->pluck('academic_year_id')->unique())
            ->get()
            ->keyBy(fn ($placement) => $placement->student_record_id.'-'.$placement->academic_year_id);

        $classes = MyClass::withTrashed()
            ->whereIn('id', $placements->pluck('my_class_id')->filter()->unique())
            ->get()
            ->keyBy('id');
        $sections = Section::query()
            ->whereIn('id', $placements->pluck('section_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        return $statuses->map(function (StudentPeriodStatus $periodStatus) use ($placements, $classes, $sections) {
            $studentRecord = $periodStatus->studentRecord;
            $user = $studentRecord?->user;
            $placement = $placements->get($periodStatus->student_record_id.'-'.$periodStatus->academic_year_id);
            $class = $placement ? $classes->get($placement->my_class_id) : $studentRecord?->baseClass;
            $section = $placement?->section_id ? $sections->get($placement->section_id) : null;

            return [
                'key' => 'status-'.$periodStatus->id,
                'student_record_id' => $studentRecord?->id,
                'user_id' => $user?->id,
                'user_deleted' => $user?->trashed() ?? false,
                'name' => $user?->name ?? 'Student record unavailable',
                'admission_number' => $studentRecord?->admission_number,
                'status' => $periodStatus->status,
                'status_label' => $this->statusOptions()[$periodStatus->status] ?? ucfirst($periodStatus->status),
                'academic_year' => $periodStatus->academicYear?->name,
                'semester' => $periodStatus->semester?->name,
                'last_class' => $class?->name,
                'last_section' => $section?->name,
                'event_date' => $periodStatus->created_at,
                'date_label' => 'Status recorded on',
                'reason' => $periodStatus->reason ?: $periodStatus->notes,
                'certificate_number' => null,
                'recorded_by' => $periodStatus->recorder?->name,
            ];
        });
    }

    private function legacyGraduationEvents(): Collection
    {
        $studentRecords = StudentRecord::query()
            ->withoutGlobalScope('notGraduated')
            ->where('is_graduated', true)
            ->whereDoesntHave('graduation')
            ->whereHas('user', fn ($query) => $query->withTrashed()->where('school_id', auth()->user()->school_id))
            ->when($this->search !== '', function ($query) {
                $search = '%'.trim($this->search).'%';

                $query->where(function ($studentQuery) use ($search) {
                    $studentQuery->where('admission_number', 'like', $search)
                        ->orWhereHas('user', fn ($userQuery) => $userQuery->withTrashed()->where('name', 'like', $search));
                });
            })
            ->with(['user' => fn ($query) => $query->withTrashed()])
            ->get();

        if ($studentRecords->isEmpty()) {
            return collect();
        }

        $placements = DB::table('academic_year_student_record as placement')
            ->join('academic_years as academic_year', 'academic_year.id', '=', 'placement.academic_year_id')
            ->whereIn('placement.student_record_id', $studentRecords->pluck('id'))
            ->when($this->academicYearId !== '', fn ($query) => $query->where('placement.academic_year_id', $this->academicYearId))
            ->select('placement.*')
            ->orderByDesc('academic_year.start_year')
            ->get()
            ->groupBy('student_record_id')
            ->map->first();

        if ($this->academicYearId !== '') {
            $studentRecords = $studentRecords->whereIn('id', $placements->keys());
        }

        $classes = MyClass::withTrashed()
            ->whereIn('id', $placements->pluck('my_class_id')->filter()->unique())
            ->get()
            ->keyBy('id');
        $sections = Section::query()
            ->whereIn('id', $placements->pluck('section_id')->filter()->unique())
            ->get()
            ->keyBy('id');
        $academicYears = AcademicYear::query()
            ->whereIn('id', $placements->pluck('academic_year_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        return $studentRecords->map(function (StudentRecord $studentRecord) use ($placements, $classes, $sections, $academicYears) {
            $placement = $placements->get($studentRecord->id);
            $user = $studentRecord->user;

            return [
                'key' => 'legacy-graduation-'.$studentRecord->id,
                'student_record_id' => $studentRecord->id,
                'user_id' => $user?->id,
                'user_deleted' => $user?->trashed() ?? false,
                'name' => $user?->name ?? 'Student record unavailable',
                'admission_number' => $studentRecord->admission_number,
                'status' => 'graduated',
                'status_label' => 'Graduated (legacy record)',
                'academic_year' => $placement ? $academicYears->get($placement->academic_year_id)?->name : null,
                'semester' => null,
                'last_class' => $placement ? $classes->get($placement->my_class_id)?->name : null,
                'last_section' => $placement?->section_id ? $sections->get($placement->section_id)?->name : null,
                'event_date' => null,
                'date_label' => 'Graduation date',
                'reason' => 'Marked as graduated, but no formal graduation record or date was found.',
                'certificate_number' => null,
                'recorded_by' => null,
            ];
        });
    }

    private function summary(): array
    {
        $schoolId = auth()->user()->school_id;
        $statusCounts = StudentPeriodStatus::query()
            ->where('school_id', $schoolId)
            ->whereIn('status', self::FORMER_STATUSES)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');
        $graduatedStudentIds = StudentRecord::query()
            ->withoutGlobalScope('notGraduated')
            ->where('is_graduated', true)
            ->whereHas('user', fn ($query) => $query->withTrashed()->where('school_id', $schoolId))
            ->pluck('id');
        $studentIds = $graduatedStudentIds
            ->merge(StudentPeriodStatus::query()
                ->where('school_id', $schoolId)
                ->whereIn('status', self::FORMER_STATUSES)
                ->pluck('student_record_id'))
            ->unique();

        return [
            'students' => $studentIds->count(),
            'graduated' => $graduatedStudentIds->count(),
            'transferred' => (int) ($statusCounts['transferred'] ?? 0),
            'withdrawn' => (int) ($statusCounts['withdrawn'] ?? 0),
            'expelled' => (int) ($statusCounts['expelled'] ?? 0),
            'inactive' => (int) ($statusCounts['inactive'] ?? 0),
        ];
    }

    private function statusOptions(): array
    {
        return [
            'graduated' => 'Graduated',
            'transferred' => 'Transferred',
            'withdrawn' => 'Withdrawn / Drop Out',
            'expelled' => 'Expelled',
            'inactive' => 'Inactive',
        ];
    }
}
