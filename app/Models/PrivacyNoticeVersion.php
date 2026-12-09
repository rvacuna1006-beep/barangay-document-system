<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class PrivacyNoticeVersion extends Model
{
    protected $fillable = ['version', 'title', 'body', 'summary', 'effective_at', 'is_active', 'created_by'];

    protected function casts(): array
    {
        return [
            'effective_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // The hash proves which exact wording a consent record points at.
        static::saving(function (self $notice) {
            $notice->content_hash = hash('sha256', trim($notice->body));
        });
    }

    /** The wording data subjects are currently shown and consent to. */
    public static function current(): ?self
    {
        return static::where('is_active', true)->latest('effective_at')->latest('id')->first();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function consents(): HasMany
    {
        return $this->hasMany(ConsentRecord::class);
    }

    /** Exactly one version is active at a time. */
    public function activate(): void
    {
        DB::transaction(function () {
            static::whereKeyNot($this->id)->where('is_active', true)->update(['is_active' => false]);
            $this->forceFill(['is_active' => true])->save();
        });
    }
}
