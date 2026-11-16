# SISTEM INFORMASI KEPEGAWAIAN KAMPUS
**Universitas Katolik Soegijapranata - Gasal 2026/2027**

Proyek Sistem Informasi Kepegawaian Universitas Berbasis Web yang terintegrasi secara generik dengan fitur pencarian data pegawai terpusat, struktur kerja/jabatan, rekapitulasi kehadiran (presensi), hingga rincian total pendapatan.

---

## 👥 Tim Pengembang & Pembagian Tugas
1. **Amiria Hia (24.N1.0042)** - *Lead Developer & System Analyst*
   - Modul Autentikasi (Multi-role login: Admin, Pegawai, Rektor)
   - Manajemen Akun & Hak Akses
   - CRUD Master Data Pegawai & Unit Kerja
   - Pencarian Global Pegawai (NIP/Nama/Unit)

2. **Agustina Tasya Tara (24.N1.0019)** - *Backend & Database Specialist*
   - Perancangan Skema & Relasi Database Universitas (ERD & `schema.sql`)
   - API & Antarmuka Pencatatan Presensi Masuk & Keluar Harian
   - Modul Input Beban Mengajar Dosen (SKS) & Rekap Presensi Bulanan
   - Fitur Pengajuan & Verifikasi Izin / Cuti Pegawai

3. **Monika Jeni Wati (24.N1.0044)** - *Frontend & Analytics Specialist*
   - Algoritma Kalkulator Gaji Generik (Gaji Pokok + Tunjangan + Presensi + Honor SKS)
   - Komponen UI Kartu Profil Pegawai
   - Modul Pencetakan Slip Gaji Resmi (PDF)
   - Executive Dashboard Rektor (Grafik Analitik SDM & Anggaran)

---

## 🌿 Alur Branching (Git Flow)
- `main` : Kode produksi akhir yang siap dipakai.
- `develop` : Branch integrasi utama untuk menggabungkan semua fitur modul.
- `feature/presensi-database-tasya` : Branch pengerjaan modul presensi, izin/cuti, SKS, dan database (Tasya).
- `feature/auth-masterdata-mia` : Branch pengerjaan autentikasi & master data pegawai (Mia).
- `feature/kalkulator-dashboard-jenny` : Branch pengerjaan kalkulator gaji & dashboard (Jenny).

---

## 📅 Timeline Proyek (06 Nov – 05 Des 2026)
- **Fase 1 (06 - 09 Nov 2026):** Inisialisasi & Desain Sistem (Setup Repo, ERD, Schema SQL, Wireframe).
- **Fase 2 (10 - 19 Nov 2026):** Koding Modul Utama (Auth, Presensi & SKS, Kalkulator Gaji).
- **Fase 3 (20 - 26 Nov 2026):** Integrasi, Pull Request ke `develop`, Dashboard Rektor.
- **Fase 4 (27 Nov - 05 Des 2026):** Blackbox Testing, Bug Fixing, Merge ke `main`, Laporan Akhir.
