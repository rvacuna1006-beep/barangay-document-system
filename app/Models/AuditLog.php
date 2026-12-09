<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $fillable = ['user_id', 'document_request_id', 'blotter_case_id', 'action', 'details'];
    protected function casts(): array { return ['details' => 'array']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function documentRequest(): BelongsTo { return $this->belongsTo(DocumentRequest::class); }

    public function blotterCase(): BelongsTo { return $this->belongsTo(BlotterCase::class); }
}
