<?php

namespace App\Livewire\Dojo;

use App\Models\DojoAward;
use App\Models\DojoBadge;
use App\Models\DojoCategory;
use App\Models\DojoPointTransaction;
use App\Models\DojoSetting;
use App\Models\DojoStudentBadge;
use App\Models\DojoWeeklySummary;
use App\Models\DojoWeeklyWinner;
use App\Models\ParentRecord;
use App\Models\StudentRecognition;
use App\Models\User;
use App\Services\DojoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;

class DojoHub extends Component
{
    use WithFileUploads;

    public string $tab = 'overview';

    public string $classId = '';

    public string $categoryId = '';

    public array $selectedStudentIds = [];

    public string $reason = '';

    public string $studentSearch = '';

    public $evidence = null;

    public bool $bulkConfirmation = false;

    public string $profileStudentId = '';

    public string $categoryName = '';

    public ?int $categoryEditingId = null;

    public string $categoryGroup = 'academic';

    public int $categoryPoints = 5;

    public string $categoryDescription = '';

    public bool $categoryRequiresReview = false;

    public bool $categoryRestricted = false;

    public array $categoryTeacherIds = [];

    public string $badgeName = '';

    public ?int $badgeEditingId = null;

    public string $badgeGroup = '';

    public int $badgeMinimumPoints = 25;

    public string $badgeDescription = '';

    public bool $badgeRecurring = false;

    public string $reviewNote = '';

    public string $correctionReason = '';

    public array $winnerSelections = [];

    public array $winnerOverrideReasons = [];

    public int $minimumWeeklyPoints = 5;

    public bool $preventConsecutiveWins = false;

    public bool $showScorePublicly = true;

    public int $weekStartsOn = 1;

    public string $weekStartsAt = '00:00';

    public int $weekClosesOn = 5;

    public string $weekClosesAt = '17:00';

    public string $manualBadgeId = '';

    public string $manualBadgeStudentId = '';

    public string $manualBadgeReason = '';

    public string $reportTeacherId = '';

    public string $reportCategoryId = '';

    public string $reportStudentId = '';

    public string $reportDateFrom = '';

    public string $reportDateTo = '';

    public function mount(DojoService $service): void
    {
        abort_unless(auth()->user()?->can('view dojo'), 403);
        $user = auth()->user();
        $settings = $service->ensureDefaults((int) $user->school_id, $user->id);
        $this->minimumWeeklyPoints = (int) ($settings->minimum_weekly_points ?? 5);
        $this->preventConsecutiveWins = (bool) ($settings->prevent_consecutive_wins ?? false);
        $this->showScorePublicly = (bool) ($settings->show_score_publicly ?? true);
        $this->weekStartsOn = (int) ($settings->week_starts_on ?? 1);
        $this->weekStartsAt = substr((string) ($settings->week_starts_at ?? '00:00:00'), 0, 5);
        $this->weekClosesOn = (int) ($settings->week_closes_on ?? 5);
        $this->weekClosesAt = substr((string) ($settings->week_closes_at ?? '17:00:00'), 0, 5);

        if ($user->hasRole('student')) {
            $this->profileStudentId = (string) $user->id;
        } elseif ($user->hasRole('parent')) {
            $this->profileStudentId = (string) $this->permittedProfileStudents()->value('id');
        } else {
            $this->classId = (string) $service->classesFor($user)->orderBy('name')->value('id');
        }
    }

    public function updatedClassId(): void
    {
        $this->selectedStudentIds = [];
        $this->bulkConfirmation = false;
    }

    public function prepareAward(): void
    {
        abort_unless(auth()->user()->can('award dojo points'), 403);
        $this->validate(['classId' => 'required|integer', 'categoryId' => 'required|integer', 'selectedStudentIds' => 'required|array|min:1|max:50', 'reason' => 'required|string|min:5|max:600', 'evidence' => 'nullable|file|max:5120']);
        $this->bulkConfirmation = true;
    }

