<?php

namespace App\Policies\PersonalisedLearning;

use App\Models\PersonalisedLearning\TutorProfile;
use App\Models\User;

class TutorProfilePolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->school_id && $user->canAny(['manage personalised learning tutors', 'manage personalised learning plans']);
    }

    public function view(User $user, TutorProfile $profile): bool
    {
        return (int) $user->school_id === (int) $profile->school_id
            && ($user->id === $profile->user_id || $user->canAny(['manage personalised learning tutors', 'manage personalised learning plans']));
    }

    public function manage(User $user, TutorProfile $profile): bool
    {
        return (int) $user->school_id === (int) $profile->school_id && $user->can('manage personalised learning tutors');
    }
}
