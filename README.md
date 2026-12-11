# SIMPEG Unika Soegijapranata Semarang

Sistem Informasi Kepegawaian Terpadu **Universitas Katolik Soegijapranata (Unika Soegijapranata), Semarang** berbasis web (Laravel + Blade + Tailwind CSS + Alpine.js + Chart.js + MySQL).  
Lokasi Kampus: **Jl. Pawiyatan Luhur IV/1, Bendan Duwur, Semarang 50234** (di bawah Yayasan Sandjojo).

---

## 1. Fitur Utama

1. **Pencarian Pegawai Terpusat & Kartu Profil Pegawai**
   - Input pencarian tunggal di topbar (autocomplete NIP / NIDN / Nama / Unit Kerja / Jabatan) beserta filter Unit & Tipe Pegawai.
   - Kartu Profil Pegawai menampilkan foto, identitas lengkap, hierarki unit kerja, jabatan (termasuk **rangkap jabatan**), atasan langsung, status kontrak, rekap presensi bulan berjalan, dan rincian total pendapatan (dengan proteksi privasi ketat).
2. **Single Gateway Login & RBAC 6 Role**
   - Satu pintu login menggunakan **NIP atau NIDN** + kata sandi.
   - Proteksi backend via `spatie/laravel-permission` + Policy (`PegawaiPolicy`, `PengajuanCutiPolicy`, `BebanMengajarPolicy`, `SlipGajiPolicy`).
   - Rate-limit percobaan login (5x/menit), hash bcrypt, CSRF protection, blokir akun, lupa/reset kata sandi, wajib ganti kata sandi login pertama, serta **Audit Log** JSON before/after.
3. **Layanan Mandiri Pegawai (ESS)**
   - **Presensi Harian Server-Time:** Absen Masuk & Keluar memakai jam server `Asia/Jakarta`, deteksi keterlambatan otomatis berdasarkan pengaturan, pencegahan absen ganda, dan rekap bulanan responsif HP.
   - **Cuti & Izin:** Hitung hari kerja otomatis (mengabaikan akhir pekan & kalender libur), sisa kuota cuti tahunan, unggah lampiran PDF/JPG, riwayat pengajuan.
   - **Beban Mengajar (SKS):** Khusus Dosen, input mata kuliah/SKS/kelas, status verifikasi atasan.
   - **Jadwal & Catatan Pribadi:** Dosen dapat mencatat kegiatan satu kali, melihat jadwal mendatang di Dashboard, serta menerima pengingat melalui notifikasi aplikasi saat kegiatan dimulai.
   - **Slip Gaji Saya & Cetak PDF:** Daftar slip dirilis per periode + unduh PDF resmi berkop Unika Soegijapranata (`barryvdh/laravel-dompdf`).
   - **Struktur Saya:** Hierarki unit, atasan, bawahan, dan rekan satu unit.
4. **Modul Atasan (Dekan, Kaprodi, Kabiro, Kabag)**
   - Dashboard Dekan merangkum pegawai aktif, dosen/tendik, jumlah program studi, tingkat kehadiran, pengajuan menunggu, sebaran pegawai per program studi, dan tren kehadiran fakultas enam bulan terakhir.
   - Ringkasan pengajuan pada Dashboard Dekan mencakup fakultas untuk pemantauan; hak persetujuan tetap mengikuti atasan langsung.
   - Inbox Persetujuan Cuti/Izin (sinkronisasi otomatis ke presensi jika disetujui), Verifikasi SKS Dosen unitnya, Rekap Presensi Unit (ekspor CSV), dan Daftar Anggota Tim (tanpa melihat nominal gaji bawahan).
5. **Modul Admin SDM (LPSDM)**
   - Dashboard SDM & peringatan kontrak berakhir (30 / 60 / 90 hari), grafik sebaran pegawai per unit.
   - CRUD Master Pegawai (dukungan rangkap jabatan & riwayat mutasi otomatis), CRUD Unit Kerja (tampilan Tree hierarkis dinamis), CRUD Jabatan, Manajemen Jenis Cuti & Kalender Libur, Pengumuman Internal, Kelola User, Impor/Ekspor Massal (CSV/Excel), dan Jadwal Shift Satpam (BAU).
6. **Modul Admin Payroll (BAK) & Kalkulator Gaji**
   - Master Komponen Gaji dinamis (tanpa hardcode).
   - Kalkulator Gaji otomatis:
     - **Tendik:** `Gaji Pokok + Tunjangan Jabatan (termasuk rangkap) + Tunjangan Presensi + Tunjangan Lain - Potongan`
     - **Dosen:** `Gaji Pokok + Tunjangan Jabatan + Tunjangan Presensi + (Total SKS Disetujui × Tarif Honor SKS) + Tunjangan Lain - Potongan`
   - Proses Penggajian bulanan (`Draft` $\rightarrow$ `Locked` permanen $\rightarrow$ `Released` + notifikasi pegawai) dengan snapshot detail di `slip_gaji`.
