<?php

namespace App\Console;

use App\Services\OperationalHealthService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Cache;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     *
     * @return void
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->call(function (): void {
            Cache::put(OperationalHealthService::SCHEDULER_HEARTBEAT_KEY, now()->timestamp, 300);
        })->name('operations:scheduler-heartbeat')->everyMinute()->onOneServer();

        $schedule->command('results:cleanup')
        ->weeklyOn(0, '3:00')
        ->onOneServer(); // If using multiple servers

        $schedule->command('interventions:generate')
            ->dailyAt('06:30')
            ->withoutOverlapping()
            ->onOneServer();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }

    protected $commands = [
        \App\Console\Commands\BaselineMigrations::class,
        \App\Console\Commands\SafeMigrateCommand::class,
        \App\Console\Commands\AssignSubjectsCommand::class,
        \App\Console\Commands\SetDefaultPassword::class,
        \App\Console\Commands\CleanupDeletedStudents::class,
        \App\Console\Commands\CleanupInvalidResults::class,
    ];
}
    
