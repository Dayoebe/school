<?php

namespace App\Policies\PersonalisedLearning;

use App\Models\PersonalisedLearning\Programme;
use App\Models\User;

class ProgrammePolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->school_id && $user->canAny([
            'view personalised learning',
            'manage personalised learning programmes',
            'coordinate personalised learning',
        ]);
    }

    public function view(User $user, Programme $programme): bool
    {
        return (int) $user->school_id === (int) $programme->school_id
            && $user->canAny([
                'view personalised learning',
                'manage personalised learning programmes',
                'coordinate personalised learning',
            ]);
    }

    public function create(User $user): bool
    {
        return (bool) $user->school_id
            && $user->canAny(['manage personalised learning programmes', 'coordinate personalised learning']);
    }

    public function update(User $user, Programme $programme): bool
    {
        return (int) $user->school_id === (int) $programme->school_id
            && $user->canAny(['manage personalised learning programmes', 'coordinate personalised learning']);
    }
}
