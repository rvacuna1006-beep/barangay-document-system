<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BarangaySetting extends Model
{
    protected $fillable = ['accepting_requests','name','municipality','province','office_address','signatory_name','signatory_title','privacy_notice','qr_public_url'];

    protected function casts(): array { return ['accepting_requests'=>'boolean']; }

    public static function current(): self
    {
        return static::first() ?? new static(['name'=>'Barangay Name Not Configured']);
    }
}
