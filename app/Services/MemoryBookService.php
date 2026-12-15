<?php

namespace App\Services;

use App\Models\ClubActivity;
use App\Models\MemoryBookConsent;
use App\Models\MemoryBookEdition;
use App\Models\MemoryBookEntry;
use App\Models\ParentRecord;
use App\Models\SchoolEvent;
use App\Models\StudentActivityRecord;
use App\Models\StudentPortfolioItem;
use App\Models\StudentRecognition;
use App\Models\User;
use Illuminate\Support\Carbon;

class MemoryBookService
{
    public function collectEligible(MemoryBookEdition $edition, User $actor): array
    {
        abort_unless($actor->can('manage memory book') && (int) $edition->school_id === (int) $actor->school_id && $edition->status === 'draft', 403);
        $candidates = $this->candidates($edition);
        $created = 0;
        foreach ($candidates as $candidate) {
            $entry = MemoryBookEntry::firstOrCreate(
                ['memory_book_edition_id' => $edition->id, 'source_key' => $candidate['source_key']],
                $candidate,
            );
            $created += $entry->wasRecentlyCreated ? 1 : 0;
        }

        return ['eligible' => count($candidates), 'created' => $created, 'existing' => count($candidates) - $created];
    }

    public function select(MemoryBookEntry $entry, User $actor, array $data): void
    {
        $this->authoriseEdition($entry->edition, $actor, 'manage memory book');
        abort_unless($entry->edition->status === 'draft', 422);
        $entry->update([
            'editorial_status' => 'selected', 'approval_status' => 'pending', 'headline' => trim($data['headline']),
            'body' => trim((string) ($data['body'] ?? '')) ?: null, 'caption' => trim((string) ($data['caption'] ?? '')) ?: null,
            'page_number' => $data['page_number'], 'page_layout' => $data['page_layout'], 'position' => $data['position'] ?? 0,
            'selected_by' => $actor->id, 'selected_at' => now(), 'approved_by' => null, 'approved_at' => null,
            'consent_revalidated_at' => null, 'consent_revalidated_by' => null,
        ]);
    }

    public function rejectCandidate(MemoryBookEntry $entry, User $actor, ?string $note): void
    {
        $this->authoriseEdition($entry->edition, $actor, 'manage memory book');
        abort_unless($entry->edition->status === 'draft', 422);
        $entry->update(['editorial_status' => 'rejected', 'approval_status' => 'rejected', 'editor_note' => trim((string) $note) ?: null]);
    }

    public function respondToConsent(MemoryBookEntry $entry, User $guardian, string $decision): MemoryBookConsent
    {
        abort_unless($entry->consent_required && $entry->student_id && in_array($decision, ['approved', 'declined'], true), 422);
        $link = ParentRecord::query()->active()->where('user_id', $guardian->id)->where('student_id', $entry->student_id)
            ->whereNotNull('verified_at')->where('can_consent_memory_book', true)->first();
        abort_unless($link && (int) $guardian->school_id === (int) $entry->edition->school_id, 403);
        abort_if($entry->consents()->where('guardian_id', $guardian->id)->exists(), 422, 'You have already recorded a response for this entry.');

        return $entry->consents()->create([
            'student_id' => $entry->student_id, 'guardian_id' => $guardian->id, 'status' => $decision,
            'statement' => $decision === 'approved'
                ? 'I consent to this selected content being included in the named private school memory book edition.'
                : 'I do not consent to this content being included in the memory book edition.',
            'responded_at' => now(), 'ip_address' => request()->ip(),
        ]);
    }

    public function revalidateConsent(MemoryBookEntry $entry, User $actor): void
    {
        $this->authoriseEdition($entry->edition, $actor, 'manage memory book');
        if (! $entry->consent_required) {
            $entry->update(['consent_revalidated_at' => now(), 'consent_revalidated_by' => $actor->id]);

            return;
        }
        $consent = $entry->consents()->where('status', 'approved')->latest('responded_at')->first();
        abort_unless($consent, 422, 'An authorised guardian has not approved this entry.');
        $stillAuthorised = ParentRecord::query()->active()->where('user_id', $consent->guardian_id)->where('student_id', $entry->student_id)
            ->whereNotNull('verified_at')->where('can_consent_memory_book', true)->exists();
        abort_unless($stillAuthorised, 422, 'The guardian authority is no longer valid; obtain fresh consent.');
        $entry->update(['consent_revalidated_at' => now(), 'consent_revalidated_by' => $actor->id]);
    }

    public function approveEntry(MemoryBookEntry $entry, User $actor): void
    {
        $this->authoriseEdition($entry->edition, $actor, 'approve memory book');
        abort_unless($entry->editorial_status === 'selected' && $entry->consent_revalidated_at, 422, 'Select the entry and revalidate consent before approval.');
        abort_if((int) $entry->selected_by === (int) $actor->id, 422, 'A different authorised staff member must approve the editorial selection.');
        $entry->update(['approval_status' => 'approved', 'approved_by' => $actor->id, 'approved_at' => now()]);
    }

    public function approveEdition(MemoryBookEdition $edition, User $actor): void
    {
        $this->authoriseEdition($edition, $actor, 'approve memory book');
        $selected = $edition->entries()->where('editorial_status', 'selected');
        abort_if(! $selected->exists() || (clone $selected)->where('approval_status', '!=', 'approved')->exists(), 422, 'Every selected entry must be independently approved.');
        $edition->update(['status' => 'approved', 'approved_by' => $actor->id, 'approved_at' => now()]);
    }

