<?php

namespace App\Support;

class WhatsApp
{
    /** 08123xxx / +62812xxx / 62812xxx -> 62812xxx */
    public static function normalizeNumber(?string $number): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $number);

        if ($digits === '') {
            return null;
        }

        return match (true) {
            str_starts_with($digits, '62') => $digits,
            str_starts_with($digits, '0') => '62'.substr($digits, 1),
            str_starts_with($digits, '8') => '62'.$digits,
            default => $digits,
        };
    }

    /** Link wa.me. Bila nomor kosong, WhatsApp akan meminta memilih kontak. */
    public static function link(?string $number, string $message): string
    {
        $number = self::normalizeNumber($number);

        return 'https://wa.me/'.($number ?? '').'?text='.rawurlencode($message);
    }

    public static function credentialMessage(string $nama, string $username, string $password): string
    {
        return "Halo {$nama}, akun Anda sudah dibuat. Login di ".route('login').
            ". Username: {$username}, Password: {$password}. Segera ganti password setelah login.";
    }

    public static function resetMessage(string $nama, string $username, string $password): string
    {
        return "Halo {$nama}, password akun Anda telah direset. Login di ".route('login').
            ". Username: {$username}, Password baru: {$password}. Segera ganti password setelah login.";
    }
}
