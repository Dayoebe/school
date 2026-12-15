<?php

namespace App\Services;

use App\Jobs\SendParentWeeklyDigest;
use App\Jobs\SendSchoolEventReminder;
use App\Models\OperationsHealthAction;
use App\Models\ParentDigestDelivery;
use App\Models\SchoolEventReminderDelivery;
use App\Models\StudentRecord;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class OperationsHealthCentreService
{
    public function issues(User $viewer): array
    {
        $schoolId = (int) $viewer->school_id;
        $issues = collect()
            ->merge($this->failedJobs($viewer))
            ->merge($this->failedEmails($schoolId))
            ->merge($this->approvalQueues($schoolId))
            ->merge($this->missingInformation($schoolId))
            ->merge($this->dataGaps($schoolId))
            ->merge($this->configurationWarnings());

        $latestActions = OperationsHealthAction::query()->allSchools()->where(fn ($query) => $query->where('school_id', $schoolId)->orWhereNull('school_id'))
            ->orderByDesc('acted_at')->get()->unique('issue_fingerprint')->keyBy('issue_fingerprint');

        return $issues->map(function (array $issue) use ($latestActions): array {
            $issue['fingerprint'] = hash('sha256', $issue['type'].'|'.$issue['key']);
            $action = $latestActions->get($issue['fingerprint']);
            $issue['acknowledged'] = $action?->action === 'acknowledged';
            $issue['last_action'] = $action ? ['action' => $action->action, 'outcome' => $action->outcome, 'at' => $action->acted_at, 'by' => $action->acted_by] : null;

            return $issue;
        })->sortBy(fn ($issue) => array_search($issue['severity'], ['critical', 'high', 'medium', 'low'], true))->values()->all();
    }

    public function acknowledge(User $actor, string $fingerprint, ?string $note): void
    {
        $issue = collect($this->issues($actor))->firstWhere('fingerprint', $fingerprint);
        abort_unless($issue, 404);
        $this->record($actor, $issue, 'acknowledged', 'completed', $note ?: 'Issue reviewed and acknowledged for follow-up.');
    }

    public function retry(User $actor, string $fingerprint): string
    {
        $issue = collect($this->issues($actor))->firstWhere('fingerprint', $fingerprint);
        abort_unless($issue && isset($issue['retry']), 422, 'This item does not support a safe retry.');
        $retry = $issue['retry'];
        try {
            if ($retry['kind'] === 'failed_job') {
                abort_unless($actor->hasAnyRole(['super-admin', 'super_admin']), 403);
                Artisan::call('queue:retry', ['id' => [$retry['id']]]);
            } elseif ($retry['kind'] === 'parent_digest') {
                $delivery = ParentDigestDelivery::query()->where('school_id', $actor->school_id)->where('status', 'failed')->findOrFail($retry['id']);
                $delivery->update(['status' => 'queued', 'failed_at' => null, 'failure_code' => null, 'queued_at' => now()]);
                SendParentWeeklyDigest::dispatch($delivery->id);
            } elseif ($retry['kind'] === 'event_reminder') {
                $delivery = SchoolEventReminderDelivery::query()->where('status', 'failed')->whereHas('event', fn ($q) => $q->where('school_id', $actor->school_id))->findOrFail($retry['id']);
                $delivery->update(['status' => 'queued', 'failed_at' => null, 'failure_code' => null, 'queued_at' => now()]);
                SendSchoolEventReminder::dispatch($delivery->id);
            } else {
                abort(422, 'Unsupported retry type.');
            }
            $this->record($actor, $issue, 'retried', 'completed', 'A safe retry was queued without exposing payload or configuration secrets.');

            return 'Retry queued safely.';
        } catch (\Throwable $exception) {
            $this->record($actor, $issue, 'retried', 'failed', class_basename($exception));
            throw $exception;
        }
    }

    private function failedJobs(User $viewer): array
    {
        if (! $viewer->hasAnyRole(['super-admin', 'super_admin']) || ! Schema::hasTable('failed_jobs')) {
            return [];
        }

        return DB::table('failed_jobs')->latest('failed_at')->limit(100)->get(['uuid', 'connection', 'queue', 'failed_at'])->map(fn ($row) => $this->issue('failed_job', $row->uuid, 'critical', 'Failed queue job', "A job failed on the {$row->queue} queue via {$row->connection}. Payload and exception details are intentionally hidden.", 'queue', null, ['kind' => 'failed_job', 'id' => $row->uuid], $row->failed_at))->all();
    }

    private function failedEmails(int $schoolId): array
    {
        $issues = [];
        if (Schema::hasTable('parent_digest_deliveries')) {
            foreach (DB::table('parent_digest_deliveries')->where('school_id', $schoolId)->where('status', 'failed')->get(['id', 'guardian_id', 'failure_code', 'failed_at']) as $row) {
                $issues[] = $this->issue('failed_email', 'digest:'.$row->id, 'high', 'Failed parent digest', 'A weekly guardian digest failed. Failure code: '.($row->failure_code ?: 'unclassified').'.', 'delivery', $this->link('parent-digest.manage'), ['kind' => 'parent_digest', 'id' => $row->id], $row->failed_at);
            }
        }
        if (Schema::hasTable('school_event_reminder_deliveries')) {
            foreach (DB::table('school_event_reminder_deliveries as d')->join('school_events as e', 'e.id', '=', 'd.school_event_id')->where('e.school_id', $schoolId)->where('d.status', 'failed')->get(['d.id', 'd.failure_code', 'd.failed_at', 'e.title']) as $row) {
                $issues[] = $this->issue('failed_email', 'event:'.$row->id, 'high', 'Failed event reminder', "A reminder for {$row->title} failed. Failure code: ".($row->failure_code ?: 'unclassified').'.', 'delivery', $this->link('events.manage'), ['kind' => 'event_reminder', 'id' => $row->id], $row->failed_at);
            }
        }
        if (Schema::hasTable('birthday_email_deliveries')) {
            foreach (DB::table('birthday_email_deliveries')->where('school_id', $schoolId)->where('status', 'failed')->get(['id', 'failure_code', 'failed_at']) as $row) {
                $issues[] = $this->issue('failed_email', 'birthday:'.$row->id, 'medium', 'Failed birthday email', 'A birthday message failed. Failure code: '.($row->failure_code ?: 'unclassified').'. Manual review is required because message content is not retained for replay.', 'delivery', $this->link('birthdays.settings'), null, $row->failed_at);
            }
        }
        if (Schema::hasTable('student_support_mail_deliveries')) {
            foreach (DB::table('student_support_mail_deliveries as d')->join('student_support_cases as c', 'c.id', '=', 'd.student_support_case_id')->where('c.school_id', $schoolId)->where('d.status', 'failed')->get(['d.id', 'd.error', 'd.updated_at']) as $row) {
                $issues[] = $this->issue('failed_email', 'support:'.$row->id, 'high', 'Failed student-support email', 'A sensitive support notification failed. Error content is hidden; open the support plan to follow up.', 'delivery', $this->link('student-support.index'), null, $row->updated_at);
            }
        }

        return $issues;
    }

    private function approvalQueues(int $schoolId): array
    {
        $definitions = [
            ['content_reviews', 'school_id', 'status', 'pending', 'moderation', 'Content moderation queue', 'media.index', 'high'],
            ['student_portfolio_items', 'school_id', 'status', 'pending', 'portfolio_approval', 'Portfolio items awaiting review', 'students.portfolio', 'medium'],
            ['student_activity_records', 'school_id', 'approval_status', 'pending', 'activity_approval', 'Growth records awaiting review', 'students.growth-timeline', 'medium'],
            ['house_point_awards', 'school_id', 'status', 'pending', 'house_approval', 'Legacy house-point awards awaiting review', 'dojo.index', 'high'],
        ];
        $issues = [];
        foreach ($definitions as [$table, $schoolColumn, $statusColumn, $status, $type, $title, $route, $severity]) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $rows = DB::table($table)->where($schoolColumn, $schoolId)->where($statusColumn, $status)->get(['id', 'created_at']);
            foreach ($rows as $row) {
                $issues[] = $this->issue($type, (string) $row->id, $severity, $title, 'This record is pending authorised human approval.', 'approval', $this->link($route), null, $row->created_at);
            }
        }
        if (Schema::hasTable('memory_book_entries')) {
            foreach (DB::table('memory_book_entries as x')->join('memory_book_editions as e', 'e.id', '=', 'x.memory_book_edition_id')->where('e.school_id', $schoolId)->where('x.editorial_status', 'selected')->where('x.approval_status', 'pending')->get(['x.id', 'x.created_at']) as $row) {
                $issues[] = $this->issue('memory_book_approval', (string) $row->id, 'medium', 'Memory book entry awaiting approval', 'Editorial selection requires consent revalidation and independent approval.', 'approval', $this->link('memory-books.index'), null, $row->created_at);
            }
        }

        return $issues;
    }

    private function missingInformation(int $schoolId): array
    {
        $issues = [];
        $yearId = DB::table('schools')->where('id', $schoolId)->value('academic_year_id');
        $recordIds = StudentRecord::activeStudentRecordIdsForSchoolAcademicYear($schoolId, $yearId);
        foreach (DB::table('student_records as r')->join('users as u', 'u.id', '=', 'r.user_id')->whereIn('r.id', $recordIds)->get(['r.id', 'r.user_id', 'r.admission_number', 'r.my_class_id', 'u.name']) as $row) {
            $missing = [];
            if (! $row->admission_number) {
                $missing[] = 'admission number';
            } if (! $row->my_class_id) {
                $missing[] = 'class';
            }
            $guardian = DB::table('parent_records')->where('student_id', $row->user_id)->whereNotNull('verified_at')->exists();
            if (! $guardian) {
                $missing[] = 'verified guardian';
            }
            if ($missing) {
                $issues[] = $this->issue('missing_student_information', (string) $row->user_id, 'high', 'Incomplete student record', $row->name.' is missing '.implode(', ', $missing).'.', 'information', $this->link('students.edit', [$row->user_id]));
            }
        }
        $staff = User::query()->where('school_id', $schoolId)->whereHas('roles', fn ($q) => $q->whereIn('name', ['teacher', 'principal', 'admin']))->with('staffProfile')->get();
        foreach ($staff as $person) {
            $missing = [];
            if (! $person->staffProfile) {
                $missing[] = 'staff profile';
            } elseif (! $person->staffProfile->job_title) {
                $missing[] = 'job title';
            } if (! $person->phone) {
                $missing[] = 'phone';
            } if ($missing) {
                $issues[] = $this->issue('missing_staff_information', (string) $person->id, 'medium', 'Incomplete staff information', $person->name.' is missing '.implode(', ', $missing).'.', 'information', $this->link('staff.index'));
            }
        }
        foreach (User::query()->where('school_id', $schoolId)->role('parent')->get() as $guardian) {
            $missing = [];
            if (! $guardian->phone) {
                $missing[] = 'phone';
            } if ($guardian->email_is_placeholder || ! filter_var($guardian->email, FILTER_VALIDATE_EMAIL)) {
                $missing[] = 'deliverable email';
            } if ($missing) {
                $issues[] = $this->issue('missing_guardian_information', (string) $guardian->id, 'medium', 'Incomplete guardian information', $guardian->name.' is missing '.implode(', ', $missing).'.', 'information', $this->link('parents.show', [$guardian->id]));
            }
        }

        return $issues;
    }

    private function dataGaps(int $schoolId): array
    {
        $issues = [];
        $school = DB::table('schools')->where('id', $schoolId)->first(['academic_year_id', 'semester_id']);
        if (! $school) {
            return [];
        }
        $recordIds = StudentRecord::activeStudentRecordIdsForSchoolAcademicYear($schoolId, $school->academic_year_id);
        foreach (DB::table('student_records as r')->join('users as u', 'u.id', '=', 'r.user_id')->whereIn('r.id', $recordIds)->get(['r.id', 'u.name']) as $row) {
            $attendance = DB::table('attendance_records as ar')->join('attendance_sessions as s', 's.id', '=', 'ar.attendance_session_id')->where('ar.student_record_id', $row->id)->whereDate('s.attendance_date', '>=', now()->subDays(7))->exists();
            if (! $attendance) {
                $issues[] = $this->issue('attendance_gap', (string) $row->id, 'medium', 'Recent attendance gap', 'No attendance record was found for '.$row->name.' in the last seven days.', 'data_gap', $this->link('attendance.index'));
            }
            $results = DB::table('results')->where('student_record_id', $row->id)->where('academic_year_id', $school->academic_year_id)->where('semester_id', $school->semester_id)->where('approved', true)->exists();
            if (! $results) {
                $issues[] = $this->issue('academic_gap', (string) $row->id, 'medium', 'Current-term academic data gap', 'No approved current-term result was found for '.$row->name.'.', 'data_gap', $this->link('result'));
            }
        }

        return $issues;
    }

    private function configurationWarnings(): array
    {
        $issues = [];
        $lastSeen = (int) Cache::get(OperationalHealthService::SCHEDULER_HEARTBEAT_KEY, 0);
        $age = $lastSeen ? now()->timestamp - $lastSeen : null;
        if ($age === null || $age > (int) config('operations.health.scheduler_grace_seconds')) {
            $issues[] = $this->issue('scheduler_warning', 'heartbeat', 'critical', 'Scheduler heartbeat is stale', $age === null ? 'No scheduler heartbeat is recorded.' : "The last scheduler heartbeat is {$age} seconds old.", 'configuration');
        }
        if (config('queue.default') === 'sync') {
            $issues[] = $this->issue('configuration_warning', 'queue:sync', 'high', 'Queue uses synchronous execution', 'The configured queue driver is sync; background delivery and retry isolation are unavailable.', 'configuration');
        }
        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            $issues[] = $this->issue('configuration_warning', 'mail:non_delivery', 'high', 'Mail transport does not deliver externally', 'The configured mail transport is a non-delivery development transport.', 'configuration');
        }
        if ((bool) config('app.debug')) {
            $issues[] = $this->issue('configuration_warning', 'app:debug', 'medium', 'Application debug mode is enabled', 'Disable debug mode in production. No environment or credential values are displayed here.', 'configuration');
        }

        return $issues;
    }

    private function issue(string $type, string $key, string $severity, string $title, string $summary, string $category, ?string $url = null, ?array $retry = null, mixed $detectedAt = null): array
    {
        return compact('type', 'key', 'severity', 'title', 'summary', 'category', 'url', 'retry') + ['detected_at' => $detectedAt ?: now()];
    }

    private function link(string $route, array $parameters = []): ?string
    {
        return Route::has($route) ? route($route, $parameters) : null;
    }

    private function record(User $actor, array $issue, string $action, string $outcome, string $note): void
    {
        OperationsHealthAction::create(['school_id' => $issue['type'] === 'failed_job' ? null : $actor->school_id, 'issue_fingerprint' => $issue['fingerprint'], 'issue_type' => $issue['type'], 'action' => $action, 'outcome' => $outcome, 'note' => Str::limit($note, 2000, ''), 'acted_by' => $actor->id, 'acted_at' => now()]);
    }
}
