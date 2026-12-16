<?php

namespace App\Livewire\Events;

use App\Models\ParentRecord;
use App\Models\SchoolEvent;
use App\Models\StudentRecord;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class SchoolCalendar extends Component
{
    public string $month = '';

    public string $search = '';

    public string $categoryFilter = 'all';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('view school events'), 403);
        abort_unless(auth()->user()?->school_id, 403);
        $this->month = now()->format('Y-m');
    }

    public function previousMonth(): void
    {
        $this->month = $this->monthStart()->subMonth()->format('Y-m');
    }

    public function nextMonth(): void
    {
        $this->month = $this->monthStart()->addMonth()->format('Y-m');
    }

    public function today(): void
    {
        $this->month = now()->format('Y-m');
    }

    public function render()
    {
        $start = $this->monthStart();
        $events = $this->visibleEvents($start, $start->copy()->endOfMonth());
        $days = collect(range(1, $start->daysInMonth))->map(function (int $day) use ($start, $events): array {
            $date = $start->copy()->day($day);

            return [
                'date' => $date,
                'events' => $events->filter(fn (SchoolEvent $event): bool => $event->starts_at->isSameDay($date))->values(),
            ];
        });

        return view('livewire.events.school-calendar', [
            'days' => $days,
            'leadingBlankDays' => $start->dayOfWeek,
            'monthLabel' => $start->format('F Y'),
            'upcoming' => $events->where('starts_at', '>=', now())->sortBy('starts_at')->take(8),
        ])->layout('layouts.dashboard', [
            'description' => 'Published school events appropriate to your role and linked classes.',
            'icon' => 'fas fa-calendar-days',
            'breadcrumbs' => [
                ['href' => route('dashboard'), 'text' => 'Dashboard'],
                ['href' => route('events.calendar'), 'text' => 'Calendar', 'active' => true],
            ],
        ])->title('School Calendar');
    }

    private function visibleEvents(Carbon $start, Carbon $end)
    {
        $user = auth()->user();
        $roles = $user->getRoleNames()->all();
        $classIds = $this->familyClassIds();

        return SchoolEvent::query()
            ->forSchool((int) $user->school_id)
            ->with('classes')
            ->whereIn('status', ['published', 'completed'])
            ->whereBetween('starts_at', [$start, $end])
            ->when($this->categoryFilter !== 'all', fn (Builder $query) => $query->where('category', $this->categoryFilter))
            ->when(trim($this->search) !== '', function (Builder $query): void {
                $search = '%'.trim($this->search).'%';
                $query->where(fn (Builder $inner) => $inner->where('title', 'like', $search)
                    ->orWhere('description', 'like', $search)
                    ->orWhere('location', 'like', $search));
            })
            ->get()
            ->filter(function (SchoolEvent $event) use ($roles, $classIds): bool {
                $audiences = $event->audiences ?: [];
                $roleVisible = in_array('all', $audiences, true)
                    || (bool) array_intersect($roles, $audiences)
                    || (in_array('staff', $audiences, true) && (bool) array_intersect($roles, ['teacher', 'principal', 'admin', 'super-admin', 'super_admin']));
                if (! $roleVisible) {
                    return false;
                }

                if (! array_intersect($roles, ['student', 'parent']) || $event->classes->isEmpty()) {
                    return true;
                }

                return $event->classes->pluck('id')->intersect($classIds)->isNotEmpty();
            });
    }

    private function familyClassIds()
    {
        $user = auth()->user();
        if ($user->hasRole('student')) {
            return StudentRecord::query()->where('user_id', $user->id)->pluck('my_class_id')->filter();
        }
        if ($user->hasRole('parent')) {
            $studentIds = ParentRecord::query()->active()->where('user_id', $user->id)->whereNotNull('verified_at')->pluck('student_id');

            return StudentRecord::query()->whereIn('user_id', $studentIds)->pluck('my_class_id')->filter();
        }

        return collect();
    }

    private function monthStart(): Carbon
    {
        try {
            return Carbon::createFromFormat('Y-m', $this->month)->startOfMonth();
        } catch (\Throwable) {
            return now()->startOfMonth();
        }
    }
}
