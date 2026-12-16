<?php

namespace App\Models\PersonalisedLearning;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialSupportHistory extends Model
{
    protected $table = 'pl_financial_support_histories';

    protected $fillable = ['financial_support_award_id', 'from_status', 'to_status', 'comment', 'snapshot', 'actor_id', 'occurred_at'];

    protected $casts = ['snapshot' => 'array', 'occurred_at' => 'datetime'];

    public function award(): BelongsTo
    {
        return $this->belongsTo(FinancialSupportAward::class, 'financial_support_award_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
