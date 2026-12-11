<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MataKuliah extends Model
{
    use HasFactory;

    protected $table = 'mata_kuliah';

    protected $fillable = [
        'unit_kerja_id',
        'kode_mk',
        'nama_mk',
        'sks',
        'semester_rekomendasi',
        'is_aktif',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'sks' => 'integer',
            'is_aktif' => 'boolean',
        ];
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function bebanMengajars(): HasMany
    {
        return $this->hasMany(BebanMengajar::class, 'mata_kuliah_id');
    }
}
