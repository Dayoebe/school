<?php

namespace App\Models\PersonalisedLearning;

use App\Models\User;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CertificateTemplate extends Model
{
    use InSchool;

    protected $table = 'pl_certificate_templates';

    protected $fillable = ['school_id', 'name', 'heading', 'body_template', 'signatory_name', 'signatory_title', 'completion_rules', 'is_active', 'created_by'];

    protected $casts = ['completion_rules' => 'array', 'is_active' => 'boolean'];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }
}
