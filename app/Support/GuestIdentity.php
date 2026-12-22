<?php

namespace App\Support;

/**
 * How two reservations are recognised as the same guest: same phone number
 * (whatever its spacing or prefix), otherwise same email.
 */
final class GuestIdentity
{
    /** "+237 6 55 00 00 00", "00237655000000" and "655000000" all become "237655000000". */
    public static function phone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '') {
            return null;
        }

        $digits = preg_replace('/^00/', '', $digits);

        // Cameroonian number typed without the country code.
        if (strlen($digits) === 9 && in_array($digits[0], ['2', '6'], true)) {
            $digits = '237'.$digits;
        }

        return strlen($digits) >= 8 ? $digits : null;
    }

    public static function email(?string $email): ?string
    {
        $email = mb_strtolower(trim((string) $email));

        return $email === '' ? null : $email;
    }
}
