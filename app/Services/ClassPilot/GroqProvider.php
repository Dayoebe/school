<?php

namespace App\Services\ClassPilot;

use App\Services\ClassPilot\Contracts\AiProvider;
use App\Services\ClassPilot\Exceptions\ClassPilotException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class GroqProvider implements AiProvider
{
    public function name(): string
    {
        return 'groq';
    }

    public function model(): string
    {
        return (string) config('class-pilot.providers.groq.model');
    }

    public function configured(): bool
    {
        return filled(config('class-pilot.providers.groq.api_key'));
    }

    public function generate(string $system, string $prompt, ?array $schema = null): array
    {
        if (! $this->configured()) {
            throw new ClassPilotException('ClassPilot AI is not configured. An administrator must add the Groq API key.');
        }

        $attempts = max(1, (int) config('class-pilot.retries') + 1);

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withToken((string) config('class-pilot.providers.groq.api_key'))
                ->timeout((int) config('class-pilot.timeout'))
                ->retry($attempts, 750, fn ($exception) => $this->shouldRetry($exception), throw: false)
                ->post(rtrim((string) config('class-pilot.providers.groq.base_url'), '/').'/chat/completions', [
                    'model' => $this->model(),
                    'messages' => [
                        ['role' => 'system', 'content' => $system],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                    'temperature' => 0.35,
                    'response_format' => $this->responseFormat($schema),
                ]);
        } catch (ConnectionException $exception) {
            throw new ClassPilotException('ClassPilot could not reach the AI service. Please try again later.', 0, $exception);
        }

        if (! $response->successful()) {
            $message = match ($response->status()) {
                401, 403 => 'The configured Groq API key is invalid or not authorised. An administrator must replace it.',
                404 => 'The configured Groq model is unavailable. An administrator must select a supported model.',
                400, 422 => 'The AI had trouble formatting its response, even after retrying. Please try once more.',
                408, 424, 498, 500, 502, 503, 504 => 'The AI service is temporarily unavailable after an automatic retry. Please try again shortly.',
                413 => 'The AI request is too large. An administrator must reduce the configured curriculum context size.',
                429 => 'The AI service request limit has been reached. Please wait and try again.',
                default => 'The AI service could not complete this request.',
            };

            throw new ClassPilotException($message, $response->status());
        }

        $text = $response->json('choices.0.message.content');
        if (! is_string($text) || trim($text) === '') {
            throw new ClassPilotException('The AI service returned an empty response.');
        }

        $decoded = json_decode($text, true);
        if (! is_array($decoded)) {
            throw new ClassPilotException('The AI service returned an invalid response. Please regenerate it.');
        }

        return $decoded;
    }

    private function shouldRetry(mixed $exception): bool
    {
        if ($exception instanceof ConnectionException) {
            return true;
        }

        if (! $exception instanceof RequestException) {
            return false;
        }

        return in_array($exception->response->status(), [400, 408, 422, 424, 429, 498, 500, 502, 503, 504], true);
    }

    private function responseFormat(?array $schema): array
    {
        $strictModels = [
            'openai/gpt-oss-20b',
            'openai/gpt-oss-120b',
            'qwen/qwen3.8-27b',
            'meta-models/muse-spark-open',
        ];

        if ($schema === null || ! in_array($this->model(), $strictModels, true)) {
            return ['type' => 'json_object'];
        }

        return [
            'type' => 'json_schema',
            'json_schema' => [
                'name' => 'class_pilot_response',
                'strict' => true,
                'schema' => $schema,
            ],
        ];
    }
}
