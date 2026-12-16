<?php

namespace App\Services;

/** Cambodian mobile numbers, always saved in one form so each has one account. */
class PhoneNumber
{
    private const KHMER_DIGITS = ['០' => '0', '១' => '1', '២' => '2', '៣' => '3', '៤' => '4', '៥' => '5', '៦' => '6', '៧' => '7', '៨' => '8', '៩' => '9'];

    /** Turns 012 345 678 or +855 12 345 678 into +85512345678. Null if it is not a Cambodian mobile. */
    public static function normalize(string $input): ?string
    {
        $digits = (string) preg_replace('/\D/', '', strtr($input, self::KHMER_DIGITS));
        $number = preg_replace('/^(?:(?:00)?8550?|0)/', '', $digits);

        return preg_match('/^(?:[16789]\d|3[18])\d{6,7}$/', (string) $number) === 1 ? "+855{$number}" : null;
    }
}
