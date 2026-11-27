<?php
/**
 * Modul Master Data Pegawai, Unit Kerja, Jabatan & Pencarian Terpusat
 * Sistem Informasi Kepegawaian Kampus (SIMPEG)
 * Pengembang: Amiria Hia (Mia) - Lead Developer & System Analyst
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../auth/auth_helper.php';
require_once __DIR__ . '/pegawai_handler.php';

// Inisialisasi sesi admin otomatis jika dibuka langsung
if (!is_logged_in()) {
    $_SESSION['logged_in']    = true;
    $_SESSION['user_id']      = 1;
    $_SESSION['username']     = 'admin';
    $_SESSION['role']         = 'admin';
    $_SESSION['nama_lengkap'] = 'Administrator Pusat';
    $_SESSION['nip']          = '198501012010121001';
    $_SESSION['unit_kerja']   = 'Biro Kepegawaian & BAUK';
    $_SESSION['jabatan']      = 'Kepala Bagian Kepegawaian';
}

// Proteksi Halaman: Admin & Pimpinan (Rektor)
require_role(['admin', 'rektor']);

$currentUser = get_logged_in_user();
$isAdmin = ($currentUser['role'] === 'admin');

$handler = new PegawaiHandler($pdo);
$alertMessage = '';
$alertType = '';

// Endpoint AJAX: Employee 360° Data Fetch
if (isset($_GET['ajax']) && $_GET['ajax'] === 'get_360_detail') {
    header('Content-Type: application/json; charset=utf-8');
    $pId = (int)($_GET['id'] ?? 0);
    $bulan = isset($_GET['bulan']) ? (int)$_GET['bulan'] : (int)date('m');
    $tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : (int)date('Y');
    $data360 = $handler->getPegawai360Detail($pId, $bulan, $tahun);
    echo json_encode($data360 ?: ['error' => 'Pegawai tidak ditemukan']);
    exit;
}

// ==============================================================
// 1. PROSES AKSI CRUD (KHUSUS ADMIN)
// ==============================================================
if ($isAdmin) {
    // Tambah Pegawai
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah_pegawai') {
        $res = $handler->tambahPegawai($_POST);
        $alertMessage = $res['message'];
        $alertType = $res['status'] ? 'success' : 'danger';
    }

    // Edit Pegawai
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_pegawai') {
        $id = (int)($_POST['id'] ?? 0);
        $res = $handler->updatePegawai($id, $_POST);
        $alertMessage = $res['message'];
        $alertType = $res['status'] ? 'success' : 'danger';
    }

    // Hapus Pegawai
    if (isset($_GET['action']) && $_GET['action'] === 'hapus_pegawai' && isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $res = $handler->hapusPegawai($id);
        $alertMessage = $res['message'];
        $alertType = $res['status'] ? 'success' : 'danger';
    }

    // Tambah Unit Kerja
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah_unit') {
        $res = $handler->tambahUnitKerja($_POST['kode_unit'] ?? '', $_POST['nama_unit'] ?? '', $_POST['kategori'] ?? '');
        $alertMessage = $res['message'];
        $alertType = $res['status'] ? 'success' : 'danger';
    }

    // Hapus Unit Kerja
    if (isset($_GET['action']) && $_GET['action'] === 'hapus_unit' && isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $res = $handler->hapusUnitKerja($id);
        $alertMessage = $res['message'];
        $alertType = $res['status'] ? 'success' : 'danger';
    }

    // Tambah Jabatan
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah_jabatan') {
        $res = $handler->tambahJabatan($_POST['nama_jabatan'] ?? '', $_POST['kategori'] ?? '', (float)($_POST['tunjangan_jabatan'] ?? 0));
        $alertMessage = $res['message'];
        $alertType = $res['status'] ? 'success' : 'danger';
    }

    // Edit Jabatan
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_jabatan') {
        $id = (int)($_POST['id'] ?? 0);
        $res = $handler->updateJabatan($id, $_POST['nama_jabatan'] ?? '', $_POST['kategori'] ?? '', (float)($_POST['tunjangan_jabatan'] ?? 0));
        $alertMessage = $res['message'];
        $alertType = $res['status'] ? 'success' : 'danger';
    }

    // Hapus Jabatan
    if (isset($_GET['action']) && $_GET['action'] === 'hapus_jabatan' && isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $res = $handler->hapusJabatan($id);
        $alertMessage = $res['message'];
        $alertType = $res['status'] ? 'success' : 'danger';
    }
}

// ==============================================================
// 2. AMBIL DATA UNTUK TAMPILAN
// ==============================================================
$stats = $handler->getDashboardStats();
$unitKerjaList = $handler->getAllUnitKerja();
$jabatanList = $handler->getAllJabatan();

// Parameter Pencarian Global
$searchKeyword  = trim($_GET['keyword'] ?? '');
$filterJenis    = trim($_GET['jenis'] ?? '');
$filterUnitId   = !empty($_GET['unit_id']) ? (int)$_GET['unit_id'] : null;
$filterJabatanId= !empty($_GET['jabatan_id']) ? (int)$_GET['jabatan_id'] : null;
$viewMode       = trim($_GET['view'] ?? 'table'); // 'table' atau 'grid'
$activeTab      = trim($_GET['tab'] ?? 'dashboard'); // 'dashboard', 'search', 'unit', 'jabatan'

// Jika sedang mencari kata kunci, default ke tab 'search'
if (!empty($searchKeyword) || !empty($filterJenis) || $filterUnitId !== null || $filterJabatanId !== null) {
    if (!isset($_GET['tab'])) {
        $activeTab = 'search';
    }
}

$pegawaiList = $handler->searchPegawai($searchKeyword, $filterJenis, $filterUnitId, $filterJabatanId);

// Persentase Dosen vs Staf
$pctDosen = $stats['total_pegawai'] > 0 ? round(($stats['total_dosen'] / $stats['total_pegawai']) * 100) : 0;
$pctStaf  = $stats['total_pegawai'] > 0 ? round(($stats['total_staf'] / $stats['total_pegawai']) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Data Kepegawaian & Pencarian Terpusat - Sistem Kepegawaian</title>
    <!-- Framework & Fonts Seragam SIMPEG -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-color: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary-color: #475569;
            --bg-body: #f8fafc;
            --surface-card: #ffffff;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-main);
            min-height: 100vh;
        }

        .navbar-simpeg {
            background-color: #ffffff;
            border-bottom: 1px solid var(--border-color);
        }

        .brand-logo {
            width: 38px;
            height: 38px;
            background: linear-gradient(135deg, #2563eb, #1e40af);
            color: white;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            font-size: 1.25rem;
            box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.2);
        }

        .page-header-banner {
            background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 50%, #2563eb 100%);
            border-radius: 16px;
            color: white;
            padding: 2rem;
            box-shadow: 0 10px 25px -5px rgba(30, 58, 138, 0.25);
            position: relative;
            overflow: hidden;
        }

        .page-header-banner::after {
            content: '';
            position: absolute;
            top: -40%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(255,255,255,0.12) 0%, rgba(255,255,255,0) 70%);
            border-radius: 50%;
        }

        .card-custom {
            background: var(--surface-card);
            border: 1px solid var(--border-color);
            border-radius: 14px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.02);
        }

        .nav-tabs-custom .nav-link {
            color: var(--text-muted);
            font-weight: 500;
            border: none;
            border-bottom: 3px solid transparent;
            padding: 0.85rem 1.25rem;
            transition: all 0.2s ease;
        }

        .nav-tabs-custom .nav-link.active {
            color: var(--primary-color);
            font-weight: 600;
            border-bottom-color: var(--primary-color);
            background: transparent;
        }

        .stat-card {
            background: var(--surface-card);
            border: 1px solid var(--border-color);
            border-radius: 14px;
            padding: 1.25rem;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 16px -4px rgba(0,0,0,0.06);
        }

        .icon-circle {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
        }

        .table-custom th {
            font-weight: 600;
            font-size: 0.82rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted);
            background-color: #f8fafc;
            border-bottom: 2px solid var(--border-color);
        }

        .table-custom td {
            vertical-align: middle;
            font-size: 0.92rem;
            border-bottom: 1px solid var(--border-color);
        }

        .badge-dosen { background-color: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
        .badge-staf { background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; }

        .grid-card-pegawai {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 14px;
            transition: all 0.2s ease;
            position: relative;
            overflow: hidden;
        }

        .grid-card-pegawai:hover {
            border-color: var(--primary-color);
            transform: translateY(-3px);
            box-shadow: 0 10px 20px -5px rgba(37, 99, 235, 0.1);
        }

        .grid-card-pegawai::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #2563eb, #3b82f6);
        }

        /* Cetak Print-Friendly */
        @media print {
            .navbar-simpeg, .page-header-banner, .nav-tabs-custom, .btn, form, .modal {
                display: none !important;
            }
            body {
                background-color: white !important;
                color: black !important;
            }
            .card-custom {
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
            }
            .print-header {
                display: block !important;
                margin-bottom: 2rem;
                text-align: center;
                border-bottom: 2px solid black;
                padding-bottom: 1rem;
            }
        }
        .print-header {
            display: none;
        }
    </style>
