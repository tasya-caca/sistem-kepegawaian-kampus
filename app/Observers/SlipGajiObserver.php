<?php

namespace App\Observers;

use App\Models\Penggajian;
use App\Models\SlipGaji;
use RuntimeException;

class SlipGajiObserver
{
    public function creating(SlipGaji $slip): void
    {
        $this->ensurePeriodeIsDraft($slip, 'ditambahkan');
    }

    public function updating(SlipGaji $slip): void
    {
        $this->ensurePeriodeIsDraft($slip, 'diubah');
    }

    public function deleting(SlipGaji $slip): void
    {
        $this->ensurePeriodeIsDraft($slip, 'dihapus');
    }

    protected function ensurePeriodeIsDraft(SlipGaji $slip, string $aksi): void
    {
        $status = Penggajian::whereKey($slip->penggajian_id)->value('status');

        if ($status !== 'draft') {
            throw new RuntimeException("Slip gaji pada periode yang bukan berstatus Draft tidak dapat {$aksi}.");
        }
    }
}
