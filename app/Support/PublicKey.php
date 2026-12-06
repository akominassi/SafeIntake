<?php

namespace App\Support;

/**
 * Checks and fingerprints the organisation's RSA public key (SPKI, DER).
 * The fingerprint format matches public/js/crypto.js.
 */
final class PublicKey
{
    public static function decode(string $base64): ?string
    {
        $der = base64_decode($base64, true);

        return $der === false ? null : $der;
    }

    public static function isRsa4096(string $der): bool
    {
        $pem = "-----BEGIN PUBLIC KEY-----\n"
            .chunk_split(base64_encode($der), 64, "\n")
            ."-----END PUBLIC KEY-----\n";

        $key = openssl_pkey_get_public($pem);
        if ($key === false) {
            return false;
        }
        $details = openssl_pkey_get_details($key);

        return is_array($details)
            && $details['type'] === OPENSSL_KEYTYPE_RSA
            && $details['bits'] === 4096;
    }

    public static function fingerprint(string $der): string
    {
        return implode(':', str_split(substr(hash('sha256', $der), 0, 32), 4));
    }
}
