<?php

namespace App\Casts;

use App\Central\Shared\Crypto;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

// PII columns in the Central DB hold ciphertext under the shared key pair, so Mobility X can read them.
class CentralEncrypted implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return Crypto::shared()->decrypt($value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return Crypto::shared()->encrypt($value === null ? null : (string) $value);
    }
}
