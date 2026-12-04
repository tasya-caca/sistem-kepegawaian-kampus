<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Jabatan extends Model
{
    use HasFactory;

    protected $table = 'jabatan';

    protected $fillable = [
        'kode',
        'nama',
        'jenis',
        'golongan',
        'tunjangan_default',
        'level',
        'is_pimpinan',
        'is_atasan',
    ];

    protected function casts(): array
    {
        return [
            'tunjangan_default' => 'decimal:2',
            'is_pimpinan' => 'boolean',
            'is_atasan' => 'boolean',
        ];
    }

    public function pegawais(): BelongsToMany
    {
        return $this->belongsToMany(Pegawai::class, 'pegawai_jabatan')
            ->withPivot(['id', 'unit_kerja_id', 'is_utama', 'tanggal_mulai', 'tanggal_selesai', 'nomor_sk'])
            ->withTimestamps();
    }
}
