<?php

namespace App\Services;

use App\Models\MyClass;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StudentRecordAccessService
{
    public function permittedStudents(User $viewer, string $context)
    {
        $query = User::query()->where('school_id', $viewer->school_id)->role('student');
        if ($viewer->hasRole('student')) return $query->whereKey($viewer->id);
        if ($viewer->hasRole('parent')) return $query->whereIn('id', $viewer->children()->select('users.id'));
        if ($viewer->hasAnyRole(['principal', 'admin', 'super-admin', 'super_admin'])) return $query;

        $classIds = DB::table('class_teacher')->where('teacher_id', $viewer->id)->pluck('class_id')
            ->merge(DB::table('subject_teacher')->where('user_id', $viewer->id)->where('school_id', $viewer->school_id)->whereNotNull('my_class_id')->pluck('my_class_id'))->unique();
        return $query->whereHas('studentRecord', fn ($q) => $q->whereIn('my_class_id', $classIds));
    }

    public function canContribute(User $actor, User $student): bool
    {
        if ((int) $actor->school_id !== (int) $student->school_id || ! $actor->can('contribute student records')) return false;
        if ($actor->hasAnyRole(['principal', 'admin', 'super-admin', 'super_admin'])) return true;
        return $this->permittedStudents($actor, 'timeline')->whereKey($student->id)->exists();
    }

    public function canViewTimeline(User $viewer, User $student): bool { return $this->permittedStudents($viewer, 'timeline')->whereKey($student->id)->exists(); }
    public function canViewPortfolio(User $viewer, User $student): bool { return $this->permittedStudents($viewer, 'portfolio')->whereKey($student->id)->exists(); }
}
