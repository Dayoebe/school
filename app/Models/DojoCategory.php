<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class DojoCategory extends Model
{
    use InSchool;

    protected $fillable = ['school_id', 'name', 'group', 'default_points', 'description', 'active', 'requires_review', 'restricted_to_selected_teachers', 'created_by'];

    protected $casts = ['active' => 'boolean', 'requires_review' => 'boolean', 'restricted_to_selected_teachers' => 'boolean'];

    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'dojo_category_teacher', 'dojo_category_id', 'teacher_id');
    }
}
