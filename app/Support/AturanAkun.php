<?php

namespace App\Support;

use Closure;

/**
 * Aturan isian akun (daftar & edit profil), dipakai bersama supaya sama di semua form.
 *
 * - Nama     : huruf dan spasi saja (tanpa angka/simbol).
 * - Username : huruf dan angka saja (tanpa spasi/simbol), 4–30 karakter.
 * - Email    : @gmail.com atau email bisnis/kantor (domain sendiri). Email gratis lain (Yahoo, Outlook, dll) ditolak.
 * - Password : minimal 8 karakter, simbol boleh dipakai boleh tidak.
 */
class AturanAkun
{
    /** Penyedia email gratis selain Gmail yang tidak diterima. */
    public const EMAIL_GRATIS_DITOLAK = [
        'yahoo.com', 'yahoo.co.id', 'ymail.com', 'rocketmail.com',
        'hotmail.com', 'outlook.com', 'outlook.co.id', 'live.com', 'msn.com',
        'icloud.com', 'me.com', 'mac.com', 'aol.com',
        'proton.me', 'protonmail.com', 'gmx.com', 'gmx.net', 'mail.com',
        'yandex.com', 'yandex.ru', 'mail.ru', 'zohomail.com',
        'tempmail.com', 'mailinator.com', '10minutemail.com', 'guerrillamail.com', 'yopmail.com',
    ];

    /** Salah ketik Gmail yang sering terjadi. */
    private const TYPO_GMAIL = ['gmial.com', 'gmai.com', 'gamil.com', 'gmail.co', 'gmail.con', 'gmail.cm', 'gmal.com', 'gnail.com', 'gmail.co.id', 'gmaill.com'];

    public static function nama(): array
    {
        return ['required', 'string', 'min:2', 'max:100', 'regex:/^[\pL]+(?: [\pL]+)*$/u'];
    }

    public static function username(): array
    {
        return ['required', 'string', 'min:4', 'max:30', 'regex:/^[A-Za-z0-9]+$/'];
    }

    public static function email(): array
    {
        return ['required', 'string', 'max:150', 'email:rfc,filter', function (string $attr, mixed $nilai, Closure $gagal) {
            $domain = strtolower(substr(strrchr((string) $nilai, '@') ?: '', 1));

            if (in_array($domain, self::TYPO_GMAIL, true)) {
                $gagal('Sepertinya salah ketik. Maksudnya @gmail.com?');
            } elseif (in_array($domain, self::EMAIL_GRATIS_DITOLAK, true)) {
                $gagal('Gunakan email @gmail.com atau email bisnis/kantor.');
            }
        }];
    }

    public static function password(): array
    {
        return ['required', 'confirmed', 'min:8', 'max:100'];
    }

    /** Pesan error (dipakai di semua form). */
    public static function pesan(): array
    {
        return [
            'name.required'      => 'Nama lengkap wajib diisi.',
            'name.min'           => 'Nama minimal 2 huruf.',
            'name.regex'         => 'Nama hanya boleh huruf dan spasi (tanpa angka atau simbol).',
            'username.required'  => 'Username wajib diisi.',
            'username.min'       => 'Username minimal 4 karakter.',
            'username.max'       => 'Username maksimal 30 karakter.',
            'username.regex'     => 'Username hanya boleh huruf dan angka (tanpa spasi atau simbol).',
            'username.unique'    => 'Username sudah dipakai.',
            'email.required'     => 'Email wajib diisi.',
            'email.email'        => 'Format email tidak valid, contoh: nama@gmail.com.',
            'email.unique'       => 'Email sudah terdaftar.',
            'password.required'  => 'Password wajib diisi.',
            'password.min'       => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ];
    }

    /** Rapikan spasi nama sebelum divalidasi ("  Dinda   Aulia " → "Dinda Aulia"). */
    public static function rapikanNama(?string $nama): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $nama));
    }
}
