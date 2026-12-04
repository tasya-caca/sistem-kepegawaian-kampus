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
        'rincian_json',
    ];

    protected function casts(): array
    {
        return [
            'gaji_pokok' => 'decimal:2',
            'tunjangan_jabatan' => 'decimal:2',
            'tunjangan_presensi' => 'decimal:2',
            'honor_sks' => 'decimal:2',
            'tunjangan_lain' => 'decimal:2',
            'total_potongan' => 'decimal:2',
            'total_diterima' => 'decimal:2',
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
