<?php

namespace App\Livewire\PersonalisedLearning;

use App\Models\PersonalisedLearning\Course;
use App\Models\PersonalisedLearning\LearningGroup;
use App\Models\PersonalisedLearning\LearningPlan;
use App\Models\PersonalisedLearning\LearningSession;
use App\Models\PersonalisedLearning\Lesson;
use App\Models\PersonalisedLearning\LessonProgress;
use App\Models\PersonalisedLearning\Programme;
use App\Models\PersonalisedLearning\TutorProfile;
use App\Models\StudentRecord;
use App\Services\PersonalisedLearning\DeliveryService;
use App\Services\PersonalisedLearning\PersonalisedLearningAccessService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;

class DeliveryHub extends Component
{
    public string $courseId = '';

    public string $tutorProfileId = '';

    public string $groupName = '';

    public int $groupCapacity = 10;

    public string $groupDeliveryMethod = 'physical';

    public string $groupScheduleSummary = '';

    public string $memberGroupId = '';

    public string $memberLearningPlanId = '';

    public string $individualCourseId = '';

    public string $individualLearningPlanId = '';

    public string $sessionCourseId = '';

    public string $sessionTutorProfileId = '';

    public string $sessionLearningPlanId = '';

    public string $sessionLearningGroupId = '';

    public string $sessionLessonId = '';

    public string $sessionDeliveryMethod = 'physical';

    public string $sessionStartsAt = '';

    public string $sessionEndsAt = '';

    public string $sessionVenue = '';

    public string $sessionMeetingUrl = '';

    public string $sessionObjectives = '';

    public array $attendanceStatuses = [];

    public array $attendanceNotes = [];

    public array $progressPercentages = [];

    public array $progressBookmarks = [];

    public function mount(): void
    {
        abort_unless(auth()->user()->canAny(['view personalised learning', 'deliver personalised learning', 'manage personalised learning courses']), 403);
    }

    public function createGroup(DeliveryService $service): void
    {
        $schoolId = (int) auth()->user()->school_id;
        $validated = $this->validate([
            'courseId' => ['required', Rule::exists('pl_courses', 'id')->where('school_id', $schoolId)->where('status', 'published')],
            'tutorProfileId' => ['required', Rule::exists('pl_tutor_profiles', 'id')->where('school_id', $schoolId)->where('verification_status', 'verified')],
            'groupName' => ['required', 'string', 'max:180', Rule::unique('pl_learning_groups', 'name')->where('school_id', $schoolId)],
            'groupCapacity' => ['required', 'integer', 'min:1', 'max:500'],
            'groupDeliveryMethod' => ['required', Rule::in(array_keys(Programme::DELIVERY_METHODS))],
            'groupScheduleSummary' => ['nullable', 'string', 'max:10000'],
        ]);
        $service->createGroup(auth()->user(), Course::query()->findOrFail($validated['courseId']), TutorProfile::query()->findOrFail($validated['tutorProfileId']), [
            'name' => $validated['groupName'], 'maximum_capacity' => $validated['groupCapacity'],
            'delivery_method' => $validated['groupDeliveryMethod'], 'schedule_summary' => $validated['groupScheduleSummary'],
        ]);
        $this->reset(['courseId', 'tutorProfileId', 'groupName', 'groupScheduleSummary']);
        $this->groupCapacity = 10;
        $this->groupDeliveryMethod = 'physical';
        session()->flash('success', 'Learning group created. Add learners individually so their progress remains separate.');
    }

    public function addMember(DeliveryService $service): void
    {
        $validated = $this->validate(['memberGroupId' => ['required', 'integer'], 'memberLearningPlanId' => ['required', 'integer']]);
        $service->addGroupMember(auth()->user(), LearningGroup::query()->findOrFail($validated['memberGroupId']), LearningPlan::query()->findOrFail($validated['memberLearningPlanId']));
        $this->reset(['memberLearningPlanId']);
        session()->flash('success', 'Learner added to the group.');
    }

    public function assignIndividualCourse(DeliveryService $service): void
    {
        $validated = $this->validate(['individualCourseId' => ['required', 'integer'], 'individualLearningPlanId' => ['required', 'integer']]);
        $service->assignCourse(auth()->user(), Course::query()->findOrFail($validated['individualCourseId']), LearningPlan::query()->findOrFail($validated['individualLearningPlanId']));
        $this->reset(['individualCourseId', 'individualLearningPlanId']);
        session()->flash('success', 'Course assigned to the individual learning plan.');
    }

