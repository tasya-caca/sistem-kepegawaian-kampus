<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BebanMengajar extends Model
{
    use HasFactory;

    protected $table = 'beban_mengajar';

    protected $fillable = [
        'pegawai_id',
        'mata_kuliah_id',
        'tahun_akademik',
        'semester',
        'kode_mk',
        'nama_mk',
        'sks',
        'kelas',
        'status_verifikasi',
        'diverifikasi_oleh',
        'catatan_verifikasi',
    ];

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class, 'mata_kuliah_id');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }
}
