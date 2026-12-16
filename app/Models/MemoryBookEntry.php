<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MemoryBookEntry extends Model
{
    protected $fillable = ['memory_book_edition_id', 'source_type', 'source_id', 'source_key', 'student_id', 'media_asset_id', 'headline', 'body', 'caption', 'source_date', 'source_snapshot', 'editorial_status', 'approval_status', 'consent_required', 'consent_revalidated_at', 'consent_revalidated_by', 'page_number', 'page_layout', 'position', 'selected_by', 'selected_at', 'approved_by', 'approved_at', 'editor_note'];

    protected $casts = ['source_date' => 'date', 'source_snapshot' => 'array', 'consent_required' => 'boolean', 'consent_revalidated_at' => 'datetime', 'selected_at' => 'datetime', 'approved_at' => 'datetime'];

    public function edition()
    {
        return $this->belongsTo(MemoryBookEdition::class, 'memory_book_edition_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id')->withTrashed();
    }

    public function media()
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }

    public function consents()
    {
        return $this->hasMany(MemoryBookConsent::class);
    }
}
