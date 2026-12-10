<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlipGaji extends Model
{
    protected $table = 'slip_gaji';

    protected $fillable = [
        'penggajian_id',
        'pegawai_id',
        'nip_snapshot',
        'nama_snapshot',
        'unit_snapshot',
        'jabatan_snapshot',
        'tipe_pegawai_snapshot',
        'hari_hadir',
        'jumlah_terlambat',
        'jumlah_alpa',
        'total_sks',
        'gaji_pokok',
        'tunjangan_jabatan',
        'tunjangan_presensi',
        'honor_sks',
        'tunjangan_lain',
        'total_potongan',
        'total_diterima',
        'potongan_melebihi_pendapatan',
        'rincian_json',
    ];

    protected function casts(): array
    {
        return [
            'gaji_pokok' => 'integer',
            'tunjangan_jabatan' => 'integer',
            'tunjangan_presensi' => 'integer',
            'honor_sks' => 'integer',
            'tunjangan_lain' => 'integer',
            'total_potongan' => 'integer',
            'total_diterima' => 'integer',
            'potongan_melebihi_pendapatan' => 'boolean',
            'rincian_json' => 'array',
        ];
    }

    public function penggajian(): BelongsTo
    {
        return $this->belongsTo(Penggajian::class, 'penggajian_id');
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }
}