7. **Modul Pimpinan (Rektor / Warek / Kepala Biro)**
   - Executive Dashboard dengan 4 grafik Chart.js (sebaran unit, rasio dosen vs tendik, tren kehadiran 6 bulan, tren anggaran gaji), Bagan Organisasi interaktif, Pencarian + Kartu Profil lengkap termasuk gaji, dan Laporan Eksekutif PDF/Excel.
8. **Modul Super Admin (BMSI)**
   - Kelola User & Role, Audit Log (filter user, aksi, tanggal, detail JSON), Pengaturan Sistem, dan Backup Database `.sql`.

---

## 2. Catatan Teknis Lingkungan & Ekstensi PHP

- Pengujian sistem dilakukan pada **PHP 8.5.10**, **Laravel 13.11**, **Composer 2.11.3**, **Node.js v22.14.0**, dan **MySQL (Laragon)**.
- `spatie/laravel-permission` (^8.5) dan `barryvdh/laravel-dompdf` (^3.1) berjalan 100% normal di PHP 8.5.10.
- **Catatan `maatwebsite/excel` & `ext-zip`:** Di instalasi Laragon PHP 8.5.10 saat ini, baris `;extension=zip` pada `C:\laragon\bin\php\php-8.5.10-nts-Win32-vs17-x64\php.ini` masih dalam keadaan nonaktif (*commented*), sehingga Composer menolak memasang `phpoffice/phpspreadsheet` sebelum `ext-zip` diaktifkan.
  - **Solusi yang diterapkan:** Fitur impor massal (beserta template unduh) dan ekspor spreadsheet pada aplikasi saat ini menggunakan format **CSV ber-UTF-8 BOM** yang dapat dibuka dan diedit langsung di Microsoft Excel tanpa error meskipun `ext-zip` mati.
  - **Jika ingin mengaktifkan `maatwebsite/excel` (.xlsx native):** Hapus tanda `;` pada `;extension=zip` di `php.ini` (atau gunakan PHP 8.3/8.4 di Laragon), lalu jalankan `composer require maatwebsite/excel`.
- **Asumsi & Keputusan Desain:**
  1. Pada `composer.json`, `"optimize-autoloader"` diset `false` untuk mencegah proses `dump-autoload` macet pada PHP 8.5 Windows.
  2. Penghitungan tunjangan jabatan mendukung **rangkap jabatan** dengan menjumlahkan seluruh jabatan aktif pada tabel pivot `pegawai_jabatan`.
  3. Untuk menjaga konsistensi histori slip gaji, `slip_gaji` menyimpan *snapshot* nilai komponen dan rincian JSON saat penggajian diproses.

---

## 3. Cara Instalasi dan Menjalankan

1. **Masuk ke direktori proyek:**
   ```bash
   cd "c:\laragon\www\tugas manpro"
   ```
