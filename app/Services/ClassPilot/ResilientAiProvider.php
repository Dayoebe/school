<?php

namespace App\Services\ClassPilot;

use App\Services\ClassPilot\Contracts\AiProvider;
use App\Services\ClassPilot\Exceptions\ClassPilotException;
use App\Support\SiteSettings;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ResilientAiProvider implements AiProvider
{
    private ?AiProvider $activeProvider = null;

    /** @param array<string, AiProvider> $providers */
    public function __construct(private array $providers) {}

    public function generate(string $system, string $prompt, ?array $schema = null): array
    {
        $lastException = null;

        foreach ($this->providerOrder() as $provider) {
            if (! $provider->configured()) {
                continue;
            }

            $this->activeProvider = $provider;

            try {
                return $provider->generate($system, $prompt, $schema);
            } catch (ClassPilotException $exception) {
                $lastException = $exception;
                Log::warning('ClassPilot provider attempt failed', [
                    'provider' => $provider->name(),
                    'model' => $provider->model(),
                    'error_code' => $exception->getCode() >= 400
                        ? 'provider_http_'.$exception->getCode()
                        : class_basename($exception),
                ]);
            }
        }

        if ($lastException) {
            throw $lastException;
        }

        throw new ClassPilotException('ClassPilot AI is not configured. An administrator must add at least one provider API key.');
    }

    public function name(): string
    {
        return ($this->activeProvider ?? $this->preferredProvider())->name();
    }

    public function model(): string
    {
        return ($this->activeProvider ?? $this->preferredProvider())->model();
    }

    public function configured(): bool
    {
        return collect($this->providers)->contains(fn (AiProvider $provider) => $provider->configured());
    }

    /** @return array<int, AiProvider> */
    private function providerOrder(): array
    {
        $preferred = $this->preferredProvider();

        if (! config('class-pilot.fallback_enabled')) {
            return [$preferred];
        }

        $fallbackNames = match ($preferred->name()) {
            'groq' => ['openrouter', 'gemini'],
            'openrouter' => ['groq', 'gemini'],
            default => ['groq', 'openrouter'],
        };

        return array_values(array_filter([
            $preferred,
            ...array_map(fn (string $name) => $this->providers[$name] ?? null, $fallbackNames),
        ]));
    }

    private function preferredProvider(): AiProvider
    {
        $schoolId = Auth::user()?->school_id ?: SiteSettings::resolveSchool()?->id;
        $configuredDefault = (string) config('class-pilot.provider', 'gemini');
        $settingsDefault = data_get(SiteSettings::forSchool($schoolId), 'ai.default_provider', $configuredDefault);
        $name = is_string($settingsDefault) && isset($this->providers[$settingsDefault])
            ? $settingsDefault
            : $configuredDefault;

        return $this->providers[$name] ?? $this->providers['gemini'];
    }
}
