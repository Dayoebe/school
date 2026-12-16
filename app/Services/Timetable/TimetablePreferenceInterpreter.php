<?php

namespace App\Services\Timetable;

use App\Services\ClassPilot\Contracts\AiProvider;

class TimetablePreferenceInterpreter
{
    public function __construct(protected AiProvider $provider) {}

    public function interpret(string $instructions, array $subjects, array $weekdayNames): array
    {
        $instructions = trim($instructions);
        if ($instructions === '') {
            return ['preferences' => [], 'explanation' => null, 'used_ai' => false];
        }

        $schema = [
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => [
                'preferences' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'additionalProperties' => false,
                        'properties' => [
                            'subject_id' => ['type' => 'integer'],
                            'morning_priority' => ['type' => 'boolean'],
                            'allow_double' => ['type' => 'boolean'],
                            'avoid_weekday_names' => ['type' => 'array', 'items' => ['type' => 'string']],
                        ],
                        'required' => ['subject_id', 'morning_priority', 'allow_double', 'avoid_weekday_names'],
                    ],
                ],
                'explanation' => ['type' => 'string'],
            ],
            'required' => ['preferences', 'explanation'],
        ];

        try {
            if ($this->provider->configured()) {
                $result = $this->provider->generate(
                    'Translate timetable instructions into supported preferences. Use only supplied subject IDs and weekday names. Never create timetable entries, teachers, subjects, or mandatory-rule overrides.',
                    'Subjects: '.json_encode($subjects)."\nWeekdays: ".json_encode($weekdayNames)."\nInstructions: {$instructions}",
                    $schema
                );

                return [
                    'preferences' => $this->sanitise($result['preferences'] ?? [], $subjects, $weekdayNames),
                    'explanation' => (string) ($result['explanation'] ?? 'Preferences interpreted.'),
                    'used_ai' => true,
                ];
            }
        } catch (\Throwable $exception) {
            report($exception);
        }

        return $this->deterministicFallback($instructions, $subjects, $weekdayNames);
    }

    protected function sanitise(array $preferences, array $subjects, array $weekdayNames): array
    {
        $subjectIds = array_map(fn ($subject) => (int) $subject['id'], $subjects);
        $validDays = array_map('strtolower', $weekdayNames);

        return collect($preferences)->filter(fn ($preference) => in_array((int) ($preference['subject_id'] ?? 0), $subjectIds, true))
            ->map(fn ($preference) => [
                'subject_id' => (int) $preference['subject_id'],
                'morning_priority' => (bool) ($preference['morning_priority'] ?? false),
                'allow_double' => (bool) ($preference['allow_double'] ?? false),
                'avoid_weekday_names' => collect($preference['avoid_weekday_names'] ?? [])
                    ->map(fn ($day) => strtolower(trim((string) $day)))
                    ->filter(fn ($day) => in_array($day, $validDays, true))->values()->all(),
            ])->values()->all();
    }

    protected function deterministicFallback(string $instructions, array $subjects, array $weekdayNames): array
    {
        $lower = strtolower($instructions);
        $preferences = [];
        foreach ($subjects as $subject) {
            $name = strtolower($subject['name']);
            if (! str_contains($lower, $name) && ! collect(explode(' ', $name))->contains(fn ($word) => strlen($word) > 4 && str_contains($lower, $word))) {
                continue;
            }
            $avoid = collect($weekdayNames)->filter(fn ($day) => str_contains($lower, 'avoid') && str_contains($lower, strtolower($day)))->values()->all();
            $preferences[] = [
                'subject_id' => (int) $subject['id'],
                'morning_priority' => str_contains($lower, 'morning') || str_contains($lower, 'early'),
                'allow_double' => str_contains($lower, 'double') || str_contains($lower, 'consecutive'),
                'avoid_weekday_names' => $avoid,
            ];
        }

        return [
            'preferences' => $preferences,
            'explanation' => 'The AI provider was unavailable, so supported subject, morning, double-period and avoid-day instructions were interpreted locally.',
            'used_ai' => false,
        ];
    }
}
