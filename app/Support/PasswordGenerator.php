<?php

namespace App\Support;

class PasswordGenerator
{
    private const CHARS = 'abcdefghijkmnpqrstuvwxyz23456789'; // tanpa l, o, 0, 1 agar tidak tertukar

    /** Password acak huruf kecil + angka (minimal 1 huruf & 1 angka). */
    public static function generate(int $length = 6): string
    {
        do {
            $password = '';
            for ($i = 0; $i < $length; $i++) {
                $password .= self::CHARS[random_int(0, strlen(self::CHARS) - 1)];
            }
        } while (! preg_match('/[a-z]/', $password) || ! preg_match('/\d/', $password));

        return $password;
    }
}
