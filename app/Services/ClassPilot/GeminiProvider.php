<?php

namespace App\Services\ClassPilot;

use App\Services\ClassPilot\Contracts\AiProvider;
use App\Services\ClassPilot\Exceptions\ClassPilotException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class GeminiProvider implements AiProvider
{
    public function name(): string
    {
        return 'gemini';
    }

    public function model(): string
    {
        return (string) config('class-pilot.providers.gemini.model');
    }

    public function configured(): bool
    {
        return filled(config('class-pilot.providers.gemini.api_key'));
    }

    public function generate(string $system, string $prompt, ?array $schema = null): array
    {
        if (! $this->configured()) {
            throw new ClassPilotException('ClassPilot AI is not configured. An administrator must add the Gemini API key.');
        }

        $url = rtrim((string) config('class-pilot.providers.gemini.base_url'), '/').'/models/'.rawurlencode($this->model()).':generateContent';
        $attempts = max(1, (int) config('class-pilot.retries') + 1);

        try {
            $response = Http::acceptJson()
                ->timeout((int) config('class-pilot.timeout'))
                ->retry($attempts, 750, fn ($exception) => $this->shouldRetry($exception), throw: false)
                ->withQueryParameters(['key' => config('class-pilot.providers.gemini.api_key')])
                ->post($url, [
                    'systemInstruction' => ['parts' => [['text' => $system]]],
                    'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                        'temperature' => 0.35,
                    ],
                ]);
        } catch (ConnectionException $exception) {
            throw new ClassPilotException('ClassPilot could not reach the AI service. Please try again later.', 0, $exception);
        }

        if (! $response->successful()) {
            $message = match ($response->status()) {
                403 => 'The configured Gemini project is not authorised to generate content. An administrator must review the API project access or contact Gemini support.',
                404 => 'The configured Gemini model is unavailable. An administrator must select a supported model.',
                400, 422 => 'The AI had trouble formatting its response, even after retrying. Please try once more.',
                408, 424, 498, 500, 502, 503, 504 => 'The AI service is temporarily unavailable after an automatic retry. Please try again shortly.',
                413 => 'The AI request is too large. An administrator must reduce the configured curriculum context size.',
                429 => 'The AI service is busy. Please wait and try again.',
                default => 'The AI service could not complete this request.',
            };

            throw new ClassPilotException($message, $response->status());
        }

        $text = $response->json('candidates.0.content.parts.0.text');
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
}
