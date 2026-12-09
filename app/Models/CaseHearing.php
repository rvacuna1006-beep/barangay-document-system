<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaseHearing extends Model
{
    public const STATUSES = ['scheduled', 'held', 'cancelled', 'reset'];

    protected $fillable = [
        'blotter_case_id', 'scheduled_at', 'location', 'purpose',
        'mediator_id', 'status', 'minutes',
    ];

    protected $hidden = ['minutes'];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'minutes' => 'encrypted',
        ];
    }

    public function case(): BelongsTo
    {
        return $this->belongsTo(BlotterCase::class, 'blotter_case_id');
    }

    public function mediator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mediator_id');
    }
}
