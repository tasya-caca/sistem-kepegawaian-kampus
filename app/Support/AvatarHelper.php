<?php

namespace App\Support;

use App\Models\Pegawai;

class AvatarHelper
{
    /**
     * Palet warna konsisten serasi tema Kuning-Hitam Unika Soegijapranata.
     *
     * @var array<int, array{bg: string, text: string}>
     */
    protected const PALETTE = [
        ['bg' => '#1A1A1A', 'text' => '#FFD500'],
        ['bg' => '#FFD500', 'text' => '#1A1A1A'],
        ['bg' => '#27272A', 'text' => '#FDE047'],
        ['bg' => '#422006', 'text' => '#FEF08A'],
        ['bg' => '#D97706', 'text' => '#FFFFFF'],
        ['bg' => '#334155', 'text' => '#FFD500'],
        ['bg' => '#78350F', 'text' => '#FFFBEB'],
        ['bg' => '#111827', 'text' => '#FACC15'],
    ];

    /**
     * Hasilkan 2 huruf inisial dari nama lengkap pegawai/pengguna.
     */
    public static function initials(?string $name): string
    {
        $clean = trim((string) $name);
        if ($clean === '') {
            return 'US';
        }

        $parts = preg_split('/\s+/', $clean) ?: [];
        $filtered = array_values(array_filter($parts, function ($word) {
            $lower = strtolower(rtrim($word, '.,'));

            return ! in_array($lower, ['dr', 'prof', 'ir', 'rm', 's.kom', 'm.kom', 's.e', 'm.si'], true);
        }));

        $source = ! empty($filtered) ? $filtered : $parts;
        if (count($source) >= 2) {
            return strtoupper(mb_substr($source[0], 0, 1) . mb_substr($source[1], 0, 1));
        }

        return strtoupper(mb_substr($source[0], 0, 2));
    }

    /**
     * Pilih pasangan warna latar & teks yang konsisten berdasarkan ID/nama pegawai.
     *
     * @return array{bg: string, text: string}
     */
    public static function colors(?Pegawai $pegawai, ?string $fallbackName = null): array
    {
        $key = $pegawai
            ? "{$pegawai->id}|{$pegawai->nama_lengkap}"
            : trim((string) $fallbackName);

        if ($key === '') {
            return self::PALETTE[0];
        }

        $index = abs(crc32($key)) % count(self::PALETTE);

        return self::PALETTE[$index];
    }

    /**
     * URL publik foto jika tersedia, atau null bila memakai avatar inisial.
     */
    public static function photoUrl(?Pegawai $pegawai): ?string
    {
        if (! $pegawai || empty($pegawai->foto_path)) {
            return null;
        }

        return asset('storage/' . $pegawai->foto_path);
    }
}
