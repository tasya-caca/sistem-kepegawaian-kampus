<?php

namespace App\Policies;

use App\Models\PengajuanCuti;
use App\Models\User;

class PengajuanCutiPolicy
{
    public function view(User $user, PengajuanCuti $cuti): bool
    {
        if ($user->hasAnyRole(['admin_sdm', 'pimpinan'])) {
            return true;
        }

        if ($user->pegawai && $cuti->pegawai_id === $user->pegawai->id) {
            return true;
        }

        return $user->hasRole('atasan')
            && $user->pegawai
            && $cuti->pegawai?->atasan_id === $user->pegawai->id;
    }

    public function approve(User $user, PengajuanCuti $cuti): bool
    {
        if ($user->hasRole('admin_sdm')) {
            return true;
        }

        return $user->hasRole('atasan')
            && $user->pegawai
            && $cuti->pegawai?->atasan_id === $user->pegawai->id;
    }
}