    public function scheduleSession(DeliveryService $service): void
    {
        $validated = $this->validate([
            'sessionCourseId' => ['required', 'integer'], 'sessionTutorProfileId' => ['required', 'integer'],
            'sessionLearningPlanId' => ['nullable', 'integer', 'required_without:sessionLearningGroupId'],
            'sessionLearningGroupId' => ['nullable', 'integer', 'required_without:sessionLearningPlanId'],
            'sessionLessonId' => ['nullable', 'integer'],
            'sessionDeliveryMethod' => ['required', Rule::in(['physical', 'online_live'])],
            'sessionStartsAt' => ['required', 'date', 'after:now'], 'sessionEndsAt' => ['required', 'date', 'after:sessionStartsAt'],
            'sessionVenue' => ['nullable', 'string', 'max:255'], 'sessionMeetingUrl' => ['nullable', 'url:http,https', 'max:1000'],
            'sessionObjectives' => ['required', 'string', 'min:5', 'max:30000'],
        ]);
        $service->scheduleSession(auth()->user(), Course::query()->findOrFail($validated['sessionCourseId']), TutorProfile::query()->findOrFail($validated['sessionTutorProfileId']), [
            'learning_plan_id' => filled($validated['sessionLearningPlanId']) ? (int) $validated['sessionLearningPlanId'] : null,
            'learning_group_id' => filled($validated['sessionLearningGroupId']) ? (int) $validated['sessionLearningGroupId'] : null,
            'lesson_id' => filled($validated['sessionLessonId']) ? (int) $validated['sessionLessonId'] : null,
            'delivery_method' => $validated['sessionDeliveryMethod'], 'starts_at' => $validated['sessionStartsAt'], 'ends_at' => $validated['sessionEndsAt'],
            'venue' => $validated['sessionVenue'], 'meeting_url' => $validated['sessionMeetingUrl'], 'objectives' => $validated['sessionObjectives'],
            'timezone' => config('app.timezone'),
        ]);
        $this->reset(['sessionCourseId', 'sessionTutorProfileId', 'sessionLearningPlanId', 'sessionLearningGroupId', 'sessionLessonId', 'sessionStartsAt', 'sessionEndsAt', 'sessionVenue', 'sessionMeetingUrl', 'sessionObjectives']);
        $this->sessionDeliveryMethod = 'physical';
        session()->flash('success', 'Session scheduled without tutor or learner conflicts.');
    }

    public function saveAttendance(int $sessionId, DeliveryService $service): void
    {
        $session = LearningSession::query()->with(['learningPlan', 'group.members', 'tutor'])->findOrFail($sessionId);
        Gate::authorize('update', $session);
        foreach ($this->sessionStudentIds($session) as $studentId) {
            $status = $this->attendanceStatuses[$sessionId][$studentId] ?? null;
            if ($status) {
                $service->recordAttendance(auth()->user(), $session, (int) $studentId, $status, $this->attendanceNotes[$sessionId][$studentId] ?? null);
            }
        }
        session()->flash('success', 'Attendance history saved.');
    }

    public function saveProgress(int $lessonId, int $studentRecordId, DeliveryService $service): void
    {
        $percentage = $this->progressPercentages[$lessonId][$studentRecordId] ?? 0;
        $service->updateProgress(auth()->user(), Lesson::query()->findOrFail($lessonId), $studentRecordId, [
            'progress_percentage' => $percentage, 'bookmark' => $this->progressBookmarks[$lessonId][$studentRecordId] ?? null,
        ]);
        session()->flash('success', 'Individual lesson progress saved.');
    }

