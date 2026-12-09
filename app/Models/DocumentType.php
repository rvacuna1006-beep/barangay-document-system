<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DocumentType extends Model
{
    /** Validation rules for the per-service extra fields, shared by online and walk-in intake. */
    public const EXTRA_FIELD_RULES = [
        'school_or_employer' => ['required', 'string', 'max:200'],
        'purpose_detail' => ['required', 'string', 'max:300'],
        'visited_office' => ['required', 'string', 'max:200'],
        'visit_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        'visit_purpose' => ['required', 'string', 'max:300'],
        'spouse_name' => ['nullable', 'string', 'max:200'],
        'cohabitation_since' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        'solo_parent_id' => ['required', 'string', 'max:50'],
        'children_count' => ['required', 'integer', 'min:1', 'max:20'],
        'children_ages' => ['required', 'string', 'max:200'],
        'senior_id' => ['required', 'string', 'max:50'],
        'birth_date_verification' => ['required', 'string', 'max:100'],
        'pwd_id' => ['required', 'string', 'max:50'],
        'disability_type' => ['required', 'string', 'max:200'],
        'monthly_income' => ['required', 'numeric', 'min:0', 'max:1000000'],
        'income_source' => ['required', 'string', 'max:200'],
        'household_size' => ['required', 'integer', 'min:1', 'max:30'],
    ];

    protected $fillable = ['slug','name','description','is_active','is_printable','extra_fields','sort_order'];

    /** Fee schedule history; the latest effective row is the fee in force. */
    public function fees(): HasMany { return $this->hasMany(ServiceFee::class); }

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_printable' => 'boolean', 'extra_fields' => 'array'];
    }

    public function template(): HasOne { return $this->hasOne(DocumentTemplate::class); }
    public function requests(): HasMany { return $this->hasMany(DocumentRequest::class); }
}
