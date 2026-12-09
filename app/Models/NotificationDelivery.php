<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationDelivery extends Model
{
    protected $fillable = [
        'document_request_id',
        'channel',
        'status',
        'delivery_status',
        'result',
        'outcome',
        'state',
        'request_status',
        'trigger_status',
        'message_status',
        'reason',
        'error',
        'skip_reason',
        'failure_reason',
        'provider_message_id',
        'attempted_at',
        'sent_at',
        'failed_at',
        'skipped_at',
    ];

    protected function casts(): array
    {
        return [
            'attempted_at' => 'datetime',
            'sent_at' => 'datetime',
            'failed_at' => 'datetime',
            'skipped_at' => 'datetime',
        ];
    }

    public function documentRequest(): BelongsTo
    {
        return $this->belongsTo(DocumentRequest::class);
    }
}