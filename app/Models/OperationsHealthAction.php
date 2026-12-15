<?php

namespace App\Models;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use LogicException;

class OperationsHealthAction extends Model
{
    use InSchool;

    protected $fillable = ['school_id', 'issue_fingerprint', 'issue_type', 'action', 'outcome', 'note', 'acted_by', 'acted_at'];

    protected $casts = ['acted_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Operations health action history is immutable.'));
        static::deleting(fn () => throw new LogicException('Operations health action history cannot be deleted.'));
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'acted_by')->withTrashed();
    }
}
