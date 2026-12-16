<div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
    @if (session('success'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
    @endif

    <section class="overflow-hidden rounded-3xl bg-gradient-to-br from-slate-950 via-indigo-950 to-blue-800 text-white shadow-xl">
        <div class="flex flex-col gap-5 p-7 sm:flex-row sm:items-center sm:justify-between sm:p-9">
            <div>
                <p class="text-xs font-black uppercase tracking-[.24em] text-blue-200">Teaching and learning</p>
                <h1 class="mt-3 text-3xl font-black sm:text-4xl">Assignments</h1>
                <p class="mt-3 max-w-3xl leading-7 text-slate-200">Publish class work, answer structured questions, submit private files, and keep teacher feedback in one school-scoped workspace.</p>
            </div>
            @if ($canManage)
                <button type="button" wire:click="$toggle('showCreate')" class="self-start rounded-2xl bg-amber-300 px-5 py-3 font-black text-slate-950">
                    <i class="fas fa-plus mr-2"></i>{{ $showCreate ? 'Close form' : 'New assignment' }}
                </button>
            @endif
        </div>
    </section>

    @if ($showCreate && $canManage)
        <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <div class="mb-6">
                <h2 class="text-xl font-black text-slate-900">Publish an assignment</h2>
                <p class="mt-1 text-sm text-slate-500">Recipients are resolved from Elite's current academic-year class and subject enrolments. Email delivery remains disabled until operations setup is complete.</p>
            </div>
            <div class="grid gap-5 md:grid-cols-2">
                <label class="md:col-span-2"><span class="text-sm font-bold text-slate-700">Title</span><input wire:model="title" class="mt-2 w-full rounded-xl border-slate-300" maxlength="255">@error('title')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label class="md:col-span-2"><span class="text-sm font-bold text-slate-700">Instructions</span><textarea wire:model="instructions" rows="5" class="mt-2 w-full rounded-xl border-slate-300"></textarea>@error('instructions')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label><span class="text-sm font-bold text-slate-700">Class</span><select wire:model.live="classId" class="mt-2 w-full rounded-xl border-slate-300"><option value="">Choose class</option>@foreach($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach</select>@error('classId')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label><span class="text-sm font-bold text-slate-700">Subject</span><select wire:model="subjectId" class="mt-2 w-full rounded-xl border-slate-300"><option value="">Class-wide assignment</option>@foreach($subjects as $subject)<option value="{{ $subject->id }}">{{ $subject->name }}</option>@endforeach</select>@error('subjectId')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label><span class="text-sm font-bold text-slate-700">Due date and time</span><input type="datetime-local" wire:model="dueAt" class="mt-2 w-full rounded-xl border-slate-300">@error('dueAt')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label><span class="text-sm font-bold text-slate-700">Maximum score</span><input type="number" min="0.01" step="0.01" wire:model="maxScore" class="mt-2 w-full rounded-xl border-slate-300" placeholder="Calculated from questions when used">@error('maxScore')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label class="md:col-span-2"><span class="text-sm font-bold text-slate-700">Supporting file (optional)</span><input type="file" wire:model="assignmentFile" class="mt-2 block w-full rounded-xl border border-slate-300 p-3 text-sm">@error('assignmentFile')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>
            </div>

            <div class="mt-8 rounded-2xl border border-indigo-100 bg-indigo-50/60 p-5">
                <div class="flex items-center justify-between"><div><h3 class="font-black text-indigo-950">Structured questions</h3><p class="text-xs text-indigo-700">Objective questions are marked automatically; essays remain for teacher review.</p></div><span class="rounded-full bg-white px-3 py-1 text-xs font-bold text-indigo-700">{{ count($questions) }} added</span></div>
                @if($questions)
                    <div class="mt-4 space-y-2">@foreach($questions as $index => $question)<div wire:key="draft-question-{{ $index }}" class="flex items-start justify-between gap-3 rounded-xl bg-white p-3"><div><p class="text-sm font-bold text-slate-800">{{ $index + 1 }}. {{ $question['prompt'] }}</p><p class="mt-1 text-xs text-slate-500">{{ $questionTypes[$question['type']] }} · {{ $question['points'] + 0 }} mark(s)</p></div><button type="button" wire:click="removeQuestion({{ $index }})" class="text-red-600" aria-label="Remove question"><i class="fas fa-trash"></i></button></div>@endforeach</div>
                @endif
                <div class="mt-5 grid gap-4 md:grid-cols-2">
                    <label><span class="text-xs font-bold uppercase text-slate-600">Question type</span><select wire:model.live="questionType" class="mt-1 w-full rounded-xl border-slate-300">@foreach($questionTypes as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></label>
                    <label><span class="text-xs font-bold uppercase text-slate-600">Points</span><input type="number" min="0.01" step="0.01" wire:model="questionPoints" class="mt-1 w-full rounded-xl border-slate-300"></label>
                    <label class="md:col-span-2"><span class="text-xs font-bold uppercase text-slate-600">Prompt</span><textarea wire:model="questionPrompt" rows="3" class="mt-1 w-full rounded-xl border-slate-300"></textarea>@error('questionPrompt')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                    @if(in_array($questionType, ['multiple_choice', 'multiple_select']))
                        <div class="md:col-span-2 grid gap-2 sm:grid-cols-2">@foreach($questionOptions as $optionIndex => $option)<div wire:key="question-option-{{ $optionIndex }}" class="flex items-center gap-2"><input wire:model="questionOptions.{{ $optionIndex }}" class="w-full rounded-xl border-slate-300" placeholder="Option {{ $optionIndex + 1 }}"><input type="{{ $questionType === 'multiple_choice' ? 'radio' : 'checkbox' }}" wire:model="questionCorrectAnswers" value="{{ $option }}" aria-label="Mark option {{ $optionIndex + 1 }} correct"></div>@endforeach</div>
                    @elseif($questionType === 'true_false')
                        <div class="md:col-span-2 flex gap-5">@foreach(['True','False'] as $answer)<label class="flex items-center gap-2"><input type="radio" wire:model="questionCorrectAnswers" value="{{ $answer }}">{{ $answer }}</label>@endforeach</div>
                    @elseif(in_array($questionType, ['fill_blank', 'short_answer']))
                        <label class="md:col-span-2"><span class="text-xs font-bold uppercase text-slate-600">Accepted answers, separated by |</span><input wire:model="questionAcceptedAnswers" class="mt-1 w-full rounded-xl border-slate-300"></label>
                    @endif
                    <label class="md:col-span-2"><span class="text-xs font-bold uppercase text-slate-600">Explanation for review (optional)</span><textarea wire:model="questionExplanation" rows="2" class="mt-1 w-full rounded-xl border-slate-300"></textarea></label>
                    <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" wire:model="questionRequired"> Required</label>
                    <button type="button" wire:click="addQuestion" class="rounded-xl bg-indigo-700 px-4 py-2.5 text-sm font-bold text-white">Add question</button>
                </div>
            </div>
            <button type="button" wire:click="createAssignment" wire:loading.attr="disabled" class="mt-6 w-full rounded-2xl bg-slate-950 px-5 py-3 font-black text-white disabled:opacity-50">Publish assignment</button>
        </section>
    @endif

    <div class="grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(20rem,3fr)]">
        <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="grid gap-3 sm:grid-cols-[1fr_auto]"><input type="search" wire:model.live.debounce.300ms="search" class="rounded-xl border-slate-300" placeholder="Search assignments"><select wire:model.live="statusFilter" class="rounded-xl border-slate-300"><option value="all">All</option><option value="open">Open</option><option value="closed">Past due</option></select></div>
            <div class="mt-5 space-y-3">
                @forelse($assignments as $assignment)
                    <button type="button" wire:key="assignment-{{ $assignment->id }}" wire:click="selectAssignment({{ $assignment->id }})" class="w-full rounded-2xl border p-4 text-left transition {{ $selectedAssignmentId === $assignment->id ? 'border-indigo-400 bg-indigo-50' : 'border-slate-200 hover:border-slate-300' }}">
                        <div class="flex items-start justify-between gap-3"><div><p class="font-black text-slate-900">{{ $assignment->title }}</p><p class="mt-1 text-xs text-slate-500">{{ $assignment->myClass?->name }} · {{ $assignment->subject?->name ?? 'Class-wide' }}</p></div><span class="rounded-full px-2 py-1 text-[11px] font-bold {{ $assignment->due_at->isPast() ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">{{ $assignment->due_at->isPast() ? 'Past due' : 'Open' }}</span></div>
                        <p class="mt-3 text-xs text-slate-500">Due {{ $assignment->due_at->format('d M Y, g:i A') }} · {{ $assignment->questions_count }} question(s) · {{ $assignment->submissions_count }}/{{ $assignment->recipients_count }} submitted</p>
                    </button>
                @empty
                    <div class="rounded-2xl bg-slate-50 p-8 text-center text-sm text-slate-500">No assignments match this view.</div>
                @endforelse
            </div>
        </section>

        <aside class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            @if($selectedAssignment)
                <div class="flex items-start justify-between gap-3"><div><p class="text-xs font-black uppercase tracking-widest text-indigo-600">{{ $selectedAssignment->myClass?->name }} · {{ $selectedAssignment->subject?->name ?? 'Class-wide' }}</p><h2 class="mt-2 text-2xl font-black text-slate-900">{{ $selectedAssignment->title }}</h2><p class="mt-2 text-sm text-slate-500">Set by {{ $selectedAssignment->teacher?->name }} · Due {{ $selectedAssignment->due_at->format('d M Y, g:i A') }}</p></div>@if($canManage)<button type="button" wire:click="deleteAssignment({{ $selectedAssignment->id }})" wire:confirm="Archive this assignment?" class="text-red-600" aria-label="Archive assignment"><i class="fas fa-trash"></i></button>@endif</div>
                <div class="mt-5 whitespace-pre-line rounded-2xl bg-slate-50 p-4 text-sm leading-6 text-slate-700">{{ $selectedAssignment->instructions }}</div>
                @if($selectedAssignment->attachment_path)<button type="button" wire:click="downloadAssignment({{ $selectedAssignment->id }})" class="mt-3 text-sm font-bold text-indigo-700"><i class="fas fa-download mr-2"></i>{{ $selectedAssignment->attachment_name }}</button>@endif

                @if($isStudent)
                    <div class="mt-6 space-y-4 border-t border-slate-200 pt-5">
                        @foreach($selectedAssignment->questions as $question)
                            <div wire:key="student-question-{{ $question->id }}" class="rounded-2xl border border-slate-200 p-4"><p class="font-bold text-slate-900">{{ $question->position }}. {{ $question->prompt }} @if($question->is_required)<span class="text-red-600">*</span>@endif</p><p class="mt-1 text-xs text-slate-500">{{ $question->points + 0 }} mark(s)</p>
                                @if(in_array($question->question_type, ['multiple_choice','true_false']))<div class="mt-3 space-y-2">@foreach($question->options ?? [] as $option)<label class="flex items-center gap-2 text-sm"><input type="radio" wire:model="studentAnswers.{{ $question->id }}" value="{{ $option }}">{{ $option }}</label>@endforeach</div>
                                @elseif($question->question_type === 'multiple_select')<div class="mt-3 space-y-2">@foreach($question->options ?? [] as $option)<label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="studentAnswers.{{ $question->id }}" value="{{ $option }}">{{ $option }}</label>@endforeach</div>
                                @elseif($question->question_type === 'long_essay')<textarea wire:model="studentAnswers.{{ $question->id }}" rows="5" class="mt-3 w-full rounded-xl border-slate-300"></textarea>
                                @else<input wire:model="studentAnswers.{{ $question->id }}" class="mt-3 w-full rounded-xl border-slate-300">@endif
                                @error('studentAnswers.'.$question->id)<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                            </div>
                        @endforeach
                        <label><span class="text-sm font-bold text-slate-700">Additional response</span><textarea wire:model="submissionText" rows="4" class="mt-2 w-full rounded-xl border-slate-300"></textarea>@error('submissionText')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                        <label><span class="text-sm font-bold text-slate-700">Submission file (optional)</span><input type="file" wire:model="submissionFile" class="mt-2 block w-full rounded-xl border p-3 text-sm">@error('submissionFile')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                        <button type="button" wire:click="submitAssignment" wire:loading.attr="disabled" class="w-full rounded-xl bg-indigo-700 px-4 py-3 font-black text-white">Submit assignment</button>
                        @php $ownSubmission = $selectedAssignment->submissions->firstWhere('student_record_id', auth()->user()->studentRecord?->id); @endphp
                        @if($ownSubmission)<div class="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-800">Status: {{ str($ownSubmission->status)->replace('_',' ')->title() }}@if($ownSubmission->score !== null) · Score {{ $ownSubmission->score + 0 }}{{ $selectedAssignment->max_score ? '/'.($selectedAssignment->max_score + 0) : '' }}@endif @if($ownSubmission->feedback)<div class="mt-2">{{ $ownSubmission->feedback }}</div>@endif</div>@endif
                    </div>
                @elseif($canManage)
                    <div class="mt-6 border-t border-slate-200 pt-5"><h3 class="font-black text-slate-900">Submissions</h3><div class="mt-3 space-y-3">
                        @forelse($selectedAssignment->submissions as $submission)<div wire:key="submission-{{ $submission->id }}" class="rounded-2xl border border-slate-200 p-4"><div class="flex items-center justify-between gap-3"><div><p class="font-bold text-slate-900">{{ $submission->studentRecord?->user?->name }}</p><p class="text-xs text-slate-500">{{ str($submission->status)->replace('_',' ')->title() }} · {{ $submission->submitted_at?->format('d M Y, g:i A') }}</p></div><button type="button" wire:click="beginGrading({{ $submission->id }})" class="rounded-lg bg-slate-950 px-3 py-2 text-xs font-bold text-white">Grade</button></div>
                            @if($submission->answers->isNotEmpty())<div class="mt-3 space-y-2">@foreach($submission->answers as $answer)<div class="rounded-xl bg-slate-50 p-3"><p class="text-xs font-bold text-slate-600">Q{{ $answer->question?->position }}. {{ $answer->question?->prompt }}</p><p class="mt-1 text-sm">{{ implode(', ', $answer->answer ?? []) ?: 'No answer' }}</p>@if($answer->score !== null)<p class="mt-1 text-xs font-bold">{{ $answer->score + 0 }}/{{ $answer->question?->points + 0 }}</p>@endif</div>@endforeach</div>@endif
                            @if($submission->response_text)<p class="mt-3 whitespace-pre-line text-sm text-slate-600">{{ $submission->response_text }}</p>@endif @if($submission->attachment_path)<button type="button" wire:click="downloadSubmission({{ $submission->id }})" class="mt-2 text-xs font-bold text-indigo-700"><i class="fas fa-download mr-1"></i>{{ $submission->attachment_name }}</button>@endif
                            @if($gradingSubmissionId === $submission->id)<div class="mt-4 space-y-3 border-t pt-4">@foreach($submission->answers->filter(fn($answer) => !$answer->question?->isAutomaticallyMarked()) as $answer)<label class="block"><span class="text-xs font-bold">Q{{ $answer->question?->position }} score / {{ $answer->question?->points + 0 }}</span><input type="number" min="0" step="0.01" wire:model="manualAnswerScores.{{ $answer->id }}" class="mt-1 w-full rounded-xl border-slate-300"></label><textarea wire:model="manualAnswerFeedback.{{ $answer->id }}" rows="2" class="w-full rounded-xl border-slate-300" placeholder="Question feedback"></textarea>@endforeach @if($submission->answers->isEmpty())<input type="number" min="0" step="0.01" wire:model="gradeScore" class="w-full rounded-xl border-slate-300" placeholder="Total score">@endif<textarea wire:model="gradeFeedback" rows="3" class="w-full rounded-xl border-slate-300" placeholder="Overall feedback"></textarea><button type="button" wire:click="saveGrade" class="w-full rounded-xl bg-emerald-600 px-4 py-2.5 font-bold text-white">Save grade</button></div>@elseif($submission->graded_at)<p class="mt-3 rounded-xl bg-emerald-50 p-3 text-sm font-semibold text-emerald-800">Score {{ $submission->score + 0 }}{{ $selectedAssignment->max_score ? '/'.($selectedAssignment->max_score + 0) : '' }}{{ $submission->feedback ? ' · '.$submission->feedback : '' }}</p>@endif
                        </div>@empty<div class="rounded-xl bg-slate-50 p-5 text-center text-sm text-slate-500">No submissions yet.</div>@endforelse
                    </div></div>
                @elseif($isParent)
                    <div class="mt-6 border-t border-slate-200 pt-5"><h3 class="font-black text-slate-900">Children's progress</h3><div class="mt-3 space-y-2">@foreach($selectedAssignment->recipients->whereIn('id', $childRecords->keys()) as $child)@php $childSubmission = $selectedAssignment->submissions->firstWhere('student_record_id', $child->id); @endphp<div class="rounded-xl bg-slate-50 p-3"><p class="font-bold text-slate-800">{{ $child->user?->name }}</p><p class="mt-1 text-xs font-semibold {{ $childSubmission ? 'text-emerald-700' : 'text-amber-700' }}">{{ $childSubmission ? str($childSubmission->status)->replace('_',' ')->title() : 'Not submitted' }}@if($childSubmission?->score !== null) · {{ $childSubmission->score + 0 }}{{ $selectedAssignment->max_score ? '/'.($selectedAssignment->max_score + 0) : '' }}@endif</p></div>@endforeach</div></div>
                @endif
            @else
                <div class="py-20 text-center text-slate-500"><i class="fas fa-arrow-left text-3xl text-slate-300"></i><p class="mt-4 font-bold">Select an assignment</p></div>
            @endif
        </aside>
    </div>
</div>
