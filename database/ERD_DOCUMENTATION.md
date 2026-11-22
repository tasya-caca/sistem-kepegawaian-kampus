# DOKUMENTASI ERD (ENTITY RELATIONSHIP DIAGRAM)
**Sistem Informasi Kepegawaian Kampus**
*Disusun oleh: Agustina Tasya Tara (24.N1.0019) - Backend & Database Specialist*

---

## 1. Relasi Entitas Database

```
+----------------+          +-------------------+          +----------------+
|   unit_kerja   | 1      N |      pegawai      | N      1 |    jabatan     |
+----------------+----------+-------------------+----------+----------------+
                            | 1               1 |
                            |         +---------+
                            |         |
                            | 1     1 |
                     +---------------+
                     |     users     |
                     +---------------+
                            |
           +----------------+----------------+
           | 1                             1 |
           | N                             | N
+-------------------+             +-----------------------+
|     presensi      |             | pengajuan_izin        |
+-------------------+             +-----------------------+
           | 1
           | N
+---------------------------+
|   beban_mengajar_dosen    |
+---------------------------+
```

---

## 2. Rincian Modul & Tanggung Jawab Database (Tasya)

### A. Tabel `presensi`
- Menangani pencatatan absensi masuk dan keluar real-time.
- Memiliki constraint `UNIQUE(pegawai_id, tanggal)` agar satu pegawai hanya memiliki 1 baris presensi per hari.
- Kolom: `id`, `pegawai_id`, `tanggal`, `jam_masuk`, `jam_keluar`, `status_kehadiran`, `kategori_disiplin`, `keterangan`, `ip_address`, `stempel_server`.
- Penilaian 3-Tier Kedisiplinan: Sangat Baik (&le; 08:15 WIB), Terlambat Ringan/Toleransi (08:16-08:30 WIB), Terlambat Berat (&gt; 08:30 WIB).

### B. Tabel `pengajuan_izin`
- Menangani alur formulir izin/cuti/sakit pegawai.
- Memiliki status verifikasi (`Pending`, `Disetujui`, `Ditolak`) yang diproses oleh Admin atau Atasan.
- Menyimpan tautan unggah dokumen pendukung seperti surat dokter / surat izin.

### C. Tabel `beban_mengajar_dosen`
- Menampung data penginputan mata kuliah, beban SKS, dan kelas yang diampu oleh Dosen.
- Terdapat kolom otomatis terhitung (`total_honor`) sebagai dasar perhitungan tambahan pada modul penggajian (integrasi dengan tugas Jenny).
