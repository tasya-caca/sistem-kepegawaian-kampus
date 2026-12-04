<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PegawaiJabatan extends Model
{
    protected $table = 'pegawai_jabatan';

    protected $fillable = [
        'pegawai_id',
        'jabatan_id',
        'unit_kerja_id',
        'is_utama',
        'tanggal_mulai',
        'tanggal_selesai',
        'nomor_sk',
    ];

    protected function casts(): array
    {
        return [
            'is_utama' => 'boolean',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }
}
