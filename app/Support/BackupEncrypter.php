<?php

namespace App\Support;

use RuntimeException;

/**
 * Encrypts and decrypts database backup payloads with AES-256-GCM.
 *
 * Archive layout: "BRGBKP1" | 12-byte IV | 16-byte auth tag | ciphertext.
 * The auth tag makes tampering detectable, and decryption fails loudly with a
 * wrong passphrase instead of silently producing a corrupt dump.
 */
final class BackupEncrypter
{
    private const MAGIC = 'BRGBKP1';

    private const CIPHER = 'aes-256-gcm';

    private const IV_LENGTH = 12;

    private const TAG_LENGTH = 16;

    public static function encrypt(string $plain, string $passphrase): string
    {
        $iv = random_bytes(self::IV_LENGTH);
        $tag = '';
        $ciphertext = openssl_encrypt(
            $plain,
            self::CIPHER,
            self::key($passphrase),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            self::TAG_LENGTH,
        );

        if ($ciphertext === false || strlen($tag) !== self::TAG_LENGTH) {
            throw new RuntimeException('The backup could not be encrypted.');
        }

        return self::MAGIC.$iv.$tag.$ciphertext;
    }

    public static function decrypt(string $archive, string $passphrase): string
    {
        $headerLength = strlen(self::MAGIC) + self::IV_LENGTH + self::TAG_LENGTH;
        if (! str_starts_with($archive, self::MAGIC) || strlen($archive) <= $headerLength) {
            throw new RuntimeException('This file is not a barangay backup archive.');
        }

        $offset = strlen(self::MAGIC);
        $iv = substr($archive, $offset, self::IV_LENGTH);
        $tag = substr($archive, $offset + self::IV_LENGTH, self::TAG_LENGTH);
        $ciphertext = substr($archive, $headerLength);

        $plain = openssl_decrypt(
            $ciphertext,
            self::CIPHER,
            self::key($passphrase),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
        );

        if ($plain === false) {
            throw new RuntimeException('The backup could not be decrypted: wrong passphrase, or the archive was altered.');
        }

        return $plain;
    }

    private static function key(string $passphrase): string
    {
        return hash('sha256', $passphrase, true);
    }
}
