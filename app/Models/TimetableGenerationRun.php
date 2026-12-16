<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TimetableGenerationRun extends Model
{
    protected $fillable = [
        'school_id', 'timetable_id', 'my_class_id', 'semester_id', 'created_by',
        'mode', 'status', 'base_revision', 'settings', 'proposed_cells',
        'validation_report', 'previous_cells',
    ];

    protected $casts = [
        'base_revision' => 'integer',
        'settings' => 'array',
        'proposed_cells' => 'array',
        'validation_report' => 'array',
        'previous_cells' => 'array',
    ];
}
