<?php

namespace App\Policies;

use App\Models\Pegawai;
use App\Models\User;

class PegawaiPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Pegawai $pegawai): bool
    {
        if ($user->hasAnyRole(['super_admin', 'admin_sdm', 'admin_payroll', 'pimpinan'])) {
            return true;
        }

        if ($user->pegawai && $user->pegawai->id === $pegawai->id) {
            return true;
        }

        if ($user->hasRole('atasan') && $user->pegawai) {
            // Atasan dapat melihat bawahan langsung atau pegawai di unitnya
            return $pegawai->atasan_id === $user->pegawai->id
                || $pegawai->unit_kerja_id === $user->pegawai->unit_kerja_id;
        }

        return true; // Pencarian pegawai terpusat sesuai role tetap dapat membuka profil non-finansial
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin_sdm');
    }

    public function update(User $user, Pegawai $pegawai): bool
    {
        return $user->hasRole('admin_sdm');
    }

    public function delete(User $user, Pegawai $pegawai): bool
    {
        return $user->hasRole('admin_sdm');
    }

    /**
     * Rincian gaji HANYA tampil untuk Pimpinan, Admin Payroll, dan pemilik data.
     * Atasan, Admin SDM, dan Super Admin DILARANG melihat rincian gaji orang lain.
     */
    public function viewGaji(User $user, Pegawai $pegawai): bool
    {
        return $user->canViewGaji($pegawai);
    }
}