2. **Salin dan sesuaikan file environment:**
   ```bash
   copy .env.example .env
   ```
   Pastikan pengaturan database MySQL di `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=simpeg_unika
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. **Instal dependensi PHP & Frontend:**
   ```bash
   composer install
   npm install
   npm run build
   ```
4. **Generate Key, Storage Link, Migrasi & Seeder:**
   ```bash
   php artisan key:generate
   php artisan storage:link
   php artisan migrate --seed
   ```
5. **Jalankan Server Lokal:**
   ```bash
   php artisan serve
   ```
   Buka browser dan akses: **http://127.0.0.1:8000**
6. **Jalankan scheduler di terminal terpisah** agar pengingat jadwal dan tugas otomatis berjalan:
   ```bash
   php artisan schedule:work
   ```
   Untuk produksi, konfigurasi scheduler server agar menjalankan `php artisan schedule:run` setiap menit.

---

## 4. Kredensial Akun Contoh (6 Role + Uji Login Pertama)

Seluruh akun contoh menggunakan kata sandi: **`Password123!`**

| Role | Unit Kerja | NIP / Login ID | NIDN | Nama Pegawai |
| :--- | :--- | :--- | :--- | :--- |
| **Super Admin (BMSI)** | BMSI | `198801012015011001` | - | Antonius Budi Santoso, S.Kom., M.T. |
| **Admin SDM (LPSDM)** | LPSDM | `198902142016032001` | - | Maria Goretti Wulandari, S.Psi., M.M. |
| **Admin Payroll (BAK)** | BAK | `199003202017042001` | - | Elisabeth Ratna Dewi, S.E., M.Ak. |
| **Atasan (Kaprodi SI)** | FIKOM - Sistem Informasi | `198405102012081001` | `0610058401` | Dr. Yohanes Dwi Prasetyo, S.Kom., M.Cs. |
| **Pimpinan (Rektor)** | Rektorat | `197206152000031001` | `0615067201` | Prof. Dr. Ferdinandus Wijaya, S.E., M.Si. |
| **Pegawai (Dosen)** | FIKOM - Sistem Informasi | `199208152020122001` | `0615089201` | Dr. Aulia Rahmawati, S.Kom., M.Kom. |
| **Uji Ganti Password Login 1** | BMSI (Kontrak) | `199901012025011099` | - | Damianus Bagus Prakoso, S.Kom. |

---

## 5. Diagram ERD (Entity Relationship Diagram)

```mermaid
erDiagram
    USERS ||--o| PEGAWAI : "memiliki akun"
    USERS ||--o{ NOTIFIKASI : "menerima"
    USERS ||--o{ AUDIT_LOG : "tercatat"
    UNIT_KERJA ||--o{ UNIT_KERJA : "parent_id (hierarki)"
    UNIT_KERJA ||--o{ PEGAWAI : "penempatan"
    JABATAN ||--o{ PEGAWAI_JABATAN : "jabatan"
    PEGAWAI ||--o{ PEGAWAI_JABATAN : "rangkap jabatan"
    PEGAWAI ||--o{ PEGAWAI : "atasan_id"
    PEGAWAI ||--o{ RIWAYAT_JABATAN : "mutasi/promosi"
    PEGAWAI ||--o{ KONTRAK : "masa kontrak"
    PEGAWAI ||--o{ PRESENSI : "kehadiran harian"
    JENIS_CUTI ||--o{ PENGAJUAN_CUTI : "kategori"
    PEGAWAI ||--o{ PENGAJUAN_CUTI : "mengajukan"
    PEGAWAI ||--o{ BEBAN_MENGAJAR : "SKS dosen"
    PEGAWAI ||--o{ JADWAL_SHIFT : "shift satpam"
    PENGGAJIAN ||--o{ SLIP_GAJI : "periode snapshot"
    PEGAWAI ||--o{ SLIP_GAJI : "menerima"
```

---

## 6. Checklist Uji Black-Box

| No | Modul / Fitur | Skenario Uji | Input | Hasil yang Diharapkan | Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | Login Single Gateway | Login dengan NIP dan NIDN | NIP `199208152020122001` / NIDN `0615089201` + `Password123!` | Berhasil masuk dan diarahkan ke `/dashboard` sesuai role | Lulus |
| 2 | Keamanan Akun Diblokir | Login memakai akun nonaktif | User dengan `is_active = false` | Ditolak dengan pesan error akun diblokir | Lulus |
| 3 | Wajib Ganti Sandi Pertama | Login user baru/reset | NIP `199901012025011099` + `Password123!` | Diarahkan paksa ke `/ganti-password-wajib` hingga sandi diubah | Lulus |
| 4 | RBAC Backend | Pegawai akses halaman Admin SDM | GET `/admin/pegawai` sebagai role `pegawai` | HTTP `403 Forbidden` | Lulus |
| 5 | Pencarian Global & Kartu Profil | Cari pegawai & cek privasi gaji | Cari "Aulia", buka Kartu sebagai Admin SDM, Atasan, Pimpinan, Pemilik | Admin SDM & Atasan tidak melihat rincian gaji; Pimpinan, Payroll & Pemilik dapat melihat | Lulus |
| 6 | Presensi Harian | Absen masuk, cegah ganda, absen keluar | Klik Absen Masuk 2x lalu Absen Keluar | Absen 1 sukses jam server, Absen 2 ditolak, Absen Keluar sukses | Lulus |
| 7 | Cuti & Approval Atasan | Pengajuan cuti hari kerja + approve | Pengajuan Senin–Selasa + Setujui oleh Atasan | Durasi 2 hari kerja, presensi otomatis menjadi `izin`, notifikasi terkirim | Lulus |
| 8 | Beban Mengajar SKS | Input SKS dosen vs akses tendik | Input MK 3 SKS oleh dosen; akses `/sks` oleh tendik | Dosen berhasil & diverifikasi atasan; Tendik mendapat `403` | Lulus |
| 9 | Kalkulator & Kunci Gaji | Hitung gaji, kunci, rilis, cetak PDF | Generate periode -> Lock -> Re-generate -> Release -> Unduh PDF | Gaji dihitung tepat, periode terkunci tidak bisa diubah ulang, PDF terunduh | Lulus |
| 10 | Privasi Slip Gaji PDF | Unduh slip milik pegawai lain | Pegawai A akses PDF slip milik Pegawai B | HTTP `403 Forbidden` | Lulus |
| 11 | Dashboard SDM & Pimpinan | Render grafik & filter kontrak | Buka `/dashboard` sebagai Admin SDM & Pimpinan | Grafik Chart.js dan peringatan kontrak 30/60/90 hari tampil tanpa error | Lulus |
| 12 | Impor/Ekspor, Audit & Backup | Ekspor, impor CSV, audit log, backup SQL | Unggah CSV pegawai, ubah pengaturan, unduh backup `.sql` | Data pegawai baru masuk DB, perubahan tercatat di Audit Log, file SQL terunduh | Lulus |

---

## 7. Pengujian Otomatis (Automated Feature Tests)

Jalankan seluruh pengujian otomatis Laravel:
```bash
php artisan test
```
