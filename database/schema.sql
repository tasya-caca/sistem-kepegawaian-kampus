-- ==============================================================
-- SKEMA DATABASE SISTEM INFORMASI KEPEGAWAIAN KAMPUS
-- Dirancang oleh: Agustina Tasya Tara (24.N1.0019)
-- Peran: Backend & Database Specialist
-- Fase 1 Proyek Manajemen Proyek (06 - 09 Nov 2026)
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

-- 5. Tabel Presensi Harian Real-time (Tanggung Jawab: Tasya)
CREATE TABLE IF NOT EXISTS `presensi` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `pegawai_id` INT NOT NULL,
    `tanggal` DATE NOT NULL,
    `jam_masuk` TIME NULL,
    `jam_keluar` TIME NULL,
    `status_kehadiran` ENUM('Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa') NOT NULL DEFAULT 'Alpa',
    `keterangan` TEXT NULL,
    `ip_address` VARCHAR(45) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_presensi_harian` (`pegawai_id`, `tanggal`),
    FOREIGN KEY (`pegawai_id`) REFERENCES `pegawai`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. Tabel Pengajuan Cuti dan Izin Pegawai (Tanggung Jawab: Tasya)
CREATE TABLE IF NOT EXISTS `pengajuan_izin` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `pegawai_id` INT NOT NULL,
    `jenis_pengajuan` ENUM('Cuti Tahunan', 'Cuti Melahirkan', 'Izin Penting', 'Sakit') NOT NULL,
    `tanggal_mulai` DATE NOT NULL,
    `tanggal_selesai` DATE NOT NULL,
    `jumlah_hari` INT NOT NULL DEFAULT 1,
    `alasan` TEXT NOT NULL,
    `dokumen_pendukung` VARCHAR(255) NULL, -- Path upload surat keterangan sakit / lampiran
    `status_verifikasi` ENUM('Pending', 'Disetujui', 'Ditolak') NOT NULL DEFAULT 'Pending',
    `diverifikasi_oleh` INT NULL, -- ID User admin/atasan
    `catatan_verifikasi` TEXT NULL,
    `tanggal_verifikasi` DATETIME NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`pegawai_id`) REFERENCES `pegawai`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`diverifikasi_oleh`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 7. Tabel Beban Mengajar Dosen (SKS - Tambahan Honor Dosen) (Tanggung Jawab: Tasya)
CREATE TABLE IF NOT EXISTS `beban_mengajar_dosen` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `dosen_id` INT NOT NULL,
    `semester` ENUM('Gasal', 'Genap', 'Pendek') NOT NULL,
    `tahun_akademik` VARCHAR(15) NOT NULL, -- Contoh: '2026/2027'
    `kode_mata_kuliah` VARCHAR(20) NOT NULL,
    `nama_mata_kuliah` VARCHAR(150) NOT NULL,
    `jumlah_sks` INT NOT NULL DEFAULT 1,
    `kelas` VARCHAR(10) NOT NULL,
    `honor_per_sks` DECIMAL(15,2) NOT NULL DEFAULT 100000.00,
    `total_honor` DECIMAL(15,2) GENERATED ALWAYS AS (`jumlah_sks` * `honor_per_sks`) STORED,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`dosen_id`) REFERENCES `pegawai`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==============================================================
-- DATA DUMMY AWAL (SEEDER) UNTUK PENGUJIAN
-- ==============================================================

-- Insert Unit Kerja
INSERT INTO `unit_kerja` (`kode_unit`, `nama_unit`, `kategori`) VALUES
('UK-01', 'Fakultas Ilmu Komputer', 'Fakultas'),
('UK-02', 'Biro Kepegawaian & BAUK', 'Biro'),
('UK-03', 'Rektorat', 'Rektorat'),
('UK-04', 'UPT Perpustakaan', 'UPT');

-- Insert Jabatan
INSERT INTO `jabatan` (`nama_jabatan`, `kategori`, `tunjangan_jabatan`) VALUES
('Dosen Tetap', 'Fungsional', 1500000.00),
('Staf Administrasi', 'Staf', 750000.00),
('Kepala Biro Kepegawaian', 'Struktural', 3000000.00),
('Rektor Universitas', 'Struktural', 7000000.00);
