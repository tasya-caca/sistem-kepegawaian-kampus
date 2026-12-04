-- ==============================================================
-- SKEMA DATABASE SISTEM INFORMASI KEPEGAWAIAN KAMPUS
-- Database: db_kepegawaian_kampus (atau kepegawaian)
-- ==============================================================

CREATE DATABASE IF NOT EXISTS `db_kepegawaian_kampus` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_kepegawaian_kampus`;

-- 1. Tabel Unit Kerja (Biro, Lembaga, Fakultas, UPT)
CREATE TABLE IF NOT EXISTS `unit_kerja` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `kode_unit` VARCHAR(20) NOT NULL UNIQUE,
    `nama_unit` VARCHAR(150) NOT NULL,
    `kategori` ENUM('Biro', 'Fakultas', 'Lembaga', 'UPT', 'Rektorat') NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Tabel Jabatan (Struktural & Fungsional)
CREATE TABLE IF NOT EXISTS `jabatan` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nama_jabatan` VARCHAR(100) NOT NULL,
    `kategori` ENUM('Struktural', 'Fungsional', 'Staf') NOT NULL,
    `tunjangan_jabatan` DECIMAL(15,2) DEFAULT 0.00,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Tabel Akun Pengguna (Single Gateway Multi-role)
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE, -- Menggunakan NIP/NIDN
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'pegawai', 'rektor') NOT NULL DEFAULT 'pegawai',
    `status_aktif` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 4. Tabel Master Pegawai (Dosen & Staf/Tendik)
CREATE TABLE IF NOT EXISTS `pegawai` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL UNIQUE,
    `nip` VARCHAR(30) NOT NULL UNIQUE,
    `nidn` VARCHAR(30) NULL,
    `nama_lengkap` VARCHAR(150) NOT NULL,
    `jenis_pegawai` ENUM('Dosen', 'Staf/Tendik') NOT NULL,
    `unit_kerja_id` INT NOT NULL,
    `jabatan_id` INT NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `no_hp` VARCHAR(20) NULL,
    `gaji_pokok` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `tunjangan_presensi` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `foto` VARCHAR(255) DEFAULT 'default.png',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`unit_kerja_id`) REFERENCES `unit_kerja`(`id`) ON DELETE RESTRICT,
    FOREIGN KEY (`jabatan_id`) REFERENCES `jabatan`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 5. Tabel Presensi Harian Real-time
