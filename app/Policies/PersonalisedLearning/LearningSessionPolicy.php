<?php

namespace App\Policies\PersonalisedLearning;

use App\Models\PersonalisedLearning\LearningSession;
use App\Models\User;
use App\Services\PersonalisedLearning\PersonalisedLearningAccessService;

class LearningSessionPolicy
{
    public function view(User $user, LearningSession $session): bool
    {
        return app(PersonalisedLearningAccessService::class)->canViewSession($user, $session);
    }

    public function update(User $user, LearningSession $session): bool
    {
        return (int) $user->school_id === (int) $session->school_id
            && ($user->can('manage personalised learning courses') || ($user->can('deliver personalised learning') && $session->tutor?->user_id === $user->id));
    }
}
