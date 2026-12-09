<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaseStatusLog extends Model
{
    protected $fillable = ['blotter_case_id', 'user_id', 'from_status', 'to_status', 'note'];

    public function case(): BelongsTo
    {
        return $this->belongsTo(BlotterCase::class, 'blotter_case_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