CREATE TABLE IF NOT EXISTS `presensi` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `pegawai_id` INT NOT NULL,
    `tanggal` DATE NOT NULL,
    `jam_masuk` TIME NULL,
    `jam_keluar` TIME NULL,
    `status_kehadiran` ENUM('Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa') NOT NULL DEFAULT 'Alpa',
    `kategori_disiplin` ENUM('Sangat Baik', 'Terlambat Ringan', 'Terlambat Berat') DEFAULT 'Sangat Baik',
    `keterangan` TEXT NULL,
    `ip_address` VARCHAR(45) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_presensi_harian` (`pegawai_id`, `tanggal`),
    FOREIGN KEY (`pegawai_id`) REFERENCES `pegawai`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. Tabel Pengajuan Cuti dan Izin Pegawai
CREATE TABLE IF NOT EXISTS `pengajuan_izin` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `pegawai_id` INT NOT NULL,
    `jenis_pengajuan` ENUM('Cuti Tahunan', 'Cuti Melahirkan', 'Izin Penting', 'Sakit') NOT NULL,
    `tanggal_mulai` DATE NOT NULL,
    `tanggal_selesai` DATE NOT NULL,
    `jumlah_hari` INT NOT NULL DEFAULT 1,
    `alasan` TEXT NOT NULL,
    `dokumen_pendukung` VARCHAR(255) NULL,
    `status_verifikasi` ENUM('Pending', 'Disetujui', 'Ditolak') NOT NULL DEFAULT 'Pending',
    `diverifikasi_oleh` INT NULL,
    `catatan_verifikasi` TEXT NULL,
    `tanggal_verifikasi` DATETIME NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`pegawai_id`) REFERENCES `pegawai`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`diverifikasi_oleh`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 7. Tabel Beban Mengajar Dosen (SKS & Team Teaching)
CREATE TABLE IF NOT EXISTS `beban_mengajar_dosen` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `dosen_id` INT NOT NULL,
    `semester` ENUM('Gasal', 'Genap', 'Pendek') NOT NULL,
    `tahun_akademik` VARCHAR(15) NOT NULL,
    `kode_mata_kuliah` VARCHAR(20) NOT NULL,
    `nama_mata_kuliah` VARCHAR(150) NOT NULL,
    `jumlah_sks` INT NOT NULL DEFAULT 1,
    `kelas` VARCHAR(10) NOT NULL,
    `periode_mengajar` VARCHAR(50) NOT NULL DEFAULT 'Semester Penuh',
    `dosen_mitra` VARCHAR(100) NULL,
    `status_tahap` VARCHAR(50) NOT NULL DEFAULT 'Sedang Berjalan',
    `honor_per_sks` DECIMAL(15,2) NOT NULL DEFAULT 100000.00,
    `total_honor` DECIMAL(15,2) GENERATED ALWAYS AS (`jumlah_sks` * `honor_per_sks`) STORED,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`dosen_id`) REFERENCES `pegawai`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==============================================================
-- DATA DUMMY AWAL (SEEDER LENGKAP)
-- ==============================================================

-- 1. Unit Kerja
INSERT INTO `unit_kerja` (`id`, `kode_unit`, `nama_unit`, `kategori`) VALUES
(1, 'UK-01', 'Fakultas Ilmu Komputer', 'Fakultas'),
(2, 'UK-02', 'Biro Kepegawaian & BAUK', 'Biro'),
(3, 'UK-03', 'Rektorat', 'Rektorat'),
(4, 'UK-04', 'UPT Perpustakaan', 'UPT')
ON DUPLICATE KEY UPDATE `nama_unit` = VALUES(`nama_unit`);

-- 2. Jabatan
INSERT INTO `jabatan` (`id`, `nama_jabatan`, `kategori`, `tunjangan_jabatan`) VALUES
(1, 'Dosen Tetap', 'Fungsional', 1500000.00),
(2, 'Staf Administrasi', 'Staf', 750000.00),
(3, 'Kepala Biro Kepegawaian', 'Struktural', 3000000.00),
(4, 'Rektor Universitas', 'Struktural', 7000000.00)
ON DUPLICATE KEY UPDATE `tunjangan_jabatan` = VALUES(`tunjangan_jabatan`);

-- 3. Akun Pengguna (Users)
INSERT INTO `users` (`id`, `username`, `password`, `role`, `status_aktif`) VALUES
(1, 'admin', MD5('admin123'), 'admin', 1),
(2, '199208152020122001', MD5('password123'), 'pegawai', 1),
(3, 'rektor', MD5('rektor123'), 'rektor', 1),
(4, '198003252008121001', MD5('password123'), 'pegawai', 1),
(5, '199706152022032002', MD5('password123'), 'pegawai', 1),
(6, '198504122010121002', MD5('password123'), 'pegawai', 1),
(7, '198909202015042001', MD5('password123'), 'pegawai', 1),
(8, '199501102021021003', MD5('password123'), 'pegawai', 1)
ON DUPLICATE KEY UPDATE `status_aktif` = VALUES(`status_aktif`);

-- 4. Data Master Pegawai
INSERT INTO `pegawai` (`id`, `user_id`, `nip`, `nidn`, `nama_lengkap`, `jenis_pegawai`, `unit_kerja_id`, `jabatan_id`, `email`, `no_hp`, `gaji_pokok`, `tunjangan_presensi`) VALUES
(1, 2, '199208152020122001', '0615089201', 'Dr. Aulia Rahmawati, S.Kom., M.Kom.', 'Dosen', 1, 1, 'aulia.rahmawati@unika.ac.id', '081234567890', 4500000.00, 500000.00),
(2, 3, '197705152002121001', '0615057701', 'Prof. Dr. Ridwan Sanjaya, S.E., S.Kom., MS.IEC.', 'Dosen', 3, 4, 'ridwan.sanjaya@unika.ac.id', '081234567891', 7500000.00, 500000.00),
(3, 4, '198003252008121001', NULL, 'Hendro Kusumo, S.Sos., M.AP.', 'Staf/Tendik', 2, 3, 'hendro.kusumo@unika.ac.id', '081234567892', 4000000.00, 500000.00),
(4, 5, '199706152022032002', NULL, 'Dewi Sartika, A.Md.', 'Staf/Tendik', 2, 2, 'dewi.sartika@unika.ac.id', '081234567893', 3200000.00, 500000.00),
(5, 6, '198504122010121002', '0612048502', 'Bambang Wijanarko, S.T., M.T.', 'Dosen', 1, 1, 'bambang.w@unika.ac.id', '081234567894', 4500000.00, 500000.00),
(6, 7, '198909202015042001', '0620098901', 'Siti Nurhaliza, S.Kom., M.Cs.', 'Dosen', 1, 1, 'siti.nurhaliza@unika.ac.id', '081234567895', 4500000.00, 500000.00),
(7, 8, '199501102021021003', NULL, 'Eko Prasetyo, S.Kom.', 'Staf/Tendik', 4, 2, 'eko.prasetyo@unika.ac.id', '081234567896', 3200000.00, 500000.00)
ON DUPLICATE KEY UPDATE `nama_lengkap` = VALUES(`nama_lengkap`), `email` = VALUES(`email`), `jenis_pegawai` = VALUES(`jenis_pegawai`);

-- 5. Data Dummy Presensi
INSERT INTO `presensi` (`pegawai_id`, `tanggal`, `jam_masuk`, `jam_keluar`, `status_kehadiran`, `keterangan`) VALUES
(1, '2026-11-13', '07:45:10', '16:30:20', 'Hadir', 'Presensi tepat waktu'),
(1, '2026-11-14', '08:05:00', '16:15:00', 'Terlambat', 'Terlambat 5 menit'),
(1, '2026-11-15', '07:50:30', '16:00:10', 'Hadir', 'Presensi tepat waktu')
ON DUPLICATE KEY UPDATE `status_kehadiran` = VALUES(`status_kehadiran`);

-- 6. Data Dummy Pengajuan Izin
INSERT INTO `pengajuan_izin` (`pegawai_id`, `jenis_pengajuan`, `tanggal_mulai`, `tanggal_selesai`, `jumlah_hari`, `alasan`, `status_verifikasi`, `catatan_verifikasi`) VALUES
(1, 'Cuti Tahunan', '2026-11-01', '2026-11-03', 3, 'Keperluan keluarga di luar kota', 'Disetujui', 'Disetujui Dekan Fakultas')
ON DUPLICATE KEY UPDATE `status_verifikasi` = VALUES(`status_verifikasi`);

-- 7. Data Dummy Beban SKS Dosen (Termasuk Kasus Team Teaching Unika)
INSERT INTO `beban_mengajar_dosen` (`id`, `dosen_id`, `semester`, `tahun_akademik`, `kode_mata_kuliah`, `nama_mata_kuliah`, `jumlah_sks`, `kelas`, `periode_mengajar`, `dosen_mitra`, `status_tahap`, `honor_per_sks`) VALUES
(1, 1, 'Gasal', '2026/2027', 'SI-204', 'Manajemen Proyek SI', 3, 'A', 'Semester Penuh', NULL, 'Sedang Berjalan', 100000.00),
(2, 1, 'Gasal', '2026/2027', 'SI-301', 'Basis Data Terdistribusi', 3, 'B', 'Pra-UTS (Paruh 1)', 'Bambang Wijanarko, S.T., M.T.', 'Selesai Mengajar', 100000.00),
(3, 1, 'Gasal', '2026/2027', 'SI-102', 'Algoritma & Pemrograman', 4, 'A', 'Semester Penuh', NULL, 'Sedang Berjalan', 100000.00),
(4, 1, 'Gasal', '2026/2027', 'SI-405', 'Kapita Selekta Sistem Informasi', 2, '01', 'Pasca-UTS (Paruh 2)', 'Siti Nurhaliza, S.Kom., M.Cs.', 'Sedang Berjalan', 100000.00)
ON DUPLICATE KEY UPDATE `honor_per_sks` = VALUES(`honor_per_sks`);

-- ==============================================================
-- 8. Papan Pengumuman Kampus & Edaran Rektorat
-- ==============================================================
CREATE TABLE IF NOT EXISTS `pengumuman` (
  `id` INT(11) AUTO_INCREMENT PRIMARY KEY,
  `judul` VARCHAR(255) NOT NULL,
  `isi` TEXT NOT NULL,
  `kategori` ENUM('Rektorat', 'Akademik', 'Kepegawaian', 'Hari Libur') NOT NULL DEFAULT 'Kepegawaian',
  `prioritas` ENUM('Normal', 'Penting', 'Mendesak') NOT NULL DEFAULT 'Normal',
  `tanggal_terbit` DATE NOT NULL,
  `dibuat_oleh` VARCHAR(100) DEFAULT 'Biro Kepegawaian',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO `pengumuman` (`id`, `judul`, `isi`, `kategori`, `prioritas`, `tanggal_terbit`, `dibuat_oleh`) VALUES
(1, 'Edaran Rektorat: Pengunggahan Laporan BKD Semester Gasal 2026/2027', 'Diberitahukan kepada seluruh Dosen Tetap Universitas untuk mengunggah dokumen luaran Tridharma dan bukti mengajar paling lambat 20 Desember 2026 sebagai syarat pencairan Tunjangan Kinerja.', 'Rektorat', 'Penting', '2026-11-20', 'Rektorat Universitas'),
(2, 'Jadwal Libur Nasional & Cuti Bersama Dies Natalis Kampus', 'Sehubungan dengan peringatan Dies Natalis Universitas, seluruh kegiatan operasional administrasi kampus diliburkan pada Jumat, 04 Desember 2026. Pelayanan dibuka kembali Senin berikutnya.', 'Hari Libur', 'Normal', '2026-11-25', 'Biro Kepegawaian & BAUK'),
(3, 'Pembukaan Pendaftaran Hibah Penelitian & Publikasi Scopus/SINTA', 'Lembaga Penelitian dan Pengabdian Masyarakat (LPPM) membuka pendaftaran proposal hibah riset internal batch 2. Dosen dapat mengajukan pendanaan hingga Rp 25.000.000.', 'Akademik', 'Normal', '2026-11-26', 'LPPM Universitas')
ON DUPLICATE KEY UPDATE `judul` = VALUES(`judul`);

-- ==============================================================
-- 9. Surat Perintah Tugas (SPT) & Perjalanan Dinas (SPPD)
-- ==============================================================
CREATE TABLE IF NOT EXISTS `surat_tugas` (
  `id` INT(11) AUTO_INCREMENT PRIMARY KEY,
  `pegawai_id` INT(11) NOT NULL,
  `nomor_surat` VARCHAR(100) NOT NULL UNIQUE,
  `perihal` VARCHAR(255) NOT NULL,
  `tujuan_dinas` VARCHAR(255) NOT NULL,
  `tanggal_berangkat` DATE NOT NULL,
  `tanggal_kembali` DATE NOT NULL,
  `estimasi_biaya` DECIMAL(12,2) DEFAULT 0.00,
  `status_approval` ENUM('Menunggu', 'Disetujui', 'Ditolak') NOT NULL DEFAULT 'Menunggu',
  `catatan_approval` TEXT NULL,
  `qr_token` VARCHAR(64) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO `surat_tugas` (`id`, `pegawai_id`, `nomor_surat`, `perihal`, `tujuan_dinas`, `tanggal_berangkat`, `tanggal_kembali`, `estimasi_biaya`, `status_approval`, `catatan_approval`, `qr_token`) VALUES
(1, 1, 'ST/089/REK-UNIKA/XI/2026', 'Narasumber Seminar Nasional Keamanan Siber & Tata Kelola SI', 'Hotel Tentrem, D.I. Yogyakarta', '2026-12-05', '2026-12-07', 3500000.00, 'Disetujui', 'Disetujui Rektor. Menggunakan anggaran Tridharma Pengabdian.', 'QR-AULIA-ST202611-X987')
ON DUPLICATE KEY UPDATE `perihal` = VALUES(`perihal`);

-- ==============================================================
-- 10. Audit Trail & Jejak Keamanan Forensik
-- ==============================================================
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT(11) AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT(11) NULL,
  `username` VARCHAR(50) DEFAULT 'System',
  `aksi` VARCHAR(100) NOT NULL,
  `modul` VARCHAR(50) NOT NULL,
  `rincian` TEXT NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT '127.0.0.1',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO `audit_logs` (`id`, `user_id`, `username`, `aksi`, `modul`, `rincian`, `ip_address`) VALUES
(1, 1, 'admin', 'UPDATE_PEGAWAI', 'Pegawai', 'Memperbarui data master dosen: Dr. Aulia Rahmawati', '127.0.0.1'),
(2, 2, '199208152020122001', 'ABSEN_MASUK', 'Presensi', 'Presensi harian tercatat tepat waktu pukul 07:45:10 WIB', '127.0.0.1'),
(3, 1, 'admin', 'APPROVE_CUTI', 'Izin', 'Menyetujui permohonan Cuti Tahunan Pegawai ID 1', '127.0.0.1')
ON DUPLICATE KEY UPDATE `aksi` = VALUES(`aksi`);

-- ==============================================================
-- 11. Pengesahan & Persetujuan Penggajian Rektorat
-- ==============================================================
CREATE TABLE IF NOT EXISTS `persetujuan_gaji` (
  `id` INT(11) AUTO_INCREMENT PRIMARY KEY,
  `pegawai_id` INT(11) NOT NULL,
  `bulan` TINYINT(2) NOT NULL,
  `tahun` SMALLINT(4) NOT NULL,
  `gaji_pokok` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `tunjangan_jabatan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `tunjangan_presensi` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `honor_sks` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_gaji` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `status_approval` ENUM('Menunggu', 'Disetujui', 'Revisi') NOT NULL DEFAULT 'Menunggu',
  `disetujui_oleh` INT(11) NULL,
  `catatan` TEXT NULL,
  `approved_at` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_approval_periode` (`pegawai_id`, `bulan`, `tahun`),
  FOREIGN KEY (`pegawai_id`) REFERENCES `pegawai`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;
