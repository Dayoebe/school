<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;

class LibraryBorrowingSetting extends Model
{
    use InSchool;

    public const DEFAULTS = [
        'maximum_active_books' => 3,
        'default_loan_days' => 14,
        'student_requests_enabled' => true,
        'requests_require_approval' => true,
        'overdue_notifications_enabled' => true,
    ];

    protected $attributes = self::DEFAULTS;

    protected $fillable = [
        'school_id', 'maximum_active_books', 'default_loan_days', 'student_requests_enabled',
        'requests_require_approval', 'overdue_notifications_enabled', 'updated_by',
    ];

    protected $casts = [
        'maximum_active_books' => 'integer',
        'default_loan_days' => 'integer',
        'student_requests_enabled' => 'boolean',
        'requests_require_approval' => 'boolean',
        'overdue_notifications_enabled' => 'boolean',
    ];

    public static function forSchool(int $schoolId): self
    {
        $settings = static::query()->firstOrCreate(
            ['school_id' => $schoolId],
            self::DEFAULTS,
        );

        // firstOrCreate does not hydrate database-level defaults onto a newly
        // inserted Eloquent instance. Refresh so typed Livewire properties
        // always receive the persisted integer and boolean values.
        return $settings->refresh();
    }
}
