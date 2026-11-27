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

/**
 * Buat dokumen Slip Gaji resmi berformat cetak / PDF
 */
function buatSlipPdf(array $detail): string
{
    $dir = __DIR__ . '/../../slip';
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }

    $pegawaiId = (int)($detail['pegawai_id'] ?? 1);
    $bulan     = (int)($detail['bulan'] ?? date('n'));
    $tahun     = (int)($detail['tahun'] ?? date('Y'));

    $namaBulanList = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $namaBulan = $namaBulanList[$bulan] ?? date('F');

    $fileName = sprintf('slip_gaji_%d_%d_%d.html', $pegawaiId, $bulan, $tahun);
    $filePath = $dir . '/' . $fileName;

    $namaPegawai   = htmlspecialchars($detail['nama_pegawai'] ?? 'Pegawai');
    $namaJabatan   = htmlspecialchars($detail['nama_jabatan'] ?? '-');
    $gajiPokok     = number_format((float)($detail['gaji_pokok'] ?? 0), 0, ',', '.');
    $tunjJabatan   = number_format((float)($detail['tunj_jabatan'] ?? 0), 0, ',', '.');
    $hariHadir     = (int)($detail['hari_hadir'] ?? 0);
    $tunjPresensiTarif = number_format((float)($detail['tunj_presensi'] ?? 0), 0, ',', '.');
    $tunjPresensiTotal = number_format((float)($detail['tunj_presensi_total'] ?? 0), 0, ',', '.');
    $totalSks      = (int)($detail['total_sks'] ?? 0);
    $honorSks      = number_format((float)($detail['honor_sks'] ?? 0), 0, ',', '.');
    $totalGaji     = number_format((float)($detail['total_gaji'] ?? 0), 0, ',', '.');
    $tglCetak      = date('d F Y H:i') . ' WIB';

    $html = <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Slip Gaji - {$namaPegawai} ({$namaBulan} {$tahun})</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f1f5f9; padding: 20px; color: #0f172a; margin: 0; }
        .slip-card { max-width: 680px; margin: 0 auto; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 12px; padding: 30px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .kop { text-align: center; border-bottom: 2px solid #1e3a8a; padding-bottom: 15px; margin-bottom: 20px; }
        .kop h2 { margin: 0; color: #1e3a8a; font-size: 1.4rem; text-transform: uppercase; letter-spacing: 1px; }
        .kop p { margin: 4px 0 0 0; color: #64748b; font-size: 0.85rem; }
        .title-slip { text-align: center; margin-bottom: 20px; }
        .title-slip h3 { margin: 0; font-size: 1.15rem; color: #0f172a; text-transform: uppercase; border-bottom: 1px dashed #cbd5e1; display: inline-block; padding-bottom: 4px; }
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 20px; font-size: 0.9rem; background: #f8fafc; padding: 12px 16px; border-radius: 8px; border: 1px solid #e2e8f0; }
        .table-rincian { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 0.92rem; }
        .table-rincian th { background-color: #f8fafc; padding: 10px; border-bottom: 2px solid #cbd5e1; text-align: left; }
        .table-rincian td { padding: 9px 10px; border-bottom: 1px solid #e2e8f0; }
        .table-rincian .text-end { text-align: right; }
        .total-box { background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 14px 18px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .total-box span { font-weight: 600; color: #1e40af; font-size: 1rem; }
        .total-box strong { font-size: 1.35rem; color: #1d4ed8; }
        .footer-sign { display: flex; justify-content: space-between; margin-top: 30px; font-size: 0.85rem; color: #475569; }
        .btn-print { background: #2563eb; color: white; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 0.85rem; margin-bottom: 15px; display: inline-block; text-decoration: none; }
        @media print {
            body { background: white; padding: 0; }
            .slip-card { border: none; box-shadow: none; padding: 0; max-width: 100%; }
            .btn-print { display: none; }
        }
    </style>
</head>
<body>
    <div style="max-width: 680px; margin: 0 auto; text-align: right;">
        <button class="btn-print" onclick="window.print()">🖨️ Cetak / Simpan PDF</button>
    </div>
    <div class="slip-card">
        <div class="kop">
            <h2>Universitas Katolik Soegijapranata</h2>
            <p>Biro Kepegawaian & Administrasi Keuangan (BAUK) &bull; Sistem Informasi Kepegawaian</p>
        </div>
        <div class="title-slip">
            <h3>Slip Gaji &amp; Remunerasi Pegawai</h3>
            <div style="font-size: 0.85rem; color: #64748b; margin-top: 4px;">Periode: {$namaBulan} {$tahun}</div>
        </div>
        <div class="info-grid">
            <div><strong>Nama Pegawai:</strong> {$namaPegawai}</div>
            <div><strong>Jabatan:</strong> {$namaJabatan}</div>
            <div><strong>Status Kepegawaian:</strong> Pegawai Aktif</div>
            <div><strong>Tanggal Cetak:</strong> {$tglCetak}</div>
        </div>
        <table class="table-rincian">
            <thead>
                <tr>
                    <th>Komponen Pendapatan</th>
                    <th class="text-end">Jumlah / Keterangan</th>
                    <th class="text-end">Nominal (Rp)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Gaji Pokok</td>
                    <td class="text-end">Standar Unit</td>
                    <td class="text-end">Rp {$gajiPokok}</td>
                </tr>
                <tr>
                    <td>Tunjangan Jabatan</td>
                    <td class="text-end">{$namaJabatan}</td>
                    <td class="text-end">Rp {$tunjJabatan}</td>
                </tr>
                <tr>
                    <td>Tunjangan Kehadiran (Presensi)</td>
                    <td class="text-end">{$hariHadir} hari &times; Rp {$tunjPresensiTarif}</td>
                    <td class="text-end">Rp {$tunjPresensiTotal}</td>
                </tr>
                <tr>
                    <td>Honor Beban Mengajar (SKS)</td>
                    <td class="text-end">{$totalSks} SKS</td>
                    <td class="text-end">Rp {$honorSks}</td>
                </tr>
            </tbody>
        </table>
        <div class="total-box">
            <span>TOTAL PENDAPATAN BERSIH (TAKE HOME PAY)</span>
            <strong>Rp {$totalGaji}</strong>
        </div>
        <div class="footer-sign">
            <div>
                <p style="margin-bottom: 45px;">Penerima,</p>
                <strong>{$namaPegawai}</strong>
            </div>
            <div style="text-align: right;">
                <p style="margin-bottom: 45px;">Biro Administrasi Keuangan (BAUK),</p>
                <strong>Bendahara Penggajian Universitas</strong>
            </div>
        </div>
    </div>
</body>
</html>
HTML;

    @file_put_contents($filePath, $html);
    return $filePath;
}
