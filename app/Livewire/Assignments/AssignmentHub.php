<?php

namespace App\Livewire\Assignments;

use App\Mail\AssignmentPublishedMail;
use App\Models\Assignment;
use App\Models\AssignmentAnswer;
use App\Models\AssignmentQuestion;
use App\Models\AssignmentSubmission;
use App\Models\MyClass;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Services\AssignmentNotificationService;
use App\Services\ClassPilot\CurriculumContext;
use App\Services\ClassPilot\Exceptions\ClassPilotException;
use App\Services\ClassPilot\Manager;
use App\Services\CloudinaryImageStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

class AssignmentHub extends Component
{
    use WithFileUploads;

    public string $search = '';

    public string $statusFilter = 'all';

    public bool $showCreate = false;

    public bool $showAiGenerator = false;

    public ?int $editingAssignmentId = null;

    public string $title = '';

    public string $instructions = '';

    public string $classId = '';

    public string $subjectId = '';

    public string $audienceType = 'class';

    public string $audienceName = '';

    public array $selectedStudentIds = [];

    public string $studentSearch = '';

    public string $dueAt = '';

    public string $maxScore = '';

    public $assignmentFile;

    public bool $notifyRecipients = true;

    public array $questions = [];

    public string $aiTopic = '';

    public string $aiQuestionCount = '5';

    public string $aiDifficulty = 'balanced';

    public string $aiQuestionFormat = 'mixed';

    public string $aiQuestionMode = 'append';

    public string $aiNotice = '';