    public function confirmAward(DojoService $service): void
    {
        abort_unless($this->bulkConfirmation, 422);
        $user = auth()->user();
        $category = $service->categoriesFor($user)->findOrFail((int) $this->categoryId);
        $students = User::query()->where('school_id', $user->school_id)->whereIn('id', $this->selectedStudentIds)->role('student')->get();
        abort_unless($students->count() === count(array_unique($this->selectedStudentIds)), 422, 'One or more selected students are unavailable.');
        $path = $this->evidence?->store('dojo-evidence/school-'.$user->school_id);
        foreach ($students as $student) {
            $service->award($student, $user, $category, ['my_class_id' => (int) $this->classId, 'reason' => $this->reason, 'evidence_path' => $path]);
        }
        $count = $students->count();
        $this->reset(['selectedStudentIds', 'reason', 'evidence', 'bulkConfirmation']);
        session()->flash('success', "Dojo points recorded for {$count} student(s). Each student has an individual audit record.");
    }

    public function cancelAward(): void
    {
        $this->bulkConfirmation = false;
    }

    public function saveCategory(): void
    {
        abort_unless(auth()->user()->can('manage dojo'), 403);
        $data = $this->validate(['categoryName' => 'required|string|max:140', 'categoryGroup' => 'required|in:academic,behaviour', 'categoryPoints' => 'required|integer|min:1|max:100', 'categoryDescription' => 'nullable|string|max:1000', 'categoryRequiresReview' => 'boolean', 'categoryRestricted' => 'boolean', 'categoryTeacherIds' => 'array', 'categoryTeacherIds.*' => 'integer|distinct|exists:users,id']);
        $validTeachers = User::query()->where('school_id', auth()->user()->school_id)->role('teacher')->whereIn('id', $data['categoryTeacherIds'])->pluck('id');
        abort_if($data['categoryRestricted'] && $validTeachers->count() !== count($data['categoryTeacherIds']), 422, 'Every selected category teacher must belong to this school.');
        $duplicate = DojoCategory::query()->where('school_id', auth()->user()->school_id)->where('name', trim($data['categoryName']))
            ->when($this->categoryEditingId, fn ($query) => $query->where('id', '!=', $this->categoryEditingId))->exists();
        abort_if($duplicate, 422, 'A Dojo category with this name already exists.');
        $category = $this->categoryEditingId
            ? DojoCategory::query()->where('school_id', auth()->user()->school_id)->findOrFail($this->categoryEditingId)
            : new DojoCategory(['school_id' => auth()->user()->school_id]);
        $category->fill([
            'name' => trim($data['categoryName']),
            'group' => $data['categoryGroup'], 'default_points' => $data['categoryPoints'], 'description' => trim($data['categoryDescription']) ?: null,
            'requires_review' => $data['categoryRequiresReview'], 'restricted_to_selected_teachers' => $data['categoryRestricted'], 'active' => true,
        ]);
        if (! $category->exists) {
            $category->created_by = auth()->id();
        }
        $category->save();
        $category->teachers()->sync($data['categoryRestricted'] ? $validTeachers : []);
        $this->reset(['categoryEditingId', 'categoryName', 'categoryDescription', 'categoryRequiresReview', 'categoryRestricted', 'categoryTeacherIds']);
        $this->categoryGroup = 'academic';
        $this->categoryPoints = 5;
        session()->flash('success', 'Dojo category saved.');
    }

    public function toggleCategory(int $categoryId): void
    {
        abort_unless(auth()->user()->can('manage dojo'), 403);
        $category = DojoCategory::query()->where('school_id', auth()->user()->school_id)->findOrFail($categoryId);
        $category->update(['active' => ! $category->active]);
    }

    public function editCategory(int $categoryId): void
    {
        abort_unless(auth()->user()->can('manage dojo'), 403);
        $category = DojoCategory::query()->where('school_id', auth()->user()->school_id)->with('teachers:id')->findOrFail($categoryId);
        $this->categoryEditingId = $category->id;
        $this->categoryName = $category->name;
        $this->categoryGroup = $category->group;
        $this->categoryPoints = $category->default_points;
        $this->categoryDescription = (string) $category->description;
        $this->categoryRequiresReview = $category->requires_review;
        $this->categoryRestricted = $category->restricted_to_selected_teachers;
        $this->categoryTeacherIds = $category->teachers->pluck('id')->map(fn ($id) => (string) $id)->all();
    }

