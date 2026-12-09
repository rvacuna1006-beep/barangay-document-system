<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReceiptSeries extends Model
{
    protected $fillable = ['code', 'name', 'next_number', 'is_active', 'created_by'];

    protected function casts(): array
    {
        return [
            'next_number' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(OfficialReceipt::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function formatNumber(int $number): string
    {
        return sprintf('%s-%06d', $this->code, $number);
    }
}
