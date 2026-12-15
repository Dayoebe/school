<?php

namespace App\Livewire\Operations;

use App\Models\OperationsHealthAction;
use App\Services\OperationsHealthCentreService;
use Livewire\Component;

class OperationsHealthCentre extends Component
{
    public string $severityFilter = '';

    public string $categoryFilter = '';

    public string $statusFilter = 'active';

    public string $search = '';

    public string $acknowledgementNote = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('view operations health centre'), 403);
    }

    public function acknowledge(string $fingerprint, OperationsHealthCentreService $health): void
    {
        $this->validate(['acknowledgementNote' => ['nullable', 'string', 'max:2000']]);
        $health->acknowledge(auth()->user(), $fingerprint, $this->acknowledgementNote);
        $this->acknowledgementNote = '';
        session()->flash('success', 'Issue acknowledged with an immutable history record.');
    }

    public function retry(string $fingerprint, OperationsHealthCentreService $health): void
    {
        session()->flash('success', $health->retry(auth()->user(), $fingerprint));
    }

    public function render(OperationsHealthCentreService $health)
    {
        $allIssues = collect($health->issues(auth()->user()));
        $issues = $allIssues
            ->when($this->severityFilter !== '', fn ($rows) => $rows->where('severity', $this->severityFilter))
            ->when($this->categoryFilter !== '', fn ($rows) => $rows->where('category', $this->categoryFilter))
            ->when($this->statusFilter === 'active', fn ($rows) => $rows->where('acknowledged', false))
            ->when($this->statusFilter === 'acknowledged', fn ($rows) => $rows->where('acknowledged', true))
            ->when($this->search !== '', fn ($rows) => $rows->filter(fn ($issue) => str_contains(strtolower($issue['title'].' '.$issue['summary']), strtolower($this->search))))->values();
        $counts = ['critical' => $allIssues->where('severity', 'critical')->count(), 'high' => $allIssues->where('severity', 'high')->count(), 'medium' => $allIssues->where('severity', 'medium')->count(), 'low' => $allIssues->where('severity', 'low')->count(), 'acknowledged' => $allIssues->where('acknowledged', true)->count()];
        $history = OperationsHealthAction::query()->where('school_id', auth()->user()->school_id)->with('actor:id,name')->latest('acted_at')->limit(100)->get();

        return view('livewire.operations.operations-health-centre', compact('issues', 'counts', 'history'))->layout('layouts.dashboard')->title('Operations Health Centre');
    }
}
