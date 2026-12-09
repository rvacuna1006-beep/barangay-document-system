<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class DataProtectionOfficer extends Model
{
    protected $fillable = ['name', 'title', 'email', 'phone', 'designated_at', 'is_active', 'notes', 'recorded_by'];

    protected function casts(): array
    {
        return [
            'designated_at' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public static function current(): ?self
    {
        return static::where('is_active', true)->latest('designated_at')->latest('id')->first();
    }

    /** A barangay has one designated DPO at a time; older designations stay on record. */
    public function activate(): void
    {
        DB::transaction(function () {
            static::whereKeyNot($this->id)->where('is_active', true)->update(['is_active' => false]);
            $this->forceFill(['is_active' => true])->save();
        });
    }
}
