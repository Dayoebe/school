<?php

namespace App\Models\PersonalisedLearning;

use App\Models\School;
use App\Models\User;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pathway extends Model
{
    use HasFactory;
    use InSchool;
    use SoftDeletes;

    protected $table = 'pl_pathways';

    protected $fillable = [
        'school_id', 'name', 'slug', 'description', 'icon', 'colour', 'is_active',
        'sort_order', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function programmes(): BelongsToMany
    {
        return $this->belongsToMany(Programme::class, 'pl_programme_pathway', 'pathway_id', 'programme_id')
            ->withTimestamps();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
