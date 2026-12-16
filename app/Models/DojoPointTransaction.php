<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use LogicException;

class DojoPointTransaction extends Model
{
    use InSchool;

    protected $fillable = ['school_id', 'dojo_award_id', 'student_id', 'dojo_category_id', 'my_class_id', 'academic_year_id', 'semester_id', 'school_house_id', 'points', 'group', 'occurred_at', 'recorded_by', 'corrects_transaction_id'];

    protected $casts = ['occurred_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Dojo ledger entries are immutable. Record a correction instead.'));
        static::deleting(fn () => throw new LogicException('Dojo ledger entries cannot be deleted.'));
    }

    public function award()
    {
        return $this->belongsTo(DojoAward::class, 'dojo_award_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id')->withTrashed();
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
}
