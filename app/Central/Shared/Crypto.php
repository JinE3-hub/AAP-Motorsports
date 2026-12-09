<?php

namespace App\Central\Shared;

use RuntimeException;

/**
 * AES-256-CBC with a static IV and base64-wrapped output: the scheme every legacy system
 * already uses (P4 A-18). Keys are base64-decoded (32-byte key); the IV is base64-decoded
 * and truncated to 16 bytes, exactly like EncoderPortalEncryptionService.
 *
 * Shared canonical copy: AAP-Mobility-X/app/Central/Shared. Do not edit the copies in the
 * source apps (checksum manifest, Phase 6 §6.5).
 */
class Crypto
{
    private string $key;

    private string $iv;

    public function __construct(?string $b64Key, ?string $b64Iv)
    {
        $key = is_string($b64Key) ? base64_decode($b64Key, true) : false;
        $iv = is_string($b64Iv) ? base64_decode($b64Iv, true) : false;

        if ($key === false || $iv === false || strlen($key) !== 32 || strlen($iv) < 16) {
            throw new RuntimeException('Central crypto: key must be base64 of 32 bytes and IV base64 of at least 16 bytes.');
        }

        $this->key = $key;
        $this->iv = substr($iv, 0, 16);
    }

    /** The pair that encrypts Central data (A-19). */
    public static function shared(): self
    {
        return new self(config('central.crypto.shared.key'), config('central.crypto.shared.iv'));
    }

    /** A named legacy pair (e.g. 'corporate'), used to read a source's own ciphertext. */
    public static function legacy(string $name): self
    {
        return new self(config("central.crypto.legacy.{$name}.key"), config("central.crypto.legacy.{$name}.iv"));
    }

    /** Empty values pass through unchanged (null stays null, '' stays ''). */
    public function encrypt(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        $out = openssl_encrypt($value, 'AES-256-CBC', $this->key, OPENSSL_RAW_DATA, $this->iv);

        if ($out === false) {
            throw new RuntimeException('Central crypto: encryption failed.');
        }

        return base64_encode($out);
    }

    /** Returns null when the value is not valid ciphertext under this pair. */
    public function tryDecrypt(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        $raw = base64_decode($value, true);

        if ($raw === false || $raw === '' || strlen($raw) % 16 !== 0) {
            return null;
        }

        $out = openssl_decrypt($raw, 'AES-256-CBC', $this->key, OPENSSL_RAW_DATA, $this->iv);

        return $out === false ? null : $out;
    }

    /** Throws instead of returning null: a failed decrypt must never turn into a NULL write (D-W5). */
    public function decrypt(?string $value): ?string
    {
        $out = $this->tryDecrypt($value);

        if ($out === null && $value !== null && $value !== '') {
            throw new RuntimeException('Central crypto: value is not valid ciphertext for this key pair.');
        }

        return $out;
    }

    /**
     * For columns that are ciphertext in most rows but may be plaintext in others (the "U"
     * transform, P3 §8). Returns [plaintext, wasCiphertext]. A value that decrypts to non-UTF-8
     * garbage is treated as plaintext.
     *
     * @return array{0:?string,1:bool}
     */
    public function detect(?string $value): array
    {
        if ($value === null || $value === '') {
            return [$value, false];
        }

        $out = $this->tryDecrypt($value);

        if ($out !== null && mb_check_encoding($out, 'UTF-8')) {
            return [$out, true];
        }

        return [$value, false];
    }
}
