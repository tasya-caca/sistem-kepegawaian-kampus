<?php
/**
 * salary_helper.php
 * Helper perhitungan gaji pegawai & dosen berdasarkan rumus:
 * Gaji Pokok + Tunjangan Jabatan + Presensi + Honor SKS
 */

require_once __DIR__ . '/../../config/database.php';

function hitungGaji(int $pegawaiId, int $bulan, int $tahun): array
{
    global $pdo;

    if (!$pdo) {
        return ['total' => 0, 'detail' => ['error' => 'Koneksi database tidak tersedia']];
    }

    try {
        // 1. Data Pegawai & Jabatan
        $stmt = $pdo->prepare("
            SELECT p.id, p.nama_lengkap, p.gaji_pokok, p.tunjangan_presensi, j.tunjangan_jabatan, j.nama_jabatan
            FROM pegawai p
            LEFT JOIN jabatan j ON p.jabatan_id = j.id
            WHERE p.id = ?
        ");
        $stmt->execute([$pegawaiId]);
        $pegawai = $stmt->fetch();

        if (!$pegawai) {
            return ['total' => 0, 'detail' => ['error' => 'Pegawai tidak ditemukan']];
        }

        $gajiPokok = (float)($pegawai['gaji_pokok'] ?? 0);
        $tunjPresensiTarif = (float)($pegawai['tunjangan_presensi'] ?? 0);
        $tunjJabatan = (float)($pegawai['tunjangan_jabatan'] ?? 0);
        $namaJabatan = $pegawai['nama_jabatan'] ?? '-';

        // 2. Rekap Presensi
        $stmtPresensi = $pdo->prepare("
            SELECT COUNT(*) FROM presensi
            WHERE pegawai_id = ? AND MONTH(tanggal) = ? AND YEAR(tanggal) = ?
              AND status_kehadiran IN ('Hadir', 'Terlambat')
        ");
        $stmtPresensi->execute([$pegawaiId, $bulan, $tahun]);
        $hariHadir = (int)$stmtPresensi->fetchColumn();

        // 3. Honor SKS
        $semester = ($bulan >= 7) ? 'Gasal' : 'Genap';
        $thnAkademik = ($semester === 'Gasal') ? $tahun . '/' . ($tahun + 1) : ($tahun - 1) . '/' . $tahun;

        $stmtSks = $pdo->prepare("
            SELECT COALESCE(SUM(jumlah_sks), 0) as total_sks, COALESCE(SUM(total_honor), 0) as total_honor
            FROM beban_mengajar_dosen
            WHERE dosen_id = ? AND semester = ? AND (tahun_akademik = ? OR tahun_akademik LIKE ?)
        ");
        $stmtSks->execute([$pegawaiId, $semester, $thnAkademik, "%$tahun%"]);
        $rowSks = $stmtSks->fetch();

        $totalSks = (int)($rowSks['total_sks'] ?? 0);
        $honorSKS = (float)($rowSks['total_honor'] ?? 0);

        // Jika tidak ada presensi dan tidak ada SKS, data tidak tersedia
        if ($hariHadir === 0 && $totalSks === 0) {
            return [
                'total' => 0,
                'detail' => [
                    'ada_data' => false,
                    'pesan' => 'Tidak ada aktivitas presensi maupun beban SKS pada periode ini.'
                ]
            ];
        }

        // 4. Hitung Total Gaji
        $tunjPresensiTotal = $hariHadir * $tunjPresensiTarif;
        $totalGaji = $gajiPokok + $tunjJabatan + $tunjPresensiTotal + $honorSKS;

        $detail = [
            'ada_data'            => true,
            'pegawai_id'          => $pegawaiId,
            'nama_pegawai'        => $pegawai['nama_lengkap'],
            'nama_jabatan'        => $namaJabatan,
            'gaji_pokok'          => $gajiPokok,
            'tunj_jabatan'        => $tunjJabatan,
            'hari_hadir'          => $hariHadir,
            'tunj_presensi'       => $tunjPresensiTarif,
            'tunj_presensi_total' => $tunjPresensiTotal,
            'total_sks'           => $totalSks,
            'honor_sks'           => $honorSKS,
            'total_gaji'          => $totalGaji,
            'bulan'               => $bulan,
            'tahun'               => $tahun,
        ];

        return ['total' => $totalGaji, 'detail' => $detail];
    } catch (Exception $e) {
        return ['total' => 0, 'detail' => ['error' => $e->getMessage()]];
    }
}
