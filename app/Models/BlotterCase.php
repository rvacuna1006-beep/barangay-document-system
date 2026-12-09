<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BlotterCase extends Model
{
    public const STATUSES = ['filed', 'mediation', 'settled', 'dismissed', 'referred', 'certified_to_court'];

    public const PARTY_ROLES = ['complainant', 'respondent', 'witness'];

    /** Allowed workflow transitions. "settled" is only reachable by recording a settlement. */
    public const TRANSITIONS = [
        'filed' => ['mediation', 'dismissed', 'referred', 'certified_to_court'],
        'mediation' => ['dismissed', 'referred', 'certified_to_court'],
        'settled' => [],
        'dismissed' => [],
        'referred' => [],
        'certified_to_court' => [],
    ];

    protected $fillable = [
        'case_number', 'subject', 'complaint_details', 'incident_at',
        'incident_location', 'status', 'settled_at', 'created_by',
    ];

    protected $hidden = ['complaint_details'];

    protected function casts(): array
    {
        return [
            'complaint_details' => 'encrypted',
            'incident_location' => 'encrypted',
            'incident_at' => 'datetime',
            'settled_at' => 'datetime',
        ];
    }

    public function parties(): HasMany
    {
        return $this->hasMany(BlotterParty::class);
    }

    public function complainants(): HasMany
    {
        return $this->hasMany(BlotterParty::class)->where('role', 'complainant');
    }

    public function respondents(): HasMany
    {
        return $this->hasMany(BlotterParty::class)->where('role', 'respondent');
    }

    public function hearings(): HasMany
    {
        return $this->hasMany(CaseHearing::class)->orderBy('scheduled_at');
    }

    public function settlement(): HasOne
    {
        return $this->hasOne(CaseSettlement::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(CaseStatusLog::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'filed' => 'Docketed',
            'mediation' => 'Under mediation',
            'settled' => 'Settled (amicable)',
            'dismissed' => 'Dismissed',
            'referred' => 'Referred',
            'certified_to_court' => 'Certified to court',
            default => ucfirst($this->status),
        };
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['filed', 'mediation'], true);
    }

    public function nextHearing(): ?CaseHearing
    {
        return $this->hearings->firstWhere('status', 'scheduled');
    }
}
