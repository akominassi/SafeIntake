<?php

namespace App\Support;

/**
 * Anonymous tracking codes.
 *
 * A code is 24 characters of Crockford base32 (120 bits of randomness),
 * shown as six groups of four: ABCD-EFGH-JKMN-PQRS-TVWX-YZ01.
 *
 *  - The first 8 characters are a random lookup identifier, stored in clear
 *    so the report can be found. On its own it proves nothing.
 *  - The whole code is hashed with Argon2id; only that hash is stored.
 *    The remaining 80 secret bits cannot be recovered from the database.
 */
final class TrackingCode
{
    private const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    public const LENGTH = 24;

    public const LOOKUP_LENGTH = 8;

    /** A valid Argon2id hash used to keep timing constant when a code is unknown. */
    private const DUMMY_HASH = '$argon2id$v=19$m=65536,t=4,p=1$alFCMDlvanZUM1ltS1JqNQ$dAzp2ppm9D1n0dIaMFpYAw8Dy7/tvXCc7+sk1t+AfK4';

    public static function generate(): string
    {
        $code = '';
        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, 31)];
        }

        return $code;
    }

    /** Uppercase, drop separators, fix characters people commonly confuse. */
    public static function normalize(string $input): string
    {
        $code = strtoupper(preg_replace('/[\s\-_.]+/', '', $input) ?? '');

        return strtr($code, ['O' => '0', 'I' => '1', 'L' => '1', 'U' => 'V']);
    }

    public static function isWellFormed(string $normalized): bool
    {
        return strlen($normalized) === self::LENGTH
            && strspn($normalized, self::ALPHABET) === self::LENGTH;
    }

    public static function lookupId(string $normalized): string
    {
        return substr($normalized, 0, self::LOOKUP_LENGTH);
    }

    public static function format(string $normalized): string
    {
        return implode('-', str_split($normalized, 4));
    }

    public static function hash(string $normalized): string
    {
        return password_hash($normalized, PASSWORD_ARGON2ID);
    }

    public static function verify(string $normalized, ?string $hash): bool
    {
        if ($hash === null) {
            password_verify($normalized, self::DUMMY_HASH);

            return false;
        }

        return password_verify($normalized, $hash);
    }
}
