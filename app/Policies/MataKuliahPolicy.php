<?php

namespace App\Policies;

use App\Models\MataKuliah;
use App\Models\User;

class MataKuliahPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('atasan')
            && $user->pegawai !== null
            && $user->pegawai->managesAcademicCourses();
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, MataKuliah $mataKuliah): bool
    {
        if (! $this->viewAny($user)) {
            return false;
        }

        return in_array($mataKuliah->unit_kerja_id, $user->pegawai->managedAcademicUnitIds(), true);
    }
}
