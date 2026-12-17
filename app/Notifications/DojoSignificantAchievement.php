<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DojoSignificantAchievement extends Notification
{
    use Queueable;

    public function __construct(public int $awardId, public int $studentId, public string $studentName, public string $category, public int $points) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'dojo_significant_achievement', 'award_id' => $this->awardId, 'student_id' => $this->studentId,
            'student_name' => $this->studentName, 'category' => $this->category, 'points' => $this->points,
            'message' => "{$this->studentName} earned {$this->points} Elites Dojo points for {$this->category}.",
            'url' => route('dojo.index'),
        ];
    }
}
