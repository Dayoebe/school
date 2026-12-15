<?php

namespace App\Models\PersonalisedLearning;

use App\Models\StudentRecord;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Enrolment extends Model
{
    use InSchool;
    use SoftDeletes;

    protected $table = 'pl_enrolments';

    protected $fillable = ['school_id', 'learning_request_id', 'student_record_id', 'programme_id', 'pathway_id', 'status', 'approval_snapshot', 'created_by', 'enrolled_at', 'activated_at', 'completed_at', 'closed_at'];

    protected $casts = ['approval_snapshot' => 'array', 'enrolled_at' => 'datetime', 'activated_at' => 'datetime', 'completed_at' => 'datetime', 'closed_at' => 'datetime'];

    public function learningRequest(): BelongsTo
    {
        return $this->belongsTo(LearningRequest::class);
    }

    public function studentRecord(): BelongsTo
    {
        return $this->belongsTo(StudentRecord::class);
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    public function pathway(): BelongsTo
    {
        return $this->belongsTo(Pathway::class);
    }

    public function learningPlan(): HasOne
    {
        return $this->hasOne(LearningPlan::class);
    }

    public function financialCharges(): HasMany
    {
        return $this->hasMany(FinancialCharge::class);
    }

    public function financialSupportAwards(): HasMany
    {
        return $this->hasMany(FinancialSupportAward::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }
}
