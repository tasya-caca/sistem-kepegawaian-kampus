<?php
/**
 * Konfigurasi Koneksi Database
 * Sistem Informasi Kepegawaian Kampus
 */

// Set zona waktu aplikasi ke Waktu Indonesia Barat (WIB)
date_default_timezone_set('Asia/Jakarta');

$host     = '127.0.0.1';
$username = 'root';
$password = '';
$port     = 3306;

// Cek otomatis nama basis data yang ada di MySQL
$databaseCandidates = ['db_kepegawaian_kampus', 'kepegawaian'];
$pdo = null;
$database = 'db_kepegawaian_kampus';

foreach ($databaseCandidates as $dbName) {
    try {
        $testPdo = new PDO("mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4", $username, $password, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $pdo = $testPdo;
        $database = $dbName;
        // Set zona waktu MySQL ke +07:00 (WIB)
        $pdo->exec("SET time_zone = '+07:00';");
        break;
    } catch (PDOException $e) {
        // Lanjutkan percobaan ke database kandidat berikutnya
    }
}

// Auto-create: Jika database belum ada di laptop rekan kelompok, otomatis buatkan!
if (!$pdo) {
    try {
        $rootPdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $username, $password);
        $rootPdo->exec("CREATE DATABASE IF NOT EXISTS `db_kepegawaian_kampus` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
        $pdo = new PDO("mysql:host={$host};port={$port};dbname=db_kepegawaian_kampus;charset=utf8mb4", $username, $password, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $database = 'db_kepegawaian_kampus';
        $pdo->exec("SET time_zone = '+07:00';");
    } catch (Exception $e) {
        // Gagal koneksi dasar
    }
}

// Auto-import: Jika tabel belum ada, otomatis eksekusi SQL skema database
if ($pdo) {
    try {
        $pdo->query("SELECT 1 FROM `pegawai` LIMIT 1");
    } catch (Exception $e) {
        $sqlFile = __DIR__ . '/../database/db_kepegawaian_kampus.sql';
        if (file_exists($sqlFile)) {
            try {
                $sqlContent = file_get_contents($sqlFile);
                $pdo->exec($sqlContent);
            } catch (Exception $ex) {}
        }
    }
}

// Auto-seed & Sinkronisasi Ringan (Hanya mengisi data awal jika belum ada, TANPA menimpa data edit Admin)
if ($pdo) {
    try {
        // Pastikan kolom kategori_disiplin ada pada tabel presensi
        $cols = $pdo->query("SHOW COLUMNS FROM `presensi` LIKE 'kategori_disiplin'")->fetchAll();
        if (empty($cols)) {
            $pdo->exec("ALTER TABLE `presensi` ADD COLUMN `kategori_disiplin` VARCHAR(30) DEFAULT 'Sangat Baik' AFTER `status_kehadiran`");
        }

        // Pastikan kolom team teaching & periode paruh semester (Pra-UTS & Pasca-UTS) ada pada beban_mengajar_dosen
        $colsSks = $pdo->query("SHOW COLUMNS FROM `beban_mengajar_dosen` LIKE 'periode_mengajar'")->fetchAll();
        if (empty($colsSks)) {
            $pdo->exec("ALTER TABLE `beban_mengajar_dosen` ADD COLUMN `periode_mengajar` VARCHAR(50) NOT NULL DEFAULT 'Semester Penuh' AFTER `kelas`");
            $pdo->exec("ALTER TABLE `beban_mengajar_dosen` ADD COLUMN `dosen_mitra` VARCHAR(100) NULL AFTER `periode_mengajar`");
            $pdo->exec("ALTER TABLE `beban_mengajar_dosen` ADD COLUMN `status_tahap` VARCHAR(50) NOT NULL DEFAULT 'Sedang Berjalan' AFTER `dosen_mitra`");
        }
    } catch (Exception $e) {
        // Abaikan jika migrasi ringan belum diperlukan
    }

    try {
        // Seed Unit Kerja hanya jika tabel masih kosong
        if ($pdo->query("SELECT COUNT(*) FROM `unit_kerja`")->fetchColumn() == 0) {
            $pdo->exec("
                INSERT IGNORE INTO `unit_kerja` (`id`, `kode_unit`, `nama_unit`, `kategori`) VALUES
                (1, 'UK-01', 'Fakultas Ilmu Komputer', 'Fakultas'),
                (2, 'UK-02', 'Biro Kepegawaian & BAUK', 'Biro'),
                (3, 'UK-03', 'Rektorat', 'Rektorat'),
                (4, 'UK-04', 'UPT Perpustakaan', 'UPT');
            ");
        }

        // Seed Jabatan hanya jika tabel masih kosong
        if ($pdo->query("SELECT COUNT(*) FROM `jabatan`")->fetchColumn() == 0) {
            $pdo->exec("
                INSERT IGNORE INTO `jabatan` (`id`, `nama_jabatan`, `kategori`, `tunjangan_jabatan`) VALUES
                (1, 'Dosen Tetap', 'Fungsional', 1500000.00),
                (2, 'Staf Administrasi', 'Staf', 750000.00),
                (3, 'Kepala Biro Kepegawaian', 'Struktural', 3000000.00),
                (4, 'Rektor Universitas', 'Struktural', 7000000.00);
            ");
        }

        // Seed Users hanya jika tabel masih kosong
        if ($pdo->query("SELECT COUNT(*) FROM `users`")->fetchColumn() == 0) {
            $pdo->exec("
                INSERT IGNORE INTO `users` (`id`, `username`, `password`, `role`, `status_aktif`) VALUES
                (1, 'admin', MD5('admin123'), 'admin', 1),
                (2, '199208152020122001', MD5('password123'), 'pegawai', 1),
                (3, 'rektor', MD5('rektor123'), 'rektor', 1),
                (4, '198003252008121001', MD5('password123'), 'pegawai', 1),
                (5, '199706152022032002', MD5('password123'), 'pegawai', 1),
                (6, '198504122010121002', MD5('password123'), 'pegawai', 1),
                (7, '198909202015042001', MD5('password123'), 'pegawai', 1),
                (8, '199501102021021003', MD5('password123'), 'pegawai', 1);
            ");
        }

        // Seed Pegawai hanya jika tabel masih kosong (agar hasil Edit Pegawai tidak pernah tertimpa saat refresh)
        if ($pdo->query("SELECT COUNT(*) FROM `pegawai`")->fetchColumn() == 0) {
            $pdo->exec("
                INSERT IGNORE INTO `pegawai` (`id`, `user_id`, `nip`, `nidn`, `nama_lengkap`, `jenis_pegawai`, `unit_kerja_id`, `jabatan_id`, `email`, `no_hp`, `gaji_pokok`, `tunjangan_presensi`) VALUES
                (1, 2, '199208152020122001', '0615089201', 'Dr. Aulia Rahmawati, S.Kom., M.Kom.', 'Dosen', 1, 1, 'aulia.rahmawati@unika.ac.id', '081234567890', 4500000.00, 500000.00),
                (2, 3, '197705152002121001', '0615057701', 'Prof. Dr. Ridwan Sanjaya, S.E., S.Kom., MS.IEC.', 'Dosen', 3, 4, 'ridwan.sanjaya@unika.ac.id', '081234567891', 7500000.00, 500000.00),
                (3, 4, '198003252008121001', NULL, 'Hendro Kusumo, S.Sos., M.AP.', 'Staf/Tendik', 2, 3, 'hendro.kusumo@unika.ac.id', '081234567892', 4000000.00, 500000.00),
                (4, 5, '199706152022032002', NULL, 'Dewi Sartika, A.Md.', 'Staf/Tendik', 2, 2, 'dewi.sartika@unika.ac.id', '081234567893', 3200000.00, 500000.00),
                (5, 6, '198504122010121002', '0612048502', 'Bambang Wijanarko, S.T., M.T.', 'Dosen', 1, 1, 'bambang.w@unika.ac.id', '081234567894', 4500000.00, 500000.00),
                (6, 7, '198909202015042001', '0620098901', 'Siti Nurhaliza, S.Kom., M.Cs.', 'Dosen', 1, 1, 'siti.nurhaliza@unika.ac.id', '081234567895', 4500000.00, 500000.00),
                (7, 8, '199501102021021003', NULL, 'Eko Prasetyo, S.Kom.', 'Staf/Tendik', 4, 2, 'eko.prasetyo@unika.ac.id', '081234567896', 3200000.00, 500000.00);
            ");
        }

        // Seed Presensi & Izin hanya jika tabel masih kosong
        if ($pdo->query("SELECT COUNT(*) FROM `presensi`")->fetchColumn() == 0) {
            $pdo->exec("
                INSERT IGNORE INTO `presensi` (`pegawai_id`, `tanggal`, `jam_masuk`, `jam_keluar`, `status_kehadiran`, `keterangan`) VALUES
                (1, '2026-11-13', '07:45:10', '16:30:20', 'Hadir', 'Presensi tepat waktu'),
                (1, '2026-11-14', '08:05:00', '16:15:00', 'Terlambat', 'Terlambat 5 menit'),
                (1, '2026-11-15', '07:50:30', '16:00:10', 'Hadir', 'Presensi tepat waktu');
            ");
        }

        if ($pdo->query("SELECT COUNT(*) FROM `pengajuan_izin`")->fetchColumn() == 0) {
            $pdo->exec("
                INSERT INTO `pengajuan_izin` (`pegawai_id`, `jenis_pengajuan`, `tanggal_mulai`, `tanggal_selesai`, `jumlah_hari`, `alasan`, `status_verifikasi`, `catatan_verifikasi`) VALUES
                (1, 'Cuti Tahunan', '2026-11-01', '2026-11-03', 3, 'Keperluan keluarga di luar kota', 'Disetujui', 'Disetujui Dekan Fakultas');
            ");
        }

        // Seed data beban mengajar hanya jika belum ada datanya (mencegah duplikasi SKS)
        $checkSks = $pdo->query("SELECT COUNT(*) FROM beban_mengajar_dosen WHERE dosen_id = 1")->fetchColumn();
        if ($checkSks == 0) {
            $pdo->exec("
                INSERT INTO `beban_mengajar_dosen` (`id`, `dosen_id`, `semester`, `tahun_akademik`, `kode_mata_kuliah`, `nama_mata_kuliah`, `jumlah_sks`, `kelas`, `periode_mengajar`, `dosen_mitra`, `status_tahap`, `honor_per_sks`) VALUES
                (1, 1, 'Gasal', '2026/2027', 'SI-204', 'Manajemen Proyek SI', 3, 'A', 'Semester Penuh', NULL, 'Sedang Berjalan', 100000.00),
                (2, 1, 'Gasal', '2026/2027', 'SI-301', 'Basis Data Terdistribusi', 3, 'B', 'Pra-UTS (Paruh 1)', 'Bambang Wijanarko, S.T., M.T.', 'Selesai Mengajar', 100000.00),
                (3, 1, 'Gasal', '2026/2027', 'SI-102', 'Algoritma & Pemrograman', 4, 'A', 'Semester Penuh', NULL, 'Sedang Berjalan', 100000.00),
                (4, 1, 'Gasal', '2026/2027', 'SI-405', 'Kapita Selekta Sistem Informasi', 2, '01', 'Pasca-UTS (Paruh 2)', 'Siti Nurhaliza, S.Kom., M.Cs.', 'Sedang Berjalan', 100000.00);
            ");
        }

        $pdo->exec("
            -- Skema: Papan Pengumuman Kampus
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

            -- Skema: Surat Perintah Tugas (SPT & SPPD)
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

            -- Skema: Audit Trail & Keamanan Forensik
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

            -- Skema: Pengesahan & Persetujuan Penggajian Rektorat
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
              UNIQUE KEY `unique_approval_periode` (`pegawai_id`, `bulan`, `tahun`)
            ) ENGINE=InnoDB;
        ");

        if ($pdo->query("SELECT COUNT(*) FROM `pengumuman`")->fetchColumn() == 0) {
            $pdo->exec("
                INSERT IGNORE INTO `pengumuman` (`id`, `judul`, `isi`, `kategori`, `prioritas`, `tanggal_terbit`, `dibuat_oleh`) VALUES
                (1, 'Edaran Rektorat: Pengunggahan Laporan BKD Semester Gasal 2026/2027', 'Diberitahukan kepada seluruh Dosen Tetap Universitas untuk mengunggah dokumen luaran Tridharma dan bukti mengajar paling lambat 20 Desember 2026 sebagai syarat pencairan Tunjangan Kinerja.', 'Rektorat', 'Penting', '2026-11-20', 'Rektorat Universitas'),
                (2, 'Jadwal Libur Nasional & Cuti Bersama Dies Natalis Kampus', 'Sehubungan dengan peringatan Dies Natalis Universitas, seluruh kegiatan operasional administrasi kampus diliburkan pada Jumat, 04 Desember 2026. Pelayanan dibuka kembali Senin berikutnya.', 'Hari Libur', 'Normal', '2026-11-25', 'Biro Kepegawaian & BAUK'),
                (3, 'Pembukaan Pendaftaran Hibah Penelitian & Publikasi Scopus/SINTA', 'Lembaga Penelitian dan Pengabdian Masyarakat (LPPM) membuka pendaftaran proposal hibah riset internal batch 2. Dosen dapat mengajukan pendanaan hingga Rp 25.000.000.', 'Akademik', 'Normal', '2026-11-26', 'LPPM Universitas');
            ");
        }

        if ($pdo->query("SELECT COUNT(*) FROM `surat_tugas`")->fetchColumn() == 0) {
            $pdo->exec("
                INSERT IGNORE INTO `surat_tugas` (`id`, `pegawai_id`, `nomor_surat`, `perihal`, `tujuan_dinas`, `tanggal_berangkat`, `tanggal_kembali`, `estimasi_biaya`, `status_approval`, `catatan_approval`, `qr_token`) VALUES
                (1, 1, 'ST/089/REK-UNIKA/XI/2026', 'Narasumber Seminar Nasional Keamanan Siber & Tata Kelola SI', 'Hotel Tentrem, D.I. Yogyakarta', '2026-12-05', '2026-12-07', 3500000.00, 'Disetujui', 'Disetujui Rektor. Menggunakan anggaran Tridharma Pengabdian.', 'QR-AULIA-ST202611-X987');
            ");
        }

        if ($pdo->query("SELECT COUNT(*) FROM `audit_logs`")->fetchColumn() == 0) {
            $pdo->exec("
                INSERT IGNORE INTO `audit_logs` (`id`, `user_id`, `username`, `aksi`, `modul`, `rincian`, `ip_address`) VALUES
                (1, 1, 'admin', 'UPDATE_PEGAWAI', 'Pegawai', 'Memperbarui data master dosen: Dr. Aulia Rahmawati', '127.0.0.1'),
                (2, 2, '199208152020122001', 'ABSEN_MASUK', 'Presensi', 'Presensi harian tercatat tepat waktu pukul 07:45:10 WIB', '127.0.0.1'),
                (3, 1, 'admin', 'APPROVE_CUTI', 'Izin', 'Menyetujui permohonan Cuti Tahunan Pegawai ID 1', '127.0.0.1');
            ");
        }
    } catch (Exception $ex) {
        // Abaikan jika query belum dapat dieksekusi
    }
}

// Helper Global: Pencatatan Audit Trail
if (!function_exists('catat_audit_log')) {
    function catat_audit_log($pdo, $aksi, $modul, $rincian, $userId = null, $username = null) {
        if (!$pdo) return;
        try {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $uid = $userId ?? ($_SESSION['user_id'] ?? null);
            $uname = $username ?? ($_SESSION['username'] ?? 'Guest/System');
            $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, username, aksi, modul, rincian, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$uid, $uname, $aksi, $modul, $rincian, $ip]);
        } catch (Exception $e) {
            // Jangan menghentikan alur aplikasi jika log gagal
        }
    }
}
