<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;

class MemoryBookEdition extends Model
{
    use InSchool;

    protected $fillable = ['school_id', 'academic_year_id', 'semester_id', 'edition_type', 'title', 'slug', 'cover_title', 'cover_subtitle', 'cover_layout', 'default_page_layout', 'status', 'created_by', 'approved_by', 'approved_at', 'published_by', 'published_at', 'archived_by', 'archived_at'];

    protected $casts = ['approved_at' => 'datetime', 'published_at' => 'datetime', 'archived_at' => 'datetime'];

    public function entries()
    {
        return $this->hasMany(MemoryBookEntry::class)->orderBy('page_number')->orderBy('position');
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }
}
