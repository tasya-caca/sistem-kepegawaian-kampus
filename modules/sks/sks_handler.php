<?php
/**
 * Modul Beban Mengajar Dosen (SKS) & Honor Mengajar
 * Pengembang: Agustina Tasya Tara (24.N1.0019)
 * Peran: Backend & Database Specialist
 */

require_once __DIR__ . '/../../config/database.php';

class SksHandler {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Input Beban Mengajar Dosen (Mendukung Team Teaching & Blok Pra/Pasca-UTS)
     */
    public function tambahBebanMengajar($dosenId, $semester, $thnAkademik, $kodeMk, $namaMk, $sks, $kelas, $periodeMengajar = 'Semester Penuh', $dosenMitra = null, $statusTahap = 'Sedang Berjalan', $honorPerSks = 100000.00) {
        $stmt = $this->pdo->prepare("
            INSERT INTO beban_mengajar_dosen 
            (dosen_id, semester, tahun_akademik, kode_mata_kuliah, nama_mata_kuliah, jumlah_sks, kelas, periode_mengajar, dosen_mitra, status_tahap, honor_per_sks)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$dosenId, $semester, $thnAkademik, $kodeMk, $namaMk, $sks, $kelas, $periodeMengajar, $dosenMitra, $statusTahap, $honorPerSks]);

        return [
            'status'  => 'success',
            'message' => "Data beban mengajar {$namaMk} ({$sks} SKS - {$periodeMengajar}) berhasil ditambahkan."
        ];
    }

    /**
     * Dapatkan Daftar Beban Mengajar dan Total Honor Dosen
     */
    public function getBebanMengajarDosen($dosenId, $thnAkademik = '2026/2027', $semester = 'Gasal', $filterTahap = 'Semua') {
        $sql = "SELECT * FROM beban_mengajar_dosen WHERE dosen_id = ?";
        $params = [$dosenId];

        if (!empty($thnAkademik) && $thnAkademik !== 'Semua') {
            $sql .= " AND tahun_akademik = ?";
            $params[] = $thnAkademik;
        }

        if (!empty($semester) && $semester !== 'Semua') {
            $sql .= " AND semester = ?";
            $params[] = $semester;
        }

        if (!empty($filterTahap) && $filterTahap !== 'Semua') {
            $sql .= " AND status_tahap = ?";
            $params[] = $filterTahap;
        }

        $sql .= " ORDER BY id ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $list = $stmt->fetchAll();

        // Hitung total SKS dan total Honor
        $totalSks = 0;
        $totalHonor = 0;
        foreach ($list as &$item) {
            $isHalf = (strpos($item['periode_mengajar'] ?? '', 'Paruh') !== false);
            $proporsi = $isHalf ? 0.5 : 1.0;
            $itemHonor = $item['jumlah_sks'] * $item['honor_per_sks'] * $proporsi;
            $item['item_honor'] = $itemHonor;
            $item['proporsi'] = $proporsi;
            $totalSks += (float)($item['jumlah_sks'] * $proporsi);
            $totalHonor += $itemHonor;
        }
        unset($item);

        return [
            'daftar'        => $list,
            'total_sks'     => $totalSks,
            'total_honor'   => $totalHonor,
            'is_overload'   => $totalSks > 16,
            'sks_overload'  => max(0, $totalSks - 16)
        ];
    }

    /**
     * Hapus Mata Kuliah Beban Mengajar
     */
    public function hapusBebanMengajar($id, $dosenId) {
        if (!$this->pdo) {
            return ['status' => 'error', 'message' => 'Koneksi database tidak tersedia.'];
        }
        $stmt = $this->pdo->prepare("DELETE FROM beban_mengajar_dosen WHERE id = ? AND dosen_id = ?");
        $stmt->execute([$id, $dosenId]);
        return [
            'status'  => 'success',
            'message' => 'Data mata kuliah beban mengajar berhasil dihapus.'
        ];
    }
}
