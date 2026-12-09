<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentIssuance extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'printed_at' => 'datetime',
            'released_at' => 'datetime',
            'voided_at' => 'datetime',
            'snapshot' => 'encrypted:array',
        ];
    }

    public function documentRequest(): BelongsTo
    {
        return $this->belongsTo(DocumentRequest::class);
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function releasedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }

    /** The issuance that replaced this one after a void. */
    public function supersededBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'superseded_by_id');
    }

    /** The voided issuance this one replaced, if any. */
    public function reissuedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reissued_from_id');
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }
}
