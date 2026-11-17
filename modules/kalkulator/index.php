<?php
/**
 * Modul Kalkulator Gaji Karyawan & Dosen
 * Sistem Informasi Kepegawaian Kampus (SIMPEG)
 * Rumus: Gaji Pokok + Tunjangan Jabatan + Presensi + Honor SKS
 */

require_once __DIR__ . '/../../config/database.php';

// Identitas Pegawai Aktif (Default Dosen Tasya)
$pegawaiIdAktif = 1;

// Ambil Profil Pegawai & Jabatan dari Database
$pegawai = null;
if ($pdo) {
    try {
        $stmtPegawai = $pdo->prepare("
            SELECT p.*, j.nama_jabatan, j.tunjangan_jabatan, u.nama_unit
            FROM pegawai p
            LEFT JOIN jabatan j ON p.jabatan_id = j.id
            LEFT JOIN unit_kerja u ON p.unit_kerja_id = u.id
            WHERE p.id = ?
        ");
        $stmtPegawai->execute([$pegawaiIdAktif]);
        $pegawai = $stmtPegawai->fetch();
    } catch (Exception $e) {
        $pegawai = null;
    }
}

// Fallback data jika tabel belum diisi
if (!$pegawai) {
    $pegawai = [
        'id'                 => 1,
        'nip'                => '199208152020122001',
        'nidn'               => '0615089201',
        'nama_lengkap'       => 'Agustina Tasya Tara, S.Kom., M.Kom.',
        'jenis_pegawai'      => 'Dosen',
        'nama_unit'          => 'Fakultas Ilmu Komputer',
        'nama_jabatan'       => 'Dosen Tetap',
        'email'              => 'tasya.tara@unika.ac.id',
        'gaji_pokok'         => 4500000.00,
        'tunjangan_presensi' => 500000.00,
        'tunjangan_jabatan'  => 1500000.00,
    ];
}

// Periode Bulan dan Tahun yang dipilih
$namaBulanList = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

$bulanDipilih = isset($_GET['bulan']) ? (int)$_GET['bulan'] : 11;
$tahunDipilih = isset($_GET['tahun']) ? (int)$_GET['tahun'] : 2026;

// Validasi range bulan dan tahun
if ($bulanDipilih < 1 || $bulanDipilih > 12) $bulanDipilih = (int)date('n');
if ($tahunDipilih < 2020 || $tahunDipilih > 2030) $tahunDipilih = (int)date('Y');

// -------------------------------------------------------------
// 1. DATA REKAP PRESENSI DARI TABEL `presensi`
// -------------------------------------------------------------
$presensiRekap = [
    'total_hadir' => 0,
    'hadir_tepat' => 0,
    'terlambat'   => 0,
    'izin'        => 0,
    'sakit'       => 0,
    'alpa'        => 0
];
$riwayatPresensi = [];

if ($pdo) {
    try {
        $stmtPresensi = $pdo->prepare("
            SELECT 
                COUNT(*) as total_catatan,
                COUNT(CASE WHEN status_kehadiran IN ('Hadir', 'Terlambat') THEN 1 END) as total_hadir,
                COUNT(CASE WHEN status_kehadiran = 'Hadir' THEN 1 END) as hadir_tepat,
                COUNT(CASE WHEN status_kehadiran = 'Terlambat' THEN 1 END) as terlambat,
                COUNT(CASE WHEN status_kehadiran = 'Izin' THEN 1 END) as izin,
                COUNT(CASE WHEN status_kehadiran = 'Sakit' THEN 1 END) as sakit,
                COUNT(CASE WHEN status_kehadiran = 'Alpa' THEN 1 END) as alpa
            FROM presensi
            WHERE pegawai_id = ? AND MONTH(tanggal) = ? AND YEAR(tanggal) = ?
        ");
        $stmtPresensi->execute([$pegawaiIdAktif, $bulanDipilih, $tahunDipilih]);
        $rowP = $stmtPresensi->fetch();
        if ($rowP) {
            $presensiRekap = $rowP;
        }

        // Ambil riwayat detail
        $stmtDetailP = $pdo->prepare("
            SELECT tanggal, jam_masuk, jam_keluar, status_kehadiran, keterangan
            FROM presensi
            WHERE pegawai_id = ? AND MONTH(tanggal) = ? AND YEAR(tanggal) = ?
            ORDER BY tanggal ASC
        ");
        $stmtDetailP->execute([$pegawaiIdAktif, $bulanDipilih, $tahunDipilih]);
        $riwayatPresensi = $stmtDetailP->fetchAll();
    } catch (Exception $e) {
        // Ignored
    }
} else {
    // Fallback simulasi data jika database offline (hanya ada di bulan November 2026 sesuai data seeder)
    if ($bulanDipilih === 11 && $tahunDipilih === 2026) {
        $presensiRekap = [
            'total_hadir' => 3,
            'hadir_tepat' => 2,
            'terlambat'   => 1,
            'izin'        => 0,
            'sakit'       => 0,
            'alpa'        => 0
        ];
        $daftarSks = [
            ['kode_mata_kuliah' => 'SI-204', 'nama_mata_kuliah' => 'Manajemen Proyek SI', 'jumlah_sks' => 3, 'kelas' => 'A', 'total_honor' => 300000],
            ['kode_mata_kuliah' => 'SI-301', 'nama_mata_kuliah' => 'Basis Data Terdistribusi', 'jumlah_sks' => 3, 'kelas' => 'B', 'total_honor' => 300000],
            ['kode_mata_kuliah' => 'SI-102', 'nama_mata_kuliah' => 'Algoritma & Pemrograman', 'jumlah_sks' => 4, 'kelas' => 'A', 'total_honor' => 400000],
            ['kode_mata_kuliah' => 'SI-405', 'nama_mata_kuliah' => 'Kapita Selekta Sistem Informasi', 'jumlah_sks' => 2, 'kelas' => '01', 'total_honor' => 200000]
        ];
        $totalSks = 12;
        $totalHonorSks = 1200000;
    }
}

// -------------------------------------------------------------
// 2. DATA TOTAL HONOR SKS DARI TABEL `beban_mengajar_dosen`
// -------------------------------------------------------------
// Bulan 7 - 12 = Semester Gasal, Bulan 1 - 6 = Semester Genap
$semester = ($bulanDipilih >= 7) ? 'Gasal' : 'Genap';
$thnAkademikTarget = ($semester === 'Gasal') 
    ? $tahunDipilih . '/' . ($tahunDipilih + 1)
    : ($tahunDipilih - 1) . '/' . $tahunDipilih;

$daftarSks = [];
$totalSks = 0;
$totalHonorSks = 0;

if ($pdo) {
    try {
        $stmtSks = $pdo->prepare("
            SELECT * FROM beban_mengajar_dosen
            WHERE dosen_id = ? AND semester = ? AND (tahun_akademik = ? OR tahun_akademik LIKE ?)
            ORDER BY id ASC
        ");
        $stmtSks->execute([$pegawaiIdAktif, $semester, $thnAkademikTarget, "%$tahunDipilih%"]);
        $daftarSks = $stmtSks->fetchAll();

        foreach ($daftarSks as $item) {
            $totalSks += (int)$item['jumlah_sks'];
            $totalHonorSks += (float)$item['total_honor'];
        }
    } catch (Exception $e) {
        // Ignored
    }
} else {
    // Fallback simulasi data jika database offline (hanya ada di bulan November 2026 sesuai data seeder)
    if ($bulanDipilih === 11 && $tahunDipilih === 2026) {
        $presensiRekap = [
            'total_hadir' => 3,
            'hadir_tepat' => 2,
            'terlambat'   => 1,
            'izin'        => 0,
            'sakit'       => 0,
            'alpa'        => 0
        ];
        $daftarSks = [
            ['kode_mata_kuliah' => 'SI-204', 'nama_mata_kuliah' => 'Manajemen Proyek SI', 'jumlah_sks' => 3, 'kelas' => 'A', 'total_honor' => 300000],
            ['kode_mata_kuliah' => 'SI-301', 'nama_mata_kuliah' => 'Basis Data Terdistribusi', 'jumlah_sks' => 3, 'kelas' => 'B', 'total_honor' => 300000],
            ['kode_mata_kuliah' => 'SI-102', 'nama_mata_kuliah' => 'Algoritma & Pemrograman', 'jumlah_sks' => 4, 'kelas' => 'A', 'total_honor' => 400000],
            ['kode_mata_kuliah' => 'SI-405', 'nama_mata_kuliah' => 'Kapita Selekta Sistem Informasi', 'jumlah_sks' => 2, 'kelas' => '01', 'total_honor' => 200000]
        ];
        $totalSks = 12;
        $totalHonorSks = 1200000;
    }
}

// -------------------------------------------------------------
// 3. VALIDASI: APAKAH TERDAPAT DATA PRESENSI / SKS PADA PERIODE INI?
// Sesuai aturan: jika di periode ini (misal Desember 2025) tidak ada
// presensi maupun SKS yang diambil, gaji tidak dimunculkan.
// -------------------------------------------------------------
$jumlahHariHadir = (int)($presensiRekap['total_hadir'] ?? 0);
$adaAktivitas = ($jumlahHariHadir > 0 || $totalSks > 0);

// Perhitungan Komponen Gaji
$gajiPokok         = (float)($pegawai['gaji_pokok'] ?? 4500000);
$tunjanganJabatan  = (float)($pegawai['tunjangan_jabatan'] ?? 1500000);
$tunjanganPresensiTarif = (float)($pegawai['tunjangan_presensi'] ?? 500000);
$totalTunjanganPresensi = $jumlahHariHadir * $tunjanganPresensiTarif;
$totalHonorMengajar = $totalHonorSks;

// Total Gaji Sesuai Rumus
$totalGaji = $gajiPokok + $tunjanganJabatan + $totalTunjanganPresensi + $totalHonorMengajar;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kalkulator Gaji Karyawan - SIMPEG Kampus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2563eb;
            --bg-body: #f8fafc;
        }
        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-body);
            color: #0f172a;
        }
        .card {
            border-radius: 14px;
            border: 1px solid #e2e8f0;
        }
        .icon-circle {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background-color: #ffffff !important;
                padding: 0 !important;
            }
            .card {
                border: none !important;
                box-shadow: none !important;
            }
            .print-header {
                display: block !important;
            }
        }
        .print-header {
            display: none;
        }
    </style>
