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

    /**
     * Semua pengguna terautentikasi dapat melihat Profil Publik pegawai aktif di Direktori.
     */
    public function viewPublic(User $user, Pegawai $pegawai): bool
    {
        return (bool) $pegawai->is_aktif || $this->viewFull($user, $pegawai);
    }

    /**
     * Profil lengkap (presensi, kontrak, NIP/NIDN, riwayat) hanya untuk pemilik,
     * Atasan (bawahan langsungnya), Admin SDM, Admin Payroll, Pimpinan, dan Super Admin.
     */
    public function viewFull(User $user, Pegawai $pegawai): bool
    {
        if ($user->hasAnyRole(['super_admin', 'admin_sdm', 'admin_payroll', 'pimpinan'])) {
            return true;
        }

        if ($user->pegawai && $user->pegawai->id === $pegawai->id) {
            return true;
        }

        if ($user->hasRole('atasan') && $user->pegawai) {
            return $pegawai->atasan_id === $user->pegawai->id;
        }

        return false;
    }

    public function view(User $user, Pegawai $pegawai): bool
    {
        return $this->viewPublic($user, $pegawai);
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

    public function updateFoto(User $user, Pegawai $pegawai): bool
    {
        if ($user->hasRole('admin_sdm')) {
            return true;
        }

        return $user->pegawai && $user->pegawai->id === $pegawai->id;
    }

    public function deleteFoto(User $user, Pegawai $pegawai): bool
    {
        if ($user->hasAnyRole(['super_admin', 'admin_sdm'])) {
            return true;
        }

        return $user->pegawai && $user->pegawai->id === $pegawai->id;
    }

    /**
     * Rincian gaji HANYA tampil untuk Pimpinan, Admin Payroll, dan pemilik data.
     * Atasan, Admin SDM, dan Super Admin DILARANG melihat rincian gaji orang lain.
     */
    public function viewSalary(User $user, Pegawai $pegawai): bool
    {
        return $user->canViewGaji($pegawai);
    }

    public function viewGaji(User $user, Pegawai $pegawai): bool
    {
        return $this->viewSalary($user, $pegawai);
    }
}
