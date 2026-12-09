<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payment extends Model
{
    protected $fillable = [
        'document_request_id', 'business_permit_id', 'assessed_amount', 'amount_paid', 'waived_amount',
        'waiver_basis', 'waiver_reason', 'method', 'reference', 'paid_at',
        'received_by', 'voided_at', 'voided_by', 'void_reason', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'assessed_amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'waived_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function documentRequest(): BelongsTo
    {
        return $this->belongsTo(DocumentRequest::class);
    }

    public function businessPermit(): BelongsTo
    {
        return $this->belongsTo(BusinessPermit::class, 'business_permit_id');
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(OfficialReceipt::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }
}
