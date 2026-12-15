<?php

namespace App\Livewire\PersonalisedLearning;

use App\Models\Assignment;
use App\Models\MediaAsset;
use App\Models\MyClass;
use App\Models\PersonalisedLearning\Course;
use App\Models\PersonalisedLearning\CourseModule;
use App\Models\PersonalisedLearning\LearningActivity;
use App\Models\PersonalisedLearning\Lesson;
use App\Models\PersonalisedLearning\Pathway;
use App\Models\PersonalisedLearning\Programme;
use App\Models\PersonalisedLearning\TutorProfile;
use App\Models\Subject;
use App\Services\ManagedMediaService;
use App\Services\PersonalisedLearning\DeliveryService;
use App\Services\PersonalisedLearning\PersonalisedLearningAccessService;
use App\Support\ContentVisibility;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class CourseStudio extends Component
{
    use WithFileUploads;

    public string $search = '';

    public string $statusFilter = 'all';

    public ?int $selectedCourseId = null;

    public bool $showCourseForm = false;

    public ?int $editingCourseId = null;

    public string $code = '';

    public string $title = '';

    public string $description = '';

    public string $programmeId = '';

    public string $pathwayId = '';

    public string $subjectId = '';

    public string $instructorProfileId = '';

    public string $learningArea = '';

    public string $difficulty = 'foundation';

    public string $learningObjectives = '';

    public string $prerequisites = '';

    public string $estimatedDurationMinutes = '';

    public string $pricingType = 'programme';

    public string $price = '';

    public array $classIds = [];

    public string $moduleTitle = '';

    public string $moduleDescription = '';

    public string $lessonModuleId = '';

    public string $lessonTitle = '';

    public string $lessonSummary = '';

    public string $lessonContent = '';

    public string $lessonObjectives = '';

    public string $lessonDeliveryMethod = 'self_paced';

    public string $lessonDurationMinutes = '';

    public string $activityLessonId = '';

    public string $activityType = 'note';

    public string $activityTitle = '';

    public string $activityInstructions = '';

    public string $activityContent = '';

    public string $activityExternalUrl = '';

    public string $activityMediaAssetId = '';

    public string $activityAssignmentId = '';

    public bool $activityDownloadAllowed = false;

    public $resourceFile = null;

    public string $resourceTitle = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', Course::class);
    }

    public function selectCourse(int $courseId): void
    {
        $course = Course::query()->with(['instructor.user', 'groups.tutor.user'])->findOrFail($courseId);
        Gate::authorize('view', $course);
        $this->selectedCourseId = $course->id;
    }

    public function openCourseForm(): void
    {
        Gate::authorize('create', Course::class);
        $this->resetCourseForm();
        $this->showCourseForm = true;
    }

    public function editCourse(int $courseId): void
    {
        $course = Course::query()->with('targetClasses')->findOrFail($courseId);
        Gate::authorize('update', $course);
        $this->resetCourseForm();
        $this->editingCourseId = $course->id;
        $this->code = $course->code;
        $this->title = $course->title;
        $this->description = $course->description;
        $this->programmeId = (string) $course->programme_id;
        $this->pathwayId = (string) $course->pathway_id;
        $this->subjectId = (string) ($course->subject_id ?? '');
        $this->instructorProfileId = (string) ($course->instructor_profile_id ?? '');
        $this->learningArea = (string) $course->learning_area;
        $this->difficulty = $course->difficulty;
        $this->learningObjectives = $course->learning_objectives;
        $this->prerequisites = (string) $course->prerequisites;
        $this->estimatedDurationMinutes = (string) ($course->estimated_duration_minutes ?? '');
        $this->pricingType = $course->pricing_type;
        $this->price = (string) ($course->price ?? '');
        $this->classIds = $course->targetClasses->modelKeys();
        $this->showCourseForm = true;
    }

    public function saveCourse(DeliveryService $service): void
    {
        $course = $this->editingCourseId ? Course::query()->findOrFail($this->editingCourseId) : null;
        Gate::authorize($course ? 'update' : 'create', $course ?? Course::class);
        $schoolId = (int) auth()->user()->school_id;
        $validated = $this->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('pl_courses', 'code')->where('school_id', $schoolId)->ignore($course?->id)],
            'title' => ['required', 'string', 'max:200'], 'description' => ['required', 'string', 'min:10', 'max:60000'],
            'programmeId' => ['required', Rule::exists('pl_programmes', 'id')->where('school_id', $schoolId)],
            'pathwayId' => ['required', Rule::exists('pl_pathways', 'id')->where('school_id', $schoolId)],
            'subjectId' => ['nullable', Rule::exists('subjects', 'id')->where('school_id', $schoolId)],
            'instructorProfileId' => ['nullable', Rule::exists('pl_tutor_profiles', 'id')->where('school_id', $schoolId)],
            'learningArea' => ['nullable', 'string', 'max:180'], 'difficulty' => ['required', Rule::in(array_keys(Course::DIFFICULTIES))],
            'learningObjectives' => ['required', 'string', 'min:5', 'max:30000'], 'prerequisites' => ['nullable', 'string', 'max:30000'],
            'estimatedDurationMinutes' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'pricingType' => ['required', Rule::in(array_keys(Course::PRICING_TYPES))],
            'price' => [Rule::requiredIf($this->pricingType === 'paid'), 'nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'classIds' => ['array'], 'classIds.*' => ['integer'],
        ]);
        $saved = $service->saveCourse(auth()->user(), [
            'code' => $validated['code'], 'title' => $validated['title'], 'description' => $validated['description'],
            'programme_id' => (int) $validated['programmeId'], 'pathway_id' => (int) $validated['pathwayId'],
            'subject_id' => filled($validated['subjectId']) ? (int) $validated['subjectId'] : null,
            'instructor_profile_id' => filled($validated['instructorProfileId']) ? (int) $validated['instructorProfileId'] : null,
            'learning_area' => $validated['learningArea'], 'difficulty' => $validated['difficulty'],
            'learning_objectives' => $validated['learningObjectives'], 'prerequisites' => $validated['prerequisites'],
            'estimated_duration_minutes' => filled($validated['estimatedDurationMinutes']) ? (int) $validated['estimatedDurationMinutes'] : null,
            'pricing_type' => $validated['pricingType'], 'price' => $validated['price'], 'currency' => 'NGN',
            'class_ids' => array_map('intval', $validated['classIds']),
        ], $course);
        $this->selectedCourseId = $saved->id;
        $this->resetCourseForm();
        session()->flash('success', $course ? 'Course updated.' : 'Course draft created. Add modules and lessons before review.');
    }

    public function changeStatus(string $status, DeliveryService $service): void
    {
        $course = $this->selectedCourse();
        Gate::authorize($status === 'published' ? 'publish' : 'update', $course);
        $service->changeCourseStatus(auth()->user(), $course, $status);
        session()->flash('success', 'Course status updated to '.(Course::STATUSES[$status] ?? $status).'.');
    }

    public function addModule(DeliveryService $service): void
    {
        $course = $this->selectedCourse();
        Gate::authorize('update', $course);
        $validated = $this->validate(['moduleTitle' => ['required', 'string', 'max:200'], 'moduleDescription' => ['nullable', 'string', 'max:10000']]);
        $service->addModule(auth()->user(), $course, ['title' => $validated['moduleTitle'], 'description' => $validated['moduleDescription']]);
        $this->reset(['moduleTitle', 'moduleDescription']);
        session()->flash('success', 'Module added.');
    }

    public function addLesson(DeliveryService $service): void
    {
        $course = $this->selectedCourse();
        Gate::authorize('update', $course);
        $validated = $this->validate([
            'lessonModuleId' => ['required', Rule::exists('pl_course_modules', 'id')->where('course_id', $course->id)],
            'lessonTitle' => ['required', 'string', 'max:200'], 'lessonSummary' => ['nullable', 'string', 'max:10000'],
            'lessonContent' => ['nullable', 'string', 'max:100000'], 'lessonObjectives' => ['nullable', 'string', 'max:30000'],
            'lessonDeliveryMethod' => ['required', Rule::in(array_keys(Programme::DELIVERY_METHODS))],
            'lessonDurationMinutes' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ]);
        $service->addLesson(auth()->user(), CourseModule::query()->findOrFail($validated['lessonModuleId']), [
            'title' => $validated['lessonTitle'], 'summary' => $validated['lessonSummary'], 'content' => $validated['lessonContent'],
            'learning_objectives' => $validated['lessonObjectives'], 'delivery_method' => $validated['lessonDeliveryMethod'],
            'estimated_duration_minutes' => filled($validated['lessonDurationMinutes']) ? (int) $validated['lessonDurationMinutes'] : null,
        ]);
        $this->reset(['lessonModuleId', 'lessonTitle', 'lessonSummary', 'lessonContent', 'lessonObjectives', 'lessonDurationMinutes']);
        $this->lessonDeliveryMethod = 'self_paced';
        session()->flash('success', 'Lesson added as a draft.');
    }

    public function addActivity(DeliveryService $service): void
    {
        $course = $this->selectedCourse();
        Gate::authorize('update', $course);
        $validated = $this->validate([
            'activityLessonId' => ['required', 'integer'], 'activityType' => ['required', Rule::in(array_keys(LearningActivity::TYPES))],
            'activityTitle' => ['required', 'string', 'max:200'], 'activityInstructions' => ['nullable', 'string', 'max:30000'],
            'activityContent' => ['nullable', 'string', 'max:100000'], 'activityExternalUrl' => ['nullable', 'url:http,https', 'max:1000'],
            'activityMediaAssetId' => ['nullable', 'integer'], 'activityAssignmentId' => ['nullable', 'integer'], 'activityDownloadAllowed' => ['boolean'],
        ]);
        $lesson = Lesson::query()->whereHas('module', fn ($query) => $query->where('course_id', $course->id))->findOrFail($validated['activityLessonId']);
        $service->addActivity(auth()->user(), $lesson, [
            'activity_type' => $validated['activityType'], 'title' => $validated['activityTitle'],
            'instructions' => $validated['activityInstructions'], 'content' => $validated['activityContent'],
            'external_url' => $validated['activityExternalUrl'], 'media_asset_id' => filled($validated['activityMediaAssetId']) ? (int) $validated['activityMediaAssetId'] : null,
            'assignment_id' => filled($validated['activityAssignmentId']) ? (int) $validated['activityAssignmentId'] : null,
            'download_allowed' => $validated['activityDownloadAllowed'],
        ]);
        $this->reset(['activityLessonId', 'activityTitle', 'activityInstructions', 'activityContent', 'activityExternalUrl', 'activityMediaAssetId', 'activityAssignmentId', 'activityDownloadAllowed']);
        $this->activityType = 'note';
        session()->flash('success', 'Learning activity added.');
    }

    public function uploadResource(ManagedMediaService $media): void
    {
        abort_unless(auth()->user()->canAny(['manage personalised learning courses', 'manage personalised learning resources']), 403);
        $validated = $this->validate([
            'resourceTitle' => ['nullable', 'string', 'max:255'],
            'resourceFile' => ['required', 'file', 'max:25600', 'mimetypes:image/jpeg,image/png,image/webp,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-powerpoint,application/vnd.openxmlformats-officedocument.presentationml.presentation,text/plain,video/mp4,video/webm'],
        ]);
        $asset = $media->storePrivate($validated['resourceFile'], auth()->user(), 'personalised_learning', ContentVisibility::PRIVATE, title: $validated['resourceTitle']);
        $this->activityMediaAssetId = (string) $asset->id;
        $this->reset(['resourceFile', 'resourceTitle']);
        session()->flash('success', 'Protected resource uploaded. It will remain private until linked to an authorised lesson.');
    }

    public function submitLesson(int $lessonId, DeliveryService $service): void
    {
        $lesson = Lesson::query()->with('module.course')->findOrFail($lessonId);
        Gate::authorize('update', $lesson->module->course);
        $service->submitLesson(auth()->user(), $lesson);
        session()->flash('success', 'Lesson submitted for review.');
    }

    public function resetCourseForm(): void
    {
        $this->reset(['showCourseForm', 'editingCourseId', 'code', 'title', 'description', 'programmeId', 'pathwayId', 'subjectId', 'instructorProfileId', 'learningArea', 'learningObjectives', 'prerequisites', 'estimatedDurationMinutes', 'price', 'classIds']);
        $this->difficulty = 'foundation';
        $this->pricingType = 'programme';
        $this->resetValidation();
    }

    public function render()
    {
        $user = auth()->user();
        $access = app(PersonalisedLearningAccessService::class);
        $studentIds = $access->studentRecordIds($user);
        $courses = Course::query()->with(['programme', 'pathway', 'instructor.user'])->withCount(['modules', 'groups'])
            ->when($this->search, fn (Builder $query) => $query->where(fn (Builder $inner) => $inner->where('title', 'like', '%'.$this->search.'%')->orWhere('code', 'like', '%'.$this->search.'%')))
            ->when($this->statusFilter !== 'all', fn (Builder $query) => $query->where('status', $this->statusFilter));
        if (! $user->can('manage personalised learning courses')) {
            $courses->where(function (Builder $query) use ($user, $studentIds): void {
                $query->where(function (Builder $tutor) use ($user): void {
                    $tutor->whereHas('instructor', fn ($profile) => $profile->where('user_id', $user->id))
                        ->orWhereHas('groups.tutor', fn ($profile) => $profile->where('user_id', $user->id));
                });
                if ($studentIds->isNotEmpty()) {
                    $query->orWhere(function (Builder $assigned) use ($studentIds): void {
                        $assigned->where('status', 'published')->where(fn (Builder $membership) => $membership
                            ->whereHas('enrolments.learningPlan', fn ($plans) => $plans->whereIn('student_record_id', $studentIds)->where('pl_course_enrolments.status', 'active'))
                            ->orWhereHas('groups.members', fn ($members) => $members->whereIn('student_record_id', $studentIds)->where('pl_learning_group_members.status', 'active')));
                    });
                }
            });
        }
        $courseRows = $courses->latest()->get();
        if ($this->selectedCourseId && ! $courseRows->contains('id', $this->selectedCourseId)) {
            $this->selectedCourseId = null;
        }
        $selected = $this->selectedCourseId ? Course::query()->with(['programme', 'pathway', 'instructor.user', 'targetClasses', 'modules.lessons.activities.mediaAsset'])->find($this->selectedCourseId) : null;

        return view('livewire.personalised-learning.course-studio', [
            'courses' => $courseRows, 'selected' => $selected,
            'programmes' => Programme::query()->whereIn('status', ['active', 'inactive'])->with('pathways')->orderBy('name')->get(),
            'pathways' => Pathway::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'subjects' => Subject::query()->where('school_id', $user->school_id)->active()->orderBy('name')->get(),
            'classes' => MyClass::query()->whereHas('classGroup', fn ($query) => $query->where('school_id', $user->school_id))->orderBy('name')->get(),
            'tutors' => TutorProfile::query()->assignable()->with('user')->orderBy('id')->get(),
            'mediaAssets' => MediaAsset::query()->where('school_id', $user->school_id)->where('usage_area', 'personalised_learning')
                ->when(! $user->canAny(['manage personalised learning courses', 'moderate community content']), fn (Builder $query) => $query->where('uploaded_by', $user->id))
                ->latest()->limit(100)->get(),
            'assignments' => Assignment::query()->where('school_id', $user->school_id)
                ->when(! $user->can('manage personalised learning courses'), fn (Builder $query) => $query->where('teacher_id', $user->id))
                ->latest()->limit(100)->get(),
        ])->layout('layouts.dashboard', [
            'description' => 'Build, review and preview structured personalised learning courses.', 'icon' => 'fas fa-layer-group',
            'breadcrumbs' => [['href' => route('dashboard'), 'text' => 'Dashboard'], ['href' => route('personalised-learning.index'), 'text' => 'Personalised Learning'], ['href' => route('personalised-learning.courses'), 'text' => 'Courses', 'active' => true]],
        ])->title('Personalised Learning Courses');
    }

    private function selectedCourse(): Course
    {
        abort_unless($this->selectedCourseId, 404);

        return Course::query()->findOrFail($this->selectedCourseId);
    }
}
