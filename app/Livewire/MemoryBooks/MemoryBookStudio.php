<?php

namespace App\Livewire\MemoryBooks;

use App\Models\AcademicYear;
use App\Models\MemoryBookEdition;
use App\Models\MemoryBookEntry;
use App\Models\ParentRecord;
use App\Services\AuditTrail;
use App\Services\MemoryBookService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

class MemoryBookStudio extends Component
{
    public ?int $editionId = null;

    public ?int $entryId = null;

    public string $title = '';

    public string $editionType = 'term';

    public string $academicYearId = '';

    public string $semesterId = '';

    public string $coverTitle = '';

    public string $coverSubtitle = '';

    public string $coverLayout = 'classic';

    public string $defaultPageLayout = 'story';

    public string $entryHeadline = '';

    public string $entryBody = '';

    public string $entryCaption = '';

    public int $pageNumber = 1;

    public int $position = 0;

    public string $pageLayout = 'story';

    public string $editorNote = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('view memory book'), 403);
        $this->academicYearId = (string) (auth()->user()->school?->academic_year_id ?: '');
        $this->semesterId = (string) (auth()->user()->school?->semester_id ?: '');
        $this->editionId = $this->visibleEditions()->latest('published_at')->latest('id')->value('id');
    }

    public function createEdition(): void
    {
        abort_unless(auth()->user()->can('manage memory book'), 403);
        $data = $this->validate(['title' => ['required', 'string', 'max:180'], 'editionType' => ['required', Rule::in(['term', 'annual'])], 'academicYearId' => ['required', 'integer'], 'semesterId' => ['nullable', 'integer'], 'coverTitle' => ['required', 'string', 'max:180'], 'coverSubtitle' => ['nullable', 'string', 'max:255'], 'coverLayout' => ['required', Rule::in(['classic', 'celebration', 'minimal'])], 'defaultPageLayout' => ['required', Rule::in(['story', 'gallery', 'spotlight'])]]);
        if ($data['editionType'] === 'term') {
            abort_if(! $data['semesterId'], 422, 'A term edition requires a term.');
        }
        $base = Str::slug($data['title']);
        $slug = $base;
        $suffix = 2;
        while (MemoryBookEdition::query()->where('school_id', auth()->user()->school_id)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }
        $edition = MemoryBookEdition::create(['school_id' => auth()->user()->school_id, 'academic_year_id' => $data['academicYearId'], 'semester_id' => $data['editionType'] === 'term' ? $data['semesterId'] : null, 'edition_type' => $data['editionType'], 'title' => trim($data['title']), 'slug' => $slug, 'cover_title' => trim($data['coverTitle']), 'cover_subtitle' => trim($data['coverSubtitle']) ?: null, 'cover_layout' => $data['coverLayout'], 'default_page_layout' => $data['defaultPageLayout'], 'status' => 'draft', 'created_by' => auth()->id()]);
        $this->editionId = $edition->id;
        $this->reset(['title', 'coverTitle', 'coverSubtitle']);
        session()->flash('success', 'Draft edition created. Nothing has been published.');
    }

    public function collectEligible(MemoryBookService $service): void
    {
        $result = $service->collectEligible($this->edition(), auth()->user());
        session()->flash('success', "Found {$result['eligible']} eligible source items; added {$result['created']} editorial candidates and kept {$result['existing']} existing candidates.");
    }

    public function editEntry(int $entryId): void
    {
        $entry = $this->entryQuery()->findOrFail($entryId);
        $this->entryId = $entry->id;
        $this->entryHeadline = $entry->headline;
        $this->entryBody = (string) $entry->body;
        $this->entryCaption = (string) $entry->caption;
        $this->pageNumber = $entry->page_number ?: 1;
        $this->position = $entry->position;
        $this->pageLayout = $entry->page_layout;
    }

    public function selectEntry(MemoryBookService $service): void
    {
        abort_unless($this->entryId, 404);
        $data = $this->validate(['entryHeadline' => ['required', 'string', 'max:180'], 'entryBody' => ['nullable', 'string', 'max:10000'], 'entryCaption' => ['nullable', 'string', 'max:500'], 'pageNumber' => ['required', 'integer', 'min:1', 'max:1000'], 'position' => ['required', 'integer', 'min:0', 'max:1000'], 'pageLayout' => ['required', Rule::in(['story', 'gallery', 'spotlight'])]]);
        $service->select($this->entryQuery()->findOrFail($this->entryId), auth()->user(), ['headline' => $data['entryHeadline'], 'body' => $data['entryBody'], 'caption' => $data['entryCaption'], 'page_number' => $data['pageNumber'], 'position' => $data['position'], 'page_layout' => $data['pageLayout']]);
        $this->entryId = null;
        session()->flash('success', 'Candidate selected for the edition. Consent and approval are still required.');
    }

    public function rejectEntry(int $entryId, MemoryBookService $service): void
    {
        $service->rejectCandidate($this->entryQuery()->findOrFail($entryId), auth()->user(), $this->editorNote);
        $this->editorNote = '';
        session()->flash('success', 'Candidate removed from editorial selection without deleting its source.');
    }

    public function consent(int $entryId, string $decision, MemoryBookService $service): void
    {
        $entry = MemoryBookEntry::query()->whereHas('edition', fn ($q) => $q->where('school_id', auth()->user()->school_id))->findOrFail($entryId);
        $service->respondToConsent($entry, auth()->user(), $decision);
        session()->flash('success', 'Your consent response was recorded with identity and timestamp.');
    }

    public function revalidate(int $entryId, MemoryBookService $service): void
    {
        $service->revalidateConsent($this->entryQuery()->findOrFail($entryId), auth()->user());
        session()->flash('success', 'Consent authority and response were revalidated.');
    }

    public function approveEntry(int $entryId, MemoryBookService $service): void
    {
        $service->approveEntry($this->entryQuery()->findOrFail($entryId), auth()->user());
        session()->flash('success', 'Entry independently approved.');
    }

    public function approveEdition(MemoryBookService $service): void
    {
        $service->approveEdition($this->edition(), auth()->user());
        session()->flash('success', 'Edition approved for controlled publication.');
    }

    public function publish(MemoryBookService $service): void
    {
        $service->publish($this->edition(), auth()->user());
        session()->flash('success', 'Edition published to authorised school portal viewers.');
    }

    public function archive(MemoryBookService $service): void
    {
        $service->archive($this->edition(), auth()->user());
        session()->flash('success', 'Edition archived and remains available historically.');
    }

    public function exportPdf()
    {
        $edition = $this->edition()->load(['academicYear', 'semester', 'entries' => fn ($q) => $q->where('editorial_status', 'selected')->where('approval_status', 'approved')->with(['student:id,name', 'media'])]);
        abort_unless(auth()->user()->can('manage memory book') || in_array($edition->status, ['published', 'archived'], true), 403);
        app(AuditTrail::class)->record((int) auth()->user()->school_id, 'memory_book', 'memory_book.exported', 'A controlled printable memory book was exported.', $edition, metadata: ['entry_count' => $edition->entries->count()], actor: auth()->user(), subjectLabel: $edition->title);

        return response()->streamDownload(fn () => print Pdf::loadView('exports.memory-book', compact('edition'))->setPaper('a4')->output(), 'memory-book-'.$edition->slug.'.pdf');
    }

    private function visibleEditions()
    {
        $query = MemoryBookEdition::query()->where('school_id', auth()->user()->school_id);
        if (! auth()->user()->can('manage memory book')) {
            $query->whereIn('status', ['published', 'archived']);
        }

        return $query;
    }

    private function edition(): MemoryBookEdition
    {
        abort_unless($this->editionId, 404);

        return $this->visibleEditions()->findOrFail($this->editionId);
    }

    private function entryQuery()
    {
        return MemoryBookEntry::query()->where('memory_book_edition_id', $this->edition()->id);
    }

    public function render()
    {
        $editions = $this->visibleEditions()->with(['academicYear', 'semester'])->latest('id')->get();
        $edition = $this->editionId ? $this->visibleEditions()->with(['academicYear', 'semester'])->find($this->editionId) : null;
        $entries = $edition ? $edition->entries()->with(['student:id,name', 'media', 'consents.guardian:id,name'])->get() : collect();
        if (! auth()->user()->can('manage memory book')) {
            $entries = $entries->where('editorial_status', 'selected')->where('approval_status', 'approved')->values();
        }
        $consentRequests = collect();
        if (auth()->user()->hasRole('parent')) {
            $studentIds = ParentRecord::query()->active()->where('user_id', auth()->id())->whereNotNull('verified_at')->where('can_consent_memory_book', true)->pluck('student_id');
            $consentRequests = MemoryBookEntry::query()->whereIn('student_id', $studentIds)->where('editorial_status', 'selected')->where('consent_required', true)
                ->whereDoesntHave('consents', fn ($q) => $q->where('guardian_id', auth()->id()))->whereHas('edition', fn ($q) => $q->where('school_id', auth()->user()->school_id)->where('status', 'draft'))->with(['edition:id,title', 'student:id,name'])->get();
        }
        $years = AcademicYear::query()->orderByDesc('start_year')->with('semesters')->get();

        return view('livewire.memory-books.memory-book-studio', compact('editions', 'edition', 'entries', 'consentRequests', 'years'))->layout('layouts.dashboard')->title('School Memory Book');
    }
}
