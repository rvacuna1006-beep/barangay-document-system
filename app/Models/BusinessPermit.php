<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessPermit extends Model
{
    public const STATUSES = ['pending', 'under_review', 'approved', 'released', 'rejected'];

    protected $fillable = [
        'reference',
        'tracking_token_hash',
        'business_name',
        'owner_name',
        'business_address',
        'nature_of_business',
        'capitalization',
        'status',
        'application_data',
        'approved_by',
        'approved_at',
        'released_at',
        'permit_number',
        'validity_period',
        'assessed_fee',
    ];

    protected $hidden = ['application_data', 'tracking_token_hash'];

    protected function casts(): array
    {
        return [
            'application_data' => 'encrypted:array',
            'capitalization' => 'decimal:2',
            'approved_at' => 'datetime',
            'released_at' => 'datetime',
            'assessed_fee' => 'decimal:2',
        ];
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function payments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Payment::class, 'business_permit_id');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'under_review' => 'Under review',
            default => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }
}
