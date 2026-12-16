<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffProfile extends Model
{
    use HasFactory;

    protected $attributes = [
        'is_public' => false,
        'display_order' => 0,
    ];

    protected $fillable = [
        'school_id', 'user_id', 'staff_department_id', 'job_title', 'bio',
        'qualifications', 'responsibilities', 'joined_on', 'is_public', 'display_order',
    ];

    protected $casts = [
        'joined_on' => 'date',
        'is_public' => 'boolean',
        'display_order' => 'integer',
    ];

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query
            ->where('is_public', true)
            ->whereHas('department', fn (Builder $department): Builder => $department->where('is_active', true))
            ->whereHas('user', fn (Builder $user): Builder => $user->where('locked', false));
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(StaffDepartment::class, 'staff_department_id');
    }
}