</head>
<body>

<div class="container py-4">

    <!-- Header Halaman & Tombol Kembali -->
    <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom no-print">
        <div class="d-flex align-items-center gap-3">
            <a href="../../index.php" class="btn btn-outline-secondary btn-sm rounded-circle p-2" title="Kembali ke Dashboard">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <h4 class="mb-0 fw-bold text-dark"><i class="bi bi-calculator text-primary me-2"></i>Kalkulator Gaji Karyawan</h4>
                <small class="text-muted">Perhitungan otomatis gaji dosen & tenaga kependidikan berdasarkan data presensi dan beban SKS</small>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="../../index.php" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-house me-1"></i> Dashboard Utama
            </a>
            <?php if ($adaAktivitas): ?>
                <button onclick="window.print()" class="btn btn-success btn-sm">
                    <i class="bi bi-printer me-1"></i> Cetak Slip Gaji
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Kop Surat Resmi (Hanya Muncul Saat Print) -->
    <div class="print-header text-center mb-4 pb-3 border-bottom">
        <h4 class="fw-bold mb-1">UNIVERSITAS KATOLIK SOEGIJAPRANATA</h4>
        <h5 class="fw-semibold text-secondary mb-1">SLIP GAJI DAN HONORARIUM DOSEN / PEGAWAI</h5>
        <small class="text-muted">Periode: <?= $namaBulanList[$bulanDipilih] ?> <?= $tahunDipilih ?></small>
    </div>

    <!-- Kartu Profil Pegawai Aktif -->
    <div class="card shadow-sm mb-4">
        <div class="card-body p-3 p-md-4">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge bg-primary px-3 py-1 rounded-pill fw-semibold"><?= htmlspecialchars($pegawai['nama_jabatan'] ?? 'Dosen Tetap') ?></span>
                        <span class="badge bg-light text-secondary border px-3 py-1 rounded-pill"><?= htmlspecialchars($pegawai['jenis_pegawai'] ?? 'Dosen') ?></span>
                    </div>
                    <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars($pegawai['nama_lengkap'] ?? 'Agustina Tasya Tara, S.Kom., M.Kom.') ?></h5>
                    <div class="text-muted small">
                        <span><i class="bi bi-upc me-1"></i>NIP: <?= htmlspecialchars($pegawai['nip'] ?? '-') ?></span>
                        <span class="mx-2">•</span>
                        <span><i class="bi bi-building me-1"></i><?= htmlspecialchars($pegawai['nama_unit'] ?? 'Fakultas Ilmu Komputer') ?></span>
                    </div>
                </div>
                <div class="col-md-4 text-md-end mt-3 mt-md-0 no-print">
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-3 fs-6">
                        <i class="bi bi-calendar-event me-1"></i> <?= $namaBulanList[$bulanDipilih] ?> <?= $tahunDipilih ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Pilihan Periode Bulan & Tahun -->
    <div class="card shadow-sm mb-4 no-print">
        <div class="card-body p-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label fw-semibold small text-muted mb-1"><i class="bi bi-calendar-month me-1"></i>Pilih Bulan</label>
                    <select name="bulan" class="form-select">
                        <?php foreach ($namaBulanList as $num => $nama): ?>
                            <option value="<?= $num ?>" <?= ($num === $bulanDipilih) ? 'selected' : '' ?>>
                                <?= $nama ?> (Bulan <?= sprintf('%02d', $num) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small text-muted mb-1"><i class="bi bi-calendar3 me-1"></i>Pilih Tahun</label>
                    <select name="tahun" class="form-select">
                        <?php 
                        $thnSekarang = (int)date('Y');
                        for ($y = $thnSekarang - 2; $y <= $thnSekarang + 2; $y++): ?>
                            <option value="<?= $y ?>" <?= ($y === $tahunDipilih) ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search me-1"></i> Hitung Gaji
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- KONDISI: JIKA DATA GAJI ADA ATAU TIDAK ADA -->
    <?php if (!$adaAktivitas): ?>
        <!-- Tampilan Ketika Tidak Ada Data Presensi Maupun SKS -->
        <div class="card shadow-sm border-0 bg-white p-4 p-md-5 text-center">
            <div class="mb-3">
                <div class="icon-circle bg-warning bg-opacity-10 text-warning" style="width: 70px; height: 70px; font-size: 2rem;">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                </div>
            </div>
            <h5 class="fw-bold text-dark mb-2">Data Gaji Periode <?= $namaBulanList[$bulanDipilih] ?> <?= $tahunDipilih ?> Tidak Tersedia</h5>
            <p class="text-muted mx-auto mb-4" style="max-width: 600px;">
                Sistem tidak menemukan catatan <strong>kehadiran (presensi)</strong> maupun beban <strong>SKS mengajar dosen</strong> untuk periode <strong><?= $namaBulanList[$bulanDipilih] ?> <?= $tahunDipilih ?></strong>. 
                Sesuai dengan rumus kepegawaian (<em>Gaji Pokok + Tunjangan Jabatan + Presensi + Honor SKS</em>), perhitungan gaji hanya dapat dimunculkan apabila terdapat data presensi dan/atau beban SKS pada periode tersebut.
            </p>
            <div class="d-flex justify-content-center gap-2">
                <a href="?bulan=11&tahun=2026" class="btn btn-primary btn-sm px-3">
                    <i class="bi bi-arrow-repeat me-1"></i> Lihat Data Bulan November 2026
                </a>
                <a href="../../index.php" class="btn btn-outline-secondary btn-sm px-3">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
                </a>
            </div>
        </div>
    <?php else: ?>
        <!-- Tampilan Perhitungan Gaji Otomatis -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-receipt text-primary me-2"></i>Rincian Komponen Gaji & Honorarium
                    </h6>
                    <small class="text-muted">Rumus: Gaji Pokok + Tunjangan Jabatan + Tunjangan Presensi + Honor SKS</small>
                </div>
                <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill fw-semibold">
                    <i class="bi bi-check-circle me-1"></i> Terverifikasi Sistem
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4" style="width: 45%;">Komponen Penerimaan</th>
                                <th style="width: 30%;">Dasar Perhitungan / Keterangan</th>
                                <th class="text-end pe-4" style="width: 25%;">Jumlah (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- 1. Gaji Pokok -->
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="icon-circle bg-primary bg-opacity-10 text-primary">
                                            <i class="bi bi-wallet2"></i>
                                        </div>
                                        <div>
                                            <span class="fw-semibold text-dark d-block">Gaji Pokok</span>
                                            <small class="text-muted">Penetapan gaji pokok pegawai tetap</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">Gaji Dasar</span>
                                </td>
                                <td class="text-end pe-4 fw-bold text-dark">
                                    Rp <?= number_format($gajiPokok, 0, ',', '.') ?>
                                </td>
                            </tr>

                            <!-- 2. Tunjangan Jabatan -->
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="icon-circle bg-info bg-opacity-10 text-info">
                                            <i class="bi bi-briefcase"></i>
                                        </div>
                                        <div>
                                            <span class="fw-semibold text-dark d-block">Tunjangan Jabatan</span>
                                            <small class="text-muted">Jabatan: <?= htmlspecialchars($pegawai['nama_jabatan'] ?? 'Dosen Tetap') ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">Fungsional Dosen</span>
                                </td>
                                <td class="text-end pe-4 fw-bold text-dark">
                                    Rp <?= number_format($tunjanganJabatan, 0, ',', '.') ?>
                                </td>
                            </tr>

                            <!-- 3. Tunjangan Presensi -->
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="icon-circle bg-success bg-opacity-10 text-success">
                                            <i class="bi bi-calendar-check"></i>
                                        </div>
                                        <div>
                                            <span class="fw-semibold text-dark d-block">Tunjangan Presensi</span>
                                            <small class="text-muted">Diambil dari rekap data tabel <code>presensi</code></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="text-muted small">
                                        <strong><?= $jumlahHariHadir ?> hari hadir</strong> × Rp <?= number_format($tunjanganPresensiTarif, 0, ',', '.') ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4 fw-bold text-dark">
                                    Rp <?= number_format($totalTunjanganPresensi, 0, ',', '.') ?>
                                </td>
                            </tr>

                            <!-- 4. Honor SKS Mengajar -->
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="icon-circle bg-warning bg-opacity-10 text-warning">
                                            <i class="bi bi-mortarboard"></i>
                                        </div>
                                        <div>
                                            <span class="fw-semibold text-dark d-block">Honor SKS Mengajar</span>
                                            <small class="text-muted">Diambil dari tabel <code>beban_mengajar_dosen</code> (Semester <?= $semester ?>)</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="text-muted small">
                                        <strong><?= $totalSks ?> SKS</strong> diampu pada <?= $thnAkademikTarget ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4 fw-bold text-dark">
                                    Rp <?= number_format($totalHonorMengajar, 0, ',', '.') ?>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="table-primary">
                                <th colspan="2" class="ps-4 py-3 fs-6">
                                    <i class="bi bi-cash-stack me-2"></i>TOTAL GAJI DITERIMA (<?= strtoupper($namaBulanList[$bulanDipilih]) ?> <?= $tahunDipilih ?>)
                                </th>
                                <th class="text-end pe-4 py-3 fs-5 fw-bold text-primary">
                                    Rp <?= number_format($totalGaji, 0, ',', '.') ?>
                                </th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- Rincian Pendukung: Beban Mengajar & Riwayat Presensi -->
        <div class="row g-4 no-print">
            <!-- Rincian Beban SKS -->
            <div class="col-lg-7">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white py-3">
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-journal-text text-primary me-2"></i>Rincian Mata Kuliah (Beban SKS)
                        </h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Kode & Mata Kuliah</th>
                                        <th>Kelas</th>
                                        <th class="text-center">SKS</th>
                                        <th class="text-end pe-3">Honor</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($daftarSks)): ?>
                                        <?php foreach ($daftarSks as $rowSks): ?>
                                            <tr>
                                                <td class="ps-3">
                                                    <strong><?= htmlspecialchars($rowSks['kode_mata_kuliah']) ?></strong><br>
                                                    <small class="text-muted"><?= htmlspecialchars($rowSks['nama_mata_kuliah']) ?></small>
                                                </td>
                                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($rowSks['kelas']) ?></span></td>
                                                <td class="text-center fw-semibold"><?= (int)$rowSks['jumlah_sks'] ?> SKS</td>
                                                <td class="text-end pe-3">Rp <?= number_format($rowSks['total_honor'], 0, ',', '.') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-3">Tidak ada data mata kuliah pada periode ini.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Rincian Presensi -->
            <div class="col-lg-5">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white py-3">
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-clock-history text-primary me-2"></i>Rekapitulasi Kehadiran
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-2 text-center mb-3">
                            <div class="col-6">
                                <div class="p-2 border rounded bg-light">
                                    <small class="text-muted d-block">Hadir Tepat Waktu</small>
                                    <span class="fw-bold fs-5 text-success"><?= $presensiRekap['hadir_tepat'] ?? 0 ?> Hari</span>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2 border rounded bg-light">
                                    <small class="text-muted d-block">Terlambat</small>
                                    <span class="fw-bold fs-5 text-warning"><?= $presensiRekap['terlambat'] ?? 0 ?> Hari</span>
                                </div>
                            </div>
                        </div>

                        <div class="border-top pt-2">
                            <div class="d-flex justify-content-between small text-muted mb-1">
                                <span>Total Presensi Tercatat:</span>
                                <strong><?= $jumlahHariHadir ?> Hari</strong>
                            </div>
                            <div class="d-flex justify-content-between small text-muted mb-1">
                                <span>Tarif Tunjangan per Hari:</span>
                                <strong>Rp <?= number_format($tunjanganPresensiTarif, 0, ',', '.') ?></strong>
                            </div>
                            <div class="d-flex justify-content-between small fw-semibold text-dark pt-1 border-top">
                                <span>Total Tunjangan Presensi:</span>
                                <span class="text-success">Rp <?= number_format($totalTunjanganPresensi, 0, ',', '.') ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

</div>

<!-- Footer Resmi -->
<footer class="mt-5 py-3 bg-white border-top text-center text-muted small no-print">
    <div class="container">
        <span>&copy; <?= date('Y') ?> Sistem Informasi Kepegawaian Kampus — Universitas Katolik Soegijapranata. Hak Cipta Dilindungi.</span>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
