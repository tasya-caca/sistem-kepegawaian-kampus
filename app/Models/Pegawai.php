<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pegawai extends Model
{
    use HasFactory;

    protected $table = 'pegawai';

    protected $fillable = [
        'user_id',
        'nip',
        'nidn',
        'nama_lengkap',
        'gelar_depan',
        'gelar_belakang',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'alamat',
        'no_hp',
        'email_institusi',
        'foto_path',
        'tipe_pegawai',
        'status_kepegawaian',
        'unit_kerja_id',
        'atasan_id',
        'golongan',
        'pangkat',
        'no_rekening',
        'nama_bank',
        'tanggal_masuk',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_masuk' => 'date',
            'is_aktif' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function atasan(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'atasan_id');
    }

    public function bawahan(): HasMany
    {
        return $this->hasMany(Pegawai::class, 'atasan_id');
    }

    public function jabatans(): BelongsToMany
    {
        return $this->belongsToMany(Jabatan::class, 'pegawai_jabatan')
            ->withPivot(['id', 'unit_kerja_id', 'is_utama', 'tanggal_mulai', 'tanggal_selesai', 'nomor_sk'])
            ->where(function ($q) {
                $q->whereNull('pegawai_jabatan.tanggal_selesai')
                    ->orWhere('pegawai_jabatan.tanggal_selesai', '>=', now()->toDateString());
            })
            ->withTimestamps();
    }

    public function semuaJabatans(): BelongsToMany
    {
        return $this->belongsToMany(Jabatan::class, 'pegawai_jabatan')
            ->withPivot(['id', 'unit_kerja_id', 'is_utama', 'tanggal_mulai', 'tanggal_selesai', 'nomor_sk'])
            ->withTimestamps();
    }

    public function pegawaiJabatans(): HasMany
    {
        return $this->hasMany(PegawaiJabatan::class, 'pegawai_id');
    }

    public function riwayatJabatan(): HasMany
    {
        return $this->hasMany(RiwayatJabatan::class, 'pegawai_id')->orderByDesc('tanggal_efektif');
    }

    public function kontrak(): HasMany
    {
        return $this->hasMany(Kontrak::class, 'pegawai_id')->orderByDesc('tanggal_selesai');
    }

    public function kontrakAktif(): HasOne
    {
        return $this->hasOne(Kontrak::class, 'pegawai_id')
            ->where('status', 'aktif')
            ->whereDate('tanggal_selesai', '>=', now()->toDateString())
            ->latest('tanggal_selesai');
    }

    public function presensi(): HasMany
    {
        return $this->hasMany(Presensi::class, 'pegawai_id')->orderByDesc('tanggal');
    }

    public function pengajuanCuti(): HasMany
    {
        return $this->hasMany(PengajuanCuti::class, 'pegawai_id')->latest();
    }

    public function bebanMengajar(): HasMany
    {
        return $this->hasMany(BebanMengajar::class, 'pegawai_id')->latest();
    }

    public function slipGaji(): HasMany
    {
        return $this->hasMany(SlipGaji::class, 'pegawai_id')->latest();
    }

    public function jadwalShift(): HasMany
    {
        return $this->hasMany(JadwalShift::class, 'pegawai_id')->orderBy('tanggal');
    }

    public function getNamaBergelarAttribute(): string
    {
        $parts = array_filter([
            $this->gelar_depan,
            $this->nama_lengkap,
        ]);
        $base = implode(' ', $parts);

        return $this->gelar_belakang ? "{$base}, {$this->gelar_belakang}" : $base;
    }

    public function getJabatanUtamaAttribute(): ?Jabatan
    {
        return $this->jabatans->firstWhere('pivot.is_utama', true) ?? $this->jabatans->first();
    }

    public function getRingkasanJabatanAttribute(): string
    {
        if ($this->jabatans->isEmpty()) {
            return '-';
        }

        return $this->jabatans->pluck('nama')->implode(' / ');
    }

    /**
     * Cek apakah pegawai memegang peran akademik pengelola kurikulum/prodi (Kaprodi / Dekan).
     */
    public function managesAcademicCourses(): bool
    {
        $unit = $this->unitKerja;
        if (! $unit) {
            return false;
        }

        return in_array($unit->tipe, ['fakultas', 'prodi'], true)
            || $this->jabatans()->whereIn('kode', ['STR-DEKAN', 'STR-KAPRODI'])->exists();
    }

    /**
     * Daftar ID unit kerja (fakultas/prodi) yang boleh dikelola mata kuliahnya oleh Kaprodi/Dekan ini.
     *
     * @return array<int>
     */
    public function managedAcademicUnitIds(): array
    {
        $unit = UnitKerja::with('childrenRecursive')->find($this->unit_kerja_id);
        if (! $unit) {
            return [];
        }

        $descendantIds = $unit->descendantIds();

        return UnitKerja::whereIn('id', $descendantIds)
            ->whereIn('tipe', ['fakultas', 'prodi'])
            ->pluck('id')
            ->all();
    }

    /**
     * Daftar ID unit kerja asal mata kuliah yang boleh dipilih oleh dosen saat input SKS.
     *
     * @return array<int>
     */
    public function lecturingCourseUnitIds(): array
    {
        $unit = UnitKerja::with(['parent.parent', 'childrenRecursive'])->find($this->unit_kerja_id);
        if (! $unit) {
            return [];
        }

        $ids = [$unit->id];

        // Sertakan unit prodi turunan jika dosen berada di level fakultas/rumpun (mis. Dekan atau SIEGA)
        foreach ($unit->descendantIds() as $descId) {
            $ids[] = $descId;
        }

        // Sertakan induk hingga level fakultas agar MK tingkat fakultas / rumpun juga tersedia
        $cursor = $unit->parent;
        while ($cursor && in_array($cursor->tipe, ['prodi', 'fakultas'], true)) {
            $ids[] = $cursor->id;
            if ($cursor->tipe === 'fakultas') {
                break;
            }
            $cursor = $cursor->parent;
        }

        return array_values(array_unique($ids));
    }
}
