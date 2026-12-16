<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;

class DojoBadge extends Model
{
    use InSchool;

    protected $fillable = ['school_id', 'name', 'icon', 'colour', 'description', 'group', 'minimum_points', 'recurring', 'active'];

    protected $casts = ['recurring' => 'boolean', 'active' => 'boolean'];
}
