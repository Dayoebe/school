<?php

namespace App\Console\Commands;

use App\Models\ClassPilot\LearningSession;
use Illuminate\Console\Command;

class PruneClassPilotConversations extends Command
{
    protected $signature = 'classpilot:prune-conversations {--days= : Override the configured retention period} {--dry-run : Count records without deleting them}';

    protected $description = 'Remove expired ClassPilot conversation sessions while preserving materials, usage aggregates and reviewed learning records.';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?: config('class-pilot.conversation_retention_days', 90));
        if ($days < 7) {
            $this->error('Conversation retention must be at least 7 days.');

            return self::FAILURE;
        }

        $cutoff = now()->subDays($days);
        $query = LearningSession::query()
            ->where(fn ($query) => $query->where('last_activity_at', '<', $cutoff)->orWhere(fn ($nested) => $nested->whereNull('last_activity_at')->where('updated_at', '<', $cutoff)));
        $count = (clone $query)->count();
        if (! $this->option('dry-run')) {
            $query->orderBy('id')->chunkById(200, fn ($sessions) => LearningSession::query()->whereIn('id', $sessions->pluck('id'))->delete());
        }
        $this->info(($this->option('dry-run') ? 'Expired conversations found: ' : 'Expired conversations removed: ').$count);

        return self::SUCCESS;
    }
}