</head>
<body>

<!-- Navbar SIMPEG -->
<nav class="navbar navbar-expand-lg navbar-simpeg sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="../../index.php">
            <span class="brand-logo"><i class="bi bi-mortarboard-fill"></i></span>
            <div class="d-flex flex-column">
                <span class="fw-bold fs-5 text-dark lh-1">SISTEM KEPEGAWAIAN</span>
                <small class="text-muted fw-normal" style="font-size: 0.75rem;">Master Data & Biro Kepegawaian</small>
            </div>
        </a>

        <div class="d-flex align-items-center gap-3 ms-auto">
            <div class="d-none d-md-flex flex-column text-end">
                <span class="fw-semibold small"><?= htmlspecialchars($currentUser['nama_lengkap']) ?></span>
                <span class="badge <?= $isAdmin ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-warning-subtle text-dark border border-warning-subtle' ?> small" style="width: fit-content; margin-left: auto;">
                    <i class="bi <?= $isAdmin ? 'bi-shield-check' : 'bi-award' ?> me-1"></i> <?= $isAdmin ? 'Admin Pusat' : 'Pimpinan / Rektor' ?>
                </span>
            </div>

            <div class="dropdown">
                <button class="btn btn-light rounded-circle p-2 border" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle fs-5 text-primary"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                    <li><h6 class="dropdown-header">Menu Kepegawaian</h6></li>
                    <li><a class="dropdown-item active" href="index.php"><i class="bi bi-person-lines-fill me-2"></i> Master Data Pegawai</a></li>
                    <?php if ($isAdmin): ?>
                        <li><a class="dropdown-item" href="../users/index.php"><i class="bi bi-people-fill me-2"></i> Kelola User & Hak Akses</a></li>
                        <li><a class="dropdown-item" href="../izin/index.php"><i class="bi bi-file-earmark-medical me-2"></i> Verifikasi Cuti Pegawai</a></li>
                    <?php endif; ?>
                    <li><a class="dropdown-item" href="../../dashboard.php"><i class="bi bi-speedometer2 me-2"></i> Portal Pegawai</a></li>
                    <li><a class="dropdown-item" href="../rektor/index.php"><i class="bi bi-graph-up-arrow me-2"></i> Dashboard Pimpinan / Rektor</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="../../logout.php"><i class="bi bi-box-arrow-right me-2"></i> Keluar (Logout)</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<div class="container py-4">

    <!-- Header Dokumen Cetak Fisik (Khusus Print) -->
    <div class="print-header">
        <h3 class="fw-bold mb-0">UNIVERSITAS</h3>
        <h5 class="mb-1">BIRO KEPEGAWAIAN & BAUK UNIVERSITAS</h5>
        <p class="small text-muted mb-0">Laporan Rekapitulasi Data Kepegawaian & Struktur Jabatan - Dicetak pada: <?= date('d F Y H:i') ?> WIB</p>
    </div>

    <!-- Notifikasi Alert jika ada proses CRUD -->
    <?php if ($alertMessage): ?>
        <div class="alert alert-<?= $alertType ?> alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <i class="bi <?= $alertType === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?> me-2"></i>
            <?= htmlspecialchars($alertMessage) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Banner Header Modul -->
    <div class="page-header-banner mb-4">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-white text-primary px-3 py-1 rounded-pill fw-semibold">
                        <i class="bi bi-building me-1"></i> Biro Kepegawaian & BAUK
                    </span>
                    <span class="badge bg-white bg-opacity-25 text-white px-3 py-1 rounded-pill">
                        Master Data Universitas
                    </span>
                </div>
                <h3 class="fw-bold mb-1">Pusat Data Pegawai, Unit Kerja & Jabatan</h3>
                <p class="mb-0 text-white-50 small">
                    Pencarian global instan se-universitas, pengelolaan biodata tenaga pendidik (dosen) & kependidikan (staf), struktur unit kerja, serta penetapan tunjangan jabatan.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                <?php if ($isAdmin): ?>
                    <button type="button" class="btn btn-light fw-semibold px-3 py-2 shadow-sm rounded-3" data-bs-toggle="modal" data-bs-target="#modalTambahPegawai">
                        <i class="bi bi-person-plus-fill me-1 text-primary"></i> Tambah Pegawai Baru
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Nav Tabs Utama -->
    <ul class="nav nav-tabs nav-tabs-custom mb-4 border-bottom" role="tablist">
        <li class="nav-item">
            <a class="nav-link <?= $activeTab === 'dashboard' ? 'active' : '' ?>" href="index.php?tab=dashboard">
                <i class="bi bi-pie-chart-fill me-2"></i> Dashboard & Statistik
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $activeTab === 'search' ? 'active' : '' ?>" href="index.php?tab=search">
                <i class="bi bi-search me-2"></i> Pencarian Pegawai Terpusat (<?= count($pegawaiList) ?>)
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $activeTab === 'unit' ? 'active' : '' ?>" href="index.php?tab=unit">
                <i class="bi bi-building-gear me-2"></i> Master Unit Kerja (<?= count($unitKerjaList) ?>)
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $activeTab === 'jabatan' ? 'active' : '' ?>" href="index.php?tab=jabatan">
                <i class="bi bi-award-fill me-2"></i> Master Jabatan & Tunjangan (<?= count($jabatanList) ?>)
            </a>
        </li>
    </ul>

    <!-- ============================================================== -->
    <!-- TAB 1: DASHBOARD STATISTIK KEPEGAWAIAN                         -->
    <!-- ============================================================== -->
    <?php if ($activeTab === 'dashboard'): ?>
        <!-- Kartu Metrik Utama -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-lg-3">
                <div class="stat-card h-100">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-medium">Total Seluruh Pegawai</span>
                        <div class="icon-circle bg-primary-subtle text-primary"><i class="bi bi-people-fill"></i></div>
                    </div>
                    <h3 class="fw-bold mb-1 text-dark"><?= $stats['total_pegawai'] ?></h3>
                    <small class="text-muted"><i class="bi bi-check2-circle text-success me-1"></i>Civitas Akademika Aktif</small>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="stat-card h-100">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-medium">Tenaga Pendidik (Dosen)</span>
                        <div class="icon-circle bg-info-subtle text-info"><i class="bi bi-mortarboard-fill"></i></div>
                    </div>
                    <h3 class="fw-bold mb-1 text-dark"><?= $stats['total_dosen'] ?></h3>
                    <div class="d-flex align-items-center gap-2">
                        <div class="progress flex-grow-1" style="height: 6px;">
                            <div class="progress-bar bg-info" style="width: <?= $pctDosen ?>%;"></div>
                        </div>
                        <small class="fw-semibold text-info"><?= $pctDosen ?>%</small>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="stat-card h-100">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-medium">Tenaga Kependidikan (Staf)</span>
                        <div class="icon-circle bg-success-subtle text-success"><i class="bi bi-briefcase-fill"></i></div>
                    </div>
                    <h3 class="fw-bold mb-1 text-dark"><?= $stats['total_staf'] ?></h3>
                    <div class="d-flex align-items-center gap-2">
                        <div class="progress flex-grow-1" style="height: 6px;">
                            <div class="progress-bar bg-success" style="width: <?= $pctStaf ?>%;"></div>
                        </div>
                        <small class="fw-semibold text-success"><?= $pctStaf ?>%</small>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="stat-card h-100">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-medium">Total Beban Gaji Pokok</span>
                        <div class="icon-circle bg-warning-subtle text-warning"><i class="bi bi-cash-coin"></i></div>
                    </div>
                    <h4 class="fw-bold mb-1 text-dark">Rp <?= number_format($stats['total_gaji_pokok'], 0, ',', '.') ?></h4>
                    <small class="text-muted"><i class="bi bi-clock-history me-1"></i>Estimasi Pengeluaran Bulanan</small>
                </div>
            </div>
        </div>

        <!-- Sebaran Pegawai per Unit Kerja -->
        <div class="card-custom p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="fw-bold text-dark mb-0"><i class="bi bi-diagram-3-fill text-primary me-2"></i>Distribusi Pegawai per Unit Kerja</h5>
                    <small class="text-muted">Statistik persebaran Dosen dan Staf pada setiap Fakultas, Biro, Lembaga, dan UPT</small>
                </div>
                <a href="index.php?tab=search" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                    <i class="bi bi-search me-1"></i> Lihat di Pencarian
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-custom table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Unit Kerja</th>
                            <th>Kategori</th>
                            <th class="text-center">Dosen</th>
                            <th class="text-center">Staf/Tendik</th>
                            <th class="text-center">Total Pegawai</th>
                            <th style="width: 220px;">Proporsi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($stats['sebaran_unit'])): ?>
                            <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada unit kerja terdaftar.</td></tr>
                        <?php else: ?>
                            <?php foreach ($stats['sebaran_unit'] as $unit): 
                                $pctUnit = $stats['total_pegawai'] > 0 ? round(($unit['jumlah_pegawai'] / $stats['total_pegawai']) * 100) : 0;
                            ?>
                                <tr>
                                    <td><span class="badge bg-light text-secondary border font-monospace"><?= htmlspecialchars($unit['kode_unit']) ?></span></td>
                                    <td>
                                        <a href="index.php?tab=search&unit_id=<?= $unit['unit_id'] ?>" class="fw-semibold text-dark text-decoration-none hover-primary">
                                            <?= htmlspecialchars($unit['nama_unit']) ?>
                                        </a>
                                    </td>
                                    <td><span class="badge bg-secondary-subtle text-secondary"><?= htmlspecialchars($unit['kategori']) ?></span></td>
                                    <td class="text-center fw-medium"><?= (int)$unit['jumlah_dosen'] ?></td>
                                    <td class="text-center fw-medium"><?= (int)$unit['jumlah_staf'] ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-primary px-3 py-1 rounded-pill fw-bold fs-6">
                                            <?= (int)$unit['jumlah_pegawai'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height: 8px;">
                                                <div class="progress-bar bg-primary" style="width: <?= $pctUnit ?>%;"></div>
                                            </div>
                                            <small class="text-muted fw-semibold" style="min-width: 32px;"><?= $pctUnit ?>%</small>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- ============================================================== -->
    <!-- TAB 2: PENCARIAN PEGAWAI TERPUSAT (GLOBAL SEARCH)              -->
    <!-- ============================================================== -->
    <?php if ($activeTab === 'search'): ?>
        <div class="card-custom p-4 mb-4">
            <!-- Form Pencarian Interaktif -->
            <form method="GET" class="mb-4">
                <input type="hidden" name="tab" value="search">
                <input type="hidden" name="view" value="<?= htmlspecialchars($viewMode) ?>">

                <div class="p-3 bg-light rounded-4 border mb-3">
                    <div class="row g-2 align-items-center">
                        <div class="col-lg-5">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-primary"></i></span>
                                <input type="text" name="keyword" class="form-control border-start-0 py-2" 
                                       placeholder="Cari berdasarkan NIP, NIDN, Nama, Unit, atau Jabatan..." 
                                       value="<?= htmlspecialchars($searchKeyword) ?>" autofocus>
                            </div>
                        </div>

                        <div class="col-md-4 col-lg-2">
                            <select name="jenis" class="form-select py-2">
                                <option value="">Semua Jenis Pegawai</option>
                                <option value="Dosen" <?= $filterJenis === 'Dosen' ? 'selected' : '' ?>>Dosen Tetap</option>
                                <option value="Staf/Tendik" <?= $filterJenis === 'Staf/Tendik' ? 'selected' : '' ?>>Staf / Tendik</option>
                            </select>
                        </div>

                        <div class="col-md-4 col-lg-3">
                            <select name="unit_id" class="form-select py-2">
                                <option value="">Semua Unit Kerja</option>
                                <?php foreach ($unitKerjaList as $u): ?>
                                    <option value="<?= $u['id'] ?>" <?= $filterUnitId === (int)$u['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($u['nama_unit']) ?> (<?= $u['kategori'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4 col-lg-2 d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                                <i class="bi bi-funnel-fill me-1"></i> Cari
                            </button>
                            <?php if (!empty($searchKeyword) || !empty($filterJenis) || $filterUnitId !== null): ?>
                                <a href="index.php?tab=search" class="btn btn-outline-secondary py-2" title="Reset Pencarian">
                                    <i class="bi bi-arrow-counterclockwise"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Bar Status Hasil, Cetak, & Switch View -->
                <div class="d-flex justify-content-between align-items-center">
                    <span class="small text-muted">
                        Ditemukan <strong><?= count($pegawaiList) ?></strong> pegawai terdaftar di seluruh universitas
                        <?php if (!empty($searchKeyword)): ?>
                            dengan kata kunci "<em><?= htmlspecialchars($searchKeyword) ?></em>"
                        <?php endif; ?>
                    </span>

                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary d-none d-md-inline-flex align-items-center" onclick="window.print()">
                            <i class="bi bi-printer me-1"></i> Cetak Rekap
                        </button>
                        <div class="btn-group btn-group-sm">
                            <a href="index.php?tab=search&view=table&keyword=<?= urlencode($searchKeyword) ?>&jenis=<?= urlencode($filterJenis) ?>&unit_id=<?= $filterUnitId ?>" 
                               class="btn <?= $viewMode === 'table' ? 'btn-primary' : 'btn-outline-secondary' ?>">
                                <i class="bi bi-table me-1"></i> Tabel
                            </a>
                            <a href="index.php?tab=search&view=grid&keyword=<?= urlencode($searchKeyword) ?>&jenis=<?= urlencode($filterJenis) ?>&unit_id=<?= $filterUnitId ?>" 
                               class="btn <?= $viewMode === 'grid' ? 'btn-primary' : 'btn-outline-secondary' ?>">
                                <i class="bi bi-grid-fill me-1"></i> Kartu Profil
                            </a>
                        </div>
                    </div>
                </div>
            </form>

            <!-- TAMPILAN 1: MODE TABEL -->
            <?php if ($viewMode === 'table'): ?>
                <div class="table-responsive">
                    <table class="table table-custom table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 50px;">Foto</th>
                                <th>NIP & NIDN</th>
                                <th>Nama Lengkap</th>
                                <th>Jenis</th>
                                <th>Unit Kerja</th>
                                <th>Jabatan & Tunjangan</th>
                                <th class="text-center" style="width: 140px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($pegawaiList)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="bi bi-person-x fs-2 d-block mb-2 text-secondary opacity-50"></i>
                                        Tidak ada pegawai yang ditemukan dengan kriteria pencarian tersebut.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($pegawaiList as $p): ?>
                                    <tr>
                                        <td>
                                            <div class="rounded-circle bg-light border d-flex align-items-center justify-content-center text-primary fw-bold" style="width: 40px; height: 40px;">
                                                <?= strtoupper(substr($p['nama_lengkap'], 0, 1)) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="fw-semibold font-monospace d-block text-dark"><?= htmlspecialchars($p['nip']) ?></span>
                                            <small class="text-muted"><?= !empty($p['nidn']) ? 'NIDN: ' . htmlspecialchars($p['nidn']) : '<span class="text-muted fst-italic">Non-NIDN</span>' ?></small>
                                        </td>
                                        <td>
                                            <span class="fw-semibold text-dark d-block"><?= htmlspecialchars($p['nama_lengkap']) ?></span>
                                            <small class="text-muted"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($p['email']) ?></small>
                                        </td>
                                        <td>
                                            <span class="badge <?= $p['jenis_pegawai'] === 'Dosen' ? 'badge-dosen' : 'badge-staf' ?> px-2 py-1 rounded-pill small">
                                                <?= htmlspecialchars($p['jenis_pegawai']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="d-block fw-medium text-dark small"><?= htmlspecialchars($p['nama_unit']) ?></span>
                                            <small class="text-muted"><?= htmlspecialchars($p['kategori_unit'] ?? '') ?></small>
                                        </td>
                                        <td>
                                            <span class="d-block text-dark small fw-medium"><?= htmlspecialchars($p['nama_jabatan']) ?></span>
                                            <small class="text-success fw-medium">+Rp <?= number_format($p['tunjangan_jabatan'], 0, ',', '.') ?></small>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-inline-flex gap-1">
                                                <!-- Tombol Detail / Quick View -->
                                                <button type="button" class="btn btn-sm btn-outline-info" 
                                                        title="Lihat Detail Profil" 
                                                        onclick="openDetailModal(<?= htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8') ?>)">
                                                    <i class="bi bi-eye"></i>
                                                </button>

                                                <?php if ($isAdmin): ?>
                                                    <!-- Tombol Edit -->
                                                    <button type="button" class="btn btn-sm btn-outline-warning" 
                                                            title="Edit Pegawai"
                                                            onclick="openEditModal(<?= htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8') ?>)">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </button>

                                                    <!-- Tombol Hapus -->
                                                    <a href="index.php?tab=search&action=hapus_pegawai&id=<?= $p['id'] ?>" 
                                                       class="btn btn-sm btn-outline-danger" 
                                                       title="Hapus Pegawai"
                                                       onclick="return confirm('Apakah Anda yakin ingin menghapus data pegawai <?= htmlspecialchars(addslashes($p['nama_lengkap'])) ?>? Akun login terkait juga akan dinonaktifkan.');">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            <!-- TAMPILAN 2: MODE KARTU GRID PROFIL -->
            <?php else: ?>
                <div class="row g-3">
                    <?php if (empty($pegawaiList)): ?>
                        <div class="col-12 text-center py-5 text-muted">
                            <i class="bi bi-person-x fs-2 d-block mb-2 text-secondary opacity-50"></i>
                            Tidak ada pegawai yang ditemukan.
                        </div>
                    <?php else: ?>
                        <?php foreach ($pegawaiList as $p): ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="grid-card-pegawai p-3 h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex align-items-center gap-3 mb-3">
                                            <div class="rounded-3 bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; font-size: 1.3rem;">
                                                <?= strtoupper(substr($p['nama_lengkap'], 0, 1)) ?>
                                            </div>
                                            <div class="overflow-hidden">
                                                <h6 class="fw-bold mb-0 text-truncate text-dark" title="<?= htmlspecialchars($p['nama_lengkap']) ?>">
                                                    <?= htmlspecialchars($p['nama_lengkap']) ?>
                                                </h6>
                                                <small class="text-muted font-monospace d-block">NIP: <?= htmlspecialchars($p['nip']) ?></small>
                                                <span class="badge <?= $p['jenis_pegawai'] === 'Dosen' ? 'badge-dosen' : 'badge-staf' ?> rounded-pill small mt-1">
                                                    <?= htmlspecialchars($p['jenis_pegawai']) ?>
                                                </span>
                                            </div>
                                        </div>

                                        <div class="bg-light p-2 rounded-3 small mb-3">
                                            <div class="text-truncate text-muted mb-1">
                                                <i class="bi bi-building me-1 text-primary"></i> <strong><?= htmlspecialchars($p['nama_unit']) ?></strong>
                                            </div>
                                            <div class="text-truncate text-muted mb-1">
                                                <i class="bi bi-person-badge me-1 text-secondary"></i> <?= htmlspecialchars($p['nama_jabatan']) ?>
                                            </div>
                                            <div class="text-truncate text-muted">
                                                <i class="bi bi-envelope me-1 text-secondary"></i> <?= htmlspecialchars($p['email']) ?>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                        <small class="text-success fw-semibold">
                                            Rp <?= number_format($p['gaji_pokok'], 0, ',', '.') ?>
                                        </small>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-info" onclick="openDetailModal(<?= htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8') ?>)">
                                                <i class="bi bi-eye"></i> Detail
                                            </button>
                                            <?php if ($isAdmin): ?>
                                                <button type="button" class="btn btn-outline-warning" onclick="openEditModal(<?= htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8') ?>)">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <a href="index.php?tab=search&action=hapus_pegawai&id=<?= $p['id'] ?>" class="btn btn-outline-danger" onclick="return confirm('Hapus data pegawai ini?');">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- ============================================================== -->
    <!-- TAB 3: MASTER UNIT KERJA                                       -->
    <!-- ============================================================== -->
    <?php if ($activeTab === 'unit'): ?>
        <div class="row g-4">
            <!-- Kolom Form Tambah Unit Kerja -->
            <?php if ($isAdmin): ?>
                <div class="col-lg-4">
                    <div class="card-custom p-4">
                        <h5 class="fw-bold text-dark mb-3"><i class="bi bi-plus-circle-fill text-primary me-2"></i>Tambah Unit Kerja</h5>
                        <form method="POST" action="index.php?tab=unit">
                            <input type="hidden" name="action" value="tambah_unit">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-secondary">Kode Unit Kerja <span class="text-danger">*</span></label>
                                <input type="text" name="kode_unit" class="form-control" placeholder="Contoh: UK-05" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-secondary">Nama Unit Kerja <span class="text-danger">*</span></label>
                                <input type="text" name="nama_unit" class="form-control" placeholder="Contoh: Fakultas Psikologi" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-secondary">Kategori Unit <span class="text-danger">*</span></label>
                                <select name="kategori" class="form-select" required>
                                    <option value="Fakultas">Fakultas</option>
                                    <option value="Biro">Biro</option>
                                    <option value="Lembaga">Lembaga</option>
                                    <option value="UPT">UPT</option>
                                    <option value="Rektorat">Rektorat</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 fw-semibold">
                                <i class="bi bi-save me-1"></i> Simpan Unit Kerja
                            </button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Kolom Daftar Unit Kerja -->
            <div class="<?= $isAdmin ? 'col-lg-8' : 'col-12' ?>">
                <div class="card-custom p-4">
                    <h5 class="fw-bold text-dark mb-3"><i class="bi bi-building text-primary me-2"></i>Daftar Unit Kerja Kampus</h5>
                    <div class="table-responsive">
                        <table class="table table-custom table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 80px;">Kode</th>
                                    <th>Nama Unit Kerja</th>
                                    <th>Kategori</th>
                                    <th class="text-center" style="width: 100px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($unitKerjaList)): ?>
                                    <tr><td colspan="4" class="text-center py-4 text-muted">Belum ada unit kerja.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($unitKerjaList as $u): ?>
                                        <tr>
                                            <td><span class="badge bg-light text-secondary border font-monospace"><?= htmlspecialchars($u['kode_unit']) ?></span></td>
                                            <td class="fw-semibold text-dark"><?= htmlspecialchars($u['nama_unit']) ?></td>
                                            <td><span class="badge bg-secondary-subtle text-secondary"><?= htmlspecialchars($u['kategori']) ?></span></td>
                                            <td class="text-center">
                                                <?php if ($isAdmin): ?>
                                                    <a href="index.php?tab=unit&action=hapus_unit&id=<?= $u['id'] ?>" 
                                                       class="btn btn-sm btn-outline-danger" 
                                                       title="Hapus Unit Kerja"
                                                       onclick="return confirm('Apakah Anda yakin ingin menghapus unit kerja ini?');">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted small">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- ============================================================== -->
    <!-- TAB 4: MASTER JABATAN & TUNJANGAN JABATAN                      -->
    <!-- ============================================================== -->
    <?php if ($activeTab === 'jabatan'): ?>
        <div class="row g-4">
            <!-- Kolom Form Tambah Jabatan -->
            <?php if ($isAdmin): ?>
                <div class="col-lg-4">
                    <div class="card-custom p-4">
                        <h5 class="fw-bold text-dark mb-3"><i class="bi bi-award-fill text-primary me-2"></i>Tambah Jabatan Baru</h5>
                        <form method="POST" action="index.php?tab=jabatan">
                            <input type="hidden" name="action" value="tambah_jabatan">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-secondary">Nama Jabatan <span class="text-danger">*</span></label>
                                <input type="text" name="nama_jabatan" class="form-control" placeholder="Contoh: Lektor Kepala / Staf IT" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-secondary">Kategori Jabatan <span class="text-danger">*</span></label>
                                <select name="kategori" class="form-select" required>
                                    <option value="Fungsional">Fungsional (Dosen/Pendidik)</option>
                                    <option value="Struktural">Struktural (Pimpinan/Rektorat/Dekan)</option>
                                    <option value="Staf">Staf (Administrasi/Kependidikan)</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-secondary">Besaran Tunjangan Jabatan (Rp) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" step="50000" name="tunjangan_jabatan" class="form-control" placeholder="1500000" value="1000000" required>
                                </div>
                                <small class="text-muted" style="font-size: 0.72rem;">Nominal ini otomatis terbaca di Modul Kalkulator Gaji.</small>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 fw-semibold">
                                <i class="bi bi-save me-1"></i> Simpan Jabatan
                            </button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Kolom Daftar Jabatan -->
            <div class="<?= $isAdmin ? 'col-lg-8' : 'col-12' ?>">
                <div class="card-custom p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold text-dark mb-0"><i class="bi bi-list-check text-primary me-2"></i>Daftar Jabatan & Tunjangan</h5>
                        <span class="badge bg-light text-secondary border">Total: <?= count($jabatanList) ?> Jabatan</span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-custom table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Nama Jabatan</th>
                                    <th>Kategori</th>
                                    <th>Tunjangan Jabatan</th>
                                    <th class="text-center">Jumlah Pegawai</th>
                                    <th class="text-center" style="width: 120px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($jabatanList)): ?>
                                    <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada data jabatan.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($jabatanList as $j): ?>
                                        <tr>
                                            <td><span class="fw-semibold text-dark"><?= htmlspecialchars($j['nama_jabatan']) ?></span></td>
                                            <td>
                                                <?php if ($j['kategori'] === 'Struktural'): ?>
                                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><?= htmlspecialchars($j['kategori']) ?></span>
                                                <?php elseif ($j['kategori'] === 'Fungsional'): ?>
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?= htmlspecialchars($j['kategori']) ?></span>
                                                <?php else: ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle"><?= htmlspecialchars($j['kategori']) ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong class="text-success">Rp <?= number_format($j['tunjangan_jabatan'], 0, ',', '.') ?></strong>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-secondary-subtle text-secondary px-2 py-1 rounded-pill">
                                                    <?= (int)($j['jumlah_pegawai'] ?? 0) ?> orang
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($isAdmin): ?>
                                                    <div class="d-inline-flex gap-1">
                                                        <button type="button" class="btn btn-sm btn-outline-warning" 
                                                                title="Edit Jabatan"
                                                                onclick="openEditJabatanModal(<?= htmlspecialchars(json_encode($j), ENT_QUOTES, 'UTF-8') ?>)">
                                                            <i class="bi bi-pencil"></i>
                                                        </button>
                                                        <a href="index.php?tab=jabatan&action=hapus_jabatan&id=<?= $j['id'] ?>" 
                                                           class="btn btn-sm btn-outline-danger" 
                                                           title="Hapus Jabatan"
                                                           onclick="return confirm('Apakah Anda yakin ingin menghapus jabatan <?= htmlspecialchars(addslashes($j['nama_jabatan'])) ?>?');">
                                                            <i class="bi bi-trash"></i>
                                                        </a>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-muted small">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

</div>

<!-- ============================================================== -->
<!-- MODAL: TAMBAH PEGAWAI BARU                                     -->
<!-- ============================================================== -->
<div class="modal fade" id="modalTambahPegawai" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-person-plus-fill text-primary me-2"></i>Tambah Data Pegawai Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="index.php?tab=search">
                <input type="hidden" name="action" value="tambah_pegawai">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">NIP (Nomor Induk Pegawai) <span class="text-danger">*</span></label>
                            <input type="text" name="nip" class="form-control" placeholder="Contoh: 199501012021..." required>
                            <small class="text-muted" style="font-size: 0.72rem;">NIP ini akan otomatis dijadikan username akun login default.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">NIDN (Khusus Dosen)</label>
                            <input type="text" name="nidn" class="form-control" placeholder="Contoh: 0601019501">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold text-secondary">Nama Lengkap & Gelar <span class="text-danger">*</span></label>
                            <input type="text" name="nama_lengkap" class="form-control" placeholder="Contoh: Dr. Budi Santoso, M.Kom." required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-secondary">Jenis Pegawai <span class="text-danger">*</span></label>
                            <select name="jenis_pegawai" class="form-select" required>
                                <option value="Dosen">Dosen</option>
                                <option value="Staf/Tendik">Staf/Tendik</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Unit Kerja (Fakultas/Biro/UPT) <span class="text-danger">*</span></label>
                            <select name="unit_kerja_id" class="form-select" required>
                                <option value="">-- Pilih Unit Kerja --</option>
                                <?php foreach ($unitKerjaList as $u): ?>
                                    <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['nama_unit']) ?> (<?= $u['kategori'] ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Jabatan <span class="text-danger">*</span></label>
                            <select name="jabatan_id" class="form-select" required>
                                <option value="">-- Pilih Jabatan --</option>
                                <?php foreach ($jabatanList as $j): ?>
                                    <option value="<?= $j['id'] ?>"><?= htmlspecialchars($j['nama_jabatan']) ?> (<?= $j['kategori'] ?> - Tunj. Rp <?= number_format($j['tunjangan_jabatan'], 0, ',', '.') ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Email Resmi Kampus <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" placeholder="contoh@unika.ac.id" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Nomor WhatsApp / HP</label>
                            <input type="text" name="no_hp" class="form-control" placeholder="08123456789">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Gaji Pokok (Rp) <span class="text-danger">*</span></label>
                            <input type="number" step="10000" name="gaji_pokok" class="form-control" value="4500000" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Tunjangan Presensi Harian (Rp)</label>
                            <input type="number" step="5000" name="tunjangan_presensi" class="form-control" value="500000">
                        </div>
                    </div>
                    <div class="alert alert-info mt-3 py-2 small mb-0">
                        <i class="bi bi-info-circle me-1"></i> Sistem secara otomatis membuatkan akun login di tabel <code>users</code> dengan kata sandi default <code>password123</code>.
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3"><i class="bi bi-save me-1"></i> Simpan Pegawai</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: EDIT PEGAWAI                                            -->
<!-- ============================================================== -->
<div class="modal fade" id="modalEditPegawai" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-pencil-square text-warning me-2"></i>Edit Data Pegawai</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="index.php?tab=search">
                <input type="hidden" name="action" value="edit_pegawai">
                <input type="hidden" name="id" id="editId" value="">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">NIP <span class="text-danger">*</span></label>
                            <input type="text" name="nip" id="editNip" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">NIDN</label>
                            <input type="text" name="nidn" id="editNidn" class="form-control">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold text-secondary">Nama Lengkap & Gelar <span class="text-danger">*</span></label>
                            <input type="text" name="nama_lengkap" id="editNama" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-secondary">Jenis Pegawai <span class="text-danger">*</span></label>
                            <select name="jenis_pegawai" id="editJenis" class="form-select" required>
                                <option value="Dosen">Dosen</option>
                                <option value="Staf/Tendik">Staf/Tendik</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Unit Kerja <span class="text-danger">*</span></label>
                            <select name="unit_kerja_id" id="editUnit" class="form-select" required>
                                <?php foreach ($unitKerjaList as $u): ?>
                                    <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['nama_unit']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Jabatan <span class="text-danger">*</span></label>
                            <select name="jabatan_id" id="editJabatan" class="form-select" required>
                                <?php foreach ($jabatanList as $j): ?>
                                    <option value="<?= $j['id'] ?>"><?= htmlspecialchars($j['nama_jabatan']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="editEmail" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Nomor WhatsApp / HP</label>
                            <input type="text" name="no_hp" id="editNoHp" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Gaji Pokok (Rp) <span class="text-danger">*</span></label>
                            <input type="number" name="gaji_pokok" id="editGaji" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Tunjangan Presensi (Rp)</label>
                            <input type="number" name="tunjangan_presensi" id="editTunjangan" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning btn-sm px-3 text-dark fw-semibold"><i class="bi bi-check-lg me-1"></i> Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: EDIT JABATAN & TUNJANGAN                                -->
<!-- ============================================================== -->
<div class="modal fade" id="modalEditJabatan" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-pencil-square text-warning me-2"></i>Edit Jabatan & Tunjangan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="index.php?tab=jabatan">
                <input type="hidden" name="action" value="edit_jabatan">
                <input type="hidden" name="id" id="editJabatanId" value="">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Nama Jabatan <span class="text-danger">*</span></label>
                        <input type="text" name="nama_jabatan" id="editNamaJabatan" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Kategori Jabatan <span class="text-danger">*</span></label>
                        <select name="kategori" id="editKategoriJabatan" class="form-select" required>
                            <option value="Fungsional">Fungsional (Dosen/Pendidik)</option>
                            <option value="Struktural">Struktural (Pimpinan/Rektorat/Dekan)</option>
                            <option value="Staf">Staf (Administrasi/Kependidikan)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Besaran Tunjangan Jabatan (Rp) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" step="50000" name="tunjangan_jabatan" id="editTunjanganJabatan" class="form-control" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning btn-sm px-3 text-dark fw-semibold"><i class="bi bi-check-lg me-1"></i> Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: EMPLOYEE 360° INTEGRATED DETAIL (PROPOSAL CORE FOCUS)    -->
<!-- ============================================================== -->
<div class="modal fade" id="modalDetailPegawai" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header text-white p-3" style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);">
                <div class="d-flex align-items-center gap-2">
                    <div class="bg-white bg-opacity-20 rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                        <i class="bi bi-person-bounding-box fs-5"></i>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold mb-0">Kartu Profil Pegawai Terpadu (Employee 360°)</h6>
                        <small class="text-white-50" style="font-size: 0.72rem;">Integrasi Data Master &bull; Presensi Real-Time &bull; Remunerasi</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            
            <div class="modal-body p-4 bg-light">
                <!-- Header Profil Pegawai -->
                <div class="card border-0 shadow-sm rounded-3 p-3 bg-white mb-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-primary bg-opacity-10 border border-primary border-opacity-25 d-flex align-items-center justify-content-center text-primary fw-bold" style="width: 64px; height: 64px; font-size: 1.8rem;" id="detailAvatar">
                            -
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                <h5 class="fw-bold mb-0 text-dark" id="detailNama">-</h5>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-0" id="detailJenis">-</span>
                            </div>
                            <div class="text-muted small">
                                <i class="bi bi-upc me-1"></i> NIP: <strong id="detailNip">-</strong> &nbsp;&bull;&nbsp; 
                                <span id="detailNidnWrap"><i class="bi bi-mortarboard me-1"></i> NIDN: <strong id="detailNidn">-</strong> &nbsp;&bull;&nbsp;</span>
                                <i class="bi bi-building me-1"></i> <span id="detailUnit">-</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Nav Tabs 3 Sudut Pandang -->
                <ul class="nav nav-pills nav-fill mb-3 bg-white p-1 rounded-3 border shadow-sm small fw-semibold" id="pills-tab-360">
                    <li class="nav-item">
                        <button class="nav-link active py-2" data-bs-toggle="pill" data-bs-target="#tab-360-profil">
                            <i class="bi bi-person-lines-fill me-1"></i> 1. Struktur & Jabatan
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link py-2" data-bs-toggle="pill" data-bs-target="#tab-360-presensi">
                            <i class="bi bi-clock-history me-1"></i> 2. Presensi & Disiplin
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link py-2" data-bs-toggle="pill" data-bs-target="#tab-360-gaji">
                            <i class="bi bi-cash-coin me-1"></i> 3. Remunerasi & Gaji
                        </button>
                    </li>
                </ul>

                <!-- Tab Content -->
                <div class="tab-content" id="pills-tabContent-360">
                    <!-- Tab 1: Struktur & Jabatan -->
                    <div class="tab-pane fade show active" id="tab-360-profil">
                        <div class="card border-0 shadow-sm rounded-3 p-3 bg-white">
                            <div class="row g-3 small">
                                <div class="col-sm-6">
                                    <span class="text-muted d-block">Jabatan Resmi</span>
                                    <strong class="text-dark fs-6" id="detailJabatan">-</strong>
                                </div>
                                <div class="col-sm-6">
                                    <span class="text-muted d-block">Unit Kerja / Fakultas</span>
                                    <strong class="text-dark fs-6" id="detailUnitKerjaTab">-</strong>
                                </div>
                                <div class="col-sm-6">
                                    <span class="text-muted d-block">Email Resmi Kampus</span>
                                    <a href="#" id="detailEmail" class="text-primary text-decoration-none fw-medium">-</a>
                                </div>
                                <div class="col-sm-6">
                                    <span class="text-muted d-block">Nomor Telepon / WhatsApp</span>
                                    <span id="detailNoHp" class="text-dark fw-medium">-</span>
                                </div>
                                <div class="col-sm-6">
                                    <span class="text-muted d-block">Gaji Pokok Terdaftar</span>
                                    <span id="detailGajiPokokTab" class="text-success fw-bold fs-6">-</span>
                                </div>
                                <div class="col-sm-6">
                                    <span class="text-muted d-block">Tunjangan Jabatan</span>
                                    <span id="detailTunjanganJabatanTab" class="text-success fw-bold fs-6">-</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 2: Presensi & Kedisiplinan -->
                    <div class="tab-pane fade" id="tab-360-presensi">
                        <div class="card border-0 shadow-sm rounded-3 p-3 bg-white">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="fw-bold small text-dark"><i class="bi bi-calendar-check text-primary me-1"></i> Rekapitulasi Presensi Bulan Berjalan</span>
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" id="detailIndeksDisiplin">
                                    Indeks Disiplin: 100%
                                </span>
                            </div>

                            <div class="row g-2 text-center mb-3">
                                <div class="col-3">
                                    <div class="p-2 bg-light rounded-2 border">
                                        <small class="text-muted d-block" style="font-size: 0.7rem;">Hadir</small>
                                        <strong class="text-success fs-5" id="detailTotalHadir">0</strong>
                                        <small class="text-muted d-block" style="font-size: 0.65rem;">Hari</small>
                                    </div>
                                </div>
                                <div class="col-3">
                                    <div class="p-2 bg-light rounded-2 border">
                                        <small class="text-muted d-block" style="font-size: 0.7rem;">Terlambat</small>
                                        <strong class="text-warning fs-5" id="detailTotalTerlambat">0</strong>
                                        <small class="text-muted d-block" style="font-size: 0.65rem;">Kali</small>
                                    </div>
                                </div>
                                <div class="col-3">
                                    <div class="p-2 bg-light rounded-2 border">
                                        <small class="text-muted d-block" style="font-size: 0.7rem;">Izin / Cuti</small>
                                        <strong class="text-info fs-5" id="detailTotalIzin">0</strong>
                                        <small class="text-muted d-block" style="font-size: 0.65rem;">Hari</small>
                                    </div>
                                </div>
                                <div class="col-3">
                                    <div class="p-2 bg-light rounded-2 border">
                                        <small class="text-muted d-block" style="font-size: 0.7rem;">Sakit / Alpa</small>
                                        <strong class="text-danger fs-5" id="detailTotalSakit">0</strong>
                                        <small class="text-muted d-block" style="font-size: 0.65rem;">Hari</small>
                                    </div>
                                </div>
                            </div>

                            <div class="p-2 bg-light rounded-2 small text-muted">
                                <i class="bi bi-info-circle text-primary me-1"></i>
                                Data kehadiran ini terhubung real-time ke modul <strong>Presensi Harian & Evaluasi Kedisiplinan 3-Tier</strong>.
                            </div>
                        </div>
                    </div>

                    <!-- Tab 3: Remunerasi & Gaji -->
                    <div class="tab-pane fade" id="tab-360-gaji">
                        <div class="card border-0 shadow-sm rounded-3 p-3 bg-white">
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                <span class="fw-bold small text-dark"><i class="bi bi-calculator text-primary me-1"></i> Rincian Komponen Pendapatan Bulan Ini</span>
                                <span class="badge bg-light text-muted border small" id="detailBulanGaji">Bulan Berjalan</span>
                            </div>

                            <table class="table table-sm table-borderless small mb-2">
                                <tbody>
                                    <tr>
                                        <td class="text-muted">Gaji Pokok</td>
                                        <td class="text-end fw-medium" id="detailGajiPokokVal">-</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted">Tunjangan Jabatan</td>
                                        <td class="text-end fw-medium" id="detailTunjanganJabatanVal">-</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted">Tunjangan Presensi (<span id="detailHariPresensiVal">0</span> hari hadir)</td>
                                        <td class="text-end fw-medium" id="detailTunjanganPresensiVal">-</td>
                                    </tr>
                                    <tr id="rowHonorSksWrap">
                                        <td class="text-muted">Honor SKS Mengajar (<span id="detailTotalSksVal">0</span> SKS)</td>
                                        <td class="text-end fw-medium" id="detailHonorSksVal">-</td>
                                    </tr>
                                    <tr class="border-top fw-bold fs-6">
                                        <td class="text-dark pt-2">TOTAL PENDAPATAN DITERIMA</td>
                                        <td class="text-end text-success pt-2" id="detailTotalGajiVal">-</td>
                                    </tr>
                                </tbody>
                            </table>

                            <div class="text-end mt-2 pt-2 border-top">
                                <a href="../kalkulator/index.php" class="btn btn-outline-primary btn-sm px-3 fw-medium">
                                    <i class="bi bi-printer me-1"></i> Cetak Slip Gaji Resmi
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer bg-white border-top py-2 px-4 justify-content-between">
                <small class="text-muted"><i class="bi bi-shield-check text-success me-1"></i> Terverifikasi Sistem Kepegawaian</small>
                <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Buka Modal Edit Pegawai
    function openEditModal(p) {
        document.getElementById('editId').value = p.id;
        document.getElementById('editNip').value = p.nip;
        document.getElementById('editNidn').value = p.nidn || '';
        document.getElementById('editNama').value = p.nama_lengkap;
        document.getElementById('editJenis').value = p.jenis_pegawai;
        document.getElementById('editUnit').value = p.unit_kerja_id;
        document.getElementById('editJabatan').value = p.jabatan_id;
        document.getElementById('editEmail').value = p.email;
        document.getElementById('editNoHp').value = p.no_hp || '';
        document.getElementById('editGaji').value = p.gaji_pokok;
        document.getElementById('editTunjangan').value = p.tunjangan_presensi;

        const modal = new bootstrap.Modal(document.getElementById('modalEditPegawai'));
        modal.show();
    }

    // Buka Modal Edit Jabatan
    function openEditJabatanModal(j) {
        document.getElementById('editJabatanId').value = j.id;
        document.getElementById('editNamaJabatan').value = j.nama_jabatan;
        document.getElementById('editKategoriJabatan').value = j.kategori;
        document.getElementById('editTunjanganJabatan').value = j.tunjangan_jabatan;

        const modal = new bootstrap.Modal(document.getElementById('modalEditJabatan'));
        modal.show();
    }

    // Buka Modal Detail Profil Terpadu (Employee 360°)
    function openDetailModal(p) {
        // 1. Populasi Instan Data Pokok
        document.getElementById('detailAvatar').innerText = (p.nama_lengkap || 'P').charAt(0).toUpperCase();
        document.getElementById('detailNama').innerText = p.nama_lengkap;
        document.getElementById('detailJenis').innerText = p.jenis_pegawai;
        document.getElementById('detailNip').innerText = p.nip;
        
        const nidnWrap = document.getElementById('detailNidnWrap');
        if (p.nidn) {
            nidnWrap.style.display = 'inline';
            document.getElementById('detailNidn').innerText = p.nidn;
        } else {
            nidnWrap.style.display = 'none';
        }

        const unitName = p.nama_unit + (p.kategori_unit ? ' (' + p.kategori_unit + ')' : '');
        document.getElementById('detailUnit').innerText = unitName;
        document.getElementById('detailUnitKerjaTab').innerText = unitName;
        document.getElementById('detailJabatan').innerText = p.nama_jabatan;
        
        const emailLink = document.getElementById('detailEmail');
        emailLink.innerText = p.email;
        emailLink.href = 'mailto:' + p.email;

        document.getElementById('detailNoHp').innerText = p.no_hp ? p.no_hp : '-';
        document.getElementById('detailGajiPokokTab').innerText = 'Rp ' + Number(p.gaji_pokok).toLocaleString('id-ID');
        document.getElementById('detailTunjanganJabatanTab').innerText = 'Rp ' + Number(p.tunjangan_jabatan || 0).toLocaleString('id-ID');

        // Reset Tab ke Tab 1
        const firstTab = document.querySelector('#pills-tab-360 button:first-child');
        const tabTrigger = new bootstrap.Tab(firstTab);
        tabTrigger.show();

        // 2. Fetch Data Terpadu Employee 360° via AJAX
        fetch('index.php?ajax=get_360_detail&id=' + p.id)
            .then(res => res.json())
            .then(res => {
                if (res && res.presensi) {
                    // Presensi Data
                    document.getElementById('detailIndeksDisiplin').innerText = 'Indeks Disiplin: ' + res.presensi.indeks_disiplin + '%';
                    document.getElementById('detailTotalHadir').innerText = res.presensi.total_hadir;
                    document.getElementById('detailTotalTerlambat').innerText = res.presensi.total_terlambat;
                    document.getElementById('detailTotalIzin').innerText = res.presensi.total_izin;
                    document.getElementById('detailTotalSakit').innerText = (res.presensi.total_sakit + res.presensi.total_alpa);
                }

                if (res && res.finansial) {
                    // Finansial Data
                    document.getElementById('detailBulanGaji').innerText = res.finansial.bulan_label;
                    document.getElementById('detailGajiPokokVal').innerText = 'Rp ' + Number(res.finansial.gaji_pokok).toLocaleString('id-ID');
                    document.getElementById('detailTunjanganJabatanVal').innerText = 'Rp ' + Number(res.finansial.tunjangan_jabatan).toLocaleString('id-ID');
                    document.getElementById('detailHariPresensiVal').innerText = res.finansial.hari_hadir;
                    document.getElementById('detailTunjanganPresensiVal').innerText = 'Rp ' + Number(res.finansial.tunjangan_presensi).toLocaleString('id-ID');
                    
                    const rowSks = document.getElementById('rowHonorSksWrap');
                    if (res.pegawai.jenis_pegawai === 'Dosen') {
                        rowSks.style.display = '';
                        document.getElementById('detailTotalSksVal').innerText = res.finansial.total_sks;
                        document.getElementById('detailHonorSksVal').innerText = 'Rp ' + Number(res.finansial.honor_sks).toLocaleString('id-ID');
                    } else {
                        rowSks.style.display = 'none';
                    }

                    document.getElementById('detailTotalGajiVal').innerText = 'Rp ' + Number(res.finansial.total_pendapatan).toLocaleString('id-ID');
                }
            })
            .catch(err => {
                console.error("Gagal mengambil data 360°:", err);
            });

        const modal = new bootstrap.Modal(document.getElementById('modalDetailPegawai'));
        modal.show();
    }
</script>

</body>
</html>
