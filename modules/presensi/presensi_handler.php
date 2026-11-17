<?php
/**
 * Modul Presensi Harian Real-time & Rekapitulasi Kehadiran
 * Pengembang: Agustina Tasya Tara (24.N1.0019)
 * Peran: Backend & Database Specialist
 */

require_once __DIR__ . '/../../config/database.php';

class PresensiHandler {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Catat Absen Masuk dengan Jam Server Otomatis
     */
    public function absenMasuk($pegawaiId, $ipAddress = '127.0.0.1') {
        $tanggalHariIni = date('Y-m-d');
        $jamSekarang    = date('H:i:s');

        // Batas keterlambatan adalah pukul 08:00:00
        $statusKehadiran = ($jamSekarang > '08:00:00') ? 'Terlambat' : 'Hadir';

        // Cek apakah sudah absen hari ini
        $stmt = $this->pdo->prepare("SELECT * FROM presensi WHERE pegawai_id = ? AND tanggal = ?");
        $stmt->execute([$pegawaiId, $tanggalHariIni]);
        $existing = $stmt->fetch();

        if ($existing) {
            return [
                'status'  => 'error',
                'message' => 'Anda sudah melakukan absen masuk hari ini pada pukul ' . $existing['jam_masuk']
            ];
        }

        $insert = $this->pdo->prepare("
            INSERT INTO presensi (pegawai_id, tanggal, jam_masuk, status_kehadiran, ip_address)
            VALUES (?, ?, ?, ?, ?)
        ");
        $insert->execute([$pegawaiId, $tanggalHariIni, $jamSekarang, $statusKehadiran, $ipAddress]);

        return [
            'status'  => 'success',
            'message' => "Presensi masuk berhasil dicatat pukul {$jamSekarang} (Status: {$statusKehadiran})"
        ];
    }

    /**
     * Catat Absen Keluar / Pulang dengan Jam Server Otomatis
     */
    public function absenKeluar($pegawaiId) {
        $tanggalHariIni = date('Y-m-d');
        $jamSekarang    = date('H:i:s');

        $stmt = $this->pdo->prepare("SELECT * FROM presensi WHERE pegawai_id = ? AND tanggal = ?");
        $stmt->execute([$pegawaiId, $tanggalHariIni]);
        $presensi = $stmt->fetch();

        if (!$presensi) {
            return [
                'status'  => 'error',
                'message' => 'Anda belum melakukan absen masuk hari ini.'
            ];
        }

        if (!empty($presensi['jam_keluar'])) {
            return [
                'status'  => 'error',
                'message' => 'Anda sudah melakukan absen keluar hari ini pada pukul ' . $presensi['jam_keluar']
            ];
        }

        $update = $this->pdo->prepare("
            UPDATE presensi 
            SET jam_keluar = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        $update->execute([$jamSekarang, $presensi['id']]);

        return [
            'status'  => 'success',
            'message' => "Presensi keluar berhasil dicatat pukul {$jamSekarang}"
        ];
    }

    /**
     * Rekapitulasi Presensi Bulanan Mandiri
     */
    public function getRekapBulanan($pegawaiId, $bulan = null, $tahun = null) {
        $bulan = $bulan ?? date('m');
        $tahun = $tahun ?? date('Y');

        $stmt = $this->pdo->prepare("
            SELECT 
                COUNT(CASE WHEN status_kehadiran = 'Hadir' THEN 1 END) AS total_hadir,
                COUNT(CASE WHEN status_kehadiran = 'Terlambat' THEN 1 END) AS total_terlambat,
                COUNT(CASE WHEN status_kehadiran = 'Izin' THEN 1 END) AS total_izin,
                COUNT(CASE WHEN status_kehadiran = 'Sakit' THEN 1 END) AS total_sakit,
                COUNT(CASE WHEN status_kehadiran = 'Alpa' THEN 1 END) AS total_alpa
            FROM presensi
            WHERE pegawai_id = ? AND MONTH(tanggal) = ? AND YEAR(tanggal) = ?
        ");
        $stmt->execute([$pegawaiId, $bulan, $tahun]);
        $rekap = $stmt->fetch();

        // Riwayat detail harian
        $stmtHistory = $this->pdo->prepare("
            SELECT tanggal, jam_masuk, jam_keluar, status_kehadiran, keterangan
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
