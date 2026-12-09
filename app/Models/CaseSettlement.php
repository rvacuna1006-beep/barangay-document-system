<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaseSettlement extends Model
{
    protected $fillable = ['blotter_case_id', 'settled_at', 'terms', 'recorded_by'];

    protected $hidden = ['terms'];

    protected function casts(): array
    {
        return [
            'settled_at' => 'datetime',
            'terms' => 'encrypted',
        ];
    }

    public function case(): BelongsTo
    {
        return $this->belongsTo(BlotterCase::class, 'blotter_case_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
