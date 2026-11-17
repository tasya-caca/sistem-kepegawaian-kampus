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
     * Verifikasi Pengajuan Izin (Hak Akses Admin / Atasan)
     */
    public function verifikasiIzin($izinId, $status, $catatan, $adminUserId) {
        $stmt = $this->pdo->prepare("
            UPDATE pengajuan_izin 
            SET status_verifikasi = ?, catatan_verifikasi = ?, diverifikasi_oleh = ?, tanggal_verifikasi = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$status, $catatan, $adminUserId, $izinId]);

        return [
            'status'  => 'success',
            'message' => 'Status pengajuan berhasil diubah menjadi ' . $status
        ];
    }
}
