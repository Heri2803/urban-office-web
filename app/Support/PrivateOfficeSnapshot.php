<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException;

class PrivateOfficeSnapshot
{
    private const KEY = '_encrypted_payload';

    public static function encode(array $snapshot): string
    {
        return json_encode([
            self::KEY => Crypt::encryptString(self::canonicalJson($snapshot)),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    public static function decode(array|string|null $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        $decoded = is_array($value) ? $value : json_decode($value, true);
        if (! is_array($decoded)) {
            return [];
        }

        $payload = $decoded[self::KEY] ?? null;
        if (! is_string($payload) || $payload === '') {
            // Backward compatibility for snapshots issued before encryption.
            return $decoded;
        }

        try {
            $plain = Crypt::decryptString($payload);
            $snapshot = json_decode($plain, true, 512, JSON_THROW_ON_ERROR);

            return is_array($snapshot) ? $snapshot : [];
        } catch (DecryptException|\JsonException) {
            // Never return ciphertext as document data. A wrong APP_KEY or a
            // damaged payload must fail closed at the caller.
            return [];
        }
    }

    public static function hash(array $snapshot): string
    {
        return hash('sha256', self::canonicalJson($snapshot));
    }

    private static function canonicalJson(array $value): string
    {
        $normalize = function (array $items) use (&$normalize): array {
            if (! array_is_list($items)) {
                ksort($items);
            }
            foreach ($items as $key => $item) {
                if (is_array($item)) {
                    $items[$key] = $normalize($item);
                }
            }

            return $items;
        };

        return json_encode($normalize($value), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
