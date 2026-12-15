<?php

namespace App\Models\PersonalisedLearning;

use App\Models\User;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Certificate extends Model
{
    use InSchool;

    protected $table = 'pl_certificates';

    protected $fillable = ['verification_id', 'scope_key', 'school_id', 'enrolment_id', 'learning_plan_id', 'course_id', 'certificate_template_id', 'certificate_number', 'snapshot', 'issued_by', 'issued_at', 'revoked_by', 'revoked_at', 'revocation_reason'];

    protected $casts = ['snapshot' => 'array', 'issued_at' => 'datetime', 'revoked_at' => 'datetime'];

    public function enrolment(): BelongsTo
    {
        return $this->belongsTo(Enrolment::class);
    }

    public function learningPlan(): BelongsTo
    {
        return $this->belongsTo(LearningPlan::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(CertificateTemplate::class, 'certificate_template_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
