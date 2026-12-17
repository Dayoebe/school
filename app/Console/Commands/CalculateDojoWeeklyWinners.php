<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Services\DojoService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CalculateDojoWeeklyWinners extends Command
{
    protected $signature = 'dojo:calculate-weekly {--school=} {--week-start=}';

    protected $description = 'Calculate idempotent class-specific Elites Dojo weekly summaries and nominations';

    public function handle(DojoService $service): int
    {
        School::query()->when($this->option('school'), fn ($query, $id) => $query->whereKey($id))->each(function (School $school) use ($service): void {
            $settings = $service->ensureDefaults($school->id);
            $weekStart = $this->option('week-start')
                ? Carbon::parse((string) $this->option('week-start'))
                : now()->startOfWeek($settings->week_starts_on);
            $close = $weekStart->copy()->addDays(($settings->week_closes_on - $settings->week_starts_on + 7) % 7)->setTimeFromTimeString($settings->week_closes_at);
            if (! $this->option('week-start') && now()->lt($close)) {
                $weekStart->subWeek();
            }
            $count = $service->calculateWeek($school, $weekStart)->count();
            $this->line("{$school->name}: {$count} class nomination records calculated.");
        });

        return self::SUCCESS;
    }
}
