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

// Auto-seed: Jika tabel pegawai masih kosong, otomatis isi data awal
if ($pdo) {
    try {
        // Pastikan kolom kategori_disiplin ada pada tabel presensi
        $cols = $pdo->query("SHOW COLUMNS FROM `presensi` LIKE 'kategori_disiplin'")->fetchAll();
        if (empty($cols)) {
            $pdo->exec("ALTER TABLE `presensi` ADD COLUMN `kategori_disiplin` VARCHAR(30) DEFAULT 'Sangat Baik' AFTER `status_kehadiran`");
        }
    } catch (Exception $e) {
        // Abaikan jika migrasi ringan belum diperlukan
    }

    try {
        $check = $pdo->query("SELECT COUNT(*) FROM pegawai")->fetchColumn();
        if ($check == 0) {
            $pdo->exec("
                INSERT INTO `users` (`id`, `username`, `password`, `role`, `status_aktif`) VALUES
                (1, 'admin', MD5('admin123'), 'admin', 1),
                (2, '199208152020122001', MD5('password123'), 'pegawai', 1),
                (3, 'rektor', MD5('rektor123'), 'rektor', 1)
                ON DUPLICATE KEY UPDATE `status_aktif` = VALUES(`status_aktif`);

                INSERT INTO `pegawai` (`id`, `user_id`, `nip`, `nidn`, `nama_lengkap`, `jenis_pegawai`, `unit_kerja_id`, `jabatan_id`, `email`, `no_hp`, `gaji_pokok`, `tunjangan_presensi`) VALUES
                (1, 2, '199208152020122001', '0615089201', 'Dr. Aulia Rahmawati, S.Kom., M.Kom.', 'Dosen', 1, 1, 'aulia.rahmawati@unika.ac.id', '081234567890', 4500000.00, 500000.00)
                ON DUPLICATE KEY UPDATE `nama_lengkap` = VALUES(`nama_lengkap`);

                INSERT INTO `presensi` (`pegawai_id`, `tanggal`, `jam_masuk`, `jam_keluar`, `status_kehadiran`, `keterangan`) VALUES
                (1, '2026-11-13', '07:45:10', '16:30:20', 'Hadir', 'Presensi tepat waktu'),
                (1, '2026-11-14', '08:05:00', '16:15:00', 'Terlambat', 'Terlambat 5 menit'),
                (1, '2026-11-15', '07:50:30', '16:00:10', 'Hadir', 'Presensi tepat waktu')
                ON DUPLICATE KEY UPDATE `status_kehadiran` = VALUES(`status_kehadiran`);

                INSERT INTO `pengajuan_izin` (`pegawai_id`, `jenis_pengajuan`, `tanggal_mulai`, `tanggal_selesai`, `jumlah_hari`, `alasan`, `status_verifikasi`, `catatan_verifikasi`) VALUES
                (1, 'Cuti Tahunan', '2026-11-01', '2026-11-03', 3, 'Keperluan keluarga di luar kota', 'Disetujui', 'Disetujui Dekan Fakultas')
                ON DUPLICATE KEY UPDATE `status_verifikasi` = VALUES(`status_verifikasi`);

                INSERT INTO `beban_mengajar_dosen` (`dosen_id`, `semester`, `tahun_akademik`, `kode_mata_kuliah`, `nama_mata_kuliah`, `jumlah_sks`, `kelas`, `honor_per_sks`) VALUES
                (1, 'Gasal', '2026/2027', 'SI-204', 'Manajemen Proyek SI', 3, 'A', 100000.00),
                (1, 'Gasal', '2026/2027', 'SI-301', 'Basis Data Terdistribusi', 3, 'B', 100000.00),
                (1, 'Gasal', '2026/2027', 'SI-102', 'Algoritma & Pemrograman', 4, 'A', 100000.00),
                (1, 'Gasal', '2026/2027', 'SI-405', 'Kapita Selekta Sistem Informasi', 2, '01', 100000.00)
                ON DUPLICATE KEY UPDATE `honor_per_sks` = VALUES(`honor_per_sks`);
            ");
        }
    } catch (Exception $ex) {
        // Abaikan jika query belum dapat dieksekusi
    }
}
