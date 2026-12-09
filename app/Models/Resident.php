<?php

namespace App\Models;

use App\Casts\EncryptedDate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Resident extends Model
{
    public const SEXES = ['male', 'female'];

    public const CIVIL_STATUSES = ['Single', 'Married', 'Widowed', 'Separated', 'Other'];

    public const RESIDENCY_STATUSES = ['active', 'inactive', 'deceased', 'transferred'];

    /** Shared with walk-in encoding so both entry points accept the same numbers. */
    public const CONTACT_REGEX = '/^[0-9+()\-\s]{7,25}$/';

    /** Sector filter labels used on the registry screen. */
    public const SECTORS = [
        'senior' => 'Senior citizen',
        'pwd' => 'Person with disability',
        'solo_parent' => 'Solo parent',
        '4ps' => '4Ps beneficiary',
        'indigent' => 'Indigent',
        'voter' => 'Registered voter',
    ];

    public const SECTOR_COLUMNS = [
        'senior' => 'is_senior_citizen',
        'pwd' => 'is_pwd',
        'solo_parent' => 'is_solo_parent',
        '4ps' => 'is_4ps',
        'indigent' => 'is_indigent',
        'voter' => 'is_registered_voter',
    ];

    /** Boolean columns shown as checkboxes on the encoding forms. */
    public const SECTOR_FLAGS = [
        'is_senior_citizen' => 'Senior citizen',
        'is_pwd' => 'Person with disability (PWD)',
        'is_solo_parent' => 'Solo parent',
        'is_4ps' => '4Ps beneficiary',
        'is_indigent' => 'Indigent',
    ];

    protected $fillable = [
        'household_id', 'purok_id',
        'first_name', 'middle_name', 'last_name', 'suffix',
        'sex', 'date_of_birth', 'civil_status', 'nationality', 'religion',
        'occupation', 'contact_number', 'email', 'address',
        'is_household_head', 'is_registered_voter', 'precinct',
        'is_senior_citizen', 'is_pwd', 'is_solo_parent', 'is_4ps', 'is_indigent',
        'residency_status', 'residency_since', 'data_privacy_consent_at', 'consent_source', 'sector_notes',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => EncryptedDate::class,
            'residency_since' => 'date',
            'religion' => 'encrypted',
            'occupation' => 'encrypted',
            'contact_number' => 'encrypted',
            'email' => 'encrypted',
            'address' => 'encrypted',
            'precinct' => 'encrypted',
            'sector_notes' => 'encrypted',
            'data_privacy_consent_at' => 'datetime',
            'is_household_head' => 'boolean',
            'is_registered_voter' => 'boolean',
            'is_senior_citizen' => 'boolean',
            'is_pwd' => 'boolean',
            'is_solo_parent' => 'boolean',
            'is_4ps' => 'boolean',
            'is_indigent' => 'boolean',
        ];
    }

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function purok(): BelongsTo
    {
        return $this->belongsTo(Purok::class);
    }

    public function requests(): HasMany
    {
        return $this->hasMany(DocumentRequest::class);
    }

    public function fullName(): string
    {
        return trim(implode(' ', array_filter([
            $this->first_name, $this->middle_name, $this->last_name, $this->suffix,
        ])));
    }

    public function age(): ?int
    {
        return $this->date_of_birth?->age;
    }

    /** Human labels for every sector flag that is set. */
    public function sectorKeys(): array
    {
        return array_values(array_intersect_key(self::SECTORS, array_filter([
            'senior' => $this->is_senior_citizen,
            'pwd' => $this->is_pwd,
            'solo_parent' => $this->is_solo_parent,
            '4ps' => $this->is_4ps,
            'indigent' => $this->is_indigent,
            'voter' => $this->is_registered_voter,
        ])));
    }

    /** Match every word of the term against the name components. */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }
        foreach (preg_split('/\s+/', $term) ?: [] as $word) {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $word).'%';
            $query->where(function (Builder $inner) use ($like) {
                $inner->where('first_name', 'like', $like)
                    ->orWhere('middle_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like);
            });
        }

        return $query;
    }
}
