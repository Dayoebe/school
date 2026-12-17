<?php

namespace App\Services\ClassPilot;

use App\Services\ClassPilot\Exceptions\ClassPilotException;
use Illuminate\Support\Facades\Validator;

class ResponseValidator
{
    public function validate(string $feature, array $response): array
    {
        if ($feature === 'assignment_questions') {
            $response = $this->normalizeAssignmentQuestions($response);
        }

        $rules = match ($feature) {
            'lesson' => ['title' => 'required|string|max:200', 'summary' => 'required|string', 'objectives' => 'required|array|min:1', 'sections' => 'required|array|min:1'],
            'assessment' => ['title' => 'required|string|max:200', 'instructions' => 'required|string', 'questions' => 'required|array|min:1', 'questions.*.prompt' => 'required|string', 'questions.*.marks' => 'required|integer|min:1|max:100', 'total_marks' => 'required|integer|min:1'],
            'assignment_questions' => [
                'instructions' => 'required|string|max:20000',
                'questions' => 'required|array|min:1|max:20',
                'questions.*.type' => 'required|in:multiple_choice,multiple_select,true_false,fill_blank,short_answer,long_essay',
                'questions.*.prompt' => 'required|string|max:10000',
                'questions.*.options' => 'present|nullable|array|max:8',
                'questions.*.options.*' => 'string|max:500',
                'questions.*.correct_answers' => 'required|array|min:1|max:8',
                'questions.*.correct_answers.*' => 'required|string|max:10000',
                'questions.*.points' => 'required|numeric|min:0.01|max:100',
                'questions.*.explanation' => 'required|string|max:10000',
                'questions.*.is_required' => 'required|boolean',
            ],
            'practice' => ['title' => 'required|string|max:200', 'questions' => 'required|array|min:1', 'questions.*.prompt' => 'required|string', 'questions.*.answer' => 'required|string', 'questions.*.explanation' => 'required|string'],
            'syllabus' => [
                'description' => 'required|string|max:5000',
                'overview' => 'required|string|max:10000',
                'aims' => 'required|string|max:10000',
                'learning_outcomes' => 'required|string|max:15000',
                'scope_and_sequence' => 'required|string|max:30000',
                'prerequisites' => 'present|nullable|string|max:5000',
                'teaching_methodology' => 'required|string|max:10000',
                'assessment_plan' => 'required|string|max:10000',
                'learning_resources' => 'required|string|max:10000',
                'differentiation' => 'present|nullable|string|max:10000',
                'cross_curricular_links' => 'present|nullable|string|max:10000',
                'homework_policy' => 'present|nullable|string|max:5000',
                'references' => 'present|nullable|string|max:10000',
            ],
            'scheme' => [
                'aim' => 'required|string|max:5000',
                'objectives' => 'required|string|max:10000',
                'teaching_approach' => 'required|string|max:5000',
                'assessment_strategy' => 'required|string|max:5000',
                'resources' => 'required|string|max:5000',
                'learner_support' => 'required|string|max:5000',
            ],
            'scheme_topic' => [
                'aim' => 'required|string|max:5000',
                'objectives' => 'required|string|max:10000',
                'content_outline' => 'required|string|max:10000',
                'teacher_activities' => 'required|string|max:10000',
                'learner_activities' => 'required|string|max:10000',
                'resources' => 'required|string|max:5000',
                'assessment' => 'required|string|max:5000',
                'homework' => 'required|string|max:5000',
            ],
            'club_profile' => [
                'category' => 'required|string|max:80',
                'description' => 'required|string|max:5000',
            ],
            'club_activity' => [
                'description' => 'required|string|max:5000',
            ],
            'club_term_plan' => [
                'objectives' => 'required|string|max:10000',
                'strengths' => 'required|string|max:5000',
                'focus_areas' => 'required|string|max:5000',
                'resources_needed' => 'required|string|max:5000',
                'success_indicators' => 'required|string|max:5000',
            ],
            'club_agenda' => [
                'agenda' => 'required|string|max:10000',
            ],
            'student_recognition_reason' => [
                'reason' => 'required|string|min:20|max:1200',
            ],
            'student_recognition_message' => [
                'message' => 'required|string|min:10|max:500',
            ],
            'personalised_tutor' => [
                'answer' => 'required|string|max:30000', 'hints' => 'required|array|max:8', 'hints.*' => 'string|max:3000',
                'example' => 'nullable|string|max:10000', 'practice_question' => 'nullable|string|max:5000', 'suggested_next_steps' => 'nullable|array|max:8',
            ],
            'personalised_teacher_resource' => [
                'title' => 'required|string|max:200', 'resource_type' => 'required|in:lesson_notes,worksheet,quiz,differentiated_exercises,teaching_activity,examples,progress_report_draft',
                'summary' => 'required|string|max:10000', 'objectives' => 'required|array|min:1|max:20', 'content' => 'required|array|min:1|max:30',
                'content.*.heading' => 'required|string|max:500', 'content.*.body' => 'required|string|max:20000',
                'activities' => 'present|array|max:20', 'questions' => 'present|array|max:30', 'adaptations' => 'present|array|max:20', 'teacher_review_notes' => 'present|array|max:20',
            ],
            'personalised_progress_advice' => [
                'summary' => 'required|string|max:10000', 'patterns' => 'required|array|max:20', 'priority_objectives' => 'required|array|max:20',
                'recommendations' => 'required|array|min:1|max:20', 'suggested_activities' => 'required|array|max:20', 'cautions' => 'required|array|min:1|max:20',
            ],
            default => ['answer' => 'required|string|max:30000', 'suggested_next_steps' => 'nullable|array'],
        };

        $validator = Validator::make($response, $rules);
        if ($validator->fails()) {
            if ($feature === 'assignment_questions') {
                $failedFields = array_keys($validator->failed());
                $message = collect($failedFields)->contains(fn ($field) => str_contains($field, 'correct_answers'))
                    ? 'The AI response was missing a usable answer for one or more questions. Nothing was changed; please regenerate.'
                    : (collect($failedFields)->contains(fn ($field) => str_contains($field, 'prompt'))
                        ? 'The AI response was missing question text. Nothing was changed; please regenerate.'
                        : 'The AI response did not contain a complete set of assignment questions. Nothing was changed; please regenerate.');
                throw new ClassPilotException($message);
            }

            throw new ClassPilotException('The AI response was incomplete or malformed. Nothing was saved; please regenerate it.');
        }

        if ($feature === 'assessment') {
            $sum = collect($response['questions'])->sum(fn ($question) => (int) ($question['marks'] ?? 0));
            if ($sum !== (int) $response['total_marks']) {
                throw new ClassPilotException('The generated question marks do not match the stated total. Nothing was saved.');
            }
        }

        if ($feature === 'assignment_questions') {
            foreach ($response['questions'] as $question) {
                $type = $question['type'];
                $options = collect($question['options'] ?? [])->map(fn ($option) => trim((string) $option))->filter()->values();
                $answers = collect($question['correct_answers'] ?? [])->map(fn ($answer) => trim((string) $answer))->filter()->values();

                if (in_array($type, ['multiple_choice', 'multiple_select'], true)) {
                    $validAnswers = $answers->filter(fn ($answer) => $options->containsStrict($answer));
                    if ($options->count() < 2 || $validAnswers->count() !== $answers->count() || ($type === 'multiple_choice' && $answers->count() !== 1)) {
                        throw new ClassPilotException('The AI response contained invalid question options or answers. Nothing was saved; please regenerate it.');
                    }
                }

                if ($type === 'true_false' && ($answers->count() !== 1 || ! in_array($answers->first(), ['True', 'False'], true))) {
                    throw new ClassPilotException('The AI response contained an invalid true-or-false answer. Nothing was saved; please regenerate it.');
                }
            }
        }

        return $response;
    }

