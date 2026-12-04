<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatJabatan extends Model
{
    protected $table = 'riwayat_jabatan';

    protected $fillable = [
        'pegawai_id',
        'jabatan_id',
        'unit_kerja_id',
        'jenis_perubahan',
        'jabatan_nama',
        'unit_nama',
        'nomor_sk',
        'tanggal_efektif',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_efektif' => 'date',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }
}
