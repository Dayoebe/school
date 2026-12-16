<?php

namespace App\Services\PersonalisedLearning;

use App\Models\Assignment;
use App\Models\MediaAsset;
use App\Models\MyClass;
use App\Models\PersonalisedLearning\Course;
use App\Models\PersonalisedLearning\CourseEnrolment;
use App\Models\PersonalisedLearning\CourseModule;
use App\Models\PersonalisedLearning\LearningActivity;
use App\Models\PersonalisedLearning\LearningGroup;
use App\Models\PersonalisedLearning\LearningGroupMember;
use App\Models\PersonalisedLearning\LearningPlan;
use App\Models\PersonalisedLearning\LearningSession;
use App\Models\PersonalisedLearning\Lesson;
use App\Models\PersonalisedLearning\LessonProgress;
use App\Models\PersonalisedLearning\Pathway;
use App\Models\PersonalisedLearning\Programme;
use App\Models\PersonalisedLearning\SessionAttendance;
use App\Models\PersonalisedLearning\TutorProfile;
use App\Models\Subject;
use App\Models\User;
use App\Services\AuditTrail;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DeliveryService
{
    public function saveCourse(User $actor, array $data, ?Course $course = null): Course
    {
        return DB::transaction(function () use ($actor, $data, $course): Course {
            if ($course) {
                $course = Course::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($course->id);
                $this->ensureSchool($actor, (int) $course->school_id);
                if ($course->status === 'archived') {
                    throw ValidationException::withMessages(['course' => 'An archived course cannot be edited.']);
                }
            }
            $schoolId = (int) $actor->school_id;
            $programme = Programme::query()->withoutGlobalScopes()->where('school_id', $schoolId)->findOrFail($data['programme_id']);
            $pathway = Pathway::query()->withoutGlobalScopes()->where('school_id', $schoolId)->findOrFail($data['pathway_id']);
            if (! $programme->pathways()->whereKey($pathway->id)->exists()) {
                throw ValidationException::withMessages(['pathwayId' => 'Select a pathway assigned to this programme.']);
            }
            if (filled($data['instructor_profile_id'] ?? null)) {
                $instructor = TutorProfile::query()->withoutGlobalScopes()->assignable()->where('school_id', $schoolId)->findOrFail($data['instructor_profile_id']);
                if ($instructor->tutor_type === 'external' && ! $instructor->programmes()->whereKey($programme->id)->exists()) {
                    throw ValidationException::withMessages(['instructorProfileId' => 'This external tutor is not approved for the selected programme.']);
                }
            }
            if (filled($data['subject_id'] ?? null) && ! Subject::query()->where('school_id', $schoolId)->whereKey($data['subject_id'])->exists()) {
                throw ValidationException::withMessages(['subjectId' => 'Select a subject from this school.']);
            }
            $classIds = array_map('intval', $data['class_ids'] ?? []);
            if ($classIds !== [] && MyClass::query()->whereIn('id', $classIds)->whereHas('classGroup', fn ($query) => $query->where('school_id', $schoolId))->count() !== count(array_unique($classIds))) {
                throw ValidationException::withMessages(['classIds' => 'Select target classes from this school.']);
            }
            $slug = Str::slug($data['title']);
            $slug = $this->uniqueCourseSlug($schoolId, $slug, $course?->id);
            $values = [
                'school_id' => $schoolId, 'programme_id' => $programme->id, 'pathway_id' => $pathway->id,
                'subject_id' => $data['subject_id'] ?? null, 'instructor_profile_id' => $data['instructor_profile_id'] ?? null,
                'cover_media_asset_id' => $data['cover_media_asset_id'] ?? null, 'code' => Str::upper(trim($data['code'])),
                'title' => trim($data['title']), 'slug' => $slug, 'description' => trim($data['description']),
                'learning_area' => trim($data['learning_area'] ?? '') ?: null, 'difficulty' => $data['difficulty'],
                'learning_objectives' => trim($data['learning_objectives']), 'prerequisites' => trim($data['prerequisites'] ?? '') ?: null,
                'estimated_duration_minutes' => $data['estimated_duration_minutes'] ?? null, 'pricing_type' => $data['pricing_type'],
                'price' => filled($data['price'] ?? null) ? $data['price'] : null, 'currency' => $data['currency'] ?? 'NGN',
                'updated_by' => $actor->id,
            ];
            if ($course) {
                if ($course->status === 'published') {
                    $values['status'] = 'pending_review';
                }
                $course->update($values);
                $event = 'pl.course_updated';
            } else {
                $course = Course::query()->withoutGlobalScopes()->create($values + ['status' => 'draft', 'created_by' => $actor->id]);
                $event = 'pl.course_created';
            }
            $course->targetClasses()->sync($classIds);
            $this->audit($actor, $course, $event, $course->wasRecentlyCreated ? 'Created a personalised learning course draft.' : 'Updated a personalised learning course.');

            return $course->fresh(['programme', 'pathway', 'targetClasses']);
        });
    }

    public function changeCourseStatus(User $actor, Course $course, string $status): Course
    {
        return DB::transaction(function () use ($actor, $course, $status): Course {
            if (! array_key_exists($status, Course::STATUSES)) {
                throw ValidationException::withMessages(['status' => 'Select a valid course status.']);
            }
            $course = Course::query()->withoutGlobalScopes()->lockForUpdate()->with('modules.lessons')->findOrFail($course->id);
            $this->ensureSchool($actor, (int) $course->school_id);
            if ($status === 'published') {
                if (! $actor->can('manage personalised learning courses')) {
                    throw ValidationException::withMessages(['status' => 'Only an authorised course manager can publish reviewed content.']);
                }
                if ($course->status !== 'pending_review' || $course->modules->isEmpty() || $course->modules->contains(fn ($module) => $module->lessons->isEmpty())) {
                    throw ValidationException::withMessages(['status' => 'Submit a structured course with at least one lesson per module for review before publishing.']);
                }
                if ($course->modules->flatMap->lessons->contains(fn (Lesson $lesson) => ! in_array($lesson->status, ['pending_review', 'published'], true))) {
                    throw ValidationException::withMessages(['status' => 'Every lesson must be submitted for review before the course is published.']);
                }
                Lesson::query()->whereHas('module', fn ($query) => $query->where('course_id', $course->id))->update(['status' => 'published', 'reviewed_by' => $actor->id, 'reviewed_at' => now(), 'published_at' => now()]);
            }
            $from = $course->status;
            $course->update([
                'status' => $status, 'updated_by' => $actor->id,
                'reviewed_by' => $status === 'published' ? $actor->id : $course->reviewed_by,
                'reviewed_at' => $status === 'published' ? now() : $course->reviewed_at,
                'published_at' => $status === 'published' ? now() : $course->published_at,
                'archived_at' => $status === 'archived' ? now() : null,
            ]);
            $this->audit($actor, $course, 'pl.course_status_changed', 'Changed personalised course publication status.', ['from' => $from, 'to' => $status]);

            return $course->fresh();
        });
    }

    public function addModule(User $actor, Course $course, array $data): CourseModule
    {
        return DB::transaction(function () use ($actor, $course, $data): CourseModule {
            $course = Course::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($course->id);
            $this->ensureEditableCourse($actor, $course);
            $module = $course->modules()->create([
                'title' => trim($data['title']), 'description' => trim($data['description'] ?? '') ?: null,
                'sort_order' => ($course->modules()->max('sort_order') ?? -1) + 1,
            ]);
            $this->markCourseChanged($course, $actor);
            $this->audit($actor, $course, 'pl.course_module_created', 'Added a module to a personalised course.', ['module_id' => $module->id]);

            return $module;
        });
    }

    public function addLesson(User $actor, CourseModule $module, array $data): Lesson
    {
        return DB::transaction(function () use ($actor, $module, $data): Lesson {
            $module = CourseModule::query()->lockForUpdate()->with('course')->findOrFail($module->id);
            $this->ensureEditableCourse($actor, $module->course);
            $lesson = $module->lessons()->create([
                'title' => trim($data['title']), 'summary' => trim($data['summary'] ?? '') ?: null,
                'content' => trim($data['content'] ?? '') ?: null, 'learning_objectives' => trim($data['learning_objectives'] ?? '') ?: null,
                'delivery_method' => $data['delivery_method'], 'estimated_duration_minutes' => $data['estimated_duration_minutes'] ?? null,
                'sort_order' => ($module->lessons()->max('sort_order') ?? -1) + 1, 'status' => 'draft',
                'created_by' => $actor->id, 'updated_by' => $actor->id,
            ]);
            $this->markCourseChanged($module->course, $actor);

            return $lesson;
        });
    }

    public function addActivity(User $actor, Lesson $lesson, array $data): LearningActivity
    {
        return DB::transaction(function () use ($actor, $lesson, $data): LearningActivity {
            $lesson = Lesson::query()->lockForUpdate()->with('module.course')->findOrFail($lesson->id);
            $this->ensureEditableCourse($actor, $lesson->module->course);
            if (filled($data['media_asset_id'] ?? null) && ! MediaAsset::query()->where('school_id', $actor->school_id)->where('usage_area', 'personalised_learning')->whereKey($data['media_asset_id'])->exists()) {
                throw ValidationException::withMessages(['activityMediaAssetId' => 'Select a protected personalised-learning resource from this school.']);
            }
            if (filled($data['assignment_id'] ?? null) && ! Assignment::query()->where('school_id', $actor->school_id)->whereKey($data['assignment_id'])->exists()) {
                throw ValidationException::withMessages(['activityAssignmentId' => 'Select an assignment from this school.']);
            }

            $activity = $lesson->activities()->create([
                'activity_type' => $data['activity_type'], 'title' => trim($data['title']),
                'instructions' => trim($data['instructions'] ?? '') ?: null, 'content' => trim($data['content'] ?? '') ?: null,
                'external_url' => trim($data['external_url'] ?? '') ?: null, 'media_asset_id' => $data['media_asset_id'] ?? null,
                'assignment_id' => $data['assignment_id'] ?? null, 'download_allowed' => (bool) ($data['download_allowed'] ?? false),
                'sort_order' => ($lesson->activities()->max('sort_order') ?? -1) + 1,
            ]);
            if ($lesson->status === 'published') {
                $lesson->update(['status' => 'pending_review', 'updated_by' => $actor->id]);
            }
            $this->markCourseChanged($lesson->module->course, $actor);

            return $activity;
        });
    }

    public function submitLesson(User $actor, Lesson $lesson): Lesson
    {
        return DB::transaction(function () use ($actor, $lesson): Lesson {
            $lesson = Lesson::query()->lockForUpdate()->with('module.course')->findOrFail($lesson->id);
            $this->ensureEditableCourse($actor, $lesson->module->course);
            if (blank($lesson->content) && $lesson->activities()->doesntExist()) {
                throw ValidationException::withMessages(['lesson' => 'Add teaching content or at least one activity before review.']);
            }
            $lesson->update(['status' => 'pending_review', 'updated_by' => $actor->id]);
            $this->markCourseChanged($lesson->module->course, $actor);

            return $lesson->fresh();
        });
    }

    public function assignCourse(User $actor, Course $course, LearningPlan $plan): CourseEnrolment
    {
        return DB::transaction(function () use ($actor, $course, $plan): CourseEnrolment {
            $course = Course::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($course->id);
            $plan = LearningPlan::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($plan->id);
            $this->ensureSchool($actor, (int) $course->school_id);
            if ((int) $plan->school_id !== (int) $course->school_id || $course->status !== 'published' || $plan->status !== 'active') {
                throw ValidationException::withMessages(['learningPlanId' => 'Select an active same-school plan and a published course.']);
            }
            if (! $actor->can('manage personalised learning courses')) {
                $assignedTutor = $plan->tutorAssignments()->where('status', 'active')->whereHas('tutorProfile', fn ($query) => $query->where('user_id', $actor->id))->exists();
                if (! $actor->can('deliver personalised learning') || $course->instructor?->user_id !== $actor->id || ! $assignedTutor) {
                    abort(403);
                }
            }

            return CourseEnrolment::query()->withoutGlobalScopes()->firstOrCreate(
                ['course_id' => $course->id, 'learning_plan_id' => $plan->id],
                ['school_id' => $course->school_id, 'status' => 'active', 'assigned_by' => $actor->id, 'assigned_at' => now()]
            );
        });
    }

    public function createGroup(User $actor, Course $course, TutorProfile $tutor, array $data): LearningGroup
    {
        return DB::transaction(function () use ($actor, $course, $tutor, $data): LearningGroup {
            $course = Course::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($course->id);
            $tutor = TutorProfile::query()->withoutGlobalScopes()->assignable()->lockForUpdate()->findOrFail($tutor->id);
            $this->ensureSchool($actor, (int) $course->school_id);
            $this->ensureCanDeliverAs($actor, $course, $tutor);
            if ((int) $tutor->school_id !== (int) $course->school_id || $course->status !== 'published') {
                throw ValidationException::withMessages(['courseId' => 'Groups require a published same-school course and verified tutor.']);
            }

            return LearningGroup::query()->withoutGlobalScopes()->create([
                'school_id' => $course->school_id, 'programme_id' => $course->programme_id, 'course_id' => $course->id,
                'pathway_id' => $course->pathway_id, 'tutor_profile_id' => $tutor->id, 'name' => trim($data['name']),
                'maximum_capacity' => $data['maximum_capacity'], 'delivery_method' => $data['delivery_method'],
                'schedule_summary' => trim($data['schedule_summary'] ?? '') ?: null, 'status' => 'active',
                'created_by' => $actor->id, 'updated_by' => $actor->id,
            ]);
        });
    }

    public function addGroupMember(User $actor, LearningGroup $group, LearningPlan $plan): LearningGroupMember
    {
        return DB::transaction(function () use ($actor, $group, $plan): LearningGroupMember {
            $group = LearningGroup::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($group->id);
            $plan = LearningPlan::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($plan->id);
            $this->ensureSchool($actor, (int) $group->school_id);
            if (! $actor->can('manage personalised learning courses') && $group->tutor?->user_id !== $actor->id) {
                abort(403);
            }
            if ((int) $plan->school_id !== (int) $group->school_id || $plan->status !== 'active') {
                throw ValidationException::withMessages(['learningPlanId' => 'Only an active same-school learning plan can join this group.']);
            }
            $existing = $group->members()->where('student_record_id', $plan->student_record_id)->first();
            if ($existing) {
                return $existing;
            }
            if ($group->members()->where('status', 'active')->count() >= $group->maximum_capacity) {
                throw ValidationException::withMessages(['learningPlanId' => 'This learning group has reached its maximum capacity.']);
            }

            return $group->members()->firstOrCreate(
                ['student_record_id' => $plan->student_record_id],
                ['learning_plan_id' => $plan->id, 'status' => 'active', 'added_by' => $actor->id, 'joined_at' => now()]
            );
        });
    }

    public function scheduleSession(User $actor, Course $course, TutorProfile $tutor, array $data): LearningSession
    {
        return DB::transaction(function () use ($actor, $course, $tutor, $data): LearningSession {
            $course = Course::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($course->id);
            $tutor = TutorProfile::query()->withoutGlobalScopes()->assignable()->lockForUpdate()->findOrFail($tutor->id);
            $this->ensureSchool($actor, (int) $course->school_id);
            if ($course->status !== 'published' || (int) $tutor->school_id !== (int) $course->school_id) {
                throw ValidationException::withMessages(['sessionCourseId' => 'Sessions require a published course and verified tutor from this school.']);
            }
            $this->ensureCanDeliverAs($actor, $course, $tutor);
            $starts = CarbonImmutable::parse($data['starts_at']);
            $ends = CarbonImmutable::parse($data['ends_at']);
            if ($ends->lessThanOrEqualTo($starts)) {
                throw ValidationException::withMessages(['endsAt' => 'The session must end after it starts.']);
            }
            $planId = filled($data['learning_plan_id'] ?? null) ? (int) $data['learning_plan_id'] : null;
            $groupId = filled($data['learning_group_id'] ?? null) ? (int) $data['learning_group_id'] : null;
            if (($planId ? 1 : 0) + ($groupId ? 1 : 0) !== 1) {
                throw ValidationException::withMessages(['learningPlanId' => 'Choose either one student plan or one learning group.']);
            }
            $studentIds = collect();
            if ($planId) {
                $plan = LearningPlan::query()->withoutGlobalScopes()->where('school_id', $course->school_id)->where('status', 'active')->findOrFail($planId);
                if (! app(PersonalisedLearningAccessService::class)->studentHasCourse($course->id, (int) $plan->student_record_id)) {
                    throw ValidationException::withMessages(['learningPlanId' => 'Assign this course to the individual learning plan before scheduling it.']);
                }
                $studentIds->push($plan->student_record_id);
            } else {
                $group = LearningGroup::query()->withoutGlobalScopes()->where('school_id', $course->school_id)->where('course_id', $course->id)->where('status', 'active')->findOrFail($groupId);
                if ((int) $group->tutor_profile_id !== (int) $tutor->id) {
                    throw ValidationException::withMessages(['sessionTutorProfileId' => 'Use the tutor assigned to this learning group.']);
                }
                $studentIds = $group->members()->where('status', 'active')->pluck('student_record_id');
                if ($studentIds->isEmpty()) {
                    throw ValidationException::withMessages(['learningGroupId' => 'Add at least one active student before scheduling this group.']);
                }
            }
            $overlap = fn ($query) => $query->where('starts_at', '<', $ends)->where('ends_at', '>', $starts)->where('status', '!=', 'cancelled');
            if (LearningSession::query()->withoutGlobalScopes()->where('tutor_profile_id', $tutor->id)->where($overlap)->exists()) {
                throw ValidationException::withMessages(['startsAt' => 'The tutor already has an overlapping personalised learning session.']);
            }
            $participantConflict = LearningSession::query()->withoutGlobalScopes()->where('school_id', $course->school_id)->where($overlap)
                ->where(function ($query) use ($studentIds): void {
                    $query->whereHas('learningPlan', fn ($plan) => $plan->whereIn('student_record_id', $studentIds))
                        ->orWhereHas('group.members', fn ($members) => $members->where('status', 'active')->whereIn('student_record_id', $studentIds));
                })->exists();
            if ($participantConflict) {
                throw ValidationException::withMessages(['startsAt' => 'At least one learner already has an overlapping personalised learning session.']);
            }
            if ($data['delivery_method'] === 'online_live' && blank($data['meeting_url'] ?? null)) {
                throw ValidationException::withMessages(['meetingUrl' => 'Online live sessions require a meeting link.']);
            }
            if ($data['delivery_method'] === 'physical' && blank($data['venue'] ?? null)) {
                throw ValidationException::withMessages(['venue' => 'Physical sessions require a classroom or venue.']);
            }
            if (filled($data['lesson_id'] ?? null) && ! Lesson::query()->whereKey($data['lesson_id'])->whereHas('module', fn ($query) => $query->where('course_id', $course->id))->exists()) {
                throw ValidationException::withMessages(['sessionLessonId' => 'Select a lesson from this course.']);
            }

            return LearningSession::query()->withoutGlobalScopes()->create([
                'school_id' => $course->school_id, 'course_id' => $course->id, 'lesson_id' => $data['lesson_id'] ?? null,
                'learning_plan_id' => $planId, 'learning_group_id' => $groupId, 'tutor_profile_id' => $tutor->id,
                'delivery_method' => $data['delivery_method'], 'starts_at' => $starts, 'ends_at' => $ends,
                'timezone' => $data['timezone'] ?? config('app.timezone'), 'venue' => trim($data['venue'] ?? '') ?: null,
                'meeting_url' => trim($data['meeting_url'] ?? '') ?: null, 'objectives' => trim($data['objectives']),
                'status' => 'scheduled', 'created_by' => $actor->id, 'updated_by' => $actor->id,
            ]);
        });
    }

    public function recordAttendance(User $actor, LearningSession $session, int $studentRecordId, string $status, ?string $notes = null): SessionAttendance
    {
        return DB::transaction(function () use ($actor, $session, $studentRecordId, $status, $notes): SessionAttendance {
            $session = LearningSession::query()->withoutGlobalScopes()->lockForUpdate()->with(['learningPlan', 'group.members'])->findOrFail($session->id);
            $this->ensureSchool($actor, (int) $session->school_id);
            if (! $actor->can('manage personalised learning courses') && $session->tutor?->user_id !== $actor->id) {
                abort(403);
            }
            if (! array_key_exists($status, SessionAttendance::STATUSES) || ! $this->sessionStudentIds($session)->contains($studentRecordId)) {
                throw ValidationException::withMessages(['attendance' => 'Select a valid participant and attendance status.']);
            }

            return $session->attendance()->updateOrCreate(
                ['student_record_id' => $studentRecordId],
                ['status' => $status, 'notes' => trim((string) $notes) ?: null, 'recorded_by' => $actor->id, 'recorded_at' => now()]
            );
        });
    }

    public function updateProgress(User $actor, Lesson $lesson, int $studentRecordId, array $data): LessonProgress
    {
        return DB::transaction(function () use ($actor, $lesson, $studentRecordId, $data): LessonProgress {
            $lesson = Lesson::query()->lockForUpdate()->with('module.course')->findOrFail($lesson->id);
            $course = $lesson->module->course;
            $this->ensureSchool($actor, (int) $course->school_id);
            if (! app(PersonalisedLearningAccessService::class)->studentHasCourse((int) $course->id, $studentRecordId)) {
                throw ValidationException::withMessages(['lesson' => 'This learner is not assigned to the course.']);
            }
            $ownsStudent = $actor->hasRole('student') && app(PersonalisedLearningAccessService::class)->studentRecordIds($actor)->contains($studentRecordId);
            $deliversCourse = $actor->can('deliver personalised learning') && ($course->instructor?->user_id === $actor->id || $course->groups()->whereHas('tutor', fn ($query) => $query->where('user_id', $actor->id))->exists());
            if (! $actor->can('manage personalised learning courses') && ! $ownsStudent && ! $deliversCourse) {
                abort(403);
            }
            $percentage = max(0, min(100, (int) $data['progress_percentage']));
            $status = $percentage >= 100 ? 'completed' : ($percentage > 0 ? 'in_progress' : 'not_started');

            return LessonProgress::query()->withoutGlobalScopes()->updateOrCreate(
                ['lesson_id' => $lesson->id, 'student_record_id' => $studentRecordId],
                ['school_id' => $course->school_id, 'status' => $status, 'progress_percentage' => $percentage,
                    'video_position_seconds' => max(0, (int) ($data['video_position_seconds'] ?? 0)),
                    'bookmark' => trim($data['bookmark'] ?? '') ?: null, 'last_accessed_at' => now(),
                    'completed_at' => $status === 'completed' ? now() : null]
            );
        });
    }

    private function ensureEditableCourse(User $actor, Course $course): void
    {
        $this->ensureSchool($actor, (int) $course->school_id);
        if ($course->status === 'archived') {
            throw ValidationException::withMessages(['course' => 'An archived course cannot be changed.']);
        }
    }

    private function markCourseChanged(Course $course, User $actor): void
    {
        if ($course->status === 'published') {
            $course->update(['status' => 'pending_review', 'updated_by' => $actor->id]);
        }
    }

    private function ensureSchool(User $actor, int $schoolId): void
    {
        if (! $actor->school_id || (int) $actor->school_id !== $schoolId) {
            abort(403);
        }
    }

    private function ensureCanDeliverAs(User $actor, Course $course, TutorProfile $tutor): void
    {
        if ($actor->can('manage personalised learning courses')) {
            return;
        }
        if (! $actor->can('deliver personalised learning') || $tutor->user_id !== $actor->id) {
            abort(403);
        }
        if ($course->instructor_profile_id !== $tutor->id && ! $course->groups()->where('tutor_profile_id', $tutor->id)->exists()) {
            abort(403);
        }
    }

    private function uniqueCourseSlug(int $schoolId, string $base, ?int $exceptId): string
    {
        $base = $base ?: 'course';
        $slug = $base;
        $suffix = 2;
        while (Course::query()->withoutGlobalScopes()->where('school_id', $schoolId)->where('slug', $slug)->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    private function sessionStudentIds(LearningSession $session)
    {
        return $session->learning_plan_id
            ? collect([$session->learningPlan?->student_record_id])->filter()
            : $session->group?->members->where('status', 'active')->pluck('student_record_id');
    }

    private function audit(User $actor, Course $course, string $event, string $description, ?array $metadata = null): void
    {
        app(AuditTrail::class)->record((int) $course->school_id, 'personalised_learning', $event, $description, $course, metadata: $metadata, actor: $actor, subjectLabel: $course->title);
    }
}