    public function publish(MemoryBookEdition $edition, User $actor): void
    {
        $this->authoriseEdition($edition, $actor, 'approve memory book');
        abort_unless($edition->status === 'approved', 422, 'The edition must be approved before publication.');
        $invalidConsent = $edition->entries()->where('editorial_status', 'selected')->where('approval_status', 'approved')
            ->where(fn ($query) => $query->whereNull('consent_revalidated_at')->orWhereColumn('consent_revalidated_at', '<', 'selected_at'))->exists();
        abort_if($invalidConsent, 422, 'Consent must be revalidated after the latest editorial change.');
        $edition->update(['status' => 'published', 'published_by' => $actor->id, 'published_at' => now()]);
    }

    public function archive(MemoryBookEdition $edition, User $actor): void
    {
        $this->authoriseEdition($edition, $actor, 'manage memory book');
        abort_unless($edition->status === 'published', 422);
        $edition->update(['status' => 'archived', 'archived_by' => $actor->id, 'archived_at' => now()]);
    }

    private function candidates(MemoryBookEdition $edition): array
    {
        [$from, $to] = $this->dateRange($edition);
        $rows = [];
        StudentActivityRecord::query()->where('school_id', $edition->school_id)->approved()->where('eligible_memory_book', true)
            ->whereNull('student_recognition_id')
            ->where('academic_year_id', $edition->academic_year_id)->when($edition->semester_id, fn ($q) => $q->where('semester_id', $edition->semester_id))
            ->with(['student:id,name', 'media'])->get()->each(function ($record) use (&$rows): void {
                $media = $record->media->isEmpty() ? collect([null]) : $record->media;
                foreach ($media as $asset) {
                    $rows[] = $this->candidate('achievement', $record->id, $record->student_id, $asset?->id, $record->display_title, $record->display_description, $record->occurred_on, ['classification' => $record->classification, 'category' => $record->category]);
                }
            });
        StudentRecognition::query()->where('school_id', $edition->school_id)->publiclyVisible()->where('academic_year_id', $edition->academic_year_id)
            ->when($edition->semester_id, fn ($q) => $q->where('semester_id', $edition->semester_id))->get()->each(function ($record) use (&$rows): void {
                $rows[] = $this->candidate('celebration', $record->id, $record->student_id, null, $record->category_label, $record->reason, $record->week_start_date, ['message' => $record->congratulatory_message]);
            });
        StudentPortfolioItem::query()->where('school_id', $edition->school_id)->approved()->whereNull('archived_at')->where('academic_year_id', $edition->academic_year_id)
            ->when($edition->semester_id, fn ($q) => $q->where('semester_id', $edition->semester_id))->with(['versions' => fn ($q) => $q->latest('version_number')->limit(1)])->get()
            ->each(function ($item) use (&$rows): void {
                $asset = $item->versions->first()?->media_asset_id;
                $rows[] = $this->candidate('portfolio', $item->id, $item->student_id, $asset, $item->title, $item->description, $item->created_at, ['category' => $item->category]);
            });
        SchoolEvent::query()->where('school_id', $edition->school_id)->whereNotNull('published_at')->whereBetween('starts_at', [$from, $to])->whereNotIn('status', ['cancelled', 'draft'])
            ->get()->each(function ($event) use (&$rows): void {
                $rows[] = $this->candidate('event', $event->id, null, null, $event->title, $event->description, $event->starts_at, ['category' => $event->category, 'location' => $event->location]);
            });
        ClubActivity::query()->whereHas('club', fn ($q) => $q->where('school_id', $edition->school_id))->where('status', 'completed')->whereBetween('starts_at', [$from, $to])->with('club:id,name')
            ->get()->each(function ($activity) use (&$rows): void {
                $rows[] = $this->candidate('club', $activity->id, null, null, $activity->title, $activity->description, $activity->starts_at, ['club' => $activity->club?->name, 'location' => $activity->location]);
            });

        return $rows;
    }

    private function candidate(string $type, int $id, ?int $studentId, ?int $mediaId, string $headline, ?string $body, mixed $date, array $snapshot): array
    {
        return ['source_type' => $type, 'source_id' => $id, 'source_key' => implode(':', array_filter([$type, $id, $mediaId])), 'student_id' => $studentId, 'media_asset_id' => $mediaId,
            'headline' => $headline, 'body' => $body, 'source_date' => Carbon::parse($date)->toDateString(), 'source_snapshot' => $snapshot,
            'editorial_status' => 'candidate', 'approval_status' => 'pending', 'consent_required' => $studentId !== null, 'page_layout' => 'story'];
    }

    private function dateRange(MemoryBookEdition $edition): array
    {
        if ($edition->semester) {
            return [$edition->semester->starts_on ?: Carbon::create($edition->academicYear->start_year), $edition->semester->ends_on ?: Carbon::create($edition->academicYear->stop_year, 12, 31)];
        }

        return [Carbon::create($edition->academicYear->start_year), Carbon::create($edition->academicYear->stop_year, 12, 31)->endOfDay()];
    }

    private function authoriseEdition(MemoryBookEdition $edition, User $actor, string $permission): void
    {
        abort_unless($actor->can($permission) && (int) $edition->school_id === (int) $actor->school_id, 403);
    }
}
