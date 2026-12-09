<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsentRecord extends Model
{
    public const SOURCES = [
        'online' => 'Online application',
        'walk_in' => 'Walk-in counter',
        'registry' => 'Registry encoding',
    ];

    protected $fillable = [
        'privacy_notice_version_id', 'resident_id', 'document_request_id',
        'subject_name', 'subject_contact', 'subject_email',
        'purpose', 'lawful_basis', 'source', 'notice_hash',
        'granted_at', 'withdrawn_at', 'recorded_by', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'granted_at' => 'datetime',
            'withdrawn_at' => 'datetime',
        ];
    }

    public function notice(): BelongsTo
    {
        return $this->belongsTo(PrivacyNoticeVersion::class, 'privacy_notice_version_id');
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function documentRequest(): BelongsTo
    {
        return $this->belongsTo(DocumentRequest::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function sourceLabel(): string
    {
        return self::SOURCES[$this->source] ?? $this->source;
    }
}
