<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ParentRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'student_id', 'relationship_type', 'is_primary_contact', 'receives_digest',
        'can_view_academics', 'can_view_attendance', 'can_view_portfolio', 'can_view_growth_timeline',
        'can_consent_events', 'active_from', 'active_until', 'verified_at', 'verified_by',
    ];

    protected $casts = [
        'can_consent_events' => 'boolean',
        'is_primary_contact' => 'boolean',
        'receives_digest' => 'boolean',
        'can_view_academics' => 'boolean',
        'can_view_attendance' => 'boolean',
        'can_view_portfolio' => 'boolean',
        'can_view_growth_timeline' => 'boolean',
        'active_from' => 'date',
        'active_until' => 'date',
        'verified_at' => 'datetime',
    ];

    /**
     * Get the user that owns the StudentRecord.
     *
     * @return BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The students that belong to the ParentRecord.
     *
     * @return BelongsToMany
     */
    public function students()
    {
        return $this->belongsToMany(User::class);
    }

    public function guardian()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where(fn (Builder $query) => $query->whereNull('active_from')->orWhereDate('active_from', '<=', today()))
            ->where(fn (Builder $query) => $query->whereNull('active_until')->orWhereDate('active_until', '>=', today()));
    }
}
