<div class="space-y-6">
    @if (session()->has('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
    @endif

    <section class="overflow-hidden rounded-2xl bg-slate-950 px-6 py-7 text-white shadow-sm">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-300">Academic workspace</p>
                <h1 class="mt-2 text-3xl font-black">Assignments</h1>
                <p class="mt-2 max-w-2xl text-sm text-slate-300">
                    @if ($isStudent) Review your work, submit answers and follow teacher feedback.
                    @elseif ($isParent) Follow assignments and submission progress for each child.
                    @else Publish class or subject work, review responses and record scores. @endif
                </p>
            </div>
            @if ($canManage)
                <button type="button" wire:click="toggleAssignmentForm" class="rounded-xl bg-red-600 px-5 py-3 text-sm font-bold text-white transition hover:bg-red-700">
                    <i class="fas fa-plus mr-2"></i>{{ $editingAssignmentId ? 'Cancel edit' : ($showCreate ? 'Close form' : 'New assignment') }}
                </button>
            @endif
        </div>
        <div class="mt-6 grid gap-3 sm:grid-cols-3">
            <div class="rounded-xl bg-white/10 p-4"><p class="text-xs text-slate-300">Visible assignments</p><p class="mt-1 text-2xl font-black">{{ $assignments->count() }}</p></div>
            <div class="rounded-xl bg-white/10 p-4"><p class="text-xs text-slate-300">Still open</p><p class="mt-1 text-2xl font-black">{{ $assignments->where('due_at', '>=', now())->count() }}</p></div>
            <div class="rounded-xl bg-white/10 p-4"><p class="text-xs text-slate-300">Submissions</p><p class="mt-1 text-2xl font-black">{{ $assignments->sum('submissions_count') }}</p></div>
        </div>
    </section>

    @if ($canManage && $showCreate)
        <section id="assignment-form" x-data x-on:assignment-editing.window="$nextTick(() => $el.scrollIntoView({ behavior: 'smooth', block: 'start' }))" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-5"><h2 class="text-xl font-bold text-slate-900">{{ $editingAssignmentId ? 'Edit assignment' : 'Publish an assignment' }}</h2><p class="mt-1 text-sm text-slate-500">{{ $editingAssignmentId ? 'Update the assignment details and questions.' : 'Choose the learning context, then assign the work to the whole class, one student, or a selected student group.' }}</p>@if($editingAssignmentId)<p class="mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800">Changes apply to existing recipients. Previously submitted answers remain recorded, but editing questions can change their answer review and grading.</p>@endif</div>
            <form wire:submit="saveAssignment" class="grid gap-5 md:grid-cols-2">
                <div class="md:col-span-2"><label class="mb-1.5 block text-sm font-semibold text-slate-700">Title</label><input wire:model="title" class="w-full rounded-xl border-slate-300 px-4 py-3 text-sm focus:border-red-500 focus:ring-red-500" placeholder="e.g. Algebra revision exercise">@error('title')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                @if(!$editingAssignmentId)
                <div><label class="mb-1.5 block text-sm font-semibold text-slate-700">Class</label><select wire:model.live="classId" class="w-full rounded-xl border-slate-300 px-4 py-3 text-sm focus:border-red-500 focus:ring-red-500"><option value="">Select class</option>@foreach($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach</select>@error('classId')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                <div><label class="mb-1.5 block text-sm font-semibold text-slate-700">Subject</label><select wire:model.live="subjectId" class="w-full rounded-xl border-slate-300 px-4 py-3 text-sm focus:border-red-500 focus:ring-red-500"><option value="">Class-wide assignment</option>@foreach($subjects as $subject)<option value="{{ $subject->id }}">{{ $subject->name }}</option>@endforeach</select>@error('subjectId')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                <div class="md:col-span-2 rounded-2xl border border-violet-200 bg-violet-50/60 p-5">
                    <div>
                        <h3 class="font-bold text-violet-950">Who should receive this assignment?</h3>
                        <p class="mt-1 text-xs leading-5 text-violet-700">Selected students receive the assignment privately. For a group assignment, each learner still submits their own work.</p>
                    </div>
                    <div class="mt-4 grid gap-3 sm:grid-cols-3">
                        @foreach(['class' => ['Whole class', 'All eligible students'], 'individual' => ['One student', 'Personalised assignment'], 'group' => ['Student group', 'Choose two or more']] as $value => $option)
                            <label class="cursor-pointer rounded-xl border p-3 transition {{ $audienceType === $value ? 'border-violet-500 bg-white ring-2 ring-violet-100' : 'border-violet-200 bg-white/70 hover:border-violet-300' }}">
                                <input type="radio" wire:model.live="audienceType" value="{{ $value }}" class="sr-only">
                                <span class="block text-sm font-bold text-slate-900">{{ $option[0] }}</span>
                                <span class="mt-1 block text-xs text-slate-500">{{ $option[1] }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('audienceType')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror

                    @if($classId && $audienceType === 'class')
                        <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                            <i class="fas fa-users mr-2"></i>{{ $eligibleStudentCount }} eligible {{ str('student')->plural($eligibleStudentCount) }} will receive this assignment.
                        </div>
                    @elseif($classId && in_array($audienceType, ['individual', 'group'], true))
                        <div class="mt-4 space-y-3">
                            @if($audienceType === 'group')
                                <div>
                                    <label class="mb-1.5 block text-sm font-semibold text-slate-700">Group name <span class="font-normal text-slate-400">(optional)</span></label>
                                    <input wire:model="audienceName" class="w-full rounded-xl border-violet-200 bg-white px-4 py-2.5 text-sm focus:border-violet-500 focus:ring-violet-500" placeholder="e.g. Reading support group">
                                    @error('audienceName')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                </div>
                            @endif
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <input wire:model.live.debounce.300ms="studentSearch" class="min-w-0 flex-1 rounded-xl border-violet-200 bg-white px-4 py-2.5 text-sm" placeholder="Search student name or admission number">
                                @if($audienceType === 'group')
                                    <div class="flex gap-2">
                                        <button type="button" wire:click="selectAllEligibleStudents" class="rounded-lg border border-violet-300 bg-white px-3 py-2 text-xs font-bold text-violet-700">Select all</button>
                                        @if($selectedStudentIds !== [])<button type="button" wire:click="clearSelectedStudents" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-bold text-slate-600">Clear</button>@endif
                                    </div>
                                @endif
                            </div>
                            <p class="text-xs font-semibold text-violet-800">{{ count($selectedStudentIds) }} selected {{ $audienceType === 'individual' ? '— select exactly one' : '— select at least two' }}</p>
                            @error('selectedStudentIds')<p class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                            <div class="max-h-64 space-y-2 overflow-y-auto pr-1">
                                @forelse($eligibleStudents as $student)
                                    @php $studentSelected = in_array((string) $student->id, array_map('strval', $selectedStudentIds), true); @endphp
                                    <button type="button" wire:key="assignment-recipient-{{ $student->id }}" wire:click="toggleStudentRecipient({{ $student->id }})" class="flex w-full items-center justify-between gap-3 rounded-xl border px-3 py-3 text-left transition {{ $studentSelected ? 'border-violet-400 bg-violet-100' : 'border-slate-200 bg-white hover:border-violet-300' }}">
                                        <span class="min-w-0"><span class="block truncate text-sm font-bold text-slate-900">{{ $student->user?->name }}</span><span class="mt-0.5 block text-xs text-slate-500">{{ $student->admission_number ?: 'No admission number' }}{{ $student->section?->name ? ' · '.$student->section->name : '' }}</span></span>
                                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full {{ $studentSelected ? 'bg-violet-700 text-white' : 'bg-slate-100 text-slate-400' }}"><i class="fas fa-{{ $studentSelected ? 'check' : 'plus' }} text-xs"></i></span>
                                    </button>
                                @empty
                                    <p class="rounded-xl border border-dashed border-violet-200 bg-white p-4 text-center text-sm text-slate-500">No eligible students match this class, subject, and search.</p>
                                @endforelse
                            </div>
                        </div>
                    @elseif(!$classId)
                        <p class="mt-4 rounded-xl border border-dashed border-violet-200 bg-white/70 px-4 py-3 text-sm text-violet-700">Select a class first to see eligible students.</p>
                    @endif
                </div>
                @else
                    <div class="md:col-span-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">The assignment's class, subject, and recipients stay unchanged while editing.</div>
                @endif
                <div><label class="mb-1.5 block text-sm font-semibold text-slate-700">Due date and time</label><input type="datetime-local" wire:model="dueAt" class="w-full rounded-xl border-slate-300 px-4 py-3 text-sm focus:border-red-500 focus:ring-red-500">@error('dueAt')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                <div><label class="mb-1.5 block text-sm font-semibold text-slate-700">Maximum score <span class="font-normal text-slate-400">(optional)</span></label><input type="number" min="0" step="0.01" wire:model="maxScore" class="w-full rounded-xl border-slate-300 px-4 py-3 text-sm focus:border-red-500 focus:ring-red-500" placeholder="100">@error('maxScore')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                <div class="md:col-span-2"><label class="mb-1.5 block text-sm font-semibold text-slate-700">Instructions</label><textarea rows="5" wire:model="instructions" class="w-full rounded-xl border-slate-300 px-4 py-3 text-sm focus:border-red-500 focus:ring-red-500" placeholder="Explain what students should complete and how to submit it."></textarea>@error('instructions')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                <div class="md:col-span-2"><label class="mb-1.5 block text-sm font-semibold text-slate-700">Supporting file <span class="font-normal text-slate-400">(optional, 10 MB)</span></label><input type="file" wire:model="assignmentFile" class="block w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:font-semibold">@error('assignmentFile')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                <div class="md:col-span-2 rounded-xl border border-sky-200 bg-sky-50 p-4">
                    <label class="flex cursor-pointer items-start gap-3">
                        <input type="checkbox" wire:model="notifyRecipients" class="mt-1 rounded border-sky-300 text-sky-700 focus:ring-sky-600">
                        <span>
                            <span class="block text-sm font-bold text-sky-950">Enable assignment email notifications</span>
                            <span class="mt-1 block text-xs leading-5 text-sky-800">Enabled by default. Turn this off to suppress publication, deadline, overdue, submission, and grading emails for this assignment.</span>
                        </span>
                    </label>
                </div>
                <div class="md:col-span-2 rounded-2xl border border-slate-200 bg-slate-50 p-5">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div><h3 class="font-bold text-slate-900">Structured questions</h3><p class="text-xs text-slate-500">Mix objective, short response and essay questions. Leave empty for a regular file or written assignment.</p></div>
                        <div class="flex flex-wrap items-center gap-2">@if($questions !== [])<span class="rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-700">{{ count($questions) }} questions · {{ collect($questions)->sum('points') + 0 }} marks</span>@endif @can('access classpilot')<button type="button" wire:click="$toggle('showAiGenerator')" class="rounded-xl border border-violet-200 bg-white px-3 py-2 text-xs font-black text-violet-700 shadow-sm hover:bg-violet-50"><i class="fas fa-wand-magic-sparkles mr-1.5"></i>{{ $showAiGenerator ? 'Hide AI' : 'Generate with AI' }}</button>@endcan</div>
                    </div>
                    @can('access classpilot')
                        @if($showAiGenerator)
                            <section class="mt-4 overflow-hidden rounded-2xl border border-violet-200 bg-white shadow-sm">
                                <div class="border-b border-violet-100 bg-violet-50 px-4 py-3"><h4 class="font-black text-violet-950">AI question generator</h4><p class="mt-1 text-xs text-violet-700">Enter a topic. The questions and model answers will remain editable drafts.</p></div>
                                <div class="space-y-4 p-4">
                                    <div class="grid gap-3 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
                                        <label><span class="mb-1 block text-xs font-bold text-slate-700">Topic</span><input wire:model="aiTopic" class="w-full rounded-xl border-slate-300 bg-white px-4 py-3 text-sm focus:border-violet-500 focus:ring-violet-500" placeholder="e.g. Fractions and equivalent fractions">@error('aiTopic')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>
                                        <button type="button" wire:click="generateQuestionsWithAi" wire:loading.attr="disabled" wire:target="generateQuestionsWithAi" @if($aiQuestionMode === 'replace' && $questions !== []) wire:confirm="Replace all current draft questions with a new AI-generated set?" @endif class="rounded-xl bg-violet-700 px-5 py-3 text-sm font-black text-white hover:bg-violet-800 disabled:cursor-wait disabled:opacity-60"><span wire:loading.remove wire:target="generateQuestionsWithAi"><i class="fas fa-wand-magic-sparkles mr-2"></i>Generate draft</span><span wire:loading wire:target="generateQuestionsWithAi"><i class="fas fa-spinner fa-spin mr-2"></i>Generating…</span></button>
                                    </div>
                                    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                                        <label><span class="mb-1 block text-xs font-bold text-slate-600">Number of questions</span><input type="number" min="1" max="20" wire:model="aiQuestionCount" class="w-full rounded-xl border-slate-300 text-sm">@error('aiQuestionCount')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>
                                        <label><span class="mb-1 block text-xs font-bold text-slate-600">Difficulty</span><select wire:model="aiDifficulty" class="w-full rounded-xl border-slate-300 text-sm"><option value="foundation">Foundation</option><option value="balanced">Balanced</option><option value="challenging">Challenging</option></select></label>
                                        <label><span class="mb-1 block text-xs font-bold text-slate-600">Format</span><select wire:model="aiQuestionFormat" class="w-full rounded-xl border-slate-300 text-sm"><option value="mixed">Mixed questions</option>@foreach($questionTypes as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></label>
                                        <label><span class="mb-1 block text-xs font-bold text-slate-600">Add generated questions</span><select wire:model="aiQuestionMode" class="w-full rounded-xl border-slate-300 text-sm"><option value="append">After current questions</option><option value="replace">Replace current questions</option></select></label>
                                    </div>
                                    @error('aiGeneration')<p class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700"><i class="fas fa-circle-exclamation mr-2"></i>{{ $message }}</p>@enderror
                                    @if($aiNotice)<p class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800"><i class="fas fa-circle-check mr-2"></i>{{ $aiNotice }}</p>@endif
                                    @if($aiQuestionMode === 'replace' && $questions !== [])<p class="text-xs font-semibold text-amber-700"><i class="fas fa-triangle-exclamation mr-1"></i>The next AI draft will replace {{ count($questions) }} current questions after confirmation.</p>@endif
                                </div>
                            </section>
                        @endif
                    @endcan
                    @error('questions')<p class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
                    @if($questions !== [])
                        <div class="mt-4 grid gap-3 lg:grid-cols-2">@foreach($questions as $index => $question)<article wire:key="draft-question-{{ $index }}" class="rounded-xl border {{ $editingQuestionIndex === $index ? 'border-violet-300 bg-violet-50 ring-2 ring-violet-100' : 'border-slate-200 bg-white' }} p-4"><div class="flex items-start justify-between gap-3"><span class="rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-black uppercase tracking-wide text-slate-600">Q{{ $index + 1 }} · {{ $questionTypes[$question['type']] }}</span><span class="text-xs font-black text-slate-500">{{ $question['points'] + 0 }} {{ ($question['points'] + 0) == 1 ? 'mark' : 'marks' }}</span></div><p class="mt-3 text-sm font-bold leading-6 text-slate-900">{{ $question['prompt'] }}</p>@if(($question['correct_answers'] ?? []) !== [])<div class="mt-3 rounded-lg bg-emerald-50 px-3 py-2"><p class="text-[11px] font-black uppercase tracking-wide text-emerald-700">Model answer</p><p class="mt-1 line-clamp-2 text-xs leading-5 text-emerald-900">{{ implode(', ', $question['correct_answers']) }}</p></div>@endif<div class="mt-3 flex justify-end gap-2 border-t border-slate-100 pt-3"><button type="button" wire:click="editQuestion({{ $index }})" class="rounded-lg border border-violet-200 px-3 py-1.5 text-xs font-bold text-violet-700 hover:bg-violet-50"><i class="fas fa-pen mr-1"></i>Edit</button><button type="button" wire:click="removeQuestion({{ $index }})" class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-bold text-red-700 hover:bg-red-50"><i class="fas fa-trash mr-1"></i>Remove</button></div></article>@endforeach</div>
                    @endif
                    <div
                        id="assignment-question-editor"
                        x-data
                        x-on:assignment-question-editing.window="
                            $nextTick(() => requestAnimationFrame(() => {
                                const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                                $el.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' });
                                window.setTimeout(
                                    () => $el.querySelector('[data-question-prompt]')?.focus({ preventScroll: true }),
                                    reduceMotion ? 0 : 400
                                );
                            }))
                        "
                        class="mt-5 grid scroll-mt-24 gap-4 rounded-2xl border p-4 md:grid-cols-2 {{ $editingQuestionIndex !== null ? 'border-violet-300 bg-violet-50/60 shadow-sm ring-2 ring-violet-100' : 'border-slate-200 bg-white' }}"
                    >
                        <div class="flex flex-wrap items-start justify-between gap-3 md:col-span-2">
                            <div>
                                <h4 class="font-semibold text-slate-900">{{ $editingQuestionIndex !== null ? 'Editing question '.($editingQuestionIndex + 1) : 'Add a question' }}</h4>
                                <p class="mt-1 text-sm text-slate-600">{{ $editingQuestionIndex !== null ? 'Update the fields below, then select Update question.' : 'Build the questions learners will answer.' }}</p>
                            </div>
                            @if($editingQuestionIndex !== null)
                                <span class="rounded-full bg-violet-100 px-3 py-1 text-xs font-semibold text-violet-700" aria-live="polite">Edit mode</span>
                            @endif
                        </div>
                        <div><label class="mb-1 block text-xs font-bold text-slate-600">Question type</label><select wire:model.live="questionType" class="w-full rounded-xl border-slate-300 text-sm">@foreach($questionTypes as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div>
                        <div><label class="mb-1 block text-xs font-bold text-slate-600">Marks</label><input type="number" min="0.01" step="0.01" wire:model="questionPoints" class="w-full rounded-xl border-slate-300 text-sm">@error('questionPoints')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                        <div class="md:col-span-2"><label class="mb-1 block text-xs font-bold text-slate-600">Question</label><textarea rows="3" wire:model="questionPrompt" data-question-prompt class="w-full rounded-xl border-slate-300 text-sm" placeholder="Enter the question students will answer"></textarea>@error('questionPrompt')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                        @if(in_array($questionType, ['multiple_choice', 'multiple_select'], true))
                            <div class="md:col-span-2"><label class="mb-2 block text-xs font-bold text-slate-600">Options and correct answer</label><div class="grid gap-2 sm:grid-cols-2">@foreach($questionOptions as $optionIndex => $option)<label class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white p-2"><input type="{{ $questionType === 'multiple_choice' ? 'radio' : 'checkbox' }}" wire:model="questionCorrectAnswers" value="{{ $option }}" @disabled(blank($option)) class="border-slate-300 text-red-600 focus:ring-red-500"><input wire:model.live.debounce.300ms="questionOptions.{{ $optionIndex }}" class="min-w-0 flex-1 border-0 p-1 text-sm focus:ring-0" placeholder="Option {{ $optionIndex + 1 }}"></label>@endforeach</div>@error('questionOptions')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror @error('questionCorrectAnswers')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                        @elseif($questionType === 'true_false')
                            <div><label class="mb-1 block text-xs font-bold text-slate-600">Correct answer</label><select wire:model="questionCorrectAnswers.0" class="w-full rounded-xl border-slate-300 text-sm"><option value="">Select answer</option><option value="True">True</option><option value="False">False</option></select>@error('questionCorrectAnswers')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                        @elseif(in_array($questionType, ['fill_blank', 'short_answer', 'long_essay'], true))
                            <div class="md:col-span-2"><label class="mb-1 block text-xs font-bold text-slate-600">{{ $questionType === 'long_essay' ? 'Model answer' : 'Accepted answer(s)' }} {{ in_array($questionType, ['short_answer', 'long_essay'], true) ? '(optional for manual marking)' : '' }}</label><input wire:model="questionAcceptedAnswers" class="w-full rounded-xl border-slate-300 text-sm" placeholder="{{ $questionType === 'long_essay' ? 'Enter a model answer' : 'Separate alternative answers with |' }}">@error('questionAcceptedAnswers')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                        @endif
                        <div class="md:col-span-2"><label class="mb-1 block text-xs font-bold text-slate-600">Answer explanation <span class="font-normal text-slate-400">(optional)</span></label><textarea rows="2" wire:model="questionExplanation" class="w-full rounded-xl border-slate-300 text-sm" placeholder="Shown with feedback after grading"></textarea></div>
                        <div class="flex items-center justify-between gap-3 md:col-span-2"><label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700"><input type="checkbox" wire:model="questionRequired" class="rounded border-slate-300 text-red-600">Required question</label><div class="flex gap-2">@if($editingQuestionIndex !== null)<button type="button" wire:click="cancelQuestionEdit" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-bold text-slate-700">Cancel edit</button>@endif<button type="button" wire:click="addQuestion" class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-bold text-white hover:bg-slate-800"><i class="fas fa-{{ $editingQuestionIndex !== null ? 'check' : 'plus' }} mr-2"></i>{{ $editingQuestionIndex !== null ? 'Update question' : 'Add question' }}</button></div></div>
                    </div>
                </div>
                <div class="md:col-span-2 flex justify-end gap-2"><button type="button" wire:click="toggleAssignmentForm" class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-bold text-slate-700">Cancel</button><button class="rounded-xl bg-red-600 px-6 py-3 text-sm font-bold text-white hover:bg-red-700" wire:loading.attr="disabled"><span wire:loading.remove wire:target="saveAssignment">{{ $editingAssignmentId ? 'Save changes' : 'Publish assignment' }}</span><span wire:loading wire:target="saveAssignment">{{ $editingAssignmentId ? 'Saving...' : 'Publishing...' }}</span></button></div>
            </form>
        </section>
    @endif

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(360px,0.8fr)]">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-col gap-3 sm:flex-row">
                <input wire:model.live.debounce.300ms="search" class="min-w-0 flex-1 rounded-xl border-slate-300 px-4 py-2.5 text-sm" placeholder="Search assignments">
                <select wire:model.live="statusFilter" class="rounded-xl border-slate-300 px-4 py-2.5 text-sm"><option value="all">All deadlines</option><option value="open">Open</option><option value="closed">Past due</option></select>
            </div>
            <div class="mt-5 space-y-3">
                @forelse($assignments as $assignment)
                    @php
                        $record = auth()->user()->studentRecord;
                        $ownSubmission = $record ? $assignment->submissions()->where('student_record_id', $record->id)->first() : null;
                        $pastDue = $assignment->due_at->isPast();
                    @endphp
                    <article wire:key="assignment-{{ $assignment->id }}" class="rounded-xl border p-4 transition {{ $selectedAssignmentId === $assignment->id ? 'border-red-300 bg-red-50/40' : 'border-slate-200 hover:border-slate-300' }}">
                        <button type="button" wire:click="selectAssignment({{ $assignment->id }})" class="w-full text-left">
                            <div class="flex items-start justify-between gap-4"><div><div class="flex flex-wrap gap-2"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">{{ $assignment->myClass?->name }}</span><span class="rounded-full bg-red-50 px-2.5 py-1 text-xs font-bold text-red-700">{{ $assignment->subject?->name ?? 'Class-wide' }}</span>@if($canManage && $assignment->audience_type === 'individual')<span class="rounded-full bg-violet-100 px-2.5 py-1 text-xs font-bold text-violet-700"><i class="fas fa-user mr-1"></i>Individual</span>@elseif($canManage && $assignment->audience_type === 'group')<span class="rounded-full bg-blue-100 px-2.5 py-1 text-xs font-bold text-blue-700"><i class="fas fa-user-group mr-1"></i>{{ $assignment->audience_name ?: 'Selected group' }}</span>@elseif($canManage)<span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-700"><i class="fas fa-users mr-1"></i>Whole class</span>@endif @if($isParent)<span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-bold text-blue-700">{{ $assignment->recipients->whereIn('id', $childRecords->keys())->pluck('user.name')->filter()->join(', ') }}</span>@endif</div><h3 class="mt-3 font-bold text-slate-900">{{ $assignment->title }}</h3><p class="mt-1 text-xs text-slate-500">Set by {{ $assignment->teacher?->name }} · {{ $assignment->published_at->format('d M Y') }}</p></div><span class="shrink-0 rounded-lg px-2.5 py-1 text-xs font-bold {{ $pastDue ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700' }}">{{ $pastDue ? 'Past due' : $assignment->due_at->diffForHumans() }}</span></div>
                            <div class="mt-4 flex flex-wrap items-center gap-4 text-xs text-slate-500"><span><i class="far fa-clock mr-1"></i>{{ $assignment->due_at->format('D, d M Y · g:i A') }}</span>@if($assignment->questions_count)<span><i class="fas fa-list-check mr-1"></i>{{ $assignment->questions_count }} questions</span>@endif @if($assignment->max_score)<span><i class="fas fa-star mr-1"></i>{{ $assignment->max_score + 0 }} marks</span>@endif @if($canManage)<span>{{ $assignment->submissions_count }}/{{ $assignment->recipients_count }} submitted</span>@elseif($ownSubmission)<span class="font-bold text-emerald-700">{{ str($ownSubmission->status)->replace('_', ' ')->title() }}</span>@endif</div>
                        </button>
                        @if($canManage)<div class="mt-3 flex justify-end gap-3 border-t border-slate-100 pt-3"><button type="button" wire:click="editAssignment({{ $assignment->id }})" class="text-xs font-semibold text-violet-700 hover:text-violet-900">Edit</button><button type="button" wire:click="deleteAssignment({{ $assignment->id }})" wire:confirm="Remove this assignment and all its submissions?" class="text-xs font-semibold text-red-600 hover:text-red-800">Remove</button></div>@endif
                    </article>
                @empty
                    <div class="py-14 text-center"><i class="fas fa-book-open text-4xl text-slate-300"></i><p class="mt-3 font-semibold text-slate-700">No assignments found</p><p class="mt-1 text-sm text-slate-500">New work will appear here when it is published.</p></div>
                @endforelse
            </div>
        </section>

        <aside class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:sticky xl:top-5 xl:self-start">
            @if($selectedAssignment)
                <div class="flex items-start justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-wide text-red-600">{{ $selectedAssignment->subject?->name ?? 'Class-wide' }}</p><h2 class="mt-1 text-xl font-black text-slate-900">{{ $selectedAssignment->title }}</h2></div><button wire:click="$set('selectedAssignmentId', null)" class="text-slate-400 hover:text-slate-700"><i class="fas fa-times"></i></button></div>
                <p class="mt-4 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $selectedAssignment->instructions }}</p>
                <div class="mt-4 rounded-xl bg-slate-50 p-4 text-sm"><p><span class="font-semibold">Due:</span> {{ $selectedAssignment->due_at->format('D, d M Y · g:i A') }}</p><p class="mt-1"><span class="font-semibold">Class:</span> {{ $selectedAssignment->myClass?->name }}</p>@if($canManage)<p class="mt-1"><span class="font-semibold">Audience:</span> {{ $selectedAssignment->audience_type === 'individual' ? 'Individual student' : ($selectedAssignment->audience_type === 'group' ? ($selectedAssignment->audience_name ?: 'Selected student group') : 'Whole class') }} · {{ $selectedAssignment->recipients->count() }} {{ str('student')->plural($selectedAssignment->recipients->count()) }}</p>@if($selectedAssignment->audience_type !== 'class')<p class="mt-1 text-xs text-slate-500">{{ $selectedAssignment->recipients->pluck('user.name')->filter()->join(', ') }}</p>@endif @endif @if($selectedAssignment->max_score)<p class="mt-1"><span class="font-semibold">Maximum score:</span> {{ $selectedAssignment->max_score + 0 }}</p>@endif</div>
                @if($selectedAssignment->attachment_path)<button wire:click="downloadAssignment({{ $selectedAssignment->id }})" class="mt-4 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50"><i class="fas fa-download mr-2"></i>{{ $selectedAssignment->attachment_name }}</button>@endif
                @if(!$isStudent && $selectedAssignment->questions->isNotEmpty())<div class="mt-5 space-y-2"><h3 class="font-bold text-slate-900">Questions</h3>@foreach($selectedAssignment->questions as $question)<div class="rounded-xl border border-slate-200 p-3"><p class="text-xs font-bold uppercase text-slate-500">{{ $loop->iteration }}. {{ $questionTypes[$question->question_type] }} · {{ $question->points + 0 }} marks</p><p class="mt-1 text-sm font-semibold text-slate-800">{{ $question->prompt }}</p>@if($canManage && $question->correct_answers)<p class="mt-2 text-xs text-emerald-700">Answer: {{ implode(', ', $question->correct_answers) }}</p>@endif</div>@endforeach</div>@endif

                @if($isStudent)
                    @php $submission = $selectedAssignment->submissions->firstWhere('student_record_id', auth()->user()->studentRecord?->id); @endphp
                    @if($submission)
                        <div class="mt-6 space-y-4 border-t border-slate-200 pt-5">
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                                <h3 class="font-bold text-emerald-900">Assignment submitted</h3>
                                <p class="mt-1 text-sm text-emerald-800">Your one attempt is complete. Review your responses below.</p>
                                @if($submission->graded_at)
                                    <p class="mt-3 font-bold text-emerald-900">Score: {{ $submission->score + 0 }}{{ $selectedAssignment->max_score ? '/'.($selectedAssignment->max_score + 0) : '' }}</p>
                                    @if($submission->feedback)<p class="mt-2 text-sm text-emerald-800">{{ $submission->feedback }}</p>@endif
                                @else
                                    <p class="mt-3 text-sm font-semibold text-blue-800">Your submission is awaiting teacher review.</p>
                                @endif
                            </div>
                            @if($submission->response_text)<div class="rounded-xl border border-slate-200 p-4"><p class="text-xs font-bold uppercase text-slate-500">Submitted response</p><p class="mt-2 whitespace-pre-line text-sm text-slate-800">{{ $submission->response_text }}</p></div>@endif
                            @if($submission->attachment_path)<button type="button" wire:click="downloadSubmission({{ $submission->id }})" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50"><i class="fas fa-paperclip mr-2"></i>{{ $submission->attachment_name }}</button>@endif
                            @foreach($selectedAssignment->questions as $question)
                                @php $questionAnswer = $submission->answers->firstWhere('assignment_question_id', $question->id); @endphp
                                <div class="rounded-xl border border-slate-200 p-4">
                                    <p class="text-xs font-bold uppercase text-slate-500">Question {{ $loop->iteration }} · {{ $questionTypes[$question->question_type] }} · {{ $question->points + 0 }} marks</p>
                                    <p class="mt-2 text-sm font-semibold text-slate-900">{{ $question->prompt }}</p>
                                    <p class="mt-3 whitespace-pre-line text-sm text-slate-700"><span class="font-semibold">Your answer:</span> {{ implode(', ', $questionAnswer?->answer ?? []) ?: 'No answer submitted' }}</p>
                                    @if($question->isAutomaticallyMarked())
                                        <p class="mt-2 text-sm font-bold {{ $questionAnswer?->is_correct ? 'text-emerald-700' : 'text-red-700' }}">{{ $questionAnswer?->is_correct ? 'Correct' : 'Incorrect' }}</p>
                                        <p class="mt-1 text-sm text-slate-700"><span class="font-semibold">Correct answer:</span> {{ implode(', ', $question->correct_answers ?? []) ?: 'No model answer provided' }}</p>
                                        @if($question->explanation)<p class="mt-2 text-sm text-slate-600"><span class="font-semibold">Explanation:</span> {{ $question->explanation }}</p>@endif
                                    @elseif($questionAnswer?->score !== null)
                                        <p class="mt-2 text-sm font-semibold text-slate-700">Score: {{ $questionAnswer->score + 0 }}/{{ $question->points + 0 }}</p>
                                        @if($questionAnswer->feedback)<p class="mt-1 text-sm text-slate-600">{{ $questionAnswer->feedback }}</p>@endif
                                    @else
                                        <p class="mt-2 text-sm text-blue-700">Awaiting teacher review.</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                    <form wire:submit="submitAssignment" class="mt-6 border-t border-slate-200 pt-5"><h3 class="font-bold text-slate-900">{{ $submission ? 'Update your submission' : 'Submit your work' }}</h3>
                        @if($selectedAssignment->questions->isNotEmpty())<div class="mt-4 space-y-5">@foreach($selectedAssignment->questions as $question)<div class="rounded-xl border border-slate-200 p-4"><p class="text-xs font-bold uppercase text-slate-500">Question {{ $loop->iteration }} · {{ $questionTypes[$question->question_type] }} · {{ $question->points + 0 }} marks</p><p class="mt-2 text-sm font-semibold leading-6 text-slate-900">{{ $question->prompt }} @if(!$question->is_required)<span class="text-xs font-normal text-slate-400">(optional)</span>@endif</p><div class="mt-3">@if(in_array($question->question_type, ['multiple_choice', 'true_false'], true))<div class="space-y-2">@foreach($question->options as $option)<label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 p-3 text-sm hover:bg-slate-50"><input type="radio" wire:model="studentAnswers.{{ $question->id }}" value="{{ $option }}" class="text-red-600 focus:ring-red-500">{{ $option }}</label>@endforeach</div>@elseif($question->question_type === 'multiple_select')<div class="space-y-2">@foreach($question->options as $option)<label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 p-3 text-sm hover:bg-slate-50"><input type="checkbox" wire:model="studentAnswers.{{ $question->id }}" value="{{ $option }}" class="rounded text-red-600 focus:ring-red-500">{{ $option }}</label>@endforeach</div>@elseif($question->question_type === 'long_essay')<textarea rows="7" wire:model="studentAnswers.{{ $question->id }}" class="w-full rounded-xl border-slate-300 text-sm" placeholder="Write your essay"></textarea>@else<input wire:model="studentAnswers.{{ $question->id }}" class="w-full rounded-xl border-slate-300 text-sm" placeholder="Enter your answer">@endif @error('studentAnswers.'.$question->id)<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div></div>@endforeach</div>@endif
                        <textarea rows="4" wire:model="submissionText" class="mt-3 w-full rounded-xl border-slate-300 px-4 py-3 text-sm" placeholder="{{ $selectedAssignment->questions->isNotEmpty() ? 'Optional note for your teacher' : 'Write your answer or a note about the attached work.' }}"></textarea>@error('submissionText')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror<input type="file" wire:model="submissionFile" class="mt-3 block w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">@error('submissionFile')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror @if($submission?->attachment_path)<button type="button" wire:click="downloadSubmission({{ $submission->id }})" class="mt-2 text-xs font-semibold text-blue-700"><i class="fas fa-paperclip mr-1"></i>{{ $submission->attachment_name }}</button>@endif<button class="mt-4 w-full rounded-xl bg-red-600 px-5 py-3 text-sm font-bold text-white hover:bg-red-700">{{ $submission ? 'Resubmit work' : 'Submit assignment' }}</button>@if($submission?->graded_at)<div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4"><p class="font-bold text-emerald-800">Score: {{ $submission->score + 0 }}{{ $selectedAssignment->max_score ? '/'.($selectedAssignment->max_score + 0) : '' }}</p>@if($submission->feedback)<p class="mt-2 text-sm text-emerald-800">{{ $submission->feedback }}</p>@endif</div>@endif</form>
                    @endif
                @elseif($canManage)
                    @php
                        $recipientCount = $selectedAssignment->recipients->count();
                        $submittedCount = $selectedAssignment->submissions->count();
                        $gradedCount = $selectedAssignment->submissions->filter(fn ($submission) => $submission->graded_at)->count();
                        $reviewCount = $submittedCount - $gradedCount;
                        $notSubmittedCount = max(0, $recipientCount - $submittedCount);
                        $completionPercent = $recipientCount > 0 ? min(100, (int) round($submittedCount / $recipientCount * 100)) : 0;
                    @endphp

                    @if($gradingSubmissionId)
                        @php $gradingSubmission = $selectedAssignment->submissions->firstWhere('id', $gradingSubmissionId); @endphp
                        @if($gradingSubmission)
                            @php $hasManualAnswers = $gradingSubmission->answers->contains(fn ($answer) => ! $answer->question?->isAutomaticallyMarked()); @endphp
                            <section class="mt-6 rounded-2xl border border-blue-200 bg-blue-50 p-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-wide text-blue-700">Submission review</p>
                                        <h3 class="mt-1 font-black text-blue-950">{{ $gradingSubmission->studentRecord?->user?->name }}</h3>
                                        <p class="mt-1 text-xs text-blue-700">Submitted {{ $gradingSubmission->submitted_at?->format('d M Y · g:i A') }}</p>
                                    </div>
                                    <button type="button" wire:click="$set('gradingSubmissionId', null)" aria-label="Close submission review" class="rounded-lg p-1 text-blue-600 hover:bg-blue-100"><i class="fas fa-times"></i></button>
                                </div>

                                @if($gradingSubmission->answers->isNotEmpty())
                                    <div class="mt-4 space-y-3">
                                        @foreach($gradingSubmission->answers as $answer)
                                            <article class="rounded-xl border border-blue-100 bg-white p-3">
                                                <p class="text-xs font-bold text-slate-500">Question {{ $answer->question?->position }} · {{ $answer->question?->points + 0 }} marks</p>
                                                <p class="mt-1 text-sm font-semibold text-slate-800">{{ $answer->question?->prompt }}</p>
                                                <p class="mt-2 whitespace-pre-line text-sm text-slate-700"><span class="font-semibold">Answer:</span> {{ implode(', ', $answer->answer ?? []) ?: 'No answer' }}</p>
                                                @if($answer->question?->isAutomaticallyMarked())
                                                    @if($answer->score !== null)
                                                        <p class="mt-2 text-xs font-bold {{ $answer->is_correct ? 'text-emerald-700' : 'text-amber-700' }}">{{ $answer->is_correct ? 'Correct' : 'Incorrect' }} · {{ $answer->score + 0 }}/{{ $answer->question->points + 0 }}</p>
                                                    @else
                                                        <p class="mt-2 text-xs font-bold text-amber-700">No automatic score was recorded for this answer.</p>
                                                    @endif
                                                    <p class="mt-1 text-xs text-slate-600"><span class="font-semibold">Correct answer:</span> {{ implode(', ', $answer->question->correct_answers ?? []) ?: 'No model answer' }}</p>
                                                @else
                                                    <div class="mt-3 grid gap-2 sm:grid-cols-[100px_1fr]">
                                                        <input type="number" min="0" max="{{ $answer->question?->points }}" step="0.01" wire:model="manualAnswerScores.{{ $answer->id }}" class="rounded-lg border-slate-300 text-sm" placeholder="Score">
                                                        <input wire:model="manualAnswerFeedback.{{ $answer->id }}" class="rounded-lg border-slate-300 text-sm" placeholder="Question feedback (optional)">
                                                    </div>
                                                    @error('manualAnswerScores.'.$answer->id)<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                                @endif
                                            </article>
                                        @endforeach
                                    </div>
                                @else
                                    @if($gradingSubmission->response_text)<p class="mt-4 whitespace-pre-line rounded-xl bg-white p-3 text-sm text-slate-700">{{ $gradingSubmission->response_text }}</p>@endif
                                    @if($gradingSubmission->attachment_path)<button type="button" wire:click="downloadSubmission({{ $gradingSubmission->id }})" class="mt-3 text-sm font-bold text-blue-700"><i class="fas fa-download mr-1"></i>{{ $gradingSubmission->attachment_name }}</button>@endif
                                    <label class="mt-4 block text-xs font-bold text-slate-700">Score</label>
                                    <input type="number" min="0" step="0.01" max="{{ $selectedAssignment->max_score }}" wire:model="gradeScore" class="mt-1 w-full rounded-lg border-slate-300 text-sm" placeholder="{{ $selectedAssignment->max_score ? 'Out of '.$selectedAssignment->max_score : 'Enter score' }}">
                                    @error('gradeScore')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                @endif

                                @if($gradingSubmission->answers->isEmpty() || $hasManualAnswers)
                                    <label class="mt-4 block text-xs font-bold text-slate-700">Overall feedback</label>
                                    <textarea rows="3" wire:model="gradeFeedback" class="mt-1 w-full rounded-xl border-slate-300 text-sm" placeholder="Feedback for the student"></textarea>
                                    <button type="button" wire:click="saveGrade" class="mt-3 w-full rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white">Save grade</button>
                                @endif
                            </section>
                        @endif
                    @endif

                    <section class="mt-6 border-t border-slate-200 pt-5">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wide text-red-600">Class progress</p>
                                <h3 class="mt-1 text-lg font-black text-slate-900">Submission overview</h3>
                            </div>
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-black text-slate-700">{{ $submittedCount }}/{{ $recipientCount }}</span>
                        </div>
                        <div class="mt-4 h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-label="Assignment completion" aria-valuenow="{{ $completionPercent }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="h-full rounded-full bg-red-600 transition-all" style="width: {{ $completionPercent }}%"></div>
                        </div>
                        <p class="mt-2 text-xs text-slate-500">{{ $completionPercent }}% completed</p>

                        <div class="mt-4 grid grid-cols-2 gap-2">
                            <div class="rounded-xl border border-slate-200 bg-white p-3"><p class="text-xs font-semibold text-slate-500">Submitted</p><p class="mt-1 text-xl font-black text-slate-900">{{ $submittedCount }}</p></div>
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3"><p class="text-xs font-semibold text-emerald-700">Graded</p><p class="mt-1 text-xl font-black text-emerald-900">{{ $gradedCount }}</p></div>
                            <div class="rounded-xl border border-amber-200 bg-amber-50 p-3"><p class="text-xs font-semibold text-amber-700">Needs review</p><p class="mt-1 text-xl font-black text-amber-900">{{ $reviewCount }}</p></div>
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3"><p class="text-xs font-semibold text-slate-500">Not submitted</p><p class="mt-1 text-xl font-black text-slate-700">{{ $notSubmittedCount }}</p></div>
                        </div>

                        <div class="mt-6 flex items-center justify-between gap-3">
                            <div>
                                <h4 class="font-bold text-slate-900">Completed work</h4>
                                <p class="mt-1 text-xs text-slate-500">Scores are summarized below. Open a learner to review their answers.</p>
                            </div>
                            <span class="text-xs font-semibold text-slate-500">{{ $submittedCount }} {{ str('submission')->plural($submittedCount) }}</span>
                        </div>
                        <div class="mt-3 space-y-2">
                            @forelse($selectedAssignment->submissions->sortByDesc('submitted_at') as $submission)
                                @php $isReviewing = $gradingSubmissionId === $submission->id; @endphp
                                <article wire:key="submission-{{ $submission->id }}" class="rounded-xl border {{ $isReviewing ? 'border-blue-300 bg-blue-50/50 ring-1 ring-blue-100' : 'border-slate-200 bg-white' }} p-3">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-slate-100 text-sm font-black text-slate-600">{{ str($submission->studentRecord?->user?->name ?? '?')->substr(0, 1)->upper() }}</span>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-bold text-slate-900">{{ $submission->studentRecord?->user?->name ?? 'Unknown student' }}</p>
                                            <p class="mt-0.5 text-xs text-slate-500">{{ $submission->submitted_at?->format('d M Y · g:i A') }}</p>
                                        </div>
                                        @if($submission->graded_at)
                                            <span class="shrink-0 rounded-lg bg-emerald-100 px-2 py-1 text-xs font-black text-emerald-800">{{ $submission->score !== null ? $submission->score + 0 : '—' }}{{ $selectedAssignment->max_score ? '/'.($selectedAssignment->max_score + 0) : '' }}</span>
                                        @else
                                            <span class="shrink-0 rounded-lg bg-amber-100 px-2 py-1 text-xs font-bold text-amber-800">Needs review</span>
                                        @endif
                                    </div>
                                    <button type="button" wire:click="beginGrading({{ $submission->id }})" class="mt-3 w-full rounded-lg {{ $isReviewing ? 'bg-blue-700' : 'bg-slate-900' }} px-3 py-2 text-xs font-bold text-white hover:opacity-90">
                                        {{ $isReviewing ? 'Viewing answers' : ($submission->graded_at ? 'View answers' : 'Review answers and grade') }}
                                    </button>
                                </article>
                            @empty
                                <div class="rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center">
                                    <i class="fas fa-inbox text-2xl text-slate-300"></i>
                                    <p class="mt-2 text-sm font-semibold text-slate-700">No submissions yet</p>
                                    <p class="mt-1 text-xs text-slate-500">Submitted work and scores will appear here.</p>
                                </div>
                            @endforelse
                        </div>
                        @if($notSubmittedCount > 0)<p class="mt-3 text-xs text-slate-500">{{ $notSubmittedCount }} assigned {{ str('student')->plural($notSubmittedCount) }} {{ $notSubmittedCount === 1 ? 'has' : 'have' }} not submitted yet.</p>@endif
                    </section>
                @elseif($isParent)
                    <div class="mt-6 border-t border-slate-200 pt-5"><h3 class="font-bold text-slate-900">Children's progress</h3><div class="mt-3 space-y-2">@foreach($selectedAssignment->recipients->whereIn('id', $childRecords->keys()) as $child)<div class="rounded-xl bg-slate-50 p-3"><p class="text-sm font-bold text-slate-800">{{ $child->user?->name }}</p>@php $childSubmission = $selectedAssignment->submissions->firstWhere('student_record_id', $child->id); @endphp @if($childSubmission)<p class="mt-1 text-xs font-semibold text-emerald-700">{{ ucfirst($childSubmission->status) }} {{ $childSubmission->submitted_at?->format('d M Y') }}</p>@if($childSubmission->graded_at)<p class="mt-1 text-xs text-slate-600">Score: {{ $childSubmission->score + 0 }}{{ $selectedAssignment->max_score ? '/'.($selectedAssignment->max_score + 0) : '' }}</p>@endif @else<p class="mt-1 text-xs font-semibold text-amber-700">Not submitted</p>@endif</div>@endforeach</div></div>
                @endif
            @else
                <div class="py-16 text-center"><div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400"><i class="fas fa-arrow-left"></i></div><p class="mt-4 font-semibold text-slate-700">Select an assignment</p><p class="mt-1 text-sm text-slate-500">Details and available actions will appear here.</p></div>
            @endif
        </aside>
    </div>
</div>