    public function saveBadge(): void
    {
        abort_unless(auth()->user()->can('manage dojo'), 403);
        $data = $this->validate(['badgeName' => 'required|string|max:140', 'badgeGroup' => 'nullable|in:academic,behaviour', 'badgeMinimumPoints' => 'required|integer|min:1|max:10000', 'badgeDescription' => 'nullable|string|max:1000', 'badgeRecurring' => 'boolean']);
        $duplicate = DojoBadge::query()->where('school_id', auth()->user()->school_id)->where('name', trim($data['badgeName']))
            ->when($this->badgeEditingId, fn ($query) => $query->where('id', '!=', $this->badgeEditingId))->exists();
        abort_if($duplicate, 422, 'A Dojo badge with this name already exists.');
        $badge = $this->badgeEditingId
            ? DojoBadge::query()->where('school_id', auth()->user()->school_id)->findOrFail($this->badgeEditingId)
            : new DojoBadge(['school_id' => auth()->user()->school_id]);
        $badge->fill([
            'name' => trim($data['badgeName']),
            'group' => $data['badgeGroup'] ?: null, 'minimum_points' => $data['badgeMinimumPoints'], 'description' => trim($data['badgeDescription']) ?: null,
            'recurring' => $data['badgeRecurring'], 'active' => true,
        ])->save();
        $this->reset(['badgeEditingId', 'badgeName', 'badgeGroup', 'badgeDescription', 'badgeRecurring']);
        $this->badgeMinimumPoints = 25;
        session()->flash('success', 'Dojo badge saved.');
    }

    public function editBadge(int $badgeId): void
    {
        abort_unless(auth()->user()->can('manage dojo'), 403);
        $badge = DojoBadge::query()->where('school_id', auth()->user()->school_id)->findOrFail($badgeId);
        $this->badgeEditingId = $badge->id;
        $this->badgeName = $badge->name;
        $this->badgeGroup = (string) $badge->group;
        $this->badgeMinimumPoints = (int) $badge->minimum_points;
        $this->badgeDescription = (string) $badge->description;
        $this->badgeRecurring = $badge->recurring;
    }

    public function toggleBadge(int $badgeId): void
    {
        abort_unless(auth()->user()->can('manage dojo'), 403);
        $badge = DojoBadge::query()->where('school_id', auth()->user()->school_id)->findOrFail($badgeId);
        $badge->update(['active' => ! $badge->active]);
    }

    public function awardBadge(): void
    {
        abort_unless(auth()->user()->can('manage dojo'), 403);
        $data = $this->validate(['manualBadgeId' => 'required|integer', 'manualBadgeStudentId' => 'required|integer', 'manualBadgeReason' => 'required|string|min:5|max:600']);
        $badge = DojoBadge::query()->where('school_id', auth()->user()->school_id)->where('active', true)->findOrFail($data['manualBadgeId']);
        $student = User::query()->where('school_id', auth()->user()->school_id)->role('student')->findOrFail($data['manualBadgeStudentId']);
        $occurrenceKey = $badge->recurring ? 'manual-'.now()->format('YmdHisv').'-'.auth()->id() : 'lifetime';
        $alreadyEarned = DojoStudentBadge::query()->where('dojo_badge_id', $badge->id)->where('student_id', $student->id)
            ->where('occurrence_key', $occurrenceKey)->exists();
        abort_if($alreadyEarned, 422, 'This non-recurring badge has already been awarded to the student.');
        DojoStudentBadge::query()->create([
            'dojo_badge_id' => $badge->id, 'student_id' => $student->id,
            'academic_year_id' => auth()->user()->school?->academic_year_id, 'awarded_by' => auth()->id(),
            'source' => 'manual', 'reason' => trim($data['manualBadgeReason']), 'awarded_at' => now(),
            'occurrence_key' => $occurrenceKey,
        ]);
        $this->reset(['manualBadgeId', 'manualBadgeStudentId', 'manualBadgeReason']);
        session()->flash('success', 'Manual badge award recorded with its reason and awarding staff member.');
    }

