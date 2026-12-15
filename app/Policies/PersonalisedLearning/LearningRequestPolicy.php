<?php

namespace App\Policies\PersonalisedLearning;

use App\Models\ParentRecord;
use App\Models\PersonalisedLearning\LearningRequest;
use App\Models\User;

class LearningRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->school_id && $user->canAny([
            'view personalised learning',
            'request personalised learning',
            'recommend personalised learning',
            'review personalised learning requests',
            'approve personalised learning',
            'coordinate personalised learning',
        ]);
    }

    public function view(User $user, LearningRequest $request): bool
    {
        if ((int) $user->school_id !== (int) $request->school_id) {
            return false;
        }
        if ($user->canAny(['review personalised learning requests', 'approve personalised learning', 'coordinate personalised learning'])) {
            return true;
        }
        if ($request->requested_by === $user->id) {
            return true;
        }
        if ($user->hasRole('student')) {
            return $user->studentRecord?->id === $request->student_record_id;
        }
        if ($user->hasRole('parent')) {
            return ParentRecord::query()->active()->where('user_id', $user->id)
                ->where('student_id', $request->studentRecord?->user_id)->whereNotNull('verified_at')->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return (bool) $user->school_id && $user->canAny(['request personalised learning', 'recommend personalised learning']);
    }

    public function update(User $user, LearningRequest $request): bool
    {
        return $request->status === 'draft' && $request->requested_by === $user->id
            && (int) $user->school_id === (int) $request->school_id;
    }

    public function review(User $user, LearningRequest $request): bool
    {
        return (int) $user->school_id === (int) $request->school_id
            && $user->canAny(['review personalised learning requests', 'coordinate personalised learning']);
    }

    public function approve(User $user, LearningRequest $request): bool
    {
        return (int) $user->school_id === (int) $request->school_id
            && $user->canAny(['approve personalised learning', 'coordinate personalised learning']);
    }

    public function consent(User $user, LearningRequest $request): bool
    {
        return $user->hasRole('parent') && $user->can('consent personalised learning')
            && (int) $user->school_id === (int) $request->school_id
            && ParentRecord::query()->active()->where('user_id', $user->id)
                ->where('student_id', $request->studentRecord?->user_id)->whereNotNull('verified_at')->exists();
    }
}
