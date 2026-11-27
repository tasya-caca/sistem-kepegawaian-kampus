<?php
/**
 * Modul Pengajuan & Verifikasi Cuti/Izin Pegawai
 * Pengembang: Agustina Tasya Tara (24.N1.0019)
 * Peran: Backend & Database Specialist
 */

require_once __DIR__ . '/../../config/database.php';

class IzinHandler {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Pengajuan Izin/Cuti Mandiri oleh Pegawai
     */
    public function ajukanIzin($pegawaiId, $jenis, $tglMulai, $tglSelesai, $alasan, $fileDoc = null) {
        $tgl1 = new DateTime($tglMulai);
        $tgl2 = new DateTime($tglSelesai);
        $interval = $tgl1->diff($tgl2);
        $jumlahHari = $interval->days + 1;

        $docPath = null;
        if ($fileDoc && isset($fileDoc['tmp_name']) && is_uploaded_file($fileDoc['tmp_name'])) {
            $uploadDir = __DIR__ . '/../../uploads/dokumen_izin/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $fileName = time() . '_' . basename($fileDoc['name']);
            $targetPath = $uploadDir . $fileName;
            if (move_uploaded_file($fileDoc['tmp_name'], $targetPath)) {
                $docPath = 'uploads/dokumen_izin/' . $fileName;
            }
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO pengajuan_izin 
            (pegawai_id, jenis_pengajuan, tanggal_mulai, tanggal_selesai, jumlah_hari, alasan, dokumen_pendukung, status_verifikasi)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')
        ");
        $stmt->execute([$pegawaiId, $jenis, $tglMulai, $tglSelesai, $jumlahHari, $alasan, $docPath]);

        return [
            'status'  => 'success',
            'message' => 'Pengajuan ' . $jenis . ' berhasil dikirim dan menunggu verifikasi.'
        ];
    }

    /**
     * Dapatkan Daftar Riwayat Izin Pegawai
     */
    public function getRiwayatIzinPegawai($pegawaiId) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM pengajuan_izin 
            WHERE pegawai_id = ? 
            ORDER BY created_at DESC
        ");
        $stmt->execute([$pegawaiId]);
        return $stmt->fetchAll();
    }

    /**
     * Dapatkan Seluruh Pengajuan Izin Pegawai (Khusus Admin & Pimpinan/Rektor)
     */
    public function getAllPengajuanIzin($statusFilter = '') {
        if (!$this->pdo) return [];
        $sql = "
            SELECT pi.*, p.nama_lengkap, p.nip, p.jenis_pegawai, uk.nama_unit, j.nama_jabatan, u.username as nama_verifikator
            FROM pengajuan_izin pi
            JOIN pegawai p ON pi.pegawai_id = p.id
            LEFT JOIN unit_kerja uk ON p.unit_kerja_id = uk.id
            LEFT JOIN jabatan j ON p.jabatan_id = j.id
            LEFT JOIN users u ON pi.diverifikasi_oleh = u.id
        ";
        $params = [];
        if (!empty($statusFilter)) {
            $sql .= " WHERE pi.status_verifikasi = ?";
            $params[] = $statusFilter;
        }
        $sql .= " ORDER BY (pi.status_verifikasi = 'Pending') DESC, pi.created_at DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Verifikasi Pengajuan Izin (Hak Akses Admin / Atasan)
     * Sinkronisasi otomatis ke tabel presensi jika status 'Disetujui'
     */
    public function verifikasiIzin($izinId, $status, $catatan = '', $adminUserId = 1) {
        if (!$this->pdo) {
            return ['status' => 'error', 'message' => 'Koneksi database tidak tersedia.'];
        }

        // Ambil data detail izin
        $stmtDetail = $this->pdo->prepare("SELECT * FROM pengajuan_izin WHERE id = ?");
        $stmtDetail->execute([$izinId]);
        $izin = $stmtDetail->fetch();

        if (!$izin) {
            return ['status' => 'error', 'message' => 'Data pengajuan cuti/izin tidak ditemukan.'];
        }

        $stmt = $this->pdo->prepare("
            UPDATE pengajuan_izin 
            SET status_verifikasi = ?, catatan_verifikasi = ?, diverifikasi_oleh = ?, tanggal_verifikasi = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$status, $catatan, $adminUserId, $izinId]);

        // Jika disetujui, otomatis sinkronkan ke tabel presensi sebagai 'Izin' atau 'Sakit'
        if ($status === 'Disetujui') {
            $statusPresensi = ($izin['jenis_pengajuan'] === 'Sakit') ? 'Sakit' : 'Izin';
            $tglMulai = new DateTime($izin['tanggal_mulai']);
            $tglSelesai = new DateTime($izin['tanggal_selesai']);
            $interval = new DateInterval('P1D');
            $period = new DatePeriod($tglMulai, $interval, (clone $tglSelesai)->modify('+1 day'));

            $stmtPresensi = $this->pdo->prepare("
                INSERT INTO presensi (pegawai_id, tanggal, status_kehadiran, kategori_disiplin, keterangan)
                VALUES (?, ?, ?, 'Sangat Baik', ?)
                ON DUPLICATE KEY UPDATE status_kehadiran = VALUES(status_kehadiran), keterangan = VALUES(keterangan)
            ");

            foreach ($period as $dt) {
                // Lewati akhir pekan (Minggu=7, Sabtu=6)
                if ($dt->format('N') < 6) {
                    $stmtPresensi->execute([
                        $izin['pegawai_id'],
                        $dt->format('Y-m-d'),
                        $statusPresensi,
                        $izin['jenis_pengajuan'] . ": " . $izin['alasan']
                    ]);
                }
            }
        }

        return [
            'status'  => 'success',
            'message' => 'Status pengajuan berhasil diubah menjadi ' . $status . ($status === 'Disetujui' ? ' dan otomatis tersinkronisasi ke presensi.' : '.')
        ];
    }

    /**
     * Batalkan Pengajuan Izin (Jika masih berstatus Pending)
     */
    public function batalkanIzin($izinId, $pegawaiId) {
        if (!$this->pdo) {
            return ['status' => 'error', 'message' => 'Koneksi database tidak tersedia.'];
        }
        $stmt = $this->pdo->prepare("DELETE FROM pengajuan_izin WHERE id = ? AND pegawai_id = ? AND status_verifikasi = 'Pending'");
        $stmt->execute([$izinId, $pegawaiId]);
        return ['status' => 'success', 'message' => 'Permohonan izin berhasil dibatalkan.'];
    }
}