    public function exportReport(): mixed
    {
        abort_unless(auth()->user()->can('view dojo reports'), 403);
        $this->validate([
            'reportTeacherId' => 'nullable|integer', 'reportCategoryId' => 'nullable|integer',
            'reportStudentId' => 'nullable|integer', 'reportDateFrom' => 'nullable|date',
            'reportDateTo' => 'nullable|date|after_or_equal:reportDateFrom',
        ]);
        $rows = DojoPointTransaction::query()->where('school_id', auth()->user()->school_id)->with(['student:id,name', 'category:id,name', 'schoolClass:id,name'])
            ->when($this->classId, fn ($query) => $query->where('my_class_id', $this->classId))
            ->when($this->reportTeacherId, fn ($query) => $query->whereHas('award', fn ($award) => $award->where('awarded_by', $this->reportTeacherId)))
            ->when($this->reportCategoryId, fn ($query) => $query->where('dojo_category_id', $this->reportCategoryId))
            ->when($this->reportStudentId, fn ($query) => $query->where('student_id', $this->reportStudentId))
            ->when($this->reportDateFrom, fn ($query) => $query->whereDate('occurred_at', '>=', $this->reportDateFrom))
            ->when($this->reportDateTo, fn ($query) => $query->whereDate('occurred_at', '<=', $this->reportDateTo))
            ->latest('occurred_at')->get();

        return response()->streamDownload(function () use ($rows): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Date', 'Student', 'Class', 'Category', 'Group', 'Points']);
            foreach ($rows as $row) {
                fputcsv($stream, [$row->occurred_at?->toDateTimeString(), $row->student?->name, $row->schoolClass?->name, $row->category?->name, $row->group, $row->points]);
            }
            fclose($stream);
        }, 'water-spring-dojo-report-'.now()->format('Ymd-His').'.csv');
    }

    public function reviewAward(int $awardId, string $decision, DojoService $service): void
    {
        $award = DojoAward::query()->where('school_id', auth()->user()->school_id)->findOrFail($awardId);
        $service->review($award, auth()->user(), $decision, $this->reviewNote);
        $this->reviewNote = '';
        session()->flash('success', 'Dojo award review recorded.');
    }

    public function correctAward(int $awardId, DojoService $service): void
    {
        $this->validate(['correctionReason' => 'required|string|min:5|max:600']);
        $award = DojoAward::query()->where('school_id', auth()->user()->school_id)->findOrFail($awardId);
        $service->correct($award, auth()->user(), $this->correctionReason);
        $this->correctionReason = '';
        session()->flash('success', 'Correction recorded without altering the original transaction.');
    }

    public function saveSettings(): void
    {
        abort_unless(auth()->user()->can('manage dojo'), 403);
        $data = $this->validate(['minimumWeeklyPoints' => 'required|integer|min:1|max:500', 'preventConsecutiveWins' => 'boolean', 'showScorePublicly' => 'boolean', 'weekStartsOn' => 'required|integer|between:0,6', 'weekStartsAt' => 'required|date_format:H:i', 'weekClosesOn' => 'required|integer|between:0,6', 'weekClosesAt' => 'required|date_format:H:i']);
        DojoSetting::query()->where('school_id', auth()->user()->school_id)->update([
            'minimum_weekly_points' => $data['minimumWeeklyPoints'], 'prevent_consecutive_wins' => $data['preventConsecutiveWins'], 'show_score_publicly' => $data['showScorePublicly'],
            'week_starts_on' => $data['weekStartsOn'], 'week_starts_at' => $data['weekStartsAt'],
            'week_closes_on' => $data['weekClosesOn'], 'week_closes_at' => $data['weekClosesAt'],
        ]);
        session()->flash('success', 'Dojo weekly rules updated.');
    }

    public function calculateWeekly(DojoService $service): void
    {
        abort_unless(auth()->user()->can('approve dojo winners'), 403);
        $settings = DojoSetting::query()->where('school_id', auth()->user()->school_id)->firstOrFail();
        $service->calculateWeek(auth()->user()->school, now()->startOfWeek($settings->week_starts_on));
        session()->flash('success', 'Weekly class rankings recalculated from approved ledger transactions.');
    }

    public function approveWinner(int $winnerId, DojoService $service): void
    {
        $winner = DojoWeeklyWinner::query()->where('school_id', auth()->user()->school_id)->findOrFail($winnerId);
        $studentId = (int) ($this->winnerSelections[$winnerId] ?? $winner->proposed_student_id);
        $service->approveWinner($winner, auth()->user(), $studentId, $this->winnerOverrideReasons[$winnerId] ?? null);
        session()->flash('success', 'Winner approved and transferred to the existing Face of the Week workflow as a reviewable draft.');
    }

    public function rejectWinner(int $winnerId): void
    {
        abort_unless(auth()->user()->can('approve dojo winners'), 403);
        DojoWeeklyWinner::query()->where('school_id', auth()->user()->school_id)->findOrFail($winnerId)->update(['status' => 'rejected', 'reviewed_by' => auth()->id(), 'reviewed_at' => now()]);
    }

    private function permittedProfileStudents(): Builder
    {
        $user = auth()->user();
        if ($user->hasRole('student')) {
            return User::query()->whereKey($user->id);
        }
        if ($user->hasRole('parent')) {
            $ids = ParentRecord::query()->active()->where('user_id', $user->id)->whereNotNull('verified_at')->where('can_view_academics', true)->pluck('student_id');

            return User::query()->where('school_id', $user->school_id)->whereIn('id', $ids);
        }

        return User::query()->where('school_id', $user->school_id)->role('student');
    }

    public function render(DojoService $service)
    {
        $user = auth()->user();
        $dojoSettings = DojoSetting::query()->where('school_id', $user->school_id)->firstOrFail();
        $currentWeekStart = now()->startOfWeek($dojoSettings->week_starts_on)->setTimeFromTimeString($dojoSettings->week_starts_at);
        $isStaff = $user->hasAnyRole(['teacher', 'principal', 'admin', 'super-admin', 'super_admin']);
        $classes = $isStaff ? $service->classesFor($user)->orderBy('name')->get() : collect();
        $students = $this->classId && $classes->contains('id', (int) $this->classId)
            ? $classes->firstWhere('id', (int) $this->classId)->studentsForAcademicYear($user->school?->academic_year_id) : collect();
        if (trim($this->studentSearch) !== '') {
            $needle = mb_strtolower(trim($this->studentSearch));
            $students = $students->filter(fn (User $student): bool => str_contains(mb_strtolower($student->name), $needle));
        }
        $categories = DojoCategory::query()->where('school_id', $user->school_id)->orderBy('group')->orderBy('name')->get();
        $badges = DojoBadge::query()->where('school_id', $user->school_id)->orderBy('name')->get();
        $teachers = $user->can('manage dojo') ? User::query()->where('school_id', $user->school_id)->role('teacher')->orderBy('name')->get(['id', 'name']) : collect();
        $awardCategories = $user->can('award dojo points') ? $service->categoriesFor($user)->orderBy('group')->orderBy('name')->get() : collect();
        $recentAwards = DojoAward::query()->where('school_id', $user->school_id)->with(['student:id,name', 'teacher:id,name', 'category', 'schoolClass:id,name', 'transaction'])
            ->when($user->hasRole('student'), fn ($q) => $q->where('student_id', $user->id))
            ->when($user->hasRole('parent'), fn ($q) => $q->whereIn('student_id', $this->permittedProfileStudents()->select('id')))
            ->when($user->hasRole('teacher') && ! $user->hasAnyRole(['principal', 'admin']), fn ($q) => $q->whereIn('my_class_id', $classes->pluck('id')))
            ->latest('awarded_at')->limit(40)->get();
        $rankings = $this->classId ? DojoPointTransaction::query()->where('my_class_id', $this->classId)->where('academic_year_id', $user->school?->academic_year_id)
            ->select('student_id', DB::raw('SUM(points) total_points'))->groupBy('student_id')->with('student:id,name')->orderByDesc('total_points')->limit(20)->get() : collect();
        $profileStudents = $this->permittedProfileStudents()->orderBy('name')->get(['id', 'name']);
        abort_if($this->profileStudentId && ! $profileStudents->contains('id', (int) $this->profileStudentId), 403);
        $profile = $this->profileStudentId ? User::query()->with('studentRecord.myClass')->find($this->profileStudentId) : null;
        $profileTransactions = $profile ? DojoPointTransaction::query()->where('student_id', $profile->id)->with(['category', 'award'])->latest('occurred_at')->get() : collect();
        $profileTermPoints = $profile ? DojoPointTransaction::query()->where('student_id', $profile->id)
            ->where('academic_year_id', $user->school?->academic_year_id)->where('semester_id', $user->school?->semester_id)->sum('points') : 0;
        $profileWeekPoints = $profile ? DojoPointTransaction::query()->where('student_id', $profile->id)
            ->where('occurred_at', '>=', $currentWeekStart)->sum('points') : 0;
        $profileClassRank = null;
        if ($profile?->studentRecord?->my_class_id) {
            $classTotals = DojoPointTransaction::query()->where('my_class_id', $profile->studentRecord->my_class_id)
                ->where('academic_year_id', $user->school?->academic_year_id)->where('semester_id', $user->school?->semester_id)
                ->selectRaw('student_id, SUM(points) total')->groupBy('student_id')->orderByDesc('total')->pluck('total', 'student_id');
            $position = $classTotals->keys()->search(fn ($id) => (int) $id === (int) $profile->id);
            $profileClassRank = $position === false ? null : $position + 1;
        }
        $profileBadges = $profile ? DojoStudentBadge::query()->where('student_id', $profile->id)->with('badge')->latest('awarded_at')->get() : collect();
        $profileRecognitions = $profile ? StudentRecognition::query()->where('student_id', $profile->id)->latest('week_start_date')->get() : collect();
        $winners = $user->can('approve dojo winners') ? DojoWeeklyWinner::query()->where('school_id', $user->school_id)->with(['schoolClass:id,name', 'proposedStudent:id,name', 'selectedStudent:id,name'])->latest('week_start_date')->limit(40)->get() : collect();
        $summaries = DojoWeeklySummary::query()->where('school_id', $user->school_id)->with('student:id,name')
            ->latest('week_start_date')->limit(500)->get()
            ->groupBy(fn (DojoWeeklySummary $summary): string => $summary->my_class_id.'|'.$summary->week_start_date->toDateString());
        $houseRankings = DojoPointTransaction::query()->whereNotNull('school_house_id')->where('academic_year_id', $user->school?->academic_year_id)
            ->where('semester_id', $user->school?->semester_id)
            ->select('school_house_id', DB::raw('SUM(points) total_points'), DB::raw('COUNT(DISTINCT student_id) participants'))->groupBy('school_house_id')->with('house:id,name,colour')->orderByDesc('total_points')->get();
        $houseWeeklyRankings = DojoPointTransaction::query()->whereNotNull('school_house_id')->where('occurred_at', '>=', $currentWeekStart)
            ->select('school_house_id', DB::raw('SUM(points) total_points'), DB::raw('COUNT(DISTINCT student_id) participants'))->groupBy('school_house_id')->with('house:id,name,colour')->orderByDesc('total_points')->get();

        return view('livewire.dojo.dojo-hub', compact('classes', 'students', 'categories', 'badges', 'teachers', 'awardCategories', 'recentAwards', 'rankings', 'profileStudents', 'profile', 'profileTransactions', 'profileWeekPoints', 'profileTermPoints', 'profileClassRank', 'profileBadges', 'profileRecognitions', 'winners', 'summaries', 'houseRankings', 'houseWeeklyRankings'))
            ->layout('layouts.dashboard', ['breadcrumbs' => [['href' => route('dashboard'), 'text' => 'Dashboard'], ['href' => route('dojo.index'), 'text' => 'Watersprings Dojo', 'active' => true]]])
            ->title('Watersprings Dojo');
    }
}