    public ?int $editingQuestionIndex = null;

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
        $this->dueAt = now()->addDays(7)->format('Y-m-d\TH:i');
    }

    public function toggleAssignmentForm(): void
    {
        $showForm = ! $this->showCreate;
        $this->resetAssignmentForm();
        $this->showCreate = $showForm;
    }

    protected function resetAssignmentForm(): void
    {
        $this->reset([
            'editingAssignmentId', 'title', 'instructions', 'classId', 'subjectId',
            'audienceType', 'audienceName', 'selectedStudentIds', 'studentSearch',
            'maxScore', 'assignmentFile', 'showCreate', 'showAiGenerator', 'questions',
            'aiTopic', 'aiNotice', 'editingQuestionIndex',
        ]);
        $this->notifyRecipients = true;
        $this->dueAt = now()->addDays(7)->format('Y-m-d\TH:i');
        $this->aiQuestionCount = '5';
        $this->aiDifficulty = 'balanced';
        $this->aiQuestionFormat = 'mixed';
        $this->aiQuestionMode = 'append';
        $this->resetQuestionBuilder();
        $this->resetValidation();
    }

    public function editAssignment(int $assignmentId): void
    {
        abort_unless(auth()->user()?->can('manage assignment'), 403);
        $assignment = $this->findVisibleAssignment($assignmentId);
        abort_unless($this->canManageAssignment($assignment), 403);

        $this->resetAssignmentForm();
        $this->editingAssignmentId = $assignment->id;
        $this->selectedAssignmentId = $assignment->id;
        $this->title = $assignment->title;
        $this->instructions = $assignment->instructions;
        $this->classId = (string) $assignment->my_class_id;
        $this->subjectId = (string) ($assignment->subject_id ?? '');
        $this->audienceType = $assignment->audience_type;
        $this->audienceName = (string) ($assignment->audience_name ?? '');
        $this->selectedStudentIds = $assignment->audience_type === 'class'
            ? []
            : $assignment->recipients->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->dueAt = $assignment->due_at->format('Y-m-d\TH:i');
        $this->maxScore = (string) ($assignment->max_score ?? '');
        $this->notifyRecipients = $assignment->notifications_enabled;
        $this->questions = $assignment->questions->map(fn (AssignmentQuestion $question) => [
            'id' => $question->id,
            'type' => $question->question_type,
            'prompt' => $question->prompt,
            'options' => $question->options,
            'correct_answers' => $question->correct_answers,
            'points' => (float) $question->points,
            'explanation' => $question->explanation,
            'is_required' => $question->is_required,
        ])->all();
        $this->showCreate = true;
        $this->dispatch('assignment-editing');
    }

    public function updatedClassId(): void
    {
        $this->subjectId = '';
        $this->resetAudienceSelection();
    }

    public function updatedSubjectId(): void
    {
        $this->resetAudienceSelection();
    }

    public function updatedAudienceType(): void
    {
        $this->resetAudienceSelection(false);
    }

    public function toggleStudentRecipient(int $studentRecordId): void
    {
        abort_unless(auth()->user()?->can('manage assignment'), 403);

        $eligibleIds = $this->eligibleRecipientIds((int) $this->classId, filled($this->subjectId) ? (int) $this->subjectId : null);
        abort_unless($eligibleIds->contains($studentRecordId), 403);

        if ($this->audienceType === 'individual') {
            $this->selectedStudentIds = [$studentRecordId];

            return;
        }

        abort_unless($this->audienceType === 'group', 422);
        $selected = collect($this->selectedStudentIds)->map(fn ($id) => (int) $id);
        $this->selectedStudentIds = $selected->contains($studentRecordId)
            ? $selected->reject(fn ($id) => $id === $studentRecordId)->values()->all()
            : $selected->push($studentRecordId)->unique()->values()->all();
    }

    public function selectAllEligibleStudents(): void
    {
        abort_unless(auth()->user()?->can('manage assignment') && $this->audienceType === 'group', 403);
        $this->selectedStudentIds = $this->eligibleRecipientIds(
            (int) $this->classId,
            filled($this->subjectId) ? (int) $this->subjectId : null,
        )->all();
    }

    public function clearSelectedStudents(): void
    {
        abort_unless(auth()->user()?->can('manage assignment'), 403);
        $this->selectedStudentIds = [];
    }

    protected function resetAudienceSelection(bool $resetName = true): void
    {
        $this->selectedStudentIds = [];
        $this->studentSearch = '';
        if ($resetName) {
            $this->audienceName = '';
        }
        $this->resetValidation(['audienceType', 'audienceName', 'selectedStudentIds']);
    }

    public function updatedQuestionType(): void
    {
        $this->questionCorrectAnswers = [];
        $this->questionAcceptedAnswers = '';
        if ($this->questionType === 'true_false') {
            $this->questionOptions = ['True', 'False'];
        } elseif (in_array($this->questionType, ['multiple_choice', 'multiple_select'], true)) {
            $this->questionOptions = ['', '', '', ''];
        }
    }

    public function addQuestion(): void
    {
        abort_unless(auth()->user()?->can('manage assignment'), 403);
        $this->resetValidation(['questions']);
        $this->validate([
            'questionType' => ['required', Rule::in(array_keys(AssignmentQuestion::TYPES))],
            'questionPrompt' => ['required', 'string', 'max:10000'],
            'questionPoints' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'questionExplanation' => ['nullable', 'string', 'max:10000'],
        ]);

        $options = null;
        $correctAnswers = null;
        if (in_array($this->questionType, ['multiple_choice', 'multiple_select'], true)) {
            $options = collect($this->questionOptions)->map(fn ($option) => trim((string) $option))->filter()->values()->all();
            if (count($options) < 2) {
                $this->addError('questionOptions', 'Enter at least two answer options.');

                return;
            }
            $correctAnswers = collect($this->questionCorrectAnswers)->map(fn ($answer) => (string) $answer)
                ->filter(fn ($answer) => in_array($answer, $options, true))->unique()->values()->all();
            if ($correctAnswers === [] || ($this->questionType === 'multiple_choice' && count($correctAnswers) !== 1)) {
                $this->addError('questionCorrectAnswers', $this->questionType === 'multiple_choice' ? 'Select one correct answer.' : 'Select at least one correct answer.');

                return;
            }
        } elseif ($this->questionType === 'true_false') {
            $options = ['True', 'False'];
            $correctAnswers = array_values(array_intersect($this->questionCorrectAnswers, $options));
            if (count($correctAnswers) !== 1) {
                $this->addError('questionCorrectAnswers', 'Select True or False as the correct answer.');

                return;
            }
        } elseif (in_array($this->questionType, ['fill_blank', 'short_answer', 'long_essay'], true)) {
            $correctAnswers = collect(explode('|', $this->questionAcceptedAnswers))->map(fn ($answer) => trim($answer))->filter()->unique()->values()->all();
            if ($this->questionType === 'fill_blank' && $correctAnswers === []) {
                $this->addError('questionAcceptedAnswers', 'Enter at least one accepted answer.');

                return;
            }
        }

        $question = [
            'type' => $this->questionType,
            'prompt' => trim($this->questionPrompt),
            'options' => $options,
            'correct_answers' => $correctAnswers,
            'points' => (float) $this->questionPoints,
            'explanation' => trim($this->questionExplanation) ?: null,
            'is_required' => $this->questionRequired,
        ];
        if ($this->editingQuestionIndex !== null && array_key_exists($this->editingQuestionIndex, $this->questions)) {
            $questionId = $this->questions[$this->editingQuestionIndex]['id'] ?? null;
            if ($questionId) {
                $question['id'] = $questionId;
            }
            $this->questions[$this->editingQuestionIndex] = $question;
        } else {
            $this->questions[] = $question;
        }
        $this->resetQuestionBuilder();
    }

    public function editQuestion(int $index): void
    {
        abort_unless(auth()->user()?->can('manage assignment'), 403);
        abort_unless(array_key_exists($index, $this->questions), 404);
        $question = $this->questions[$index];
        $this->editingQuestionIndex = $index;
        $this->questionType = (string) $question['type'];
        $this->questionPrompt = (string) $question['prompt'];
        $this->questionOptions = in_array($this->questionType, ['multiple_choice', 'multiple_select'], true)
            ? array_pad(array_values($question['options'] ?? []), max(4, count($question['options'] ?? [])), '')
            : ($this->questionType === 'true_false' ? ['True', 'False'] : ['', '', '', '']);
        $this->questionCorrectAnswers = array_values($question['correct_answers'] ?? []);
        $this->questionAcceptedAnswers = in_array($this->questionType, ['fill_blank', 'short_answer', 'long_essay'], true)
            ? implode(' | ', $question['correct_answers'] ?? [])
            : '';
        $this->questionPoints = (string) $question['points'];
        $this->questionExplanation = (string) ($question['explanation'] ?? '');
        $this->questionRequired = (bool) ($question['is_required'] ?? true);
        $this->resetValidation();
        $this->dispatch('assignment-question-editing');
    }

    public function cancelQuestionEdit(): void
    {
        $this->resetQuestionBuilder();
    }

    public function removeQuestion(int $index): void
    {
        abort_unless(auth()->user()?->can('manage assignment'), 403);
        if (array_key_exists($index, $this->questions)) {
            $questionId = $this->questions[$index]['id'] ?? null;
            if ($questionId && AssignmentAnswer::query()->where('assignment_question_id', $questionId)->exists()) {
                $this->addError('questions', 'A question with recorded answers cannot be removed. You can still edit it.');

                return;
            }
            unset($this->questions[$index]);
            $this->questions = array_values($this->questions);
            $this->resetValidation(['questions']);
            $this->resetQuestionBuilder();
        }
    }

    protected function resetQuestionBuilder(): void
    {
        $this->reset(['questionPrompt', 'questionCorrectAnswers', 'questionAcceptedAnswers', 'questionExplanation']);
        $this->questionType = 'multiple_choice';
        $this->questionOptions = ['', '', '', ''];
        $this->questionPoints = '1';
        $this->questionRequired = true;
        $this->editingQuestionIndex = null;
        $this->resetValidation(['questionType', 'questionPrompt', 'questionOptions', 'questionCorrectAnswers', 'questionAcceptedAnswers', 'questionPoints', 'questionExplanation']);
    }

    public function generateQuestionsWithAi(CurriculumContext $curriculum, Manager $manager): void
    {
        $user = auth()->user();
        abort_unless($user?->can('manage assignment') && $user->can('access classpilot'), 403);
        $this->resetErrorBag(['aiGeneration']);
        $this->aiNotice = '';

        $classIds = $this->allowedClasses()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $subjectIds = $this->allowedSubjectsForClass((int) $this->classId)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $validated = $this->validate([
            'classId' => ['required', 'integer', Rule::in($classIds)],
            'subjectId' => ['nullable', 'integer', Rule::in($subjectIds)],
            'aiTopic' => ['required', 'string', 'max:255'],
            'aiQuestionCount' => ['required', 'integer', 'min:1', 'max:20'],
            'aiDifficulty' => ['required', Rule::in(['foundation', 'balanced', 'challenging'])],
            'aiQuestionFormat' => ['required', Rule::in(['mixed', 'multiple_choice', 'multiple_select', 'true_false', 'fill_blank', 'short_answer', 'long_essay'])],
            'aiQuestionMode' => ['required', Rule::in(['append', 'replace'])],
        ]);

        $class = $this->allowedClasses()->firstWhere('id', (int) $validated['classId']);
        $subject = filled($validated['subjectId'] ?? null)
            ? $this->allowedSubjectsForClass((int) $class->id)->firstWhere('id', (int) $validated['subjectId'])
            : null;
        abort_unless($class && $this->canPublishTo((int) $class->id, $subject?->id), 403);

        $context = $curriculum->forSelection(
            (int) $user->school_id,
            (int) $class->id,
            $subject?->id,
            $user->school?->academic_year_id,
            $user->school?->semester_id,
            $validated['aiTopic'],
        );

        try {
            $draft = $manager->generate($user, 'assignment_questions', [
                'topic' => trim($validated['aiTopic']),
                'class' => $class->name,
                'subject' => $subject?->name ?? 'Class-wide',
                'difficulty' => $validated['aiDifficulty'],
                'question_count' => (int) $validated['aiQuestionCount'],
                'question_format' => $validated['aiQuestionFormat'],
            ], $context);
        } catch (ClassPilotException $exception) {
            $this->addError('aiGeneration', $exception->getMessage());

            return;
        }

        if (count($draft['questions']) !== (int) $validated['aiQuestionCount']) {
            $this->addError('aiGeneration', 'The AI returned a different number of questions than requested. Nothing was changed; please regenerate.');

            return;
        }

        $generatedQuestions = collect($draft['questions'])->map(function (array $question): array {
            $type = (string) $question['type'];

            return [
                'type' => $type,
                'prompt' => trim((string) $question['prompt']),
                'options' => in_array($type, ['multiple_choice', 'multiple_select'], true)
                    ? collect($question['options'] ?? [])->map(fn ($option) => trim((string) $option))->filter()->values()->all()
                    : ($type === 'true_false' ? ['True', 'False'] : null),
                'correct_answers' => collect($question['correct_answers'])->map(fn ($answer) => trim((string) $answer))->filter()->values()->all(),
                'points' => (float) $question['points'],
                'explanation' => trim((string) $question['explanation']),
                'is_required' => (bool) $question['is_required'],
            ];
        })->all();

        $this->questions = $validated['aiQuestionMode'] === 'replace'
            ? $generatedQuestions
            : array_values(array_merge($this->questions, $generatedQuestions));
        if (blank($this->title)) {
            $this->title = trim($validated['aiTopic']);
        }
        if (blank($this->instructions)) {
            $this->instructions = trim((string) $draft['instructions']);
        }
        $this->resetQuestionBuilder();
        $groundingNotice = $context['grounded']
            ? ' Published school curriculum excerpts were used as reference.'
            : ' No matching published curriculum was found, so the draft uses general educational knowledge.';
        $this->aiNotice = count($generatedQuestions).' AI-generated question'.(count($generatedQuestions) === 1 ? '' : 's').' added as an editable draft. Review every question and answer before publishing.'.$groundingNotice;
    }

    public function saveAssignment(): void
    {
        if ($this->editingAssignmentId) {
            $this->updateAssignment();

            return;
        }

        $this->createAssignment();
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
            'audienceType' => ['required', Rule::in(['class', 'individual', 'group'])],
            'audienceName' => ['nullable', 'string', 'max:100'],
            'selectedStudentIds' => ['array'],
            'selectedStudentIds.*' => ['integer'],
            'dueAt' => ['required', 'date', 'after:now'],
            'maxScore' => [$this->questions === [] ? 'nullable' : 'nullable', 'numeric', 'min:0.01', 'max:999999.99'],
            'assignmentFile' => ['nullable', 'file', 'max:10240'],
            'notifyRecipients' => ['boolean'],
        ]);

        $classId = (int) $validated['classId'];
        $subjectId = filled($validated['subjectId'] ?? null) ? (int) $validated['subjectId'] : null;
        abort_unless($this->canPublishTo($classId, $subjectId), 403);

        $eligibleRecipientIds = $this->eligibleRecipientIds($classId, $subjectId);
        $selectedRecipientIds = collect($validated['selectedStudentIds'] ?? [])->map(fn ($id) => (int) $id)->unique()->values();
        $recipientIds = $validated['audienceType'] === 'class' ? $eligibleRecipientIds : $selectedRecipientIds;

        if ($validated['audienceType'] === 'individual' && $recipientIds->count() !== 1) {
            $this->addError('selectedStudentIds', 'Select one student for an individual assignment.');

            return;
        }
        if ($validated['audienceType'] === 'group' && $recipientIds->count() < 2) {
            $this->addError('selectedStudentIds', 'Select at least two students for a group assignment.');

            return;
        }
        if ($recipientIds->diff($eligibleRecipientIds)->isNotEmpty()) {
            $this->addError('selectedStudentIds', 'One or more selected students are no longer eligible for this class or subject.');

            return;
        }
        if ($recipientIds->isEmpty()) {
            $this->addError('classId', 'No eligible students were found for this assignment.');

            return;
        }

        $assignment = DB::transaction(function () use ($validated, $classId, $subjectId, $recipientIds): Assignment {
            $path = $this->storeAssignmentFile(
                $this->assignmentFile,
                'assignments',
                (int) auth()->user()->school_id
            );
            $structuredScore = collect($this->questions)->sum('points');
            $assignment = Assignment::query()->create([
                'school_id' => auth()->user()->school_id,
                'academic_year_id' => auth()->user()->school->academic_year_id,
                'semester_id' => auth()->user()->school->semester_id,
                'my_class_id' => $classId,
                'subject_id' => $subjectId,
                'audience_type' => $validated['audienceType'],
                'audience_name' => $validated['audienceType'] === 'group' ? (trim($validated['audienceName'] ?? '') ?: 'Selected student group') : null,
                'teacher_id' => auth()->id(),
                'title' => trim($validated['title']),
                'instructions' => trim($validated['instructions']),
                'due_at' => $validated['dueAt'],
                'max_score' => $this->questions !== [] ? $structuredScore : (filled($validated['maxScore'] ?? null) ? $validated['maxScore'] : null),
                'attachment_path' => $path,
                'attachment_name' => $this->assignmentFile?->getClientOriginalName(),
                'published_at' => now(),
                'notifications_enabled' => $this->notifyRecipients,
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

        $notificationResult = $this->notifyRecipients
            ? $this->sendAssignmentNotifications($assignment)
            : ['sent' => 0, 'failed' => 0];

        $this->reset(['title', 'instructions', 'classId', 'subjectId', 'audienceType', 'audienceName', 'selectedStudentIds', 'studentSearch', 'maxScore', 'assignmentFile', 'showCreate', 'showAiGenerator', 'questions', 'aiTopic', 'aiNotice', 'editingQuestionIndex']);
        $this->aiQuestionCount = '5';
        $this->aiDifficulty = 'balanced';
        $this->aiQuestionFormat = 'mixed';
        $this->aiQuestionMode = 'append';
        $this->resetQuestionBuilder();
        $this->notifyRecipients = true;
        $this->dueAt = now()->addDays(7)->format('Y-m-d\TH:i');
        $message = 'Assignment published to '.$recipientIds->count().' student'.($recipientIds->count() === 1 ? '' : 's').'.';
        if ($notificationResult['sent'] > 0) {
            $message .= ' Email notifications sent to '.$notificationResult['sent'].' recipient'.($notificationResult['sent'] === 1 ? '' : 's').'.';
        }
        if ($notificationResult['failed'] > 0) {
            $message .= ' '.$notificationResult['failed'].' email notification'.($notificationResult['failed'] === 1 ? '' : 's').' could not be delivered.';
        }
        session()->flash('success', $message);
    }

    public function updateAssignment(): void
    {
        abort_unless(auth()->user()?->can('manage assignment'), 403);
        abort_unless($this->editingAssignmentId, 404);
        $this->resetValidation(['questions']);
        $assignment = $this->findVisibleAssignment($this->editingAssignmentId);
        abort_unless($this->canManageAssignment($assignment), 403);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'instructions' => ['required', 'string', 'max:20000'],
            'dueAt' => ['required', 'date'],
            'maxScore' => ['nullable', 'numeric', 'min:0.01', 'max:999999.99'],
            'assignmentFile' => ['nullable', 'file', 'max:10240'],
            'notifyRecipients' => ['boolean'],
            'questions' => ['array'],
            'questions.*.id' => ['nullable', 'integer'],
            'questions.*.type' => ['required', Rule::in(array_keys(AssignmentQuestion::TYPES))],
            'questions.*.prompt' => ['required', 'string', 'max:10000'],
            'questions.*.options' => ['nullable', 'array'],
            'questions.*.options.*' => ['string', 'max:2000'],
            'questions.*.correct_answers' => ['nullable', 'array'],
            'questions.*.correct_answers.*' => ['string', 'max:2000'],
            'questions.*.points' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'questions.*.explanation' => ['nullable', 'string', 'max:10000'],
            'questions.*.is_required' => ['boolean'],
        ]);

        $questions = [];
        foreach ($validated['questions'] as $index => $question) {
            $type = $question['type'];
            $options = in_array($type, ['multiple_choice', 'multiple_select'], true)
                ? collect($question['options'] ?? [])->map(fn ($option) => trim((string) $option))->filter()->values()->all()
                : ($type === 'true_false' ? ['True', 'False'] : null);
            $correctAnswers = collect($question['correct_answers'] ?? [])
                ->map(fn ($answer) => trim((string) $answer))
                ->filter()
                ->unique()
                ->values()
                ->all();

            if (in_array($type, ['multiple_choice', 'multiple_select'], true)) {
                if (count($options) < 2 || array_diff($correctAnswers, $options) !== []) {
                    $this->addError('questions', 'Each multiple-answer question needs at least two options, and its correct answers must match those options.');

                    return;
                }
                if ($correctAnswers === [] || ($type === 'multiple_choice' && count($correctAnswers) !== 1)) {
                    $this->addError('questions', $type === 'multiple_choice' ? 'Select exactly one correct answer for each multiple-choice question.' : 'Select at least one correct answer for each multiple-answer question.');

                    return;
                }
            } elseif ($type === 'true_false') {
                if (count(array_intersect($correctAnswers, $options)) !== 1) {
                    $this->addError('questions', 'Select True or False as the correct answer for each true-or-false question.');

                    return;
                }
            } elseif ($type === 'fill_blank' && $correctAnswers === []) {
                $this->addError('questions', 'Enter at least one accepted answer for each fill-in-the-gap question.');

                return;
            }

            $questions[] = [
                'id' => filled($question['id'] ?? null) ? (int) $question['id'] : null,
                'type' => $type,
                'prompt' => trim($question['prompt']),
                'options' => $options,
                'correct_answers' => $correctAnswers,
                'points' => (float) $question['points'],
                'explanation' => trim((string) ($question['explanation'] ?? '')) ?: null,
                'is_required' => (bool) ($question['is_required'] ?? false),
            ];
        }

        $questionIds = collect($questions)->pluck('id')->filter()->values();
        if ($questionIds->duplicates()->isNotEmpty()) {
            $this->addError('questions', 'A question cannot appear more than once in an assignment.');

            return;
        }
        $existingQuestionIds = $assignment->questions->pluck('id')->map(fn ($id) => (int) $id);
        abort_unless($questionIds->diff($existingQuestionIds)->isEmpty(), 403);
        $removedQuestionIds = $existingQuestionIds->diff($questionIds)->values();
        $previousAttachmentPath = $assignment->attachment_path;

        DB::transaction(function () use ($assignment, $validated, $questions, $questionIds, $removedQuestionIds): void {
            $lockedAssignment = Assignment::query()->whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            $currentQuestionIds = $lockedAssignment->questions()->pluck('id')->map(fn ($id) => (int) $id);
            abort_unless($questionIds->diff($currentQuestionIds)->isEmpty(), 403);

            if ($removedQuestionIds->isNotEmpty() && AssignmentAnswer::query()->whereIn('assignment_question_id', $removedQuestionIds)->exists()) {
                throw ValidationException::withMessages([
                    'questions' => 'Questions with recorded answers cannot be removed. You can still edit them.',
                ]);
            }

            $path = $this->assignmentFile
                ? $this->storeAssignmentFile($this->assignmentFile, 'assignments', (int) auth()->user()->school_id)
                : $lockedAssignment->attachment_path;
            $name = $this->assignmentFile?->getClientOriginalName() ?? $lockedAssignment->attachment_name;
            $structuredScore = collect($questions)->sum('points');
            $lockedAssignment->update([
                'title' => trim($validated['title']),
                'instructions' => trim($validated['instructions']),
                'due_at' => $validated['dueAt'],
                'max_score' => $questions !== [] ? $structuredScore : (filled($validated['maxScore'] ?? null) ? $validated['maxScore'] : null),
                'attachment_path' => $path,
                'attachment_name' => $name,
                'notifications_enabled' => $validated['notifyRecipients'],
            ]);

            foreach ($questions as $index => $question) {
                $attributes = [
                    'question_type' => $question['type'],
                    'prompt' => $question['prompt'],
                    'options' => $question['options'],
                    'correct_answers' => $question['correct_answers'],
                    'points' => $question['points'],
                    'explanation' => $question['explanation'],
                    'position' => $index + 1,
                    'is_required' => $question['is_required'],
                ];
                if ($question['id']) {
                    $lockedAssignment->questions()->whereKey($question['id'])->firstOrFail()->update($attributes);
                } else {
                    $lockedAssignment->questions()->create($attributes);
                }
            }

            if ($removedQuestionIds->isNotEmpty()) {
                $lockedAssignment->questions()->whereIn('id', $removedQuestionIds)->delete();
            }
        });

        if ($this->assignmentFile && $previousAttachmentPath && ! filter_var($previousAttachmentPath, FILTER_VALIDATE_URL)) {
            Storage::disk('local')->delete($previousAttachmentPath);
        }
        $this->resetAssignmentForm();
        $this->selectedAssignmentId = $assignment->id;
        session()->flash('success', 'Assignment updated successfully.');
    }

    protected function sendAssignmentNotifications(Assignment $assignment): array
    {
        $students = $assignment->recipients()
            ->with(['user.parents'])
            ->get()
            ->filter(fn ($record) => $record->user);

        $deliveries = collect();

        foreach ($students as $studentRecord) {
            $student = $studentRecord->user;
            if (filled($student->email)) {
                $deliveries->put('student:'.$student->id, [
                    'recipient' => $student,
                    'audience' => 'student',
                    'studentNames' => [$student->name],
                ]);
            }

            foreach ($student->parents as $parent) {
                if (blank($parent->email)) {
                    continue;
                }

                $key = 'parent:'.$parent->id;
                $delivery = $deliveries->get($key, [
                    'recipient' => $parent,
                    'audience' => 'parent',
                    'studentNames' => [],
                ]);
                $delivery['studentNames'][] = $student->name;
                $delivery['studentNames'] = array_values(array_unique($delivery['studentNames']));
                $deliveries->put($key, $delivery);
            }
        }

        $sent = 0;
        $failed = 0;
        $assignment->loadMissing(['myClass', 'subject', 'teacher']);

        foreach ($deliveries as $delivery) {
            try {
                Mail::to($delivery['recipient']->email)->send(new AssignmentPublishedMail(
                    $assignment,
                    $delivery['recipient'],
                    $delivery['audience'],
                    $delivery['studentNames'],
                ));
                $sent++;
            } catch (\Throwable $exception) {
                report($exception);
                $failed++;
            }
        }

        return compact('sent', 'failed');
    }

    public function selectAssignment(int $assignmentId): void
    {
        $assignment = $this->findVisibleAssignment($assignmentId);
        $this->selectedAssignmentId = $assignment->id;
        $record = auth()->user()->studentRecord;
        $submission = $record ? $assignment->submissions()->with('answers.question')->where('student_record_id', $record->id)->first() : null;
        $this->submissionText = (string) ($submission?->response_text ?? '');
        $savedAnswers = $submission?->answers->mapWithKeys(function ($answer) {
            $values = $answer->answer ?? [];

            return [$answer->assignment_question_id => $answer->question?->question_type === 'multiple_select'
                ? $values
                : ($values[0] ?? '')];
        })->all() ?? [];
        $this->studentAnswers = $assignment->questions->mapWithKeys(fn ($question) => [
            $question->id => $savedAnswers[$question->id] ?? ($question->question_type === 'multiple_select' ? [] : ''),
        ])->all();
        $this->reset(['submissionFile', 'gradingSubmissionId', 'gradeScore', 'gradeFeedback']);
    }

    public function submitAssignment(): void
    {
        abort_unless(auth()->user()?->can('submit assignment'), 403);
        $assignment = $this->findVisibleAssignment((int) $this->selectedAssignmentId);
        $studentRecord = auth()->user()->studentRecord;
        abort_unless($studentRecord && $assignment->recipients()->whereKey($studentRecord->id)->exists(), 403);
        $existing = $assignment->submissions()->where('student_record_id', $studentRecord->id)->first();
        abort_if($existing, 409, 'This assignment has already been submitted.');

        $this->validate([
            'submissionText' => ['nullable', 'string', 'max:30000'],
            'submissionFile' => ['nullable', 'file', 'max:15360'],
        ]);
        $hasStructuredAnswers = collect($this->studentAnswers)->contains(fn ($answer) => is_array($answer) ? $answer !== [] : filled($answer));
        if ($assignment->questions->isEmpty() && blank($this->submissionText) && ! $this->submissionFile) {
            $this->addError('submissionText', 'Write an answer or attach a file before submitting.');

            return;
        }
        if ($assignment->questions->isNotEmpty()) {
            foreach ($assignment->questions->where('is_required', true) as $question) {
                $answer = $this->studentAnswers[$question->id] ?? null;
                if ((is_array($answer) && $answer === []) || (! is_array($answer) && blank($answer))) {
                    $this->addError('studentAnswers.'.$question->id, 'This question is required.');
                }
            }
            if ($this->getErrorBag()->isNotEmpty() || ! $hasStructuredAnswers) {
                return;
            }
        }
        $submission = DB::transaction(function () use ($assignment, $studentRecord): AssignmentSubmission {
            Assignment::query()->whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            abort_if(
                AssignmentSubmission::query()
                    ->where('assignment_id', $assignment->id)
                    ->where('student_record_id', $studentRecord->id)
                    ->exists(),
                409,
                'This assignment has already been submitted.'
            );

            $path = $this->storeAssignmentFile(
                $this->submissionFile,
                'assignment-submissions',
                (int) auth()->user()->school_id
            );
            $name = $this->submissionFile?->getClientOriginalName();
            $requiresReview = $assignment->questions->isEmpty()
                || $assignment->questions->contains(fn ($question) => ! $question->isAutomaticallyMarked());
            $submission = AssignmentSubmission::query()->create([
                'assignment_id' => $assignment->id,
                'student_record_id' => $studentRecord->id,
                'response_text' => trim($this->submissionText) ?: null,
                'attachment_path' => $path,
                'attachment_name' => $name,
                'status' => $requiresReview ? 'needs_review' : 'graded',
                'submitted_at' => now(),
                'score' => null,
                'feedback' => null,
                'graded_by' => null,
                'graded_at' => $requiresReview ? null : now(),
            ]);
            $automaticScore = 0.0;
            foreach ($assignment->questions as $question) {
                $rawAnswer = $this->studentAnswers[$question->id] ?? null;
                $answer = is_array($rawAnswer) ? array_values($rawAnswer) : (filled($rawAnswer) ? [(string) $rawAnswer] : []);
                $mark = $question->mark($answer);
                AssignmentAnswer::query()->create([
                    'assignment_submission_id' => $submission->id,
                    'assignment_question_id' => $question->id,
                    'answer' => $answer,
                    'score' => $mark['score'] ?? null,
                    'is_correct' => $mark['is_correct'] ?? null,
                    'feedback' => null,
                ]);
                $automaticScore += (float) ($mark['score'] ?? 0);
            }
            if ($assignment->questions->isNotEmpty()) {
                $submission->update(['score' => $automaticScore]);
            }

            return $submission;
        });
        $notifications = app(AssignmentNotificationService::class);
        $notifications->sendSubmissionReceived($submission);
        if ($submission->status === 'graded') {
            $notifications->sendGradePublished($submission);
        }
        $this->reset('submissionFile');
        session()->flash('success', 'Your assignment was submitted successfully.');
    }

    public function beginGrading(int $submissionId): void
    {
        $submission = $this->findGradableSubmission($submissionId);
        $this->selectedAssignmentId = $submission->assignment_id;
        $this->gradingSubmissionId = $submission->id;
        $this->gradeScore = (string) ($submission->score ?? '');
        $this->gradeFeedback = (string) ($submission->feedback ?? '');
        $this->manualAnswerScores = $submission->answers->filter(fn ($answer) => ! $answer->question?->isAutomaticallyMarked())
            ->mapWithKeys(fn ($answer) => [$answer->id => (string) ($answer->score ?? '')])->all();
        $this->manualAnswerFeedback = $submission->answers->filter(fn ($answer) => ! $answer->question?->isAutomaticallyMarked())
            ->mapWithKeys(fn ($answer) => [$answer->id => (string) ($answer->feedback ?? '')])->all();
    }

    public function saveGrade(): void
    {
        abort_unless(auth()->user()?->can('grade assignment'), 403);
        $submission = $this->findGradableSubmission((int) $this->gradingSubmissionId);
        $submission->load('answers.question');
        $max = $submission->assignment->max_score;
        if ($submission->answers->isNotEmpty()) {
            foreach ($submission->answers->filter(fn ($answer) => ! $answer->question?->isAutomaticallyMarked()) as $answer) {
                $this->validate([
                    'manualAnswerScores.'.$answer->id => ['required', 'numeric', 'min:0', 'max:'.$answer->question->points],
                    'manualAnswerFeedback.'.$answer->id => ['nullable', 'string', 'max:5000'],
                ]);
                $answer->update([
                    'score' => $this->manualAnswerScores[$answer->id],
                    'feedback' => trim($this->manualAnswerFeedback[$answer->id] ?? '') ?: null,
                ]);
            }
            $score = (float) $submission->answers()->sum('score');
        } else {
            $rules = ['required', 'numeric', 'min:0'];
            if ($max !== null) {
                $rules[] = 'max:'.$max;
            }
            $this->validate(['gradeScore' => $rules]);
            $score = (float) $this->gradeScore;
        }
        $this->validate(['gradeFeedback' => ['nullable', 'string', 'max:10000']]);
        $submission->update(['score' => $score, 'feedback' => trim($this->gradeFeedback) ?: null,
            'status' => 'graded', 'graded_by' => auth()->id(), 'graded_at' => now()]);
        app(AssignmentNotificationService::class)->sendGradePublished($submission->fresh());
        $this->reset(['gradingSubmissionId', 'gradeScore', 'gradeFeedback', 'manualAnswerScores', 'manualAnswerFeedback']);
        session()->flash('success', 'Submission graded successfully.');
    }

    public function deleteAssignment(int $assignmentId): void
    {
        abort_unless(auth()->user()?->can('manage assignment'), 403);
        $assignment = Assignment::query()->where('school_id', auth()->user()->school_id)->findOrFail($assignmentId);
        abort_unless($this->isAdministrator() || $assignment->teacher_id === auth()->id(), 403);
        $assignment->delete();
        if ($this->selectedAssignmentId === $assignmentId) {
            $this->selectedAssignmentId = null;
        }
        session()->flash('success', 'Assignment removed.');
    }

    public function downloadAssignment(int $assignmentId)
    {
        $assignment = $this->findVisibleAssignment($assignmentId);
        if (app(CloudinaryImageStorage::class)->isCloudinaryUrl($assignment->attachment_path)) {
            return redirect()->away($assignment->attachment_path);
        }
        abort_unless($assignment->attachment_path && Storage::disk('local')->exists($assignment->attachment_path), 404);

        return Storage::disk('local')->download($assignment->attachment_path, $assignment->attachment_name);
    }

    public function downloadSubmission(int $submissionId)
    {
        $submission = AssignmentSubmission::query()->with('assignment')->findOrFail($submissionId);
        $assignment = $this->findVisibleAssignment($submission->assignment_id);
        $student = auth()->user()->studentRecord;
        abort_unless($this->canManageAssignment($assignment) || ($student && $submission->student_record_id === $student->id), 403);
        if (app(CloudinaryImageStorage::class)->isCloudinaryUrl($submission->attachment_path)) {
            return redirect()->away($submission->attachment_path);
        }
        abort_unless($submission->attachment_path && Storage::disk('local')->exists($submission->attachment_path), 404);

        return Storage::disk('local')->download($submission->attachment_path, $submission->attachment_name);
    }

    protected function storeAssignmentFile(?UploadedFile $file, string $area, int $schoolId): ?string
    {
        if (! $file) {
            return null;
        }

        $mimeType = (string) ($file->getMimeType() ?: '');
        if (str_starts_with($mimeType, 'image/')) {
            $storage = app(CloudinaryImageStorage::class);

            return $storage->upload($file, $storage->folder($area, $schoolId));
        }

        return $file->store($area.'/'.$schoolId, 'local');
    }

    protected function visibleAssignments(): Builder
    {
        $user = auth()->user();
        $query = Assignment::query()->where('school_id', $user->school_id);
        if ($user->hasRole('student')) {
            $recordId = $user->studentRecord?->id;
            $query->whereHas('recipients', fn ($q) => $q->where('student_records.id', $recordId ?? 0));
        } elseif ($user->hasRole('parent')) {
            $childRecordIds = $user->children()->with('studentRecord')->get()->pluck('studentRecord.id')->filter();
            $query->whereHas('recipients', fn ($q) => $q->whereIn('student_records.id', $childRecordIds));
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
        return $assignment->school_id === auth()->user()->school_id
            && ($this->isAdministrator() || $assignment->teacher_id === auth()->id());
    }

    protected function isAdministrator(): bool
    {
        return auth()->user()->hasAnyRole(['super-admin', 'super_admin', 'principal', 'admin']);
    }

    protected function recipientIdsForClass(int $classId): Collection
    {
        $academicYearId = (int) auth()->user()->school->academic_year_id;

        return DB::table('student_records as sr')
            ->join('users as u', 'u.id', '=', 'sr.user_id')
            ->leftJoin('academic_year_student_record as placement', function ($join) use ($academicYearId): void {
                $join->on('placement.student_record_id', '=', 'sr.id')
                    ->where('placement.academic_year_id', $academicYearId);
            })
            ->where('u.school_id', auth()->user()->school_id)
            ->where('u.locked', false)
            ->whereNull('u.deleted_at')
            ->where('sr.is_graduated', false)
            ->where(function ($query) use ($classId): void {
                $query->where('placement.my_class_id', $classId)
                    ->orWhere(function ($fallback) use ($classId): void {
                        $fallback->whereNull('placement.my_class_id')->where('sr.my_class_id', $classId);
                    });
            })
            ->distinct()
            ->pluck('sr.id')
            ->map(fn ($id) => (int) $id)
            ->values();
    }

    protected function eligibleRecipientIds(int $classId, ?int $subjectId): Collection
    {
        if ($classId <= 0) {
            return collect();
        }

        $recipientIds = $this->recipientIdsForClass($classId);
        if (! $subjectId || $recipientIds->isEmpty()) {
            return $recipientIds;
        }

        return DB::table('student_subject')
            ->whereIn('student_record_id', $recipientIds)
            ->where('subject_id', $subjectId)
            ->pluck('student_record_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
    }

    protected function eligibleStudents(): Collection
    {
        $ids = $this->eligibleRecipientIds(
            (int) $this->classId,
            filled($this->subjectId) ? (int) $this->subjectId : null,
        );

        if ($ids->isEmpty()) {
            return collect();
        }

        $search = trim($this->studentSearch);

        return StudentRecord::query()
            ->with(['user:id,name', 'section:id,name'])
            ->whereIn('id', $ids)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('admission_number', 'like', '%'.$search.'%')
                        ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->get()
            ->sortBy(fn (StudentRecord $record) => strtolower((string) $record->user?->name))
            ->values();
    }

    protected function allowedClasses(): Collection
    {
        $query = MyClass::query()
            ->whereHas('classGroup', fn ($q) => $q->where('school_id', auth()->user()->school_id))
            ->whereRaw("UPPER(REPLACE(name, ' ', '')) <> 'ALUMNI'")
            ->orderBy('name');
        if ($this->isAdministrator()) {
            return $query->get(['id', 'name']);
        }
        $classTeacherIds = DB::table('class_teacher')->where('teacher_id', auth()->id())->pluck('class_id');
        $subjectClassIds = DB::table('subject_teacher')->where('user_id', auth()->id())->where('school_id', auth()->user()->school_id)
            ->whereNotNull('my_class_id')->pluck('my_class_id');
        $generalSubjectIds = DB::table('subject_teacher')->where('user_id', auth()->id())->where('school_id', auth()->user()->school_id)
            ->where('is_general', true)->pluck('subject_id');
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
        $subjectIds = DB::table('subject_teacher')->where('user_id', auth()->id())->where('school_id', auth()->user()->school_id)
            ->where(function ($q) use ($classId) {
                $q->where('my_class_id', $classId)->orWhere('is_general', true);
            })->pluck('subject_id');

        return $query->whereIn('id', $subjectIds)->get(['id', 'name']);
    }

    protected function canPublishTo(int $classId, ?int $subjectId): bool
    {
        if ($this->isAdministrator()) {
            return $this->allowedClasses()->contains('id', $classId) && (! $subjectId || $this->allowedSubjectsForClass($classId)->contains('id', $subjectId));
        }
        if ($subjectId) {
            return $this->allowedSubjectsForClass($classId)->contains('id', $subjectId);
        }

        return DB::table('class_teacher')->where('teacher_id', auth()->id())->where('class_id', $classId)->exists();
    }

    public function render()
    {
        $query = $this->visibleAssignments()->with(['myClass', 'subject', 'teacher', 'recipients.user'])->withCount(['recipients', 'submissions', 'questions']);
        if ($this->search !== '') {
            $query->where(fn ($q) => $q->where('title', 'like', '%'.$this->search.'%')->orWhere('instructions', 'like', '%'.$this->search.'%'));
        }
        if ($this->statusFilter === 'open') {
            $query->where('due_at', '>=', now());
        }
        if ($this->statusFilter === 'closed') {
            $query->where('due_at', '<', now());
        }
        $assignments = $query->latest('published_at')->get();
        $selectedAssignment = $this->selectedAssignmentId ? $this->findVisibleAssignment($this->selectedAssignmentId) : null;
        $childRecords = auth()->user()->hasRole('parent') ? auth()->user()->children()->with('studentRecord')->get()->pluck('studentRecord')->filter()->keyBy('id') : collect();

        $eligibleStudents = $this->eligibleStudents();
        $eligibleStudentCount = $this->eligibleRecipientIds(
            (int) $this->classId,
            filled($this->subjectId) ? (int) $this->subjectId : null,
        )->count();

        return view('livewire.assignments.assignment-hub', [
            'assignments' => $assignments, 'selectedAssignment' => $selectedAssignment,
            'classes' => $this->allowedClasses(), 'subjects' => $this->allowedSubjectsForClass((int) $this->classId),
            'eligibleStudents' => $eligibleStudents, 'eligibleStudentCount' => $eligibleStudentCount,
            'canManage' => auth()->user()->can('manage assignment'), 'isStudent' => auth()->user()->hasRole('student'),
            'isParent' => auth()->user()->hasRole('parent'), 'childRecords' => $childRecords,
            'questionTypes' => AssignmentQuestion::TYPES,
        ])
            ->layout('layouts.dashboard', [
                'description' => 'Publish assignments, answer questions, review submissions, and follow student progress.',
                'icon' => 'fas fa-book-open',
                'breadcrumbs' => [
                    ['href' => route('dashboard'), 'text' => 'Dashboard'],
                    ['href' => route('assignments.index'), 'text' => 'Assignments', 'active' => true],
                ],
            ])
            ->title('Assignments');
    }
}
