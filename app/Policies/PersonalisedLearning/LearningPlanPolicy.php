<?php

namespace App\Policies\PersonalisedLearning;

use App\Models\ParentRecord;
use App\Models\PersonalisedLearning\LearningPlan;
use App\Models\User;

class LearningPlanPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->school_id && $user->canAny(['view personalised learning', 'manage personalised learning plans', 'manage assigned learning plans']);
    }

    public function view(User $user, LearningPlan $plan): bool
    {
        if ((int) $user->school_id !== (int) $plan->school_id) {
            return false;
        }
        if ($user->can('manage personalised learning plans')) {
            return true;
        }
        if ($this->isAssignedTutor($user, $plan)) {
            return true;
        }
        if ($user->hasRole('student')) {
            return $user->studentRecord?->id === $plan->student_record_id;
        }

        return $user->hasRole('parent') && ParentRecord::query()->active()->where('user_id', $user->id)
            ->where('student_id', $plan->studentRecord?->user_id)->whereNotNull('verified_at')->exists();
    }

    public function create(User $user): bool
    {
        return (bool) $user->school_id && $user->can('manage personalised learning plans');
    }

    public function update(User $user, LearningPlan $plan): bool
    {
        return (int) $user->school_id === (int) $plan->school_id
            && ($user->can('manage personalised learning plans') || ($user->can('manage assigned learning plans') && $this->isAssignedTutor($user, $plan)));
    }

    public function assignTutor(User $user, LearningPlan $plan): bool
    {
        return (int) $user->school_id === (int) $plan->school_id && $user->canAny(['manage personalised learning plans', 'manage personalised learning tutors']);
    }

    private function isAssignedTutor(User $user, LearningPlan $plan): bool
    {
        return $plan->tutorAssignments()->where('status', 'active')->whereHas('tutorProfile', fn ($query) => $query->where('user_id', $user->id))->exists();
    }
}
