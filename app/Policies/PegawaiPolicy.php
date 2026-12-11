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
     * Profil Publik hanya untuk pihak berwenang (Admin SDM, Admin Payroll, Pimpinan,
     * Atasan untuk anggota unitnya) atau pemilik data itu sendiri.
     * Pegawai biasa dan Super Admin dilarang melihat profil pegawai lain.
     */
    public function viewPublic(User $user, Pegawai $pegawai): bool
    {
        if ($this->viewFull($user, $pegawai)) {
            return true;
        }

        return $user->hasRole('atasan')
            && $user->pegawai
            && (bool) $pegawai->is_aktif
            && $pegawai->unit_kerja_id === $user->pegawai->unit_kerja_id;
    }

    /**
     * Profil lengkap sesuai prinsip hak minimum:
     * - Pemilik profil itu sendiri
     * - Admin SDM & Pimpinan
     * - Admin Payroll (untuk rincian gaji & ringkasan presensi periode)
     * - Atasan (khusus bawahan langsungnya)
     * Super Admin tidak mengakses kartu detail pegawai lain (cukup Profil Publik & Kelola Akun).
     */
    public function viewFull(User $user, Pegawai $pegawai): bool
    {
        if ($user->hasAnyRole(['admin_sdm', 'admin_payroll', 'pimpinan'])) {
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

    /**
     * Kontrak kerja, kontak pribadi, dan riwayat mutasi (tidak dibutuhkan Admin Payroll / Super Admin).
     */
    public function viewContractAndHistory(User $user, Pegawai $pegawai): bool
    {
        if ($user->hasAnyRole(['admin_sdm', 'pimpinan'])) {
            return true;
        }

        if ($user->pegawai && $user->pegawai->id === $pegawai->id) {
            return true;
        }

        return $user->hasRole('atasan')
            && $user->pegawai
            && $pegawai->atasan_id === $user->pegawai->id;
    }

    /**
     * Log presensi harian (jam masuk/keluar hari ini): tidak dibutuhkan Admin Payroll / Super Admin.
     */
    public function viewDailyAttendance(User $user, Pegawai $pegawai): bool
    {
        return $this->viewContractAndHistory($user, $pegawai);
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
}
