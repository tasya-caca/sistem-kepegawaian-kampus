<?php

namespace App\Policies;

use App\Models\SlipGaji;
use App\Models\User;

class SlipGajiPolicy
{
    public function view(User $user, SlipGaji $slip): bool
    {
        if ($user->hasAnyRole(['pimpinan', 'admin_payroll'])) {
            return true;
        }

        return $user->pegawai
            && $slip->pegawai_id === $user->pegawai->id
            && $slip->penggajian?->status === 'released';
    }
}
