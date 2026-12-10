<?php

namespace App\Exceptions;

use App\Models\Pegawai;
use RuntimeException;

class KomponenGajiTidakLengkapException extends RuntimeException
{
    /**
     * @param  array<int, string>  $komponenKurang
     */
    public function __construct(
        public readonly Pegawai $pegawai,
        public readonly array $komponenKurang,
    ) {
        $daftar = implode(', ', $komponenKurang);
        parent::__construct(
            "Komponen gaji wajib untuk {$pegawai->nama_bergelar} (NIP: {$pegawai->nip}) belum diatur: {$daftar}."
        );
    }
}
