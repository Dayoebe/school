<?php

namespace App\Services\PersonalisedLearning;

use App\Models\ParentRecord;
use App\Models\PersonalisedLearning\Course;
use App\Models\PersonalisedLearning\LearningSession;
use App\Models\User;

class PersonalisedLearningAccessService
{
    public function canViewCourse(User $user, Course $course): bool
    {
        if ((int) $user->school_id !== (int) $course->school_id) {
            return false;
        }
        if ($user->can('manage personalised learning courses')) {
            return true;
        }
        if ($user->can('deliver personalised learning') && ($course->instructor?->user_id === $user->id || $course->groups()->whereHas('tutor', fn ($query) => $query->where('user_id', $user->id))->exists())) {
            return true;
        }
        $studentIds = $this->studentRecordIds($user);

        return $studentIds->isNotEmpty() && $studentIds->contains(fn ($id) => $this->studentHasCourse($course->id, $id));
    }

    public function canViewSession(User $user, LearningSession $session): bool
    {
        if ((int) $user->school_id !== (int) $session->school_id) {
            return false;
        }
        if ($user->can('manage personalised learning courses') || $session->tutor?->user_id === $user->id) {
            return true;
        }
        $participants = $session->learning_plan_id
            ? collect([$session->learningPlan?->student_record_id])->filter()
            : $session->group?->members()->where('status', 'active')->pluck('student_record_id');

        return $this->studentRecordIds($user)->intersect($participants)->isNotEmpty();
    }

    public function studentHasCourse(int $courseId, int $studentRecordId): bool
    {
        return Course::query()->withoutGlobalScopes()->whereKey($courseId)->where(function ($query) use ($studentRecordId): void {
            $query->whereHas('enrolments.learningPlan', fn ($plan) => $plan->where('student_record_id', $studentRecordId)->where('pl_course_enrolments.status', 'active'))
                ->orWhereHas('groups.members', fn ($members) => $members->where('student_record_id', $studentRecordId)->where('pl_learning_group_members.status', 'active'));
        })->exists();
    }

    public function studentRecordIds(User $user)
    {
        if ($user->hasRole('student')) {
            return collect([$user->studentRecord?->id])->filter()->map(fn ($id) => (int) $id);
        }
        if (! $user->hasRole('parent')) {
            return collect();
        }

        return ParentRecord::query()->active()->where('user_id', $user->id)->whereNotNull('verified_at')
            ->whereHas('student', fn ($query) => $query->where('school_id', $user->school_id))
            ->with('student.studentRecord')->get()->pluck('student.studentRecord.id')->filter()->map(fn ($id) => (int) $id);
    }
}
