<?php
namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class Luhn implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $digits = preg_replace('/\D+/', '', (string)$value ?? '');
        if ($digits === '') { $fail('The :attribute is invalid.'); return; }

        $sum = 0; $dbl = false;
        for ($i = strlen($digits)-1; $i >= 0; $i--) {
            $d = (int)$digits[$i];
            if ($dbl) { $d *= 2; if ($d > 9) $d -= 9; }
            $sum += $d; $dbl = !$dbl;
        }
        if ($sum % 10 !== 0) $fail('The :attribute failed verification.');
    }
}
