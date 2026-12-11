<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class BebanMengajar extends Model
{
    use HasFactory, SoftDeletes;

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
        'skema_pengampuan',
        'tanggal_mulai',
        'tanggal_selesai',
        'status_verifikasi',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'catatan_verifikasi',
        'dihentikan_oleh',
        'catatan_penghentian',
        'alasan_hapus',
        'slot_aktif',
    ];

    protected function casts(): array
    {
        return [
            'sks' => 'integer',
            'slot_aktif' => 'integer',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'diverifikasi_pada' => 'datetime',
        ];
    }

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

    public function penghenti(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dihentikan_oleh');
    }

    public function getSkemaLabelAttribute(): string
    {
        return match ($this->skema_pengampuan ?? 'penuh') {
            'paruh_1' => 'Paruh 1 (Pra-UTS)',
            'paruh_2' => 'Paruh 2 (Pasca-UTS)',
            'team_teaching' => 'Team Teaching',
            default => 'Penuh 1 Semester',
        };
    }
}
