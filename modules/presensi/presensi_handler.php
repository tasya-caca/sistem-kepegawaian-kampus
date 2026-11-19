<?php
/**
 * Modul Presensi Harian Real-time & Evaluasi Kedisiplinan
 * Pengembang: Agustina Tasya Tara (24.N1.0019)
 * Peran: Backend & Database Specialist
 */

require_once __DIR__ . '/../../config/database.php';

class PresensiHandler {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->checkSchemaUpdate();
    }

    /**
     * Memastikan kolom kategori_disiplin tersedia di tabel presensi
     */
    private function checkSchemaUpdate() {
        if ($this->pdo) {
            try {
                // Periksa apakah kolom kategori_disiplin sudah ada
                $stmt = $this->pdo->query("SHOW COLUMNS FROM `presensi` LIKE 'kategori_disiplin'");
                if ($stmt && $stmt->rowCount() === 0) {
                    $this->pdo->exec("ALTER TABLE `presensi` ADD COLUMN `kategori_disiplin` VARCHAR(50) NOT NULL DEFAULT 'Sangat Baik' AFTER `status_kehadiran`");
                }
            } catch (Exception $e) {
                // Abaikan jika tidak memiliki hak alter
            }
        }
    }

    /**
     * Dapatkan Status Presensi Hari Ini untuk Kontrol Tombol Cerdas
     */
    public function getStatusHariIni($pegawaiId) {
        $tanggalHariIni = date('Y-m-d');
        $jamSekarang    = date('H:i:s');

        $result = [
            'sudah_masuk'       => false,
            'jam_masuk'         => null,
            'kategori_disiplin' => null,
            'status_kehadiran'  => null,
            'sudah_keluar'      => false,
            'jam_keluar'        => null,
            'keterangan'        => null,
            'bisa_absen_masuk'  => true,
            'bisa_absen_keluar' => false,
            'status_label'      => 'Belum Melakukan Presensi'
        ];

        if (!$this->pdo) return $result;

        $stmt = $this->pdo->prepare("SELECT * FROM presensi WHERE pegawai_id = ? AND tanggal = ?");
        $stmt->execute([$pegawaiId, $tanggalHariIni]);
        $row = $stmt->fetch();

        if ($row) {
            $result['sudah_masuk']       = !empty($row['jam_masuk']);
            $result['jam_masuk']         = $row['jam_masuk'];
            $result['kategori_disiplin'] = $row['kategori_disiplin'] ?? 'Sangat Baik';
            $result['status_kehadiran']  = $row['status_kehadiran'];
            $result['sudah_keluar']      = !empty($row['jam_keluar']);
            $result['jam_keluar']        = $row['jam_keluar'];
            $result['keterangan']        = $row['keterangan'];

            if ($result['sudah_masuk'] && !$result['sudah_keluar']) {
                $result['bisa_absen_masuk']  = false;
                $result['bisa_absen_keluar'] = true;
                $result['status_label']      = "Masuk pkl {$row['jam_masuk']} ({$result['kategori_disiplin']})";
            } elseif ($result['sudah_keluar']) {
                $result['bisa_absen_masuk']  = false;
                $result['bisa_absen_keluar'] = false;
                $result['status_label']      = "Presensi Selesai ({$row['jam_masuk']} - {$row['jam_keluar']})";
            }
        }

        return $result;
    }

    /**
     * Catat Absen Masuk dengan Evaluasi Tingkat Kedisiplinan (3 Tier)
     * - <= 08:15 WIB : Sangat Baik (Tepat Waktu / Disiplin Tinggi)
     * - 08:16 - 08:30 WIB : Cukup (Terlambat Ringan / Toleransi)
     * - > 08:30 WIB : Kurang Baik (Terlambat Berat / Evaluasi Pimpinan)
     */
    public function absenMasuk($pegawaiId, $ipAddress = '127.0.0.1') {
        if (!$this->pdo) {
            return ['status' => 'error', 'message' => 'Koneksi database tidak tersedia.'];
        }

        $tanggalHariIni = date('Y-m-d');
        $jamSekarang    = date('H:i:s');

        // Evaluasi Tingkat Kedisiplinan Jam Kedatangan
        if ($jamSekarang <= '08:15:00') {
            $statusKehadiran  = 'Hadir';
            $kategoriDisiplin = 'Sangat Baik';
            $evaluasiMsg      = 'Sangat Baik (Tepat Waktu)';
            $badgeColor       = 'success';
            $keterangan       = 'Kehadiran disiplin tinggi';
        } elseif ($jamSekarang > '08:15:00' && $jamSekarang <= '08:30:00') {
            $statusKehadiran  = 'Terlambat';
            $kategoriDisiplin = 'Terlambat Ringan';
            $evaluasiMsg      = 'Cukup (Terlambat Ringan - Toleransi)';
            $badgeColor       = 'warning';
            $keterangan       = 'Terlambat ringan (Masa tenggang 15 menit)';
        } else {
            $statusKehadiran  = 'Terlambat';
            $kategoriDisiplin = 'Terlambat Berat';
            $evaluasiMsg      = 'Kurang Baik (Terlambat Berat - Perlu Evaluasi)';
            $badgeColor       = 'danger';
            $keterangan       = 'Terlambat berat (>30 menit) - Masuk catatan evaluasi pimpinan';
        }

        // Cek apakah sudah ada catatan hari ini
        $stmt = $this->pdo->prepare("SELECT * FROM presensi WHERE pegawai_id = ? AND tanggal = ?");
        $stmt->execute([$pegawaiId, $tanggalHariIni]);
        $existing = $stmt->fetch();

        if ($existing && !empty($existing['jam_masuk'])) {
            return [
                'status'  => 'error',
                'message' => 'Anda sudah melakukan absen masuk hari ini pada pukul ' . $existing['jam_masuk']
            ];
        }

        if ($existing) {
            $update = $this->pdo->prepare("
                UPDATE presensi 
                SET jam_masuk = ?, status_kehadiran = ?, kategori_disiplin = ?, keterangan = ?, ip_address = ?
                WHERE id = ?
            ");
            $update->execute([$jamSekarang, $statusKehadiran, $kategoriDisiplin, $keterangan, $ipAddress, $existing['id']]);
        } else {
            $insert = $this->pdo->prepare("
                INSERT INTO presensi (pegawai_id, tanggal, jam_masuk, status_kehadiran, kategori_disiplin, keterangan, ip_address)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $insert->execute([$pegawaiId, $tanggalHariIni, $jamSekarang, $statusKehadiran, $kategoriDisiplin, $keterangan, $ipAddress]);
        }

        return [
            'status'            => 'success',
            'badge'             => $badgeColor,
            'kategori_disiplin' => $kategoriDisiplin,
            'message'           => "Presensi masuk berhasil dicatat pukul {$jamSekarang} WIB — Kategori: {$evaluasiMsg}"
        ];
    }

    /**
     * Catat Absen Keluar / Pulang dengan Evaluasi Jam Kerja
     * - < 16:00 WIB : Pulang Cepat (Early Leave)
     * - >= 16:00 WIB : Selesai Jam Kerja (Normal)
     */
    public function absenKeluar($pegawaiId) {
        if (!$this->pdo) {
            return ['status' => 'error', 'message' => 'Koneksi database tidak tersedia.'];
        }

        $tanggalHariIni = date('Y-m-d');
        $jamSekarang    = date('H:i:s');

        $stmt = $this->pdo->prepare("SELECT * FROM presensi WHERE pegawai_id = ? AND tanggal = ?");
        $stmt->execute([$pegawaiId, $tanggalHariIni]);
        $presensi = $stmt->fetch();

        if (!$presensi || empty($presensi['jam_masuk'])) {
            return [
                'status'  => 'error',
                'message' => 'Anda belum melakukan absen masuk hari ini. Silakan absen masuk terlebih dahulu.'
            ];
        }

        if (!empty($presensi['jam_keluar'])) {
            return [
                'status'  => 'error',
                'message' => 'Anda sudah melakukan absen keluar hari ini pada pukul ' . $presensi['jam_keluar']
            ];
        }

        // Evaluasi jam kepulangan
        if ($jamSekarang < '16:00:00') {
            $catatanPulang = "Pulang Cepat (Sebelum 16:00 WIB)";
            $pesan = "Presensi keluar tercatat pukul {$jamSekarang} WIB — Peringatan: Pulang lebih awal sebelum jam 16:00 WIB.";
        } else {
            $catatanPulang = "Selesai Jam Kerja Normal";
            $pesan = "Presensi keluar berhasil dicatat pukul {$jamSekarang} WIB — Jam kerja hari ini telah lengkap.";
        }

        $keteranganBaru = trim(($presensi['keterangan'] ?? '') . " | " . $catatanPulang, " |");

        $update = $this->pdo->prepare("
            UPDATE presensi 
            SET jam_keluar = ?, keterangan = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        $update->execute([$jamSekarang, $keteranganBaru, $presensi['id']]);

        return [
            'status'  => 'success',
            'message' => $pesan
        ];
    }

    /**
     * Rekapitulasi Presensi Bulanan & Evaluasi Kinerja Kedisiplinan
     */
    public function getRekapBulanan($pegawaiId, $bulan = null, $tahun = null) {
        $bulan = $bulan ?? date('m');
        $tahun = $tahun ?? date('Y');

        $defaultStat = [
            'total_hadir'            => 0,
            'total_terlambat'        => 0,
            'total_sangat_baik'      => 0,
            'total_terlambat_ringan' => 0,
            'total_terlambat_berat'  => 0,
            'total_pulang_cepat'     => 0,
            'total_izin'             => 0,
            'total_sakit'            => 0,
            'total_alpa'             => 0,
            'indeks_disiplin'        => 100
        ];

        if (!$this->pdo) {
            return ['statistik' => $defaultStat, 'riwayat' => []];
        }

        $stmt = $this->pdo->prepare("
            SELECT 
                COUNT(CASE WHEN status_kehadiran IN ('Hadir', 'Terlambat') THEN 1 END) AS total_hadir,
                COUNT(CASE WHEN status_kehadiran = 'Terlambat' THEN 1 END) AS total_terlambat,
                COUNT(CASE WHEN status_kehadiran = 'Hadir' AND (kategori_disiplin = 'Sangat Baik' OR jam_masuk <= '08:15:00' OR kategori_disiplin IS NULL) THEN 1 END) AS total_sangat_baik,
                COUNT(CASE WHEN status_kehadiran = 'Terlambat' AND (kategori_disiplin = 'Terlambat Ringan' OR (jam_masuk > '08:15:00' AND jam_masuk <= '08:30:00')) THEN 1 END) AS total_terlambat_ringan,
                COUNT(CASE WHEN status_kehadiran = 'Terlambat' AND (kategori_disiplin = 'Terlambat Berat' OR jam_masuk > '08:30:00' OR jam_masuk IS NULL) THEN 1 END) AS total_terlambat_berat,
                COUNT(CASE WHEN jam_keluar IS NOT NULL AND jam_keluar < '16:00:00' THEN 1 END) AS total_pulang_cepat,
                COUNT(CASE WHEN status_kehadiran = 'Izin' THEN 1 END) AS total_izin,
                COUNT(CASE WHEN status_kehadiran = 'Sakit' THEN 1 END) AS total_sakit,
                COUNT(CASE WHEN status_kehadiran = 'Alpa' THEN 1 END) AS total_alpa
            FROM presensi
            WHERE pegawai_id = ? AND MONTH(tanggal) = ? AND YEAR(tanggal) = ?
        ");
        $stmt->execute([$pegawaiId, $bulan, $tahun]);
        $rekap = $stmt->fetch() ?: $defaultStat;

        // Hitung Indeks Disiplin Pegawai (KPI Skor Persentase)
        $totalMasuk = (int)$rekap['total_hadir'];
        if ($totalMasuk > 0) {
            $bobotSangatBaik = (int)$rekap['total_sangat_baik'] * 100;
            $bobotRingan     = (int)$rekap['total_terlambat_ringan'] * 80;
            $bobotBerat      = (int)$rekap['total_terlambat_berat'] * 40;
            $indeks = min(100.0, max(0.0, round(($bobotSangatBaik + $bobotRingan + $bobotBerat) / ($totalMasuk * 100) * 100, 1)));
        } else {
            $indeks = 100.0;
        }
        $rekap['indeks_disiplin'] = $indeks;

        // Riwayat detail harian
        $stmtHistory = $this->pdo->prepare("
            SELECT tanggal, jam_masuk, jam_keluar, status_kehadiran, kategori_disiplin, keterangan
            FROM presensi
            WHERE pegawai_id = ? AND MONTH(tanggal) = ? AND YEAR(tanggal) = ?
            ORDER BY tanggal DESC
        ");
        $stmtHistory->execute([$pegawaiId, $bulan, $tahun]);
        $riwayat = $stmtHistory->fetchAll();

        return [
            'statistik' => $rekap,
            'riwayat'   => $riwayat
        ];
    }
}
