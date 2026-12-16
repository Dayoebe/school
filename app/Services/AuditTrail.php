<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class AuditTrail
{
    public function record(?int $schoolId, string $category, string $event, string $description, ?Model $subject = null, ?array $oldValues = null, ?array $newValues = null, ?array $metadata = null, ?User $actor = null, ?string $subjectLabel = null): void
    {
        $actor ??= auth()->user();
        Log::info($description, array_filter([
            'school_id' => $schoolId, 'category' => $category, 'event' => $event,
            'actor_id' => $actor?->id, 'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(), 'subject_label' => $subjectLabel,
            'old_values' => $oldValues, 'new_values' => $newValues, 'metadata' => $metadata,
        ], fn ($value) => $value !== null));
    }
}