    public function render()
    {
        $user = auth()->user();
        $access = app(PersonalisedLearningAccessService::class);
        $studentIds = $access->studentRecordIds($user);
        $manager = $user->can('manage personalised learning courses');
        $tutorProfile = TutorProfile::query()->where('user_id', $user->id)->first();
        $courses = Course::query()->where('status', 'published')->with(['modules.lessons', 'instructor.user'])
            ->when(! $manager && $tutorProfile, fn (Builder $query) => $query->where(fn (Builder $inner) => $inner->where('instructor_profile_id', $tutorProfile->id)->orWhereHas('groups', fn ($groups) => $groups->where('tutor_profile_id', $tutorProfile->id))))
            ->when(! $manager && ! $tutorProfile && $studentIds->isNotEmpty(), fn (Builder $query) => $query->where(fn (Builder $assigned) => $assigned
                ->whereHas('enrolments.learningPlan', fn ($plans) => $plans->whereIn('student_record_id', $studentIds)->where('pl_course_enrolments.status', 'active'))
                ->orWhereHas('groups.members', fn ($members) => $members->whereIn('student_record_id', $studentIds)->where('pl_learning_group_members.status', 'active'))))
            ->when(! $manager && ! $tutorProfile && $studentIds->isEmpty(), fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->orderBy('title')->get();
        $courseIds = $courses->modelKeys();
        $groups = LearningGroup::query()->whereIn('course_id', $courseIds)
            ->when(! $manager && $tutorProfile, fn (Builder $query) => $query->where('tutor_profile_id', $tutorProfile->id))
            ->when(! $manager && ! $tutorProfile, fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->with(['course', 'tutor.user', 'members.studentRecord.user', 'members.learningPlan'])->withCount(['members as active_members_count' => fn ($query) => $query->where('status', 'active')])->orderBy('name')->get();
        $sessions = LearningSession::query()->whereIn('course_id', $courseIds)->with(['course', 'lesson', 'learningPlan.studentRecord.user', 'group.members.studentRecord.user', 'tutor.user', 'attendance'])
            ->when(! $manager && $tutorProfile, fn (Builder $query) => $query->where('tutor_profile_id', $tutorProfile->id))
            ->when(! $manager && ! $tutorProfile && $studentIds->isNotEmpty(), fn (Builder $query) => $query->where(fn (Builder $targets) => $targets
                ->whereHas('learningPlan', fn ($plans) => $plans->whereIn('student_record_id', $studentIds))
                ->orWhereHas('group.members', fn ($members) => $members->whereIn('student_record_id', $studentIds)->where('status', 'active'))))
            ->orderBy('starts_at')->get();
        foreach ($sessions as $session) {
            foreach ($session->attendance as $attendance) {
                $this->attendanceStatuses[$session->id][$attendance->student_record_id] ??= $attendance->status;
                $this->attendanceNotes[$session->id][$attendance->student_record_id] ??= (string) $attendance->notes;
            }
        }
        $plans = LearningPlan::query()->where('status', 'active')
            ->when(! $manager && $tutorProfile, fn (Builder $query) => $query->whereHas('tutorAssignments', fn ($assignments) => $assignments->where('tutor_profile_id', $tutorProfile->id)->where('status', 'active')))
            ->when(! $manager && ! $tutorProfile, fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->with('studentRecord.user')->orderBy('student_record_id')->get();
        $tutors = TutorProfile::query()->assignable()->with('user')->when(! $manager, fn (Builder $query) => $query->where('user_id', $user->id))->get();
        $courseLearners = [];
        $visibleLessonIds = collect();
        foreach ($courses as $course) {
            $learnerIds = $course->enrolments()->where('status', 'active')->with('learningPlan')->get()->pluck('learningPlan.student_record_id')
                ->merge($course->groups()->with('members')->get()->flatMap(fn ($group) => $group->members->where('status', 'active')->pluck('student_record_id')))
                ->filter()->unique()->values();
            if (! $manager && ! $tutorProfile) {
                $learnerIds = $learnerIds->intersect($studentIds)->values();
            }
            $courseLearners[$course->id] = StudentRecord::query()->with('user')->whereIn('id', $learnerIds)->get();
            $visibleLessonIds = $visibleLessonIds->merge($course->modules->flatMap->lessons->pluck('id'));
        }
        $progressRecords = LessonProgress::query()->whereIn('lesson_id', $visibleLessonIds->unique())
            ->whereIn('student_record_id', collect($courseLearners)->flatten(1)->pluck('id')->unique())
            ->get()->keyBy(fn (LessonProgress $progress) => $progress->lesson_id.':'.$progress->student_record_id);
        foreach ($progressRecords as $progress) {
            $this->progressPercentages[$progress->lesson_id][$progress->student_record_id] ??= $progress->progress_percentage;
            $this->progressBookmarks[$progress->lesson_id][$progress->student_record_id] ??= (string) $progress->bookmark;
        }

        return view('livewire.personalised-learning.delivery-hub', compact('courses', 'groups', 'sessions', 'plans', 'tutors', 'manager', 'studentIds', 'courseLearners', 'progressRecords'))
            ->layout('layouts.dashboard', [
                'description' => 'Deliver individual and group personalised learning with conflict-safe scheduling and individual progress.', 'icon' => 'fas fa-calendar-check',
                'breadcrumbs' => [['href' => route('dashboard'), 'text' => 'Dashboard'], ['href' => route('personalised-learning.index'), 'text' => 'Personalised Learning'], ['href' => route('personalised-learning.delivery'), 'text' => 'Delivery', 'active' => true]],
            ])->title('Personalised Learning Delivery');
    }

    private function sessionStudentIds(LearningSession $session)
    {
        return $session->learning_plan_id ? collect([$session->learningPlan?->student_record_id])->filter() : $session->group?->members->where('status', 'active')->pluck('student_record_id');
    }
}
