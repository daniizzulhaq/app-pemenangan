<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Korkab = 'korkab';
    case Korcam = 'korcam';
    case Kordes = 'kordes';
    case Korte = 'korte';
    case Anggota = 'anggota';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Korkab => 'Koordinator Kabupaten',
            self::Korcam => 'Koordinator Kecamatan',
            self::Kordes => 'Koordinator Desa',
            self::Korte => 'Koordinator RT/TPS',
            self::Anggota => 'Anggota',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Korkab => 'Korkab',
            self::Korcam => 'Korcam',
            self::Kordes => 'Kordes',
            self::Korte => 'Korte',
            self::Anggota => 'Anggota',
        };
    }

    /**
     * Role akun koordinator yang boleh dibuat oleh role ini.
     * (Akun anggota dibuat otomatis lewat input anggota.)
     */
    public function childRole(): ?self
    {
        return match ($this) {
            self::Admin => self::Korkab,
            self::Korkab => self::Korcam,
            self::Korcam => self::Kordes,
            self::Kordes => self::Korte,
            default => null,
        };
    }

    /** Semakin kecil semakin tinggi jabatannya. */
    public function level(): int
    {
        return match ($this) {
            self::Admin => 0,
            self::Korkab => 1,
            self::Korcam => 2,
            self::Kordes => 3,
            self::Korte => 4,
            self::Anggota => 5,
        };
    }

    public function isAbove(self $other): bool
    {
        return $this->level() < $other->level();
    }

    /**
     * Role akun koordinator yang bisa dibuat oleh role ini.
     * Admin boleh membuat semua jenis koordinator.
     *
     * @return list<self>
     */
    public function creatableRoles(): array
    {
        if ($this === self::Admin) {
            return self::koordinator();
        }

        return array_values(array_filter([$this->childRole()]));
    }

    /** Wilayah terdalam yang wajib diisi untuk akun role ini. */
    public function wilayahLevel(): ?string
    {
        return match ($this) {
            self::Korcam => 'kecamatan',
            self::Kordes => 'desa',
            self::Korte, self::Anggota => 'rt',
            default => null,
        };
    }

    /** Batas pilihan wilayah pada input anggota dan filter milik role ini. */
    public function anggotaInputLevel(): string
    {
        return match ($this) {
            self::Korkab => 'kecamatan',
            self::Korcam => 'desa',
            default => 'rt',
        };
    }

    public function isKoordinator(): bool
    {
        return in_array($this, self::koordinator(), true);
    }

    /** Role yang boleh input anggota. */
    public function canInputAnggota(): bool
    {
        return $this === self::Admin || $this->isKoordinator();
    }

    /** @return list<self> */
    public static function koordinator(): array
    {
        return [self::Korkab, self::Korcam, self::Kordes, self::Korte];
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
