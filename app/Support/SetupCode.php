<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * One-time code that protects the first-run screen.
 *
 * Without it, the first stranger to open a freshly installed site could make
 * themselves administrator. The code is written to a file that only someone
 * with access to the server can read, and deleted once the account exists.
 */
class SetupCode
{
    public const FILE = 'setup-code.txt';

    /** Where to find the file, relative to the project folder. */
    public const DISPLAY_PATH = 'storage/app/private/'.self::FILE;

    private const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    private const LENGTH = 16; // 80 bits

    public static function ensureExists(): void
    {
        if (Storage::disk('local')->exists(self::FILE)) {
            return;
        }

        $code = '';
        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, 31)];
        }

        Storage::disk('local')->put(self::FILE, implode('-', str_split($code, 4))."\n");
    }

    public static function matches(string $input): bool
    {
        $expected = self::normalize((string) Storage::disk('local')->get(self::FILE));

        return strlen($expected) === self::LENGTH && hash_equals($expected, self::normalize($input));
    }

    public static function forget(): void
    {
        Storage::disk('local')->delete(self::FILE);
    }

    private static function normalize(string $code): string
    {
        return preg_replace('/[^0-9A-Z]/', '', strtoupper($code));
    }
}
