<?php

namespace App\Casts;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Support\Facades\Crypt;

/** Encrypts a date at rest while exposing it as a Carbon instance. */
class EncryptedDate implements CastsAttributes
{
    public function get($model, string $key, $value, array $attributes)
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            $plain = Crypt::decryptString($value);
        } catch (\Throwable) {
            return null;
        }

        return $plain === '' ? null : CarbonImmutable::parse($plain);
    }

    public function set($model, string $key, $value, array $attributes)
    {
        if ($value === null || $value === '') {
            return [$key => null];
        }

        $plain = $value instanceof \DateTimeInterface
            ? $value->format('Y-m-d')
            : (string) $value;

        return [$key => Crypt::encryptString($plain)];
    }
}