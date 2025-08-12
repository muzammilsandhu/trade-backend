<?php

namespace App\Support;

class Deposits
{
    public static function calcFee(string $method, float $amount): float {
        if ($method === 'bank_transfer') return $amount * 0.005;
        if ($method === 'card') return $amount * 0.029 + 0.30;
        return 0.0;
    }

    public static function eta(string $method): string {
        return $method === 'bank_transfer' ? '1–2 business days' : 'Instant';
    }

    public static function reference(): string {
        return 'DEP-'.strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
    }
}
