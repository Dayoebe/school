<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;

class DojoAward extends Model
{
    use InSchool;

    protected $fillable = ['school_id', 'student_id', 'awarded_by', 'dojo_category_id', 'my_class_id', 'academic_year_id', 'semester_id', 'school_house_id', 'kind', 'points', 'reason', 'evidence_path', 'awarded_at', 'status', 'deduplication_key', 'reviewed_by', 'reviewed_at', 'review_note', 'corrects_award_id'];

    protected $casts = ['awarded_at' => 'datetime', 'reviewed_at' => 'datetime'];

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id')->withTrashed();
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'awarded_by')->withTrashed();
    }

    public function category()
    {
        return $this->belongsTo(DojoCategory::class, 'dojo_category_id');
    }

    public function schoolClass()
    {
        return $this->belongsTo(MyClass::class, 'my_class_id')->withTrashed();
    }

    public function house()
    {
        return $this->belongsTo(SchoolHouse::class, 'school_house_id');
    }

    public function transaction()
    {
        return $this->hasOne(DojoPointTransaction::class);
    }

    public function correctedAward()
    {
        return $this->belongsTo(self::class, 'corrects_award_id');
    }
}
