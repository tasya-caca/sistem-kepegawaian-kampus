<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnitKerja extends Model
{
    use HasFactory;

    protected $table = 'unit_kerja';

    protected $fillable = [
        'parent_id',
        'kode',
        'nama',
        'tipe',
        'jenjang',
        'deskripsi',
        'urutan',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(UnitKerja::class, 'parent_id')->orderBy('urutan')->orderBy('nama');
    }

    public function childrenRecursive(): HasMany
    {
        return $this->children()->with('childrenRecursive');
    }

    public function pegawai(): HasMany
    {
        return $this->hasMany(Pegawai::class, 'unit_kerja_id');
    }

    public function getTipeLabelAttribute(): string
    {
        return match ($this->tipe) {
            'rektorat' => 'Rektorat',
            'biro' => 'Biro',
            'lembaga' => 'Lembaga',
            'upt' => 'UPT / Layanan',
            'fakultas' => 'Fakultas',
            'prodi' => 'Program Studi',
            'bagian' => 'Bagian / TU',
            default => ucfirst($this->tipe),
        };
    }

    /**
     * Kumpulkan ID unit ini beserta seluruh sub-unit turunannya.
     *
     * @return array<int>
     */
    public function descendantIds(): array
    {
        $ids = [$this->id];
        foreach ($this->children as $child) {
            $ids = array_merge($ids, $child->descendantIds());
        }

        return $ids;
    }
}