    private function normalizeAssignmentQuestions(array $response): array
    {
        $questions = $response['questions'] ?? $response['items'] ?? [];
        if (is_array($questions) && $questions !== [] && ! array_is_list($questions)) {
            $questions = [$questions];
        }

        $normalized = collect(is_array($questions) ? $questions : [])->filter(fn ($question) => is_array($question))->map(function (array $question): array {
            $type = str_replace(['-', ' '], '_', mb_strtolower(trim((string) ($question['type'] ?? $question['question_type'] ?? 'short_answer'))));
            $type = match ($type) {
                'mcq', 'multiplechoice' => 'multiple_choice',
                'multiple_answer', 'multiple_answers', 'checkbox' => 'multiple_select',
                'true_or_false', 'truefalse' => 'true_false',
                'fill_in_blank', 'fill_in_the_blank', 'fillblank' => 'fill_blank',
                'essay', 'structured', 'higher_order', 'practical' => 'long_essay',
                default => $type,
            };

            $rawOptions = $question['options'] ?? $question['choices'] ?? [];
            $optionLabels = is_array($rawOptions) && ! array_is_list($rawOptions) ? $rawOptions : [];
            $options = collect(is_array($rawOptions) ? array_values($rawOptions) : [])->map(fn ($option) => trim((string) $option))->filter()->unique()->values();
            if ($type === 'true_false') {
                $options = collect(['True', 'False']);
            } elseif (! in_array($type, ['multiple_choice', 'multiple_select'], true)) {
                $options = collect();
            }

            $rawAnswers = $question['correct_answers'] ?? $question['answers'] ?? $question['correct_answer'] ?? $question['answer'] ?? $question['model_answer'] ?? $question['marking_guide'] ?? [];
            $answers = collect(is_array($rawAnswers) ? $rawAnswers : [$rawAnswers])
                ->flatten()->map(fn ($answer) => trim((string) $answer))->filter()->values();

            if (in_array($type, ['multiple_choice', 'multiple_select'], true)) {
                $answers = $answers->map(function (string $answer) use ($options, $optionLabels): string {
                    if (array_key_exists($answer, $optionLabels)) {
                        return trim((string) $optionLabels[$answer]);
                    }
                    $withoutLabel = preg_replace('/^[A-H][.):-]\s*/i', '', $answer) ?? $answer;
                    $exact = $options->first(fn ($option) => mb_strtolower($option) === mb_strtolower($answer)
                        || mb_strtolower($option) === mb_strtolower($withoutLabel));
                    if ($exact !== null) {
                        return $exact;
                    }
                    if (preg_match('/^[A-H]$/i', $answer) === 1) {
                        return (string) ($options->get(ord(strtoupper($answer)) - ord('A')) ?? $answer);
                    }

                    return $answer;
                })->unique()->values();
            } elseif ($type === 'true_false') {
                $answers = $answers->map(fn ($answer) => match (mb_strtolower($answer)) {
                    'true', 'yes', '1' => 'True',
                    'false', 'no', '0' => 'False',
                    default => $answer,
                })->unique()->values();
            }

            $explanation = trim((string) ($question['explanation'] ?? $question['rationale'] ?? ''));
            if ($explanation === '' && $answers->isNotEmpty()) {
                $explanation = 'Use the model answer as the marking reference.';
            }

            return [
                'type' => $type,
                'prompt' => trim((string) ($question['prompt'] ?? $question['question'] ?? $question['text'] ?? '')),
                'options' => $options->isEmpty() ? null : $options->all(),
                'correct_answers' => $answers->all(),
                'points' => $question['points'] ?? $question['marks'] ?? $question['score'] ?? 1,
                'explanation' => $explanation,
                'is_required' => array_key_exists('is_required', $question)
                    ? filter_var($question['is_required'], FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? true
                    : true,
            ];
        })->values()->all();

        return [
            'instructions' => trim((string) ($response['instructions'] ?? $response['instruction'] ?? 'Answer all questions. Show your working where appropriate.')),
            'questions' => $normalized,
        ];
    }
}
