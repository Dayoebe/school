<?php

namespace App\Policies\PersonalisedLearning;

use App\Models\PersonalisedLearning\Course;
use App\Models\User;
use App\Services\PersonalisedLearning\PersonalisedLearningAccessService;

class CoursePolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->school_id && $user->canAny(['view personalised learning', 'manage personalised learning courses', 'deliver personalised learning']);
    }

    public function view(User $user, Course $course): bool
    {
        return app(PersonalisedLearningAccessService::class)->canViewCourse($user, $course);
    }

    public function create(User $user): bool
    {
        return (bool) $user->school_id && $user->can('manage personalised learning courses');
    }

    public function update(User $user, Course $course): bool
    {
        if ((int) $user->school_id !== (int) $course->school_id || $course->status === 'archived') {
            return false;
        }

        return $user->can('manage personalised learning courses')
            || ($user->can('deliver personalised learning') && $course->instructor?->user_id === $user->id);
    }

    public function publish(User $user, Course $course): bool
    {
        return (int) $user->school_id === (int) $course->school_id && $user->can('manage personalised learning courses');
    }
}
