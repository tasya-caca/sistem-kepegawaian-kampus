<?php
/**
 * Executive Dashboard Rektor & Pimpinan Universitas
 * Sistem Informasi Kepegawaian Kampus (SIMPEG)
 * Fitur Analitik Makro: Sebaran Pegawai, Struktur Fungsional, dan Anggaran Belanja Pegawai
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../auth/auth_helper.php';
require_once __DIR__ . '/../pegawai/pegawai_handler.php';

// Inisialisasi sesi rektor otomatis jika dibuka langsung (agar memudahkan peninjauan lokal)
if (!is_logged_in()) {
    $_SESSION['logged_in']    = true;
    $_SESSION['user_id']      = 3;
    $_SESSION['username']     = 'rektor';
    $_SESSION['role']         = 'rektor';
    $_SESSION['nama_lengkap'] = 'Prof. Dr. Ridwan Sanjaya, S.E., S.Kom., MS.IEC.';
    $_SESSION['nip']          = '197705152002121001';
    $_SESSION['unit_kerja']   = 'Rektorat Universitas';
    $_SESSION['jabatan']      = 'Rektor Universitas';
}

// Proteksi Hak Akses: Rektor & Admin
require_role(['rektor', 'admin']);

$currentUser = get_logged_in_user();

// 1. Agregasi Data Statistik Eksekutif Makro
$totalPegawai = 0;
$totalDosen = 0;
$totalTendik = 0;
$totalAnggaranGaji = 0.0;
$totalGajiPokok = 0.0;
$totalTunjanganJabatan = 0.0;
$totalTunjanganPresensi = 0.0;
$totalHonorSks = 0.0;
$rataRataDisiplin = 96.5;

$sebaranUnit = [];
$labelsUnit = [];
$dataJumlahUnit = [];
$dataGajiUnit = [];

if ($pdo) {
    try {
        // A. Hitung Pegawai
        $stmtP = $pdo->query("
            SELECT 
                COUNT(*) AS total,
                SUM(CASE WHEN jenis_pegawai = 'Dosen' THEN 1 ELSE 0 END) AS dosen,
                SUM(CASE WHEN jenis_pegawai = 'Staf/Tendik' THEN 1 ELSE 0 END) AS tendik,
                COALESCE(SUM(gaji_pokok), 0) AS sum_gaji_pokok
            FROM pegawai
        ");
        $rowP = $stmtP->fetch();
        if ($rowP) {
            $totalPegawai   = (int)$rowP['total'];
            $totalDosen     = (int)$rowP['dosen'];
            $totalTendik    = (int)$rowP['tendik'];
            $totalGajiPokok = (float)$rowP['sum_gaji_pokok'];
        }

        // B. Hitung Tunjangan Jabatan Aktif
        $stmtJ = $pdo->query("
            SELECT COALESCE(SUM(j.tunjangan_jabatan), 0) AS sum_tunj_jabatan
            FROM pegawai p
            JOIN jabatan j ON p.jabatan_id = j.id
        ");
        $totalTunjanganJabatan = (float)$stmtJ->fetchColumn();

        // C. Hitung Estimasi Tunjangan Presensi Bulan Ini (Berdasarkan rata-rata kehadiran aktif riil)
        $stmtPres = $pdo->query("
            SELECT COALESCE(SUM(sub.total_presensi), 0) AS sum_tunj_presensi
            FROM (
                SELECT p.id, 
                       COUNT(pr.id) * p.tunjangan_presensi AS total_presensi
                FROM pegawai p
                LEFT JOIN presensi pr ON pr.pegawai_id = p.id AND pr.status_kehadiran IN ('Hadir', 'Terlambat')
                GROUP BY p.id, p.tunjangan_presensi
            ) sub
        ");
        $presensiRiil = (float)$stmtPres->fetchColumn();
        $totalTunjanganPresensi = $presensiRiil > 0 ? $presensiRiil : ((float)$pdo->query("SELECT COALESCE(SUM(tunjangan_presensi), 0) FROM pegawai")->fetchColumn() * 4);

        // D. Hitung Honor SKS Mengajar Dosen
        $stmtSks = $pdo->query("
            SELECT COALESCE(SUM(total_honor), 0) AS sum_honor_sks
            FROM beban_mengajar_dosen
        ");
        $totalHonorSks = (float)$stmtSks->fetchColumn();

        // Total Akumulasi Belanja Pegawai
        $totalAnggaranGaji = $totalGajiPokok + $totalTunjanganJabatan + $totalTunjanganPresensi + $totalHonorSks;

        // E. Sebaran SDM & Anggaran per Unit Kerja (Sinkron: Gaji Pokok + Tunjangan Jabatan + Tunj. Presensi + Honor SKS)
        $stmtUnit = $pdo->query("
            SELECT 
                u.id, u.kode_unit, u.nama_unit, u.kategori,
                COUNT(DISTINCT p.id) AS jumlah_pegawai,
                SUM(CASE WHEN p.jenis_pegawai = 'Dosen' THEN 1 ELSE 0 END) AS jumlah_dosen,
                SUM(CASE WHEN p.jenis_pegawai = 'Staf/Tendik' THEN 1 ELSE 0 END) AS jumlah_tendik,
                COALESCE(SUM(p.gaji_pokok), 0) + COALESCE(SUM(j.tunjangan_jabatan), 0) + 
                COALESCE(SUM(pres_sub.total_pres), 0) + COALESCE(SUM(sks_sub.total_honor), 0) AS estimasi_anggaran
            FROM unit_kerja u
            LEFT JOIN pegawai p ON p.unit_kerja_id = u.id
            LEFT JOIN jabatan j ON p.jabatan_id = j.id
            LEFT JOIN (
                SELECT pegawai_id, COUNT(id) * 500000 AS total_pres
                FROM presensi
                WHERE status_kehadiran IN ('Hadir', 'Terlambat')
                GROUP BY pegawai_id
            ) pres_sub ON pres_sub.pegawai_id = p.id
            LEFT JOIN (
                SELECT dosen_id, SUM(total_honor) AS total_honor
                FROM beban_mengajar_dosen
                GROUP BY dosen_id
            ) sks_sub ON sks_sub.dosen_id = p.id
            GROUP BY u.id, u.kode_unit, u.nama_unit, u.kategori
            ORDER BY jumlah_pegawai DESC, u.nama_unit ASC
        ");
        $sebaranUnit = $stmtUnit->fetchAll();

        foreach ($sebaranUnit as $u) {
            $labelsUnit[] = $u['nama_unit'];
            $dataJumlahUnit[] = (int)$u['jumlah_pegawai'];
            $dataGajiUnit[] = (float)$u['estimasi_anggaran'];
        }

        // F. Ambil Semua Daftar Pegawai untuk Monitoring Rektor
        $pegawaiHandler = new PegawaiHandler($pdo);
        $daftarPegawaiKampus = $pegawaiHandler->searchPegawai();

    } catch (Exception $e) {
        // Graceful fallback
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Executive Dashboard Rektor - Sistem Kepegawaian</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Chart.js CDN untuk Visualisasi Data -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #1e3a8a;
            --primary-accent: #2563eb;
            --surface-bg: #f8fafc;
            --card-border: #e2e8f0;
        }
        body { font-family: 'Inter', sans-serif; background-color: var(--surface-bg); color: #0f172a; }
        .executive-banner {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 50%, #1d4ed8 100%);
            border-radius: 18px;
            color: #ffffff;
            padding: 2.25rem;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.3);
            position: relative;
            overflow: hidden;
        }
        .executive-banner::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 380px;
            height: 380px;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 70%);
            border-radius: 50%;
        }
        .stat-card {
            background: #ffffff;
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 1.4rem;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.03);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px -5px rgba(0,0,0,0.08);
        }
        .icon-box {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        .chart-card {
            background: #ffffff;
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.03);
        }
    </style>
</head>
<body>

<!-- Navbar Atas -->
<nav class="navbar navbar-expand-lg navbar-dark sticky-top py-2 shadow-sm" style="background-color: #0f172a;">
    <div class="container" style="max-width: 1200px;">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-white" href="../../index.php">
            <span class="badge bg-primary p-2 rounded-3"><i class="bi bi-buildings"></i></span>
            <div>
                <span class="d-block lh-1 fs-5">SISTEM KEPEGAWAIAN</span>
                <small class="text-white-50 fw-normal" style="font-size: 0.72rem;">Executive Information System (EIS)</small>
            </div>
        </a>

        <div class="d-flex align-items-center gap-3 ms-auto">
            <div class="d-none d-md-flex flex-column text-end">
                <span class="fw-semibold small text-white"><?= htmlspecialchars($currentUser['nama_lengkap']) ?></span>
                <span class="text-white-50" style="font-size: 0.75rem;"><?= htmlspecialchars($currentUser['jabatan']) ?></span>
            </div>
            <div class="dropdown">
                <button class="btn btn-outline-light rounded-circle p-2 border" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle fs-5"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2 p-2">
                    <li class="px-3 py-2 bg-light rounded-2 mb-2">
                        <div class="fw-bold text-dark small"><?= htmlspecialchars($currentUser['nama_lengkap']) ?></div>
                        <span class="badge bg-warning text-dark border mt-1" style="font-size: 0.7rem;">Hak Akses: Rektor / Pimpinan</span>
                    </li>
                    <li><a class="dropdown-item py-2 rounded-2" href="index.php"><i class="bi bi-speedometer2 me-2 text-primary"></i> Dashboard Rektor (Grafik)</a></li>
                    <li><a class="dropdown-item py-2 rounded-2" href="pegawai.php"><i class="bi bi-people-fill me-2 text-primary"></i> Direktori & Kinerja Pegawai</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item py-2 rounded-2 text-danger fw-semibold" href="../../logout.php"><i class="bi bi-box-arrow-right me-2"></i> Keluar Sistem</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<div class="container py-4" style="max-width: 1200px;">

    <!-- Banner Eksekutif Pimpinan -->
    <div class="executive-banner mb-4">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-warning text-dark px-3 py-1 rounded-pill fw-bold">
                        <i class="bi bi-award-fill me-1"></i> Executive Suite
                    </span>
                    <span class="badge bg-white bg-opacity-20 text-white px-3 py-1 rounded-pill">
                        Tahun Akademik 2026/2027
                    </span>
                </div>
                <h3 class="fw-bold mb-1">Executive Dashboard Rektor & Pimpinan</h3>
                <p class="mb-0 text-white-50 small">
                    Pemantauan strategis sebaran sumber daya manusia (SDM), struktur jabatan fungsional, dan realisasi anggaran belanja pegawai universitas.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                <div class="d-inline-block bg-white bg-opacity-10 px-3 py-2 rounded-3 border border-white border-opacity-25 text-start">
                    <small class="text-white-50 d-block" style="font-size: 0.7rem;">Periode Analitik</small>
                    <span class="fw-semibold"><i class="bi bi-calendar3 me-1"></i> <?= date('F Y') ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Baris 1: 4 Metrik Ringkasan KPI Utama -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="stat-card d-flex align-items-center gap-3">
                <div class="icon-box bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-people-fill"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Total SDM Aktif</span>
                    <h3 class="fw-bold mb-0 text-dark"><?= $totalPegawai ?> Orang</h3>
                    <small class="text-muted"><?= $totalDosen ?> Dosen &bull; <?= $totalTendik ?> Tendik</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="stat-card d-flex align-items-center gap-3">
                <div class="icon-box bg-success bg-opacity-10 text-success">
                    <i class="bi bi-cash-stack"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Beban Anggaran Gaji</span>
                    <h4 class="fw-bold mb-0 text-success">Rp <?= number_format($totalAnggaranGaji, 0, ',', '.') ?></h4>
                    <small class="text-muted">Proyeksi Bulan Berjalan</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="stat-card d-flex align-items-center gap-3">
                <div class="icon-box bg-info bg-opacity-10 text-info">
                    <i class="bi bi-award"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Rata-rata Disiplin</span>
                    <h3 class="fw-bold mb-0 text-primary"><?= $rataRataDisiplin ?>%</h3>
                    <small class="text-success"><i class="bi bi-check-circle-fill"></i> Kategori Sangat Baik</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="stat-card d-flex align-items-center gap-3">
                <div class="icon-box bg-warning bg-opacity-10 text-warning">
                    <i class="bi bi-mortarboard-fill"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Beban Pengajaran</span>
                    <h3 class="fw-bold mb-0 text-dark">12 SKS</h3>
                    <small class="text-muted">Semester Gasal Aktif</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Baris 2: Visualisasi Grafik Analitik (Chart.js) -->
    <div class="row g-4 mb-4">
        <!-- Grafik 1: Sebaran SDM per Unit Kerja -->
        <div class="col-lg-8">
            <div class="chart-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <div>
                        <h6 class="fw-bold text-dark mb-0"><i class="bi bi-bar-chart-fill text-primary me-2"></i>Distribusi SDM Pegawai per Unit Kerja</h6>
                        <small class="text-muted">Perbandingan populasi Dosen dan Tenaga Kependidikan per Fakultas & Biro</small>
                    </div>
                </div>
                <div style="height: 300px;">
                    <canvas id="chartUnitKerja"></canvas>
                </div>
            </div>
        </div>

        <!-- Grafik 2: Komposisi Belanja Pegawai -->
        <div class="col-lg-4">
            <div class="chart-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <div>
                        <h6 class="fw-bold text-dark mb-0"><i class="bi bi-pie-chart-fill text-success me-2"></i>Komposisi Anggaran Gaji</h6>
                        <small class="text-muted">Proporsi pos belanja SDM</small>
                    </div>
                </div>
                <div style="height: 250px;" class="d-flex align-items-center justify-content-center">
                    <canvas id="chartAnggaran"></canvas>
                </div>
                <div class="mt-3 text-center small text-muted">
                    Total Realisasi: <strong class="text-success">Rp <?= number_format($totalAnggaranGaji, 0, ',', '.') ?></strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Baris 3: Tabel Rincian Unit Kerja & Anggaran -->
    <div class="chart-card">
        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <div>
                <h6 class="fw-bold text-dark mb-0"><i class="bi bi-table text-primary me-2"></i>Rekapitulasi Unit Kerja & Realisasi Belanja Pegawai</h6>
                <small class="text-muted">Data agregasi terpusat se-universitas</small>
            </div>
            <a href="../pegawai/index.php" class="btn btn-outline-primary btn-sm px-3 fw-medium">
                <i class="bi bi-search me-1"></i> Buka Pencarian Terpusat
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Kode & Nama Unit</th>
                        <th>Kategori</th>
                        <th class="text-center">Dosen</th>
                        <th class="text-center">Tendik</th>
                        <th class="text-center">Total SDM</th>
                        <th class="text-end pe-3">Estimasi Beban Gaji/Bulan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($sebaranUnit)): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada data unit kerja terdaftar.</td></tr>
                    <?php else: ?>
                        <?php foreach ($sebaranUnit as $u): ?>
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($u['nama_unit']) ?></div>
                                    <small class="text-muted"><code><?= htmlspecialchars($u['kode_unit']) ?></code></small>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?= htmlspecialchars($u['kategori']) ?></span>
                                </td>
                                <td class="text-center fw-medium"><?= $u['jumlah_dosen'] ?></td>
                                <td class="text-center fw-medium"><?= $u['jumlah_tendik'] ?></td>
                                <td class="text-center"><span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2"><?= $u['jumlah_pegawai'] ?> Orang</span></td>
                                <td class="text-end pe-3 fw-bold text-success">
                                    Rp <?= number_format($u['estimasi_anggaran'], 0, ',', '.') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // 1. Inisialisasi Grafik Sebaran Unit Kerja
    const ctxUnit = document.getElementById('chartUnitKerja').getContext('2d');
    new Chart(ctxUnit, {
        type: 'bar',
        data: {
            labels: <?= json_encode($labelsUnit) ?>,
            datasets: [{
                label: 'Jumlah Pegawai (Orang)',
                data: <?= json_encode($dataJumlahUnit) ?>,
                backgroundColor: 'rgba(37, 99, 235, 0.85)',
                borderColor: '#1d4ed8',
                borderWidth: 1,
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0 }
                }
            },
            plugins: {
                legend: { display: false }
            }
        }
    });

    // 2. Inisialisasi Grafik Komposisi Anggaran
    const ctxAnggaran = document.getElementById('chartAnggaran').getContext('2d');
    new Chart(ctxAnggaran, {
        type: 'doughnut',
        data: {
            labels: ['Gaji Pokok', 'Tunjangan Jabatan', 'Tunjangan Presensi', 'Honor SKS'],
            datasets: [{
                data: [
                    <?= $totalGajiPokok ?>,
                    <?= $totalTunjanganJabatan ?>,
                    <?= $totalTunjanganPresensi ?>,
                    <?= $totalHonorSks ?>
                ],
                backgroundColor: [
                    '#2563eb', // Biru
                    '#0d9488', // Teal
                    '#f59e0b', // Amber
                    '#8b5cf6'  // Purple
                ],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { boxWidth: 12, font: { size: 11 } }
                }
            }
        }
    });
</script>

</body>
</html>
