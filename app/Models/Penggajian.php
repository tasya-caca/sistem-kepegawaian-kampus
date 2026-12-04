<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penggajian extends Model
{
    protected $table = 'penggajian';

    protected $fillable = [
        'bulan',
        'tahun',
        'status',
        'total_pegawai',
        'total_anggaran',
        'diproses_oleh',
        'locked_at',
        'released_at',
    ];

    protected function casts(): array
    {
        return [
            'total_anggaran' => 'decimal:2',
            'locked_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    public function slipGajis(): HasMany
    {
        return $this->hasMany(SlipGaji::class, 'penggajian_id');
    }

    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    public function getPeriodeLabelAttribute(): string
    {
        $bulanList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return ($bulanList[$this->bulan] ?? $this->bulan) . ' ' . $this->tahun;
    }
}
