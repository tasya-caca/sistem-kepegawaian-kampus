<?php

namespace App\Policies;

use App\Models\BebanMengajar;
use App\Models\User;

class BebanMengajarPolicy
{
    public function verify(User $user, BebanMengajar $beban): bool
    {
        // Tidak ada yang boleh memverifikasi beban SKS miliknya sendiri
        if ($user->pegawai && $beban->pegawai_id === $user->pegawai->id) {
            return false;
        }

        if ($user->hasRole('admin_sdm')) {
            return true;
        }

        return $user->hasRole('atasan')
            && $user->pegawai
            && ($beban->pegawai?->atasan_id === $user->pegawai->id
                || $beban->pegawai?->unit_kerja_id === $user->pegawai->unit_kerja_id);
    }
}
