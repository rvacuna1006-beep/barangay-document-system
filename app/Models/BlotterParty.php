<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlotterParty extends Model
{
    protected $fillable = [
        'blotter_case_id', 'resident_id', 'role', 'name',
        'address', 'contact_number', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'name' => 'encrypted',
            'address' => 'encrypted',
            'contact_number' => 'encrypted',
            'notes' => 'encrypted',
        ];
    }

    public function case(): BelongsTo
    {
        return $this->belongsTo(BlotterCase::class, 'blotter_case_id');
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    /** Party names are encrypted; list screens show only enough to distinguish them. */
    public function maskedName(): string
    {
        $name = trim((string) $this->name);

        if ($name === '') {
            return '—';
        }

        return preg_replace_callback('/\S+/u', function (array $match) {
            $word = $match[0];

            return mb_substr($word, 0, 1).str_repeat('*', max(1, mb_strlen($word) - 1));
        }, $name);
    }
}
