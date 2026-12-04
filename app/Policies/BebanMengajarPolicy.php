<?php

namespace App\Policies;

use App\Models\BebanMengajar;
use App\Models\User;

class BebanMengajarPolicy
{
    public function verify(User $user, BebanMengajar $beban): bool
    {
        if ($user->hasRole('admin_sdm')) {
            return true;
        }

        return $user->hasRole('atasan')
            && $user->pegawai
            && ($beban->pegawai?->atasan_id === $user->pegawai->id
                || $beban->pegawai?->unit_kerja_id === $user->pegawai->unit_kerja_id);
    }
}
