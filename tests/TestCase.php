<?php

namespace Tests;

use App\Models\OrganizationSetting;
use App\Support\PublicKey;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    /**
     * A fixed RSA-4096 key pair, used by the tests ONLY (tests/fixtures).
     * Generating one per run is slow and needs openssl.cnf on Windows.
     */
    private static ?\OpenSSLAsymmetricKey $orgPrivateKey = null;

    protected function orgPrivateKey(): \OpenSSLAsymmetricKey
    {
        return self::$orgPrivateKey ??= openssl_pkey_get_private(
            file_get_contents(base_path('tests/fixtures/org-test-private-key.pem'))
        );
    }

    /** Base64 SPKI, exactly what the browser sends (WebCrypto exportKey('spki')). */
    protected function orgPublicKeySpki(): string
    {
        $pem = openssl_pkey_get_details($this->orgPrivateKey())['key'];

        return preg_replace('/-----[^-]+-----|\s+/', '', $pem);
    }

    protected function configureOrganisation(): OrganizationSetting
    {
        $spki = $this->orgPublicKeySpki();

        return OrganizationSetting::create([
            'name' => 'Organisation de test',
            'public_key' => $spki,
            'key_fingerprint' => PublicKey::fingerprint(base64_decode($spki)),
            'key_created_on' => now()->toDateString(),
        ]);
    }

    /**
     * Does in PHP what public/js/crypto.js does in the browser: random
     * AES-256-GCM key, padded JSON payload, optional attachment, AES key
     * wrapped with the organisation's RSA public key.
     */
    protected function encryptLikeTheBrowser(array $fields, ?string $attachment = null): array
    {
        $aesKey = random_bytes(32);
        $publicKey = openssl_pkey_get_public(openssl_pkey_get_details($this->orgPrivateKey())['key']);
        openssl_public_encrypt($aesKey, $wrapped, $publicKey, OPENSSL_PKCS1_OAEP_PADDING);

        $json = json_encode(['v' => 1] + $fields);
        $padded = pack('N', strlen($json)).$json;
        $padded .= str_repeat("\0", (int) (ceil(strlen($padded) / 4096) * 4096) - strlen($padded));

        $envelope = [
            'wrapped_key' => base64_encode($wrapped),
            'key_fingerprint' => PublicKey::fingerprint(base64_decode($this->orgPublicKeySpki())),
            'payload' => $this->gcm($aesKey, $padded, 'payload'),
            'attachment' => $attachment === null ? null : $this->gcm($aesKey, $attachment, 'attachment'),
        ];

        return $envelope;
    }

    /** Reverses the above with the private key, to prove what was stored is real ciphertext. */
    protected function decryptLikeTheOrganisation(string $wrappedKey, string $iv, string $ciphertext, string $label): string
    {
        openssl_private_decrypt(base64_decode($wrappedKey), $aesKey, $this->orgPrivateKey(), OPENSSL_PKCS1_OAEP_PADDING);
        $bytes = base64_decode($ciphertext);
        $plain = openssl_decrypt(
            substr($bytes, 0, -16), 'aes-256-gcm', $aesKey, OPENSSL_RAW_DATA,
            base64_decode($iv), substr($bytes, -16), 'safeintake:v1:'.$label
        );
        $this->assertNotFalse($plain, 'Stored ciphertext could not be decrypted.');

        return $plain;
    }

    private function gcm(string $key, string $data, string $label): array
    {
        $iv = random_bytes(12);
        $ciphertext = openssl_encrypt($data, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'safeintake:v1:'.$label);

        return ['iv' => base64_encode($iv), 'ciphertext' => base64_encode($ciphertext.$tag)];
    }

    /** Every row of every table, as one string: what someone who steals the database would see. */
    protected function databaseDump(): string
    {
        $tables = DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'");
        $dump = '';
        foreach ($tables as $table) {
            $dump .= $table->name.': '.json_encode(DB::table($table->name)->get(), JSON_UNESCAPED_UNICODE)."\n";
        }

        return $dump;
    }
}
