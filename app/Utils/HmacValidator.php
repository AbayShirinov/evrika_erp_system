<?php

namespace App\Utils;

class HmacValidator
{
    public static function verify(string $payload, string $signature): bool
    {
        if (empty($signature)) {
            return false;
        }

        $expected = hash_hmac('sha256', $payload, config('services.acquiring.hmac_secret'));
        return hash_equals($expected, $signature);
    }
}
