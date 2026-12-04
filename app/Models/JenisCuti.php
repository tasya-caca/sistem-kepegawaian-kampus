<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisCuti extends Model
{
    protected $table = 'jenis_cuti';

    protected $fillable = [
        'kode',
        'nama',
        'kuota_tahunan',
        'potong_kuota',
        'perlu_lampiran',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'potong_kuota' => 'boolean',
            'perlu_lampiran' => 'boolean',
        ];
    }

    public function pengajuanCutis(): HasMany
    {
        return $this->hasMany(PengajuanCuti::class, 'jenis_cuti_id');
    }
}
