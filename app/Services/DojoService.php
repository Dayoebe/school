<?php

namespace App\Services;

use App\Models\DojoAward;
use App\Models\DojoBadge;
use App\Models\DojoCategory;
use App\Models\DojoPointTransaction;
use App\Models\DojoSetting;
use App\Models\DojoStudentBadge;
use App\Models\DojoWeeklySummary;
use App\Models\DojoWeeklyWinner;
use App\Models\MyClass;
use App\Models\ParentRecord;
use App\Models\School;
use App\Models\SchoolHouseMembership;
use App\Models\StudentRecognition;
use App\Models\User;
use App\Notifications\DojoSignificantAchievement;
use App\Services\ClassPilot\Access as ClassAccess;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class DojoService
{
    public const GROUPS = ['academic', 'behaviour'];

    public function ensureDefaults(int $schoolId, ?int $actorId = null): DojoSetting
    {
        $settingDefaults = [
            'week_starts_on' => 1,
            'week_starts_at' => '00:00:00',
            'week_closes_on' => 5,
            'week_closes_at' => '17:00:00',
            'minimum_weekly_points' => 5,
            'prevent_consecutive_wins' => false,
            'show_score_publicly' => true,
            'significant_notification_points' => 10,
        ];
        $settings = DojoSetting::query()->firstOrCreate(['school_id' => $schoolId], $settingDefaults);
        $missingSettings = collect($settingDefaults)->filter(
            fn (mixed $default, string $key): bool => $settings->getRawOriginal($key) === null
                || $settings->getRawOriginal($key) === ''
        )->all();
        if ($missingSettings !== []) {
            $settings->forceFill($missingSettings)->save();
            $settings->refresh();
        }
        $categories = [
            ['Excellent assignment', 'academic', 5], ['Outstanding test performance', 'academic', 10],
            ['Exceptional examination performance', 'academic', 15], ['Excellent class participation', 'academic', 5],
            ['Outstanding project', 'academic', 10], ['Significant academic improvement', 'academic', 10],
            ['Helping classmates understand a topic', 'academic', 5], ['Respect and good manners', 'behaviour', 5],
            ['Leadership', 'behaviour', 10], ['Teamwork', 'behaviour', 5], ['Punctuality', 'behaviour', 3],
            ['Responsibility', 'behaviour', 5], ['Helping others', 'behaviour', 5],
            ['Creativity and innovation', 'behaviour', 10], ['Exceptional discipline', 'behaviour', 5],
        ];
        foreach ($categories as [$name, $group, $points]) {
            DojoCategory::query()->firstOrCreate(['school_id' => $schoolId, 'name' => $name], [
                'group' => $group, 'default_points' => $points, 'active' => true,
                'requires_review' => $points >= 15, 'created_by' => $actorId,
            ]);
        }
        $badges = [
            ['Academic Star', 'academic', 50, 'fa-star'], ['Creative Thinker', 'academic', 40, 'fa-lightbulb'],
            ['Mathematics Champion', 'academic', 75, 'fa-calculator'], ['Science Explorer', 'academic', 60, 'fa-flask'],
            ['Team Player', 'behaviour', 40, 'fa-people-group'], ['Kindness Champion', 'behaviour', 50, 'fa-heart'],
            ['Outstanding Leader', 'behaviour', 75, 'fa-crown'], ['Responsibility Award', 'behaviour', 60, 'fa-shield-heart'],
            ['Most Improved Student', null, 100, 'fa-arrow-trend-up'],
            ['Consistency Champion', null, 150, 'fa-trophy'],
        ];
        foreach ($badges as [$name, $group, $minimum, $icon]) {
            DojoBadge::query()->firstOrCreate(['school_id' => $schoolId, 'name' => $name], [
                'group' => $group, 'minimum_points' => $minimum, 'icon' => $icon, 'active' => true,
            ]);
        }

        return $settings;
    }

    public function classesFor(User $actor): Builder
    {
        $query = MyClass::query()->whereHas('classGroup', fn (Builder $q) => $q->where('school_id', $actor->school_id))->instructional();
        if ($actor->hasAnyRole(['principal', 'admin', 'super-admin', 'super_admin'])) {
            return $query;
        }

        return app(ClassAccess::class)->teacherClasses($actor)->instructional();
    }

    public function categoriesFor(User $actor): Builder
    {
        return DojoCategory::query()->where('school_id', $actor->school_id)->where('active', true)
            ->where(fn (Builder $query) => $query->where('restricted_to_selected_teachers', false)
                ->orWhereHas('teachers', fn (Builder $teachers) => $teachers->whereKey($actor->id)));
    }

    public function award(User $student, User $actor, DojoCategory $category, array $data): DojoAward
    {
        abort_unless($actor->can('award dojo points') && (int) $actor->school_id === (int) $student->school_id, 403);
        abort_if($actor->id === $student->id, 403, 'Students cannot award Dojo points to themselves.');
        abort_unless($category->active && (int) $category->school_id === (int) $actor->school_id, 422);
        abort_unless($this->categoriesFor($actor)->whereKey($category->id)->exists(), 403);

        $classId = (int) $data['my_class_id'];
        abort_unless($this->classesFor($actor)->whereKey($classId)->exists(), 403);
        $yearId = (int) ($data['academic_year_id'] ?? $actor->school?->academic_year_id);
        $record = $student->studentRecord;
        abort_unless($record && (int) $record->getClassForYear($yearId)?->id === $classId, 422, 'The student is not enrolled in this class for the selected academic year.');

        $awardedAt = Carbon::parse($data['awarded_at'] ?? now(), config('app.timezone'));
        $reason = trim((string) $data['reason']);
        $points = (int) ($data['points'] ?? $category->default_points);
        throw_if($points < 1, ValidationException::withMessages(['points' => 'Dojo points must be positive.']));
        $houseId = SchoolHouseMembership::query()->where('student_id', $student->id)->where('academic_year_id', $yearId)
            ->whereDate('joined_on', '<=', $awardedAt->toDateString())
            ->where(fn (Builder $q) => $q->whereNull('left_on')->orWhereDate('left_on', '>=', $awardedAt->toDateString()))
            ->value('school_house_id');
        $dedupe = hash('sha256', implode('|', [$actor->school_id, $student->id, $category->id, $classId, $awardedAt->format('Y-m-d H'), $points, mb_strtolower($reason)]));

        return Cache::lock("dojo-award:{$dedupe}", 10)->block(5, function () use ($student, $actor, $category, $data, $classId, $yearId, $awardedAt, $reason, $points, $houseId, $dedupe): DojoAward {
            if (DojoAward::query()->where('deduplication_key', $dedupe)->exists()) {
                throw ValidationException::withMessages(['reason' => 'This exact Dojo award was already recorded.']);
            }

            return DB::transaction(function () use ($student, $actor, $category, $data, $classId, $yearId, $awardedAt, $reason, $points, $houseId, $dedupe): DojoAward {
                $status = $category->requires_review ? 'pending' : 'approved';
                $award = DojoAward::query()->create([
                    'school_id' => $actor->school_id, 'student_id' => $student->id, 'awarded_by' => $actor->id,
                    'dojo_category_id' => $category->id, 'my_class_id' => $classId, 'academic_year_id' => $yearId,
                    'semester_id' => $data['semester_id'] ?? $actor->school?->semester_id, 'school_house_id' => $houseId,
                    'points' => $points, 'reason' => $reason, 'evidence_path' => $data['evidence_path'] ?? null,
                    'awarded_at' => $awardedAt, 'status' => $status, 'deduplication_key' => $dedupe,
                    'reviewed_by' => $status === 'approved' ? $actor->id : null, 'reviewed_at' => $status === 'approved' ? now() : null,
                ]);
                if ($status === 'approved') {
                    $this->recordTransaction($award, $actor);
                    $this->awardEligibleBadges($student, $actor);
                    $this->notifySignificantAchievement($award);
                }

                return $award;
            });
        });
    }

    public function review(DojoAward $award, User $reviewer, string $decision, ?string $note = null): void
    {
        abort_unless($reviewer->can('review dojo awards') && (int) $reviewer->school_id === (int) $award->school_id, 403);
        abort_unless(in_array($decision, ['approved', 'rejected'], true), 422);
        abort_if($award->awarded_by === $reviewer->id, 422, 'A pending award must be reviewed by another authorised staff member.');
        DB::transaction(function () use ($award, $reviewer, $decision, $note): void {
            $award = DojoAward::query()->lockForUpdate()->findOrFail($award->id);
            abort_unless($award->status === 'pending', 422, 'This award has already been reviewed.');
            $award->update(['status' => $decision, 'reviewed_by' => $reviewer->id, 'reviewed_at' => now(), 'review_note' => trim((string) $note) ?: null]);
            if ($decision === 'approved') {
                $this->recordTransaction($award, $reviewer);
                $this->awardEligibleBadges($award->student, $reviewer);
                $this->notifySignificantAchievement($award);
            }
        });
    }

    public function correct(DojoAward $award, User $actor, string $reason): DojoAward
    {
        abort_unless($actor->can('correct dojo awards') && (int) $actor->school_id === (int) $award->school_id && $award->status === 'approved' && $award->transaction, 403);
        abort_if($award->corrects_award_id || DojoAward::query()->where('corrects_award_id', $award->id)->exists(), 422, 'This award has already been corrected.');

        return DB::transaction(function () use ($award, $actor, $reason): DojoAward {
            $correction = DojoAward::query()->create([
                'school_id' => $award->school_id, 'student_id' => $award->student_id, 'awarded_by' => $actor->id,
                'dojo_category_id' => $award->dojo_category_id, 'my_class_id' => $award->my_class_id,
                'academic_year_id' => $award->academic_year_id, 'semester_id' => $award->semester_id,
                'school_house_id' => $award->school_house_id, 'kind' => 'correction', 'points' => $award->points,
                'reason' => trim($reason), 'awarded_at' => now(), 'status' => 'approved',
                'deduplication_key' => hash('sha256', "dojo-correction|{$award->id}"), 'reviewed_by' => $actor->id,
                'reviewed_at' => now(), 'corrects_award_id' => $award->id,
            ]);
            $this->recordTransaction($correction, $actor, $award->transaction);

            return $correction;
        });
    }

    public function calculateWeek(School $school, Carbon $weekStart): Collection
    {
        $settings = $this->ensureDefaults($school->id);
        $start = $weekStart->copy()->startOfDay()->setTimeFromTimeString($settings->week_starts_at);
        $close = $start->copy()->addDays(($settings->week_closes_on - $settings->week_starts_on + 7) % 7)->setTimeFromTimeString($settings->week_closes_at);
        $rows = DojoPointTransaction::query()->withoutGlobalScopes()->where('school_id', $school->id)
            ->whereBetween('occurred_at', [$start, $close])->selectRaw('student_id, my_class_id, academic_year_id, semester_id, SUM(CASE WHEN `group` = ? THEN points ELSE 0 END) academic_points, SUM(CASE WHEN `group` = ? THEN points ELSE 0 END) behaviour_points, SUM(points) total_points, COUNT(*) award_count', ['academic', 'behaviour'])
            ->groupBy('student_id', 'my_class_id', 'academic_year_id', 'semester_id')->get();
        $classIds = MyClass::query()->withoutGlobalScopes()
            ->whereHas('classGroup', fn (Builder $query) => $query->where('school_id', $school->id))
            ->instructional()->pluck('id');

        return DB::transaction(function () use ($rows, $classIds, $school, $start, $close, $settings): Collection {
            $winners = collect();
            foreach ($classIds as $classId) {
                $classRows = $rows->where('my_class_id', $classId)->values();
                $rank = 0;
                $previous = null;
                foreach ($classRows->sortByDesc('total_points')->values() as $row) {
                    if ($previous !== (int) $row->total_points) {
                        $rank++;
                        $previous = (int) $row->total_points;
                    }
                    DojoWeeklySummary::query()->updateOrCreate([
                        'school_id' => $school->id, 'my_class_id' => $classId, 'student_id' => $row->student_id, 'week_start_date' => $start->toDateString(),
                    ], ['academic_year_id' => $row->academic_year_id, 'semester_id' => $row->semester_id, 'week_closes_at' => $close,
                        'academic_points' => $row->academic_points, 'behaviour_points' => $row->behaviour_points, 'total_points' => $row->total_points,
                        'award_count' => $row->award_count, 'rank' => $rank, 'calculated_at' => now()]);
                }
                $eligible = $classRows->where('total_points', '>=', $settings->minimum_weekly_points)->sortByDesc('total_points')->values();
                if ($settings->prevent_consecutive_wins && $eligible->count() > 1) {
                    $prior = DojoWeeklyWinner::query()->withoutGlobalScopes()->where('school_id', $school->id)->where('my_class_id', $classId)
                        ->where('week_start_date', '<', $start->toDateString())->where('status', 'approved')->latest('week_start_date')->value('selected_student_id');
                    $eligible = $eligible->reject(fn ($row) => (int) $row->student_id === (int) $prior)->values();
                }
                $top = $eligible->first();
                $ties = $top ? $eligible->where('total_points', $top->total_points)->pluck('student_id')->map(fn ($id) => (int) $id)->values() : collect();
                $winner = DojoWeeklyWinner::query()->firstOrNew([
                    'school_id' => $school->id, 'my_class_id' => $classId, 'week_start_date' => $start->toDateString(),
                ]);
                if (! $winner->exists || ! in_array($winner->status, ['approved', 'rejected'], true)) {
                    $winner->fill(['academic_year_id' => $top?->academic_year_id ?? $school->academic_year_id, 'semester_id' => $top?->semester_id ?? $school->semester_id,
                        'week_closes_at' => $close, 'proposed_student_id' => $ties->count() === 1 ? $top->student_id : null,
                        'winning_points' => $top?->total_points ?? 0, 'tied_student_ids' => $ties->count() > 1 ? $ties->all() : null,
                        'status' => $top ? ($ties->count() > 1 ? 'tied' : 'proposed') : 'no_qualifier']);
                    $winner->save();
                }
                $winners->push($winner);
            }

            return $winners;
        });
    }

    public function approveWinner(DojoWeeklyWinner $winner, User $reviewer, int $studentId, ?string $overrideReason = null): DojoWeeklyWinner
    {
        abort_unless($reviewer->can('approve dojo winners') && (int) $reviewer->school_id === (int) $winner->school_id, 403);
        abort_unless(in_array($winner->status, ['proposed', 'tied'], true), 422, 'This weekly nomination has already been decided.');
        $summary = DojoWeeklySummary::query()->where('school_id', $winner->school_id)->where('my_class_id', $winner->my_class_id)->whereDate('week_start_date', $winner->week_start_date)->where('student_id', $studentId)->firstOrFail();
        if ((int) $winner->proposed_student_id !== $studentId && trim((string) $overrideReason) === '') {
            throw ValidationException::withMessages(['overrideReason' => 'Record a reason when selecting someone other than the sole proposed winner.']);
        }

        return DB::transaction(function () use ($winner, $reviewer, $studentId, $overrideReason, $summary): DojoWeeklyWinner {
            $winner = DojoWeeklyWinner::query()->lockForUpdate()->findOrFail($winner->id);
            abort_unless(in_array($winner->status, ['proposed', 'tied'], true), 422, 'This weekly nomination has already been decided.');
            $student = User::query()->findOrFail($studentId);
            $recognition = StudentRecognition::query()->firstOrCreate([
                'school_id' => $winner->school_id, 'my_class_id' => $winner->my_class_id, 'week_start_date' => $winner->week_start_date, 'student_id' => $studentId,
            ], ['academic_year_id' => $winner->academic_year_id, 'semester_id' => $winner->semester_id, 'category' => 'custom',
                'custom_category' => 'Elites Dojo', 'reason' => "Earned {$summary->total_points} approved Dojo points through academic achievement and positive character this week.",
                'congratulatory_message' => 'Congratulations on being selected as your class Face of the Week through consistent achievement and positive contribution.',
                'week_end_date' => $winner->week_closes_at->toDateString(), 'status' => 'draft', 'public_display_approved' => false, 'created_by' => $reviewer->id]);
            $winner->update(['selected_student_id' => $student->id, 'status' => 'approved', 'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(), 'override_reason' => trim((string) $overrideReason) ?: null, 'student_recognition_id' => $recognition->id]);

            return $winner->fresh();
        });
    }

    private function recordTransaction(DojoAward $award, User $actor, ?DojoPointTransaction $corrected = null): DojoPointTransaction
    {
        return DojoPointTransaction::query()->firstOrCreate(['dojo_award_id' => $award->id], [
            'school_id' => $award->school_id, 'student_id' => $award->student_id, 'dojo_category_id' => $award->dojo_category_id,
            'my_class_id' => $award->my_class_id, 'academic_year_id' => $award->academic_year_id, 'semester_id' => $award->semester_id,
            'school_house_id' => $award->school_house_id, 'points' => $corrected ? -$award->points : $award->points,
            'group' => $award->category->group, 'occurred_at' => $award->awarded_at, 'recorded_by' => $actor->id,
            'corrects_transaction_id' => $corrected?->id,
        ]);
    }

    private function awardEligibleBadges(User $student, User $actor): void
    {
        $totals = DojoPointTransaction::query()->where('student_id', $student->id)->selectRaw('`group`, SUM(points) total')->groupBy('group')->pluck('total', 'group');
        $termTotals = DojoPointTransaction::query()->where('student_id', $student->id)
            ->where('academic_year_id', $actor->school?->academic_year_id)->where('semester_id', $actor->school?->semester_id)
            ->selectRaw('`group`, SUM(points) total')->groupBy('group')->pluck('total', 'group');
        $all = (int) $totals->sum();
        $termAll = (int) $termTotals->sum();
        DojoBadge::query()->where('school_id', $student->school_id)->where('active', true)->whereNotNull('minimum_points')->get()->each(function (DojoBadge $badge) use ($student, $actor, $totals, $all, $termTotals, $termAll): void {
            $eligibleTotals = $badge->recurring ? $termTotals : $totals;
            $score = $badge->group ? (int) ($eligibleTotals[$badge->group] ?? 0) : ($badge->recurring ? $termAll : $all);
            if ($score >= $badge->minimum_points) {
                $occurrenceKey = $badge->recurring
                    ? 'term-'.$actor->school?->academic_year_id.'-'.$actor->school?->semester_id
                    : 'lifetime';
                DojoStudentBadge::query()->firstOrCreate(['dojo_badge_id' => $badge->id, 'student_id' => $student->id, 'occurrence_key' => $occurrenceKey], [
                    'academic_year_id' => $actor->school?->academic_year_id, 'awarded_by' => $actor->id, 'source' => 'automatic',
                    'reason' => "Reached {$badge->minimum_points} eligible Dojo points.", 'awarded_at' => now(),
                ]);
            }
        });
    }

    private function notifySignificantAchievement(DojoAward $award): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }
        $threshold = DojoSetting::query()->where('school_id', $award->school_id)->value('significant_notification_points') ?? 10;
        if ($award->points < $threshold) {
            return;
        }
        $award->loadMissing(['student', 'category']);
        $notification = new DojoSignificantAchievement($award->id, $award->student_id, (string) $award->student?->name, (string) $award->category?->name, $award->points);
        $award->student?->notify($notification);
        ParentRecord::query()->active()->where('student_id', $award->student_id)->whereNotNull('verified_at')->where('receives_digest', true)
            ->with('guardian')->get()->pluck('guardian')->filter()->each(fn (User $guardian) => $guardian->notify($notification));
    }
}
