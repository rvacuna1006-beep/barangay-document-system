<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DocumentRequest extends Model
{
    public const STATUSES = ['pending','under_review','needs_correction','approved','ready_for_release','released','rejected','voided'];

    /** Requests still being worked on: erasure and purge must leave these alone. */
    public const ACTIVE_STATUSES = ['pending', 'under_review', 'needs_correction', 'approved', 'ready_for_release'];

    protected $fillable = ['reference','tracking_token_hash','tracking_token','document_type_id','resident_id','source','personal_data','status','privacy_accepted_at','reviewed_by','approved_by','approved_at','released_at','staff_note','rejection_reason','revision_count','assessed_fee'];
    protected $hidden = ['personal_data','tracking_token_hash','tracking_token'];

    protected function casts(): array
    {
        return [
            'personal_data' => 'encrypted:array',
            'tracking_token' => 'encrypted',
            'assessed_fee' => 'decimal:2',
            'privacy_accepted_at' => 'datetime',
            'approved_at' => 'datetime',
            'released_at' => 'datetime',
            'revision_count' => 'integer',
        ];
    }

    public function type(): BelongsTo { return $this->belongsTo(DocumentType::class, 'document_type_id'); }
    public function statusLogs(): HasMany { return $this->hasMany(RequestStatusLog::class); }
    /** Current issuance; voided ones stay available through issuances(). */
    public function issuance(): HasOne { return $this->hasOne(DocumentIssuance::class)->latestOfMany(); }
    public function issuances(): HasMany { return $this->hasMany(DocumentIssuance::class); }
    public function payments(): HasMany { return $this->hasMany(Payment::class); }
    public function notificationDeliveries(): HasMany { return $this->hasMany(NotificationDelivery::class); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }

    /** Optional registry record; online applicants are not required to exist in it. */
    public function resident(): BelongsTo { return $this->belongsTo(Resident::class); }

    public function applicantName(): string
    {
        $data = $this->personal_data;
        return trim(implode(' ', array_filter([$data['first_name'] ?? '', $data['middle_name'] ?? '', $data['last_name'] ?? '', $data['suffix'] ?? ''])));
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'under_review' => 'Under review',
            'needs_correction' => 'For correction',
            'voided' => 'Voided',
            'ready_for_release' => 'Ready for release',
            default => ucfirst($this->status),
        };
    }
}
