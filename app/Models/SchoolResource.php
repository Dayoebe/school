<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SchoolResource extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'school_id', 'type', 'name', 'code', 'category', 'author_or_brand', 'location',
        'condition', 'quantity', 'available_quantity', 'unit_cost', 'acquired_on', 'notes', 'created_by',
    ];

    protected $attributes = [
        'condition' => 'good',
        'quantity' => 1,
        'available_quantity' => 1,
    ];

    protected $casts = [
        'quantity' => 'integer',
        'available_quantity' => 'integer',
        'unit_cost' => 'decimal:2',
        'acquired_on' => 'date',
    ];

    public function scopeForSchool(Builder $query, int $schoolId): Builder
    {
        return $query->where('school_id', $schoolId);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(SchoolResourceLoan::class);
    }
}
