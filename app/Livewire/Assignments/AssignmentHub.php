<?php

namespace App\Livewire\Assignments;

use App\Models\Assignment;
use App\Models\AssignmentAnswer;
use App\Models\AssignmentQuestion;
use App\Models\AssignmentSubmission;
use App\Models\MyClass;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class AssignmentHub extends Component
{
    use WithFileUploads;

    public string $search = '';

    public string $statusFilter = 'all';

    public bool $showCreate = false;

    public string $title = '';

    public string $instructions = '';

    public string $classId = '';

    public string $subjectId = '';

    public string $dueAt = '';

    public string $maxScore = '';

    public $assignmentFile;

    public array $questions = [];

    public string $questionType = 'multiple_choice';

    public string $questionPrompt = '';

    public array $questionOptions = ['', '', '', ''];

    public array $questionCorrectAnswers = [];

    public string $questionAcceptedAnswers = '';

    public string $questionPoints = '1';

    public string $questionExplanation = '';

    public bool $questionRequired = true;

    public ?int $selectedAssignmentId = null;

    public string $submissionText = '';

    public $submissionFile;

    public array $studentAnswers = [];

    public ?int $gradingSubmissionId = null;

    public string $gradeScore = '';

    public string $gradeFeedback = '';

    public array $manualAnswerScores = [];

    public array $manualAnswerFeedback = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('view assignment'), 403);
        abort_unless(auth()->user()?->school_id, 403, 'A school must be selected before using assignments.');
        if (auth()->user()->hasRole('parent')) {
            abort_unless(auth()->user()->can('view child assignment'), 403);
        }
        $this->dueAt = now()->addDays(7)->format('Y-m-d\TH:i');
    }

    public function updatedClassId(): void
    {
        $this->subjectId = '';
    }

    public function updatedQuestionType(): void
    {
        $this->questionCorrectAnswers = [];
        $this->questionAcceptedAnswers = '';
        $this->questionOptions = $this->questionType === 'true_false'
            ? ['True', 'False']
            : ['', '', '', ''];
    }

    public function addQuestion(): void
    {
        abort_unless(auth()->user()?->can('manage assignment'), 403);
        $this->validate([
            'questionType' => ['required', Rule::in(array_keys(AssignmentQuestion::TYPES))],
            'questionPrompt' => ['required', 'string', 'max:10000'],
            'questionPoints' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'questionExplanation' => ['nullable', 'string', 'max:10000'],
        ]);

        $options = null;
        $correctAnswers = null;
        if (in_array($this->questionType, ['multiple_choice', 'multiple_select'], true)) {
            $options = collect($this->questionOptions)->map(fn ($value) => trim((string) $value))->filter()->unique()->values()->all();
            if (count($options) < 2) {
                $this->addError('questionOptions', 'Enter at least two distinct options.');

                return;
            }
            $correctAnswers = collect($this->questionCorrectAnswers)->filter(fn ($value) => in_array($value, $options, true))->unique()->values()->all();
            if ($correctAnswers === [] || ($this->questionType === 'multiple_choice' && count($correctAnswers) !== 1)) {
                $this->addError('questionCorrectAnswers', $this->questionType === 'multiple_choice' ? 'Select one correct answer.' : 'Select at least one correct answer.');

                return;
            }
        } elseif ($this->questionType === 'true_false') {
            $options = ['True', 'False'];
            $correctAnswers = array_values(array_intersect($this->questionCorrectAnswers, $options));
            if (count($correctAnswers) !== 1) {
                $this->addError('questionCorrectAnswers', 'Select True or False.');

                return;
            }
        } elseif (in_array($this->questionType, ['fill_blank', 'short_answer'], true)) {
            $correctAnswers = collect(explode('|', $this->questionAcceptedAnswers))->map(fn ($value) => trim($value))->filter()->unique()->values()->all();
            if ($this->questionType === 'fill_blank' && $correctAnswers === []) {
                $this->addError('questionAcceptedAnswers', 'Enter at least one accepted answer.');

                return;
            }
        }

        $this->questions[] = [
            'type' => $this->questionType,
            'prompt' => trim($this->questionPrompt),
            'options' => $options,
            'correct_answers' => $correctAnswers,
            'points' => (float) $this->questionPoints,
            'explanation' => trim($this->questionExplanation) ?: null,
            'is_required' => $this->questionRequired,
        ];
        $this->resetQuestionBuilder();
    }

    public function removeQuestion(int $index): void
    {
        abort_unless(auth()->user()?->can('manage assignment'), 403);
        if (array_key_exists($index, $this->questions)) {
            unset($this->questions[$index]);
            $this->questions = array_values($this->questions);
        }
    }

    protected function resetQuestionBuilder(): void
    {
        $this->reset(['questionPrompt', 'questionCorrectAnswers', 'questionAcceptedAnswers', 'questionExplanation']);
        $this->questionType = 'multiple_choice';
        $this->questionOptions = ['', '', '', ''];
        $this->questionPoints = '1';
        $this->questionRequired = true;
    }

    public function createAssignment(): void
    {
        abort_unless(auth()->user()?->can('manage assignment'), 403);
        $classIds = $this->allowedClasses()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $subjectIds = $this->allowedSubjectsForClass((int) $this->classId)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $validated = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'instructions' => ['required', 'string', 'max:20000'],
            'classId' => ['required', 'integer', Rule::in($classIds)],
            'subjectId' => ['nullable', 'integer', Rule::in($subjectIds)],
            'dueAt' => ['required', 'date', 'after:now'],
            'maxScore' => ['nullable', 'numeric', 'min:0.01', 'max:999999.99'],
            'assignmentFile' => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,jpg,jpeg,png,webp'],
            'questions' => ['array', 'max:100'],
            'questions.*.type' => ['required', Rule::in(array_keys(AssignmentQuestion::TYPES))],
            'questions.*.prompt' => ['required', 'string', 'max:10000'],
            'questions.*.options' => ['nullable', 'array', 'max:20'],
            'questions.*.options.*' => ['string', 'max:1000'],
            'questions.*.correct_answers' => ['nullable', 'array', 'max:20'],
            'questions.*.correct_answers.*' => ['string', 'max:1000'],
            'questions.*.points' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'questions.*.explanation' => ['nullable', 'string', 'max:10000'],
            'questions.*.is_required' => ['required', 'boolean'],
        ]);

        if (collect($this->questions)->sum('points') > 999999.99) {
            $this->addError('questions', 'The combined question score must not exceed 999,999.99.');

            return;
        }

        $classId = (int) $validated['classId'];
        $subjectId = filled($validated['subjectId'] ?? null) ? (int) $validated['subjectId'] : null;
        abort_unless($this->canPublishTo($classId, $subjectId), 403);
        $recipientIds = $this->recipientIdsForClass($classId);
        if ($subjectId) {
            $recipientIds = DB::table('student_subject')->whereIn('student_record_id', $recipientIds)
                ->where('subject_id', $subjectId)->pluck('student_record_id')->map(fn ($id) => (int) $id)->unique()->values();
        }
        if ($recipientIds->isEmpty()) {
            $this->addError('classId', 'No eligible students were found for this assignment.');

            return;
        }

        $assignment = DB::transaction(function () use ($validated, $classId, $subjectId, $recipientIds): Assignment {
            $structuredScore = collect($this->questions)->sum('points');
            $assignment = Assignment::query()->create([
                'school_id' => auth()->user()->school_id,
                'academic_year_id' => auth()->user()->school->academic_year_id,
                'semester_id' => auth()->user()->school->semester_id,
                'my_class_id' => $classId,
                'subject_id' => $subjectId,
                'teacher_id' => auth()->id(),
                'title' => trim($validated['title']),
                'instructions' => trim($validated['instructions']),
                'due_at' => $validated['dueAt'],
                'max_score' => $this->questions !== [] ? $structuredScore : ($validated['maxScore'] ?? null),
                'attachment_path' => $this->storePrivateFile($this->assignmentFile, 'assignments'),
                'attachment_name' => $this->assignmentFile?->getClientOriginalName(),
                'published_at' => now(),
                'notifications_enabled' => false,
            ]);
            foreach ($this->questions as $index => $question) {
                $assignment->questions()->create([
                    'question_type' => $question['type'], 'prompt' => $question['prompt'],
                    'options' => $question['options'], 'correct_answers' => $question['correct_answers'],
                    'points' => $question['points'], 'explanation' => $question['explanation'],
                    'position' => $index + 1, 'is_required' => $question['is_required'],
                ]);
            }
            $assignment->recipients()->attach($recipientIds->all(), ['assigned_at' => now()]);

            return $assignment;
        });

        $this->selectedAssignmentId = $assignment->id;
        $this->reset(['title', 'instructions', 'classId', 'subjectId', 'maxScore', 'assignmentFile', 'showCreate', 'questions']);
        $this->dueAt = now()->addDays(7)->format('Y-m-d\TH:i');
        session()->flash('success', 'Assignment published to '.$recipientIds->count().' student'.($recipientIds->count() === 1 ? '' : 's').'.');
    }

    public function selectAssignment(int $assignmentId): void
    {
        $assignment = $this->findVisibleAssignment($assignmentId);
        $this->selectedAssignmentId = $assignment->id;
        $record = auth()->user()->studentRecord;
        $submission = $record ? $assignment->submissions()->with('answers.question')->where('student_record_id', $record->id)->first() : null;
        $this->submissionText = (string) ($submission?->response_text ?? '');
        $this->studentAnswers = $submission?->answers->mapWithKeys(fn ($answer) => [
            $answer->assignment_question_id => $answer->question?->question_type === 'multiple_select'
                ? ($answer->answer ?? []) : ($answer->answer[0] ?? ''),
        ])->all() ?? [];
        $this->reset(['submissionFile', 'gradingSubmissionId', 'gradeScore', 'gradeFeedback']);
    }

    public function submitAssignment(): void
    {
        abort_unless(auth()->user()?->can('submit assignment'), 403);
        $assignment = $this->findVisibleAssignment((int) $this->selectedAssignmentId);
        $student = auth()->user()->studentRecord;
        abort_unless($student && $assignment->recipients()->whereKey($student->id)->exists(), 403);
        $this->validate([
            'submissionText' => ['nullable', 'string', 'max:30000'],
            'submissionFile' => ['nullable', 'file', 'max:15360', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,jpg,jpeg,png,webp'],
        ]);
        $existing = $assignment->submissions()->where('student_record_id', $student->id)->first();
        abort_if($existing?->graded_by, 422, 'A teacher has already graded this submission.');

        if ($assignment->questions->isEmpty() && blank($this->submissionText) && ! $this->submissionFile && ! $existing?->attachment_path) {
            $this->addError('submissionText', 'Write an answer or attach a file before submitting.');

            return;
        }
        foreach ($assignment->questions->where('is_required', true) as $question) {
            $answer = $this->studentAnswers[$question->id] ?? null;
            if ((is_array($answer) && $answer === []) || (! is_array($answer) && blank($answer))) {
                $this->addError('studentAnswers.'.$question->id, 'This question is required.');
            }
        }
        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $newPath = $this->submissionFile ? $this->storePrivateFile($this->submissionFile, 'assignment-submissions') : null;
        $submission = DB::transaction(function () use ($assignment, $student, $existing, $newPath): AssignmentSubmission {
            $requiresReview = $assignment->questions->isEmpty() || $assignment->questions->contains(fn ($question) => ! $question->isAutomaticallyMarked());
            $submission = AssignmentSubmission::query()->updateOrCreate(
                ['assignment_id' => $assignment->id, 'student_record_id' => $student->id],
                ['response_text' => trim($this->submissionText) ?: null,
                    'attachment_path' => $newPath ?: $existing?->attachment_path,
                    'attachment_name' => $this->submissionFile?->getClientOriginalName() ?: $existing?->attachment_name,
                    'status' => $requiresReview ? 'needs_review' : 'graded', 'submitted_at' => now(),
                    'score' => null, 'feedback' => null, 'graded_by' => null, 'graded_at' => $requiresReview ? null : now()]
            );
            $automaticScore = 0.0;
            foreach ($assignment->questions as $question) {
                $raw = $this->studentAnswers[$question->id] ?? null;
                $answer = is_array($raw) ? array_values($raw) : (filled($raw) ? [(string) $raw] : []);
                $mark = $question->mark($answer);
                AssignmentAnswer::query()->updateOrCreate(
                    ['assignment_submission_id' => $submission->id, 'assignment_question_id' => $question->id],
                    ['answer' => $answer, 'score' => $mark['score'] ?? null, 'is_correct' => $mark['is_correct'] ?? null, 'feedback' => null]
                );
                $automaticScore += (float) ($mark['score'] ?? 0);
            }
            if ($assignment->questions->isNotEmpty()) {
                $submission->update(['score' => $automaticScore]);
            }

            return $submission;
        });

        if ($newPath && $existing?->attachment_path) {
            Storage::disk('local')->delete($existing->attachment_path);
        }
        $this->reset('submissionFile');
        session()->flash('success', $submission->status === 'graded' ? 'Submitted and marked automatically.' : 'Assignment submitted for teacher review.');
    }

    public function beginGrading(int $submissionId): void
    {
        $submission = $this->findGradableSubmission($submissionId);
        $this->selectedAssignmentId = $submission->assignment_id;
        $this->gradingSubmissionId = $submission->id;
        $this->gradeScore = (string) ($submission->score ?? '');
        $this->gradeFeedback = (string) ($submission->feedback ?? '');
        $manual = $submission->answers->filter(fn ($answer) => ! $answer->question?->isAutomaticallyMarked());
        $this->manualAnswerScores = $manual->mapWithKeys(fn ($answer) => [$answer->id => (string) ($answer->score ?? '')])->all();
        $this->manualAnswerFeedback = $manual->mapWithKeys(fn ($answer) => [$answer->id => (string) ($answer->feedback ?? '')])->all();
    }

    public function saveGrade(): void
    {
        abort_unless(auth()->user()?->can('grade assignment'), 403);
        $submission = $this->findGradableSubmission((int) $this->gradingSubmissionId);
        $submission->load('answers.question');
        if ($submission->answers->isNotEmpty()) {
            foreach ($submission->answers->filter(fn ($answer) => ! $answer->question?->isAutomaticallyMarked()) as $answer) {
                $this->validate([
                    'manualAnswerScores.'.$answer->id => ['required', 'numeric', 'min:0', 'max:'.$answer->question->points],
                    'manualAnswerFeedback.'.$answer->id => ['nullable', 'string', 'max:5000'],
                ]);
                $answer->update(['score' => $this->manualAnswerScores[$answer->id], 'feedback' => trim($this->manualAnswerFeedback[$answer->id] ?? '') ?: null]);
            }
            $score = (float) $submission->answers()->sum('score');
        } else {
            $rules = ['required', 'numeric', 'min:0'];
            if ($submission->assignment->max_score !== null) {
                $rules[] = 'max:'.$submission->assignment->max_score;
            }
            $this->validate(['gradeScore' => $rules]);
            $score = (float) $this->gradeScore;
        }
        $this->validate(['gradeFeedback' => ['nullable', 'string', 'max:10000']]);
        $submission->update(['score' => $score, 'feedback' => trim($this->gradeFeedback) ?: null, 'status' => 'graded', 'graded_by' => auth()->id(), 'graded_at' => now()]);
        $this->reset(['gradingSubmissionId', 'gradeScore', 'gradeFeedback', 'manualAnswerScores', 'manualAnswerFeedback']);
        session()->flash('success', 'Submission graded successfully.');
    }

    public function deleteAssignment(int $assignmentId): void
    {
        abort_unless(auth()->user()?->can('manage assignment'), 403);
        $assignment = Assignment::query()->where('school_id', auth()->user()->school_id)->findOrFail($assignmentId);
        abort_unless($this->isAdministrator() || $assignment->teacher_id === auth()->id(), 403);
        $assignment->delete();
        $this->selectedAssignmentId = $this->selectedAssignmentId === $assignmentId ? null : $this->selectedAssignmentId;
        session()->flash('success', 'Assignment archived. Existing submissions remain recoverable.');
    }

    public function downloadAssignment(int $assignmentId)
    {
        $assignment = $this->findVisibleAssignment($assignmentId);
        abort_unless($assignment->attachment_path && Storage::disk('local')->exists($assignment->attachment_path), 404);

        return Storage::disk('local')->download($assignment->attachment_path, $assignment->attachment_name);
    }

    public function downloadSubmission(int $submissionId)
    {
        $submission = AssignmentSubmission::query()->with('assignment')->findOrFail($submissionId);
        $assignment = $this->findVisibleAssignment($submission->assignment_id);
        abort_unless($this->canManageAssignment($assignment) || $this->canViewStudentRecord($submission->student_record_id), 403);
        abort_unless($submission->attachment_path && Storage::disk('local')->exists($submission->attachment_path), 404);

        return Storage::disk('local')->download($submission->attachment_path, $submission->attachment_name);
    }

    protected function storePrivateFile(?UploadedFile $file, string $area): ?string
    {
        return $file?->store($area.'/'.auth()->user()->school_id, 'local');
    }

    protected function visibleAssignments(): Builder
    {
        $user = auth()->user();
        $query = Assignment::query()->where('school_id', $user->school_id);
        if ($user->hasRole('student')) {
            $query->whereHas('recipients', fn ($q) => $q->where('student_records.id', $user->studentRecord?->id ?? 0));
        } elseif ($user->hasRole('parent')) {
            $childIds = $user->activeChildren()->wherePivot('can_view_academics', true)->with('studentRecord')->get()->pluck('studentRecord.id')->filter();
            $query->whereHas('recipients', fn ($q) => $q->whereIn('student_records.id', $childIds));
        } elseif (! $this->isAdministrator()) {
            $query->where('teacher_id', $user->id);
        }

        return $query;
    }

    protected function findVisibleAssignment(int $id): Assignment
    {
        return $this->visibleAssignments()->with(['myClass', 'subject', 'teacher', 'questions', 'recipients.user', 'submissions.studentRecord.user', 'submissions.answers.question'])->findOrFail($id);
    }

    protected function findGradableSubmission(int $id): AssignmentSubmission
    {
        $submission = AssignmentSubmission::query()->with(['assignment', 'answers.question'])->findOrFail($id);
        abort_unless($this->canManageAssignment($submission->assignment), 403);

        return $submission;
    }

    protected function canManageAssignment(Assignment $assignment): bool
    {
        return $assignment->school_id === auth()->user()->school_id && ($this->isAdministrator() || $assignment->teacher_id === auth()->id());
    }

    protected function canViewStudentRecord(int $recordId): bool
    {
        $user = auth()->user();
        if ($user->hasRole('student')) {
            return $user->studentRecord?->id === $recordId;
        }
        if ($user->hasRole('parent')) {
            return $user->activeChildren()->wherePivot('can_view_academics', true)->whereHas('studentRecord', fn ($q) => $q->whereKey($recordId))->exists();
        }

        return false;
    }

    protected function isAdministrator(): bool
    {
        return auth()->user()->hasAnyRole(['super-admin', 'super_admin', 'principal', 'admin']);
    }

    protected function recipientIdsForClass(int $classId): Collection
    {
        $yearId = (int) auth()->user()->school->academic_year_id;

        return DB::table('student_records as sr')->join('users as u', 'u.id', '=', 'sr.user_id')
            ->leftJoin('academic_year_student_record as placement', fn ($join) => $join->on('placement.student_record_id', '=', 'sr.id')->where('placement.academic_year_id', $yearId))
            ->where('u.school_id', auth()->user()->school_id)->whereNull('u.deleted_at')->where('sr.is_graduated', false)
            ->where(fn ($query) => $query->where('placement.my_class_id', $classId)->orWhere(fn ($fallback) => $fallback->whereNull('placement.my_class_id')->where('sr.my_class_id', $classId)))
            ->distinct()->pluck('sr.id')->map(fn ($id) => (int) $id)->values();
    }

    protected function allowedClasses(): Collection
    {
        $query = MyClass::query()->instructional()->whereHas('classGroup', fn ($q) => $q->where('school_id', auth()->user()->school_id))->orderBy('name');
        if ($this->isAdministrator()) {
            return $query->get(['id', 'name']);
        }
        $classTeacherIds = DB::table('class_teacher')->where('teacher_id', auth()->id())->pluck('class_id');
        $subjectClassIds = DB::table('subject_teacher')->where('user_id', auth()->id())->where('school_id', auth()->user()->school_id)->whereNotNull('my_class_id')->pluck('my_class_id');
        $generalSubjectIds = DB::table('subject_teacher')->where('user_id', auth()->id())->where('school_id', auth()->user()->school_id)->where('is_general', true)->pluck('subject_id');
        $generalClassIds = DB::table('class_subject')->whereIn('subject_id', $generalSubjectIds)->pluck('my_class_id');

        return $query->whereIn('id', $classTeacherIds->merge($subjectClassIds)->merge($generalClassIds)->unique())->get(['id', 'name']);
    }

    protected function allowedSubjectsForClass(int $classId): Collection
    {
        if ($classId <= 0) {
            return collect();
        }
        $query = Subject::query()->active()->where('school_id', auth()->user()->school_id)
            ->whereHas('classes', fn ($q) => $q->where('my_classes.id', $classId))->orderBy('name');
        if ($this->isAdministrator()) {
            return $query->get(['id', 'name']);
        }
        $ids = DB::table('subject_teacher')->where('user_id', auth()->id())->where('school_id', auth()->user()->school_id)
            ->where(fn ($q) => $q->where('my_class_id', $classId)->orWhere('is_general', true))->pluck('subject_id');

        return $query->whereIn('id', $ids)->get(['id', 'name']);
    }

    protected function canPublishTo(int $classId, ?int $subjectId): bool
    {
        if ($this->isAdministrator()) {
            return $this->allowedClasses()->contains('id', $classId) && (! $subjectId || $this->allowedSubjectsForClass($classId)->contains('id', $subjectId));
        }

        return $subjectId
            ? $this->allowedSubjectsForClass($classId)->contains('id', $subjectId)
            : DB::table('class_teacher')->where('teacher_id', auth()->id())->where('class_id', $classId)->exists();
    }

    public function render()
    {
        $query = $this->visibleAssignments()->with(['myClass', 'subject', 'teacher'])->withCount(['recipients', 'submissions', 'questions']);
        if ($this->search !== '') {
            $query->where(fn ($q) => $q->where('title', 'like', '%'.$this->search.'%')->orWhere('instructions', 'like', '%'.$this->search.'%'));
        }
        if ($this->statusFilter === 'open') {
            $query->where('due_at', '>=', now());
        }
        if ($this->statusFilter === 'closed') {
            $query->where('due_at', '<', now());
        }
        $selected = $this->selectedAssignmentId ? $this->findVisibleAssignment($this->selectedAssignmentId) : null;
        $children = auth()->user()->hasRole('parent') ? auth()->user()->activeChildren()->wherePivot('can_view_academics', true)->with('studentRecord')->get()->pluck('studentRecord')->filter()->keyBy('id') : collect();

        return view('livewire.assignments.assignment-hub', [
            'assignments' => $query->latest('published_at')->get(), 'selectedAssignment' => $selected,
            'classes' => $this->allowedClasses(), 'subjects' => $this->allowedSubjectsForClass((int) $this->classId),
            'canManage' => auth()->user()->can('manage assignment'), 'isStudent' => auth()->user()->hasRole('student'),
            'isParent' => auth()->user()->hasRole('parent'), 'childRecords' => $children, 'questionTypes' => AssignmentQuestion::TYPES,
        ])->layout('layouts.dashboard', [
            'description' => 'Publish assignments, answer structured questions, review submissions, and follow progress.',
            'icon' => 'fas fa-clipboard-list',
            'breadcrumbs' => [['href' => route('dashboard'), 'text' => 'Dashboard'], ['href' => route('assignments.index'), 'text' => 'Assignments', 'active' => true]],
        ])->title('Assignments');
    }
}
