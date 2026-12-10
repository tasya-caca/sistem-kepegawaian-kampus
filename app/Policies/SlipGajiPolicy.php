<?php

namespace App\Policies;

use App\Models\SlipGaji;
use App\Models\User;

class SlipGajiPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, SlipGaji $slip): bool
    {
        if ($user->hasRole('admin_payroll')) {
            return true;
        }

        if ($user->hasRole('pimpinan')) {
            return $slip->penggajian
                && in_array($slip->penggajian->status, ['locked', 'released'], true);
        }

        return $user->pegawai
            && $slip->pegawai_id === $user->pegawai->id
            && $slip->penggajian?->status === 'released';
    }
}
