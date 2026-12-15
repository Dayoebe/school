<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class MemoryBookConsent extends Model
{
    protected $fillable = ['memory_book_entry_id', 'student_id', 'guardian_id', 'status', 'statement', 'responded_at', 'ip_address'];

    protected $casts = ['responded_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Memory book consent responses are immutable. Submit a new response record through a new editorial cycle.'));
        static::deleting(fn () => throw new LogicException('Memory book consent history cannot be deleted.'));
    }

    public function entry()
    {
        return $this->belongsTo(MemoryBookEntry::class, 'memory_book_entry_id');
    }

    public function guardian()
    {
        return $this->belongsTo(User::class, 'guardian_id')->withTrashed();
    }
}
