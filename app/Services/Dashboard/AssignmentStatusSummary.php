<?php

namespace App\Services\Dashboard;

use App\Models\Assignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class AssignmentStatusSummary
{
    public function forUser(User $user): array
    {
        if (! $user->school_id || ! $user->can('view assignment')) {
            return [];
        }

        if ($user->hasRole('student')) {
            return $this->forStudent($user);
        }

        if ($user->hasRole('parent')) {
            return $this->forParent($user);
        }

        if ($user->hasAnyRole(['super-admin', 'super_admin', 'principal', 'admin', 'teacher'])) {
            return $this->forStaff($user);
        }

        return [];
    }

    private function forStudent(User $user): array
    {
        $recordId = $user->studentRecord?->id;
        if (! $recordId) {
            return [];
        }

        $assignments = $this->currentAssignments($user)
            ->whereHas('recipients', fn (Builder $query) => $query->where('student_records.id', $recordId))
            ->with(['myClass:id,name', 'subject:id,name', 'submissions' => fn ($query) => $query
                ->where('student_record_id', $recordId)
                ->select('id', 'assignment_id', 'student_record_id', 'submitted_at')])
            ->orderBy('due_at')
            ->get();

        $completed = $assignments->filter(fn (Assignment $assignment) => $assignment->submissions->isNotEmpty());
        $pending = $assignments->reject(fn (Assignment $assignment) => $assignment->submissions->isNotEmpty());

        return $this->familySummary($pending, $completed->count(), fn (Assignment $assignment): array => [
            'assignment_id' => $assignment->id,
            'student' => $user->name,
            'title' => $assignment->title,
            'class' => $assignment->myClass?->name,
            'subject' => $assignment->subject?->name ?? 'Class-wide',
            'due_at' => $assignment->due_at?->toIso8601String(),
            'due_label' => $assignment->due_at?->format('D, d M Y · g:i A'),
            'overdue' => $assignment->due_at?->isPast() ?? false,
        ]);
    }

    private function forParent(User $user): array
    {
        $children = $user->children()
            ->where('users.school_id', $user->school_id)
            ->whereNull('users.deleted_at')
            ->with('studentRecord:id,user_id')
            ->get();
        $records = $children->pluck('studentRecord')->filter()->keyBy('id');

        if ($records->isEmpty()) {
            return [];
        }

        $recordIds = $records->keys()->map(fn ($id) => (int) $id);
        $assignments = $this->currentAssignments($user)
            ->whereHas('recipients', fn (Builder $query) => $query->whereIn('student_records.id', $recordIds))
            ->with([
                'myClass:id,name',
                'subject:id,name',
                'recipients' => fn ($query) => $query->whereIn('student_records.id', $recordIds)->with('user:id,name'),
                'submissions' => fn ($query) => $query->whereIn('student_record_id', $recordIds)
                    ->select('id', 'assignment_id', 'student_record_id', 'submitted_at'),
            ])
            ->orderBy('due_at')
            ->get();

        $pendingItems = collect();
        $completedCount = 0;
        foreach ($assignments as $assignment) {
            $submittedRecordIds = $assignment->submissions->pluck('student_record_id')->map(fn ($id) => (int) $id);
            foreach ($assignment->recipients as $record) {
                if ($submittedRecordIds->contains((int) $record->id)) {
                    $completedCount++;

                    continue;
                }

                $pendingItems->push([
                    'assignment_id' => $assignment->id,
                    'student' => $record->user?->name ?? 'Student',
                    'title' => $assignment->title,
                    'class' => $assignment->myClass?->name,
                    'subject' => $assignment->subject?->name ?? 'Class-wide',
                    'due_at' => $assignment->due_at?->toIso8601String(),
                    'due_label' => $assignment->due_at?->format('D, d M Y · g:i A'),
                    'overdue' => $assignment->due_at?->isPast() ?? false,
                ]);
            }
        }

        return $this->familySummary($pendingItems, $completedCount);
    }

    private function familySummary(Collection $pending, int $completedCount, ?callable $map = null): array
    {
        $items = $map ? $pending->map($map) : $pending;
        $items = $items->sortBy([
            fn (array $item) => $item['overdue'] ? 0 : 1,
            fn (array $item) => $item['due_at'] ?? '',
        ])->values();

        return [
            'mode' => 'family',
            'pending_count' => $items->count(),
            'overdue_count' => $items->where('overdue', true)->count(),
            'completed_count' => $completedCount,
            'hidden_count' => max($items->count() - 6, 0),
            'items' => $items->take(6)->all(),
        ];
    }

    private function forStaff(User $user): array
    {
        $base = $this->currentAssignments($user);
        if (! $user->hasAnyRole(['super-admin', 'super_admin', 'principal', 'admin'])) {
            $base->where('teacher_id', $user->id);
        }

        $totals = (clone $base)->withCount(['recipients', 'submissions'])->get();
        $recipientCount = (int) $totals->sum('recipients_count');
        $submittedCount = (int) $totals->sum('submissions_count');

        $items = (clone $base)
            ->with([
                'myClass:id,name',
                'subject:id,name',
                'teacher:id,name',
                'recipients.user:id,name',
                'submissions:id,assignment_id,student_record_id,submitted_at',
            ])
            ->latest('published_at')
            ->limit(5)
            ->get()
            ->map(function (Assignment $assignment): array {
                $submittedIds = $assignment->submissions->pluck('student_record_id')->map(fn ($id) => (int) $id);
                $submitted = $assignment->recipients
                    ->filter(fn ($record) => $submittedIds->contains((int) $record->id))
                    ->pluck('user.name')->filter()->sort()->values();
                $pending = $assignment->recipients
                    ->reject(fn ($record) => $submittedIds->contains((int) $record->id))
                    ->pluck('user.name')->filter()->sort()->values();

                return [
                    'assignment_id' => $assignment->id,
                    'title' => $assignment->title,
                    'class' => $assignment->myClass?->name,
                    'subject' => $assignment->subject?->name ?? 'Class-wide',
                    'teacher' => $assignment->teacher?->name,
                    'due_label' => $assignment->due_at?->format('D, d M Y · g:i A'),
                    'overdue' => ($assignment->due_at?->isPast() ?? false) && $pending->isNotEmpty(),
                    'submitted_count' => $submitted->count(),
                    'pending_count' => $pending->count(),
                    'submitted_names' => $submitted->take(8)->all(),
                    'pending_names' => $pending->take(8)->all(),
                    'submitted_hidden' => max($submitted->count() - 8, 0),
                    'pending_hidden' => max($pending->count() - 8, 0),
                ];
            })->all();

        return [
            'mode' => 'staff',
            'assignment_count' => $totals->count(),
            'submitted_count' => $submittedCount,
            'pending_count' => max($recipientCount - $submittedCount, 0),
            'overdue_count' => $totals->filter(fn (Assignment $assignment) => $assignment->due_at?->isPast())
                ->sum(fn (Assignment $assignment) => max($assignment->recipients_count - $assignment->submissions_count, 0)),
            'items' => $items,
        ];
    }

    private function currentAssignments(User $user): Builder
    {
        return Assignment::query()
            ->where('school_id', $user->school_id)
            ->whereNotNull('published_at')
            ->when($user->school?->academic_year_id, fn (Builder $query, $yearId) => $query->where('academic_year_id', $yearId))
            ->when($user->school?->semester_id, fn (Builder $query, $semesterId) => $query->where('semester_id', $semesterId));
    }
}
