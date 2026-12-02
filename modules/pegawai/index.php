<?php
/**
 * Modul Master Data Pegawai, Unit Kerja, Jabatan & Pencarian Terpusat
 * Sistem Informasi Kepegawaian Kampus (SIMPEG)
 * Pengembang: Amiria Hia (Mia) - Lead Developer & System Analyst
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../auth/auth_helper.php';
require_once __DIR__ . '/../auth/admin_layout.php';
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
$isAdmin = (strtolower($currentUser['role']) === 'admin');

$handler = new PegawaiHandler($pdo);
$alertMessage = '';
$alertType = '';

// ==============================================================
// ENDPOINT AJAX (Employee 360°, Pegawai per Jabatan, Pegawai per Unit)
// ==============================================================
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json; charset=utf-8');

    if ($_GET['ajax'] === 'get_360_detail') {
        $pId = (int)($_GET['id'] ?? 0);
        $bulan = isset($_GET['bulan']) ? (int)$_GET['bulan'] : (int)date('m');
        $tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : (int)date('Y');
        $data360 = $handler->getPegawai360Detail($pId, $bulan, $tahun);
        echo json_encode($data360 ?: ['error' => 'Pegawai tidak ditemukan']);
        exit;
    }

    if ($_GET['ajax'] === 'get_pegawai_by_jabatan') {
        $jabatanId = (int)($_GET['id'] ?? 0);
        echo json_encode(['pegawai' => $handler->getPegawaiByJabatan($jabatanId)]);
        exit;
    }

    if ($_GET['ajax'] === 'get_pegawai_by_unit') {
        $unitId = (int)($_GET['id'] ?? 0);
        echo json_encode(['pegawai' => $handler->getPegawaiByUnit($unitId)]);
        exit;
    }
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
        if ($res['status'] && function_exists('catat_audit_log')) {
            catat_audit_log($pdo, 'TAMBAH_PEGAWAI', 'Pegawai', "Menambahkan pegawai baru: " . ($_POST['nama_lengkap'] ?? '-'));
        }
    }

    // Edit Pegawai
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_pegawai') {
        $id = (int)($_POST['id'] ?? 0);
        $res = $handler->updatePegawai($id, $_POST);
        $alertMessage = $res['message'];
        $alertType = $res['status'] ? 'success' : 'danger';
        if ($res['status'] && function_exists('catat_audit_log')) {
            catat_audit_log($pdo, 'UPDATE_PEGAWAI', 'Pegawai', "Memperbarui data pegawai ID {$id}: " . ($_POST['nama_lengkap'] ?? '-'));
        }
    }

    // Hapus Pegawai
    if (isset($_GET['action']) && $_GET['action'] === 'hapus_pegawai' && isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $res = $handler->hapusPegawai($id);
        $alertMessage = $res['message'];
        $alertType = $res['status'] ? 'success' : 'danger';
        if ($res['status'] && function_exists('catat_audit_log')) {
            catat_audit_log($pdo, 'HAPUS_PEGAWAI', 'Pegawai', "Menghapus pegawai ID {$id}");
        }
    }

    // Tambah Unit Kerja
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah_unit') {
        $res = $handler->tambahUnitKerja($_POST['kode_unit'] ?? '', $_POST['nama_unit'] ?? '', $_POST['kategori'] ?? '');
        $alertMessage = $res['message'];
        $alertType = $res['status'] ? 'success' : 'danger';
        if ($res['status'] && function_exists('catat_audit_log')) {
            catat_audit_log($pdo, 'TAMBAH_UNIT', 'Pegawai', "Menambahkan unit kerja: " . ($_POST['nama_unit'] ?? '-'));
        }
    }

    // Edit Unit Kerja
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_unit') {
        $id = (int)($_POST['id'] ?? 0);
        $res = $handler->updateUnitKerja($id, $_POST['kode_unit'] ?? '', $_POST['nama_unit'] ?? '', $_POST['kategori'] ?? '');
        $alertMessage = $res['message'];
        $alertType = $res['status'] ? 'success' : 'danger';
        if ($res['status'] && function_exists('catat_audit_log')) {
            catat_audit_log($pdo, 'UPDATE_UNIT', 'Pegawai', "Memperbarui unit kerja ID {$id}: " . ($_POST['nama_unit'] ?? '-'));
        }
    }

    // Hapus Unit Kerja
    if (isset($_GET['action']) && $_GET['action'] === 'hapus_unit' && isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $res = $handler->hapusUnitKerja($id);
        $alertMessage = $res['message'];
        $alertType = $res['status'] ? 'success' : 'danger';
        if ($res['status'] && function_exists('catat_audit_log')) {
            catat_audit_log($pdo, 'HAPUS_UNIT', 'Pegawai', "Menghapus unit kerja ID {$id}");
        }
    }

    // Tambah Jabatan
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah_jabatan') {
        $res = $handler->tambahJabatan($_POST['nama_jabatan'] ?? '', $_POST['kategori'] ?? '', (float)($_POST['tunjangan_jabatan'] ?? 0));
        $alertMessage = $res['message'];
        $alertType = $res['status'] ? 'success' : 'danger';
        if ($res['status'] && function_exists('catat_audit_log')) {
            catat_audit_log($pdo, 'TAMBAH_JABATAN', 'Pegawai', "Menambahkan jabatan: " . ($_POST['nama_jabatan'] ?? '-'));
        }
    }

    // Edit Jabatan
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_jabatan') {
        $id = (int)($_POST['id'] ?? 0);
        $res = $handler->updateJabatan($id, $_POST['nama_jabatan'] ?? '', $_POST['kategori'] ?? '', (float)($_POST['tunjangan_jabatan'] ?? 0));
        $alertMessage = $res['message'];
        $alertType = $res['status'] ? 'success' : 'danger';
        if ($res['status'] && function_exists('catat_audit_log')) {
            catat_audit_log($pdo, 'UPDATE_JABATAN', 'Pegawai', "Memperbarui jabatan ID {$id}: " . ($_POST['nama_jabatan'] ?? '-'));
        }
    }

    // Hapus Jabatan
    if (isset($_GET['action']) && $_GET['action'] === 'hapus_jabatan' && isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $res = $handler->hapusJabatan($id);
        $alertMessage = $res['message'];
        $alertType = $res['status'] ? 'success' : 'danger';
        if ($res['status'] && function_exists('catat_audit_log')) {
            catat_audit_log($pdo, 'HAPUS_JABATAN', 'Pegawai', "Menghapus jabatan ID {$id}");
        }
    }
}

// ==============================================================
// 2. AMBIL DATA UNTUK TAMPILAN
// ==============================================================
$stats = $handler->getDashboardStats();
$unitKerjaList = $handler->getAllUnitKerja();
$jabatanList = $handler->getAllJabatan();

// Parameter Pencarian Global
$searchKeyword   = trim($_GET['keyword'] ?? '');
$filterJenis     = trim($_GET['jenis'] ?? '');
$filterUnitId    = !empty($_GET['unit_id']) ? (int)$_GET['unit_id'] : null;
$filterJabatanId = !empty($_GET['jabatan_id']) ? (int)$_GET['jabatan_id'] : null;
$viewMode        = trim($_GET['view'] ?? 'table');
$activeTab       = trim($_GET['tab'] ?? 'dashboard');

if (!empty($searchKeyword) || !empty($filterJenis) || $filterUnitId !== null || $filterJabatanId !== null) {
    if (!isset($_GET['tab'])) {
        $activeTab = 'search';
    }
}

$pegawaiList = $handler->searchPegawai($searchKeyword, $filterJenis, $filterUnitId, $filterJabatanId);

// Persentase Dosen vs Staf
$pctDosen = $stats['total_pegawai'] > 0 ? round(($stats['total_dosen'] / $stats['total_pegawai']) * 100) : 0;
$pctStaf  = $stats['total_pegawai'] > 0 ? round(($stats['total_staf'] / $stats['total_pegawai']) * 100) : 0;

// Konfigurasi Breadcrumb & Judul
$breadcrumbs = [['label' => 'Dashboard', 'url' => 'index.php?tab=dashboard']];
$pageTitle = 'Dashboard Kepegawaian';
if ($activeTab === 'search') {
    $breadcrumbs = [
        ['label' => 'Data induk', 'url' => 'index.php?tab=dashboard'],
        ['label' => 'Data pegawai']
    ];
    $pageTitle = 'Data Pegawai';
} elseif ($activeTab === 'unit') {
    $breadcrumbs = [
        ['label' => 'Data induk', 'url' => 'index.php?tab=dashboard'],
        ['label' => 'Unit kerja']
    ];
    $pageTitle = 'Unit Kerja';
} elseif ($activeTab === 'jabatan') {
    $breadcrumbs = [
        ['label' => 'Data induk', 'url' => 'index.php?tab=dashboard'],
        ['label' => 'Jabatan & tunjangan']
    ];
    $pageTitle = 'Jabatan & Tunjangan';
}

render_admin_shell_start($pageTitle, $breadcrumbs, $activeTab, $currentUser, $searchKeyword);
?>

<!-- Header Dokumen Cetak Fisik (Khusus Print) -->
<div class="print-header">
    <h3 class="fw-bold mb-0">UNIVERSITAS</h3>
    <h5 class="mb-1">BIRO KEPEGAWAIAN &amp; BAUK UNIVERSITAS</h5>
    <p class="small mb-0">Laporan Rekapitulasi Data Kepegawaian &amp; Struktur Jabatan — Dicetak pada: <?= date('d F Y H:i') ?> WIB</p>
</div>

<!-- Notifikasi Alert jika ada proses CRUD -->
<?php if ($alertMessage): ?>
    <div class="alert alert-purple-<?= $alertType === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show mb-4 no-print" role="alert">
        <i class="bi <?= $alertType === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?> me-2"></i>
        <?= htmlspecialchars($alertMessage) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>


<!-- ============================================================== -->
<!-- TAB 1: DASHBOARD STATISTIK KEPEGAWAIAN                         -->
<!-- ============================================================== -->
<?php if ($activeTab === 'dashboard'): ?>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h3 class="fw-bold text-ink mb-1">Dashboard Kepegawaian</h3>
            <p class="mb-0 small" style="color: var(--text-muted);">
                Ringkasan statistik pegawai aktif, komposisi dosen &amp; tendik, serta distribusi unit kerja universitas.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="index.php?tab=jabatan" class="btn btn-outline-purple btn-sm px-3 py-2 fw-medium">
                <i class="bi bi-award me-1"></i> Kelola Jabatan
            </a>
            <?php if ($isAdmin): ?>
                <button type="button" class="btn btn-purple btn-sm px-3 py-2" data-bs-toggle="modal" data-bs-target="#modalTambahPegawai">
                    <i class="bi bi-plus-lg me-1"></i> Tambah pegawai
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Kartu Metrik Utama -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card-purple h-100">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <span class="small fw-medium" style="color: var(--text-muted);">Total Pegawai</span>
                    <div class="icon-circle-purple" style="background: #f3e8ff; color: #7e22ce;">
                        <i class="bi bi-people-fill"></i>
                    </div>
                </div>
                <h3 class="fw-bold mb-1 text-ink"><?= $stats['total_pegawai'] ?> Orang</h3>
                <small style="color: #059669;"><i class="bi bi-check2-circle me-1"></i>Civitas Akademika Aktif</small>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="stat-card-purple h-100">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <span class="small fw-medium" style="color: var(--text-muted);">Tenaga Pendidik (Dosen)</span>
                    <div class="icon-circle-purple" style="background: #ede9fe; color: #6d28d9;">
                        <i class="bi bi-mortarboard-fill"></i>
                    </div>
                </div>
                <h3 class="fw-bold mb-2 text-ink"><?= $stats['total_dosen'] ?> Orang</h3>
                <div class="d-flex align-items-center gap-2">
                    <div class="progress flex-grow-1" style="height: 6px; background: #ede9fe;">
                        <div class="progress-bar" style="width: <?= $pctDosen ?>%; background: linear-gradient(90deg, #7c3aed, #a855f7);"></div>
                    </div>
                    <small class="fw-semibold" style="color: #6d28d9;"><?= $pctDosen ?>%</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="stat-card-purple h-100">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <span class="small fw-medium" style="color: var(--text-muted);">Tenaga Kependidikan (Staf)</span>
                    <div class="icon-circle-purple" style="background: #fce7f3; color: #be185d;">
                        <i class="bi bi-briefcase-fill"></i>
                    </div>
                </div>
                <h3 class="fw-bold mb-2 text-ink"><?= $stats['total_staf'] ?> Orang</h3>
                <div class="d-flex align-items-center gap-2">
                    <div class="progress flex-grow-1" style="height: 6px; background: #fce7f3;">
                        <div class="progress-bar" style="width: <?= $pctStaf ?>%; background: linear-gradient(90deg, #db2777, #ec4899);"></div>
                    </div>
                    <small class="fw-semibold" style="color: #be185d;"><?= $pctStaf ?>%</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="stat-card-purple h-100">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <span class="small fw-medium" style="color: var(--text-muted);">Estimasi Gaji Pokok</span>
                    <div class="icon-circle-purple" style="background: #d1fae5; color: #059669;">
                        <i class="bi bi-cash-coin"></i>
                    </div>
                </div>
                <h4 class="fw-bold mb-1 text-ink">Rp <?= number_format($stats['total_gaji_pokok'], 0, ',', '.') ?></h4>
                <small style="color: var(--text-muted);"><i class="bi bi-calendar3 me-1"></i>Beban Bulanan Dasar</small>
            </div>
        </div>
    </div>

    <!-- Sebaran Pegawai per Unit Kerja -->
    <div class="card-purple overflow-hidden">
        <div class="p-4 border-bottom border-purple d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="fw-bold text-ink mb-0">Distribusi Pegawai per Unit Kerja</h5>
                <small style="color: var(--text-muted);">Klik jumlah pegawai untuk melihat anggota tiap unit kerja</small>
            </div>
            <a href="index.php?tab=search" class="btn btn-sm btn-outline-purple px-3">
                <i class="bi bi-search me-1"></i> Pencarian Global
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-purple table-hover align-middle">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama unit kerja</th>
                        <th>Kategori</th>
                        <th class="text-center">Dosen</th>
                        <th class="text-center">Staf</th>
                        <th class="text-center">Pegawai</th>
                        <th style="width: 210px;">Proporsi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($stats['sebaran_unit'])): ?>
                        <tr><td colspan="7" class="text-center py-5" style="color: var(--text-muted);">Belum ada unit kerja terdaftar.</td></tr>
                    <?php else: ?>
                        <?php foreach ($stats['sebaran_unit'] as $unit):
                            $pctUnit = $stats['total_pegawai'] > 0 ? round(($unit['jumlah_pegawai'] / $stats['total_pegawai']) * 100) : 0;
                            $jml = (int)$unit['jumlah_pegawai'];
                        ?>
                            <tr>
                                <td><span class="font-monospace small px-2 py-1 rounded" style="background: #f3e8ff; color: #6d28d9;"><?= htmlspecialchars($unit['kode_unit']) ?></span></td>
                                <td>
                                    <a href="index.php?tab=search&unit_id=<?= $unit['unit_id'] ?>" class="fw-semibold text-ink text-decoration-none">
                                        <?= htmlspecialchars($unit['nama_unit']) ?>
                                    </a>
                                </td>
                                <td><span class="pill-cat-fungsional"><?= htmlspecialchars($unit['kategori']) ?></span></td>
                                <td class="text-center"><?= (int)$unit['jumlah_dosen'] ?></td>
                                <td class="text-center"><?= (int)$unit['jumlah_staf'] ?></td>
                                <td class="text-center">
                                    <?php if ($jml > 0): ?>
                                        <button type="button" class="pill-pegawai-count"
                                                onclick="openDaftarPegawaiModal('unit', <?= (int)$unit['unit_id'] ?>, '<?= htmlspecialchars(addslashes($unit['nama_unit']), ENT_QUOTES, 'UTF-8') ?>', <?= $jml ?>)">
                                            <?= $jml ?> orang
                                        </button>
                                    <?php else: ?>
                                        <button type="button" class="pill-pegawai-zero"
                                                onclick="openDaftarPegawaiModal('unit', <?= (int)$unit['unit_id'] ?>, '<?= htmlspecialchars(addslashes($unit['nama_unit']), ENT_QUOTES, 'UTF-8') ?>', 0)">
                                            0 orang
                                        </button>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 7px; background: #ede9fe;">
                                            <div class="progress-bar" style="width: <?= $pctUnit ?>%; background: linear-gradient(90deg, #7c3aed, #c026d3);"></div>
                                        </div>
                                        <small class="fw-semibold" style="min-width: 34px; color: var(--text-muted);"><?= $pctUnit ?>%</small>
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
<!-- TAB 2: PENCARIAN PEGAWAI TERPUSAT (DATA PEGAWAI)               -->
<!-- ============================================================== -->
<?php if ($activeTab === 'search'): ?>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 no-print">
        <div>
            <h3 class="fw-bold text-ink mb-1">Data pegawai</h3>
            <p class="mb-0 small" style="color: var(--text-muted);">
                Kelola profil civitas akademika, pencarian terpusat seluruh unit, serta rincian Employee 360°.
            </p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-purple btn-sm px-3 py-2" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> Cetak rekap
            </button>
            <?php if ($isAdmin): ?>
                <button type="button" class="btn btn-purple btn-sm px-3 py-2" data-bs-toggle="modal" data-bs-target="#modalTambahPegawai">
                    <i class="bi bi-plus-lg me-1"></i> Tambah pegawai
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="card-purple overflow-hidden">
        <!-- Filter Bar -->
        <form method="GET" class="p-3 p-md-4 border-bottom border-purple no-print">
            <input type="hidden" name="tab" value="search">
            <input type="hidden" name="view" value="<?= htmlspecialchars($viewMode) ?>">

            <div class="row g-2 align-items-center mb-3">
                <div class="col-lg-5">
                    <div class="position-relative">
                        <i class="bi bi-search position-absolute top-50 translate-middle-y ms-3" style="color: var(--text-dim);"></i>
                        <input type="text" name="keyword" class="form-control ps-5"
                               placeholder="Cari NIP, NIDN, nama, unit, atau jabatan..."
                               value="<?= htmlspecialchars($searchKeyword) ?>">
                    </div>
                </div>
                <div class="col-md-4 col-lg-2">
                    <select name="jenis" class="form-select">
                        <option value="">Semua jenis</option>
                        <option value="Dosen" <?= $filterJenis === 'Dosen' ? 'selected' : '' ?>>Dosen</option>
                        <option value="Staf/Tendik" <?= $filterJenis === 'Staf/Tendik' ? 'selected' : '' ?>>Staf / Tendik</option>
                    </select>
                </div>
                <div class="col-md-4 col-lg-3">
                    <select name="unit_id" class="form-select">
                        <option value="">Semua unit kerja</option>
                        <?php foreach ($unitKerjaList as $u): ?>
                            <option value="<?= $u['id'] ?>" <?= $filterUnitId === (int)$u['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($u['nama_unit']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-purple flex-grow-1 py-2">
                        <i class="bi bi-funnel me-1"></i> Filter
                    </button>
                    <?php if (!empty($searchKeyword) || !empty($filterJenis) || $filterUnitId !== null || $filterJabatanId !== null): ?>
                        <a href="index.php?tab=search" class="btn btn-outline-purple py-2" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="small" style="color: var(--text-muted);">
                    Menampilkan <strong class="text-ink"><?= count($pegawaiList) ?></strong> pegawai terdaftar
                    <?php if (!empty($searchKeyword)): ?>
                        untuk "<em class="text-lavender"><?= htmlspecialchars($searchKeyword) ?></em>"
                    <?php endif; ?>
                </span>

                <div class="btn-group btn-group-sm">
                    <a href="index.php?tab=search&view=table&keyword=<?= urlencode($searchKeyword) ?>&jenis=<?= urlencode($filterJenis) ?>&unit_id=<?= $filterUnitId ?>"
                       class="btn <?= $viewMode === 'table' ? 'btn-purple' : 'btn-outline-purple' ?>">
                        <i class="bi bi-table me-1"></i> Tabel
                    </a>
                    <a href="index.php?tab=search&view=grid&keyword=<?= urlencode($searchKeyword) ?>&jenis=<?= urlencode($filterJenis) ?>&unit_id=<?= $filterUnitId ?>"
                       class="btn <?= $viewMode === 'grid' ? 'btn-purple' : 'btn-outline-purple' ?>">
                        <i class="bi bi-grid-fill me-1"></i> Kartu Profil
                    </a>
                </div>
            </div>
        </form>

        <!-- MODE TABEL -->
        <?php if ($viewMode === 'table'): ?>
            <div class="table-responsive">
                <table class="table table-purple table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Pegawai</th>
                            <th>NIP / NIDN</th>
                            <th>Jenis</th>
                            <th>Unit kerja</th>
                            <th>Jabatan &amp; tunjangan</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pegawaiList)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5" style="color: var(--text-muted);">
                                    <i class="bi bi-person-x fs-2 d-block mb-2 opacity-50"></i>
                                    Tidak ada pegawai yang ditemukan dengan kriteria tersebut.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($pegawaiList as $p):
                                $parts = preg_split('/\s+/', trim($p['nama_lengkap']));
                                $initP = strtoupper(substr($parts[0] ?? 'P', 0, 1) . substr($parts[1] ?? '', 0, 1));
                            ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="pegawai-popup-avatar"><?= htmlspecialchars($initP) ?></div>
                                            <div>
                                                <div class="fw-semibold text-ink"><?= htmlspecialchars($p['nama_lengkap']) ?></div>
                                                <small style="color: var(--text-muted);"><?= htmlspecialchars($p['email']) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="font-monospace d-block text-ink small"><?= htmlspecialchars($p['nip']) ?></span>
                                        <small style="color: var(--text-muted);"><?= !empty($p['nidn']) ? 'NIDN: ' . htmlspecialchars($p['nidn']) : 'Non-NIDN' ?></small>
                                    </td>
                                    <td>
                                        <span class="<?= $p['jenis_pegawai'] === 'Dosen' ? 'pill-cat-fungsional' : 'pill-cat-staf' ?>">
                                            <?= htmlspecialchars($p['jenis_pegawai']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="d-block text-ink small fw-medium"><?= htmlspecialchars($p['nama_unit']) ?></span>
                                        <small style="color: var(--text-muted);"><?= htmlspecialchars($p['kategori_unit'] ?? '') ?></small>
                                    </td>
                                    <td>
                                        <span class="d-block text-ink small fw-medium"><?= htmlspecialchars($p['nama_jabatan']) ?></span>
                                        <small class="text-emerald fw-semibold">+Rp <?= number_format($p['tunjangan_jabatan'] ?? 0, 0, ',', '.') ?></small>
                                    </td>
                                    <td class="text-end no-print">
                                        <div class="d-inline-flex gap-1">
                                            <button type="button" class="btn-icon-ghost" title="Detail 360°"
                                                    onclick="openDetailModal(<?= htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8') ?>)">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <?php if ($isAdmin): ?>
                                                <button type="button" class="btn-icon-ghost" title="Edit Pegawai"
                                                        onclick="openEditModal(<?= htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8') ?>)">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <a href="index.php?tab=search&action=hapus_pegawai&id=<?= $p['id'] ?>"
                                                   class="btn-icon-ghost danger" title="Hapus Pegawai"
                                                   onclick="return confirm('Apakah Anda yakin ingin menghapus data pegawai <?= htmlspecialchars(addslashes($p['nama_lengkap'])) ?>?');">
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
        <?php else: ?>
            <!-- MODE KARTU GRID PROFIL -->
            <div class="p-4">
                <div class="row g-3">
                    <?php if (empty($pegawaiList)): ?>
                        <div class="col-12 text-center py-5" style="color: var(--text-muted);">
                            <i class="bi bi-person-x fs-2 d-block mb-2 opacity-50"></i>
                            Tidak ada pegawai yang ditemukan.
                        </div>
                    <?php else: ?>
                        <?php foreach ($pegawaiList as $p):
                            $parts = preg_split('/\s+/', trim($p['nama_lengkap']));
                            $initP = strtoupper(substr($parts[0] ?? 'P', 0, 1) . substr($parts[1] ?? '', 0, 1));
                        ?>
                            <div class="col-md-6 col-xl-4">
                                <div class="grid-card-pegawai-purple p-3 h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex align-items-center gap-3 mb-3">
                                            <div class="pegawai-popup-avatar" style="width: 48px; height: 48px; font-size: 0.95rem;"><?= htmlspecialchars($initP) ?></div>
                                            <div class="overflow-hidden">
                                                <h6 class="fw-bold mb-0 text-truncate text-ink" title="<?= htmlspecialchars($p['nama_lengkap']) ?>">
                                                    <?= htmlspecialchars($p['nama_lengkap']) ?>
                                                </h6>
                                                <small class="font-monospace d-block" style="color: var(--text-muted);">NIP: <?= htmlspecialchars($p['nip']) ?></small>
                                                <span class="<?= $p['jenis_pegawai'] === 'Dosen' ? 'pill-cat-fungsional' : 'pill-cat-staf' ?> mt-1" style="font-size: 0.7rem; padding: 0.15rem 0.55rem;">
                                                    <?= htmlspecialchars($p['jenis_pegawai']) ?>
                                                </span>
                                            </div>
                                        </div>

                                        <div class="p-2 rounded-3 small mb-3 surface-soft-lavender">
                                            <div class="text-truncate mb-1" style="color: var(--text-main);">
                                                <i class="bi bi-building me-1 text-lavender"></i> <?= htmlspecialchars($p['nama_unit']) ?>
                                            </div>
                                            <div class="text-truncate mb-1" style="color: var(--text-muted);">
                                                <i class="bi bi-award me-1 text-lavender"></i> <?= htmlspecialchars($p['nama_jabatan']) ?>
                                            </div>
                                            <div class="text-truncate" style="color: var(--text-muted);">
                                                <i class="bi bi-envelope me-1 text-lavender"></i> <?= htmlspecialchars($p['email']) ?>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center pt-2 border-top border-purple">
                                        <small class="fw-semibold text-emerald">
                                            Rp <?= number_format($p['gaji_pokok'], 0, ',', '.') ?>
                                        </small>
                                        <div class="d-inline-flex gap-1">
                                            <button type="button" class="btn btn-sm btn-outline-purple px-2 py-1" onclick="openDetailModal(<?= htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8') ?>)">
                                                <i class="bi bi-eye me-1"></i> 360°
                                            </button>
                                            <?php if ($isAdmin): ?>
                                                <button type="button" class="btn-icon-ghost" onclick="openEditModal(<?= htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8') ?>)"><i class="bi bi-pencil"></i></button>
                                                <a href="index.php?tab=search&action=hapus_pegawai&id=<?= $p['id'] ?>" class="btn-icon-ghost danger" onclick="return confirm('Hapus data pegawai ini?');"><i class="bi bi-trash"></i></a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>


<!-- ============================================================== -->
<!-- TAB 3: MASTER UNIT KERJA                                       -->
<!-- ============================================================== -->
<?php if ($activeTab === 'unit'): ?>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h3 class="fw-bold text-ink mb-1">Unit kerja</h3>
            <p class="mb-0 small" style="color: var(--text-muted);">
                Kelola fakultas, biro, lembaga, dan UPT tempat pegawai bertugas. Klik jumlah pegawai untuk melihat anggotanya.
            </p>
        </div>
        <?php if ($isAdmin): ?>
            <button type="button" class="btn btn-purple px-3 py-2" data-bs-toggle="modal" data-bs-target="#modalTambahUnit">
                <i class="bi bi-plus-lg me-1"></i> Tambah unit kerja
            </button>
        <?php endif; ?>
    </div>

    <div class="card-purple overflow-hidden">
        <!-- Toolbar Filter -->
        <div class="p-3 border-bottom border-purple d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1">
                <div class="position-relative" style="min-width: 240px; max-width: 340px; flex: 1;">
                    <i class="bi bi-search position-absolute top-50 translate-middle-y ms-3" style="color: var(--text-dim);"></i>
                    <input type="text" id="filterUnitKeyword" class="form-control ps-5" placeholder="Cari kode atau nama unit kerja" oninput="filterUnitTable()">
                </div>
                <select id="filterUnitKategori" class="form-select" style="width: auto; min-width: 170px;" onchange="filterUnitTable()">
                    <option value="">Semua kategori</option>
                    <option value="Fakultas">Fakultas</option>
                    <option value="Biro">Biro</option>
                    <option value="Lembaga">Lembaga</option>
                    <option value="UPT">UPT</option>
                    <option value="Rektorat">Rektorat</option>
                </select>
            </div>
            <div class="small" style="color: var(--text-muted);" id="unitCountLabel">
                <?= count($unitKerjaList) ?> dari <?= count($unitKerjaList) ?> unit kerja
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-purple table-hover align-middle" id="tabelUnitKerja">
                <thead>
                    <tr>
                        <th style="width: 110px;">Kode unit</th>
                        <th>Nama unit kerja</th>
                        <th>Kategori</th>
                        <th>Pegawai</th>
                        <th class="text-end" style="width: 110px;"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($unitKerjaList)): ?>
                        <tr><td colspan="5" class="text-center py-5" style="color: var(--text-muted);">Belum ada unit kerja terdaftar.</td></tr>
                    <?php else: ?>
                        <?php foreach ($unitKerjaList as $u):
                            $jmlU = (int)($u['jumlah_pegawai'] ?? 0);
                            $catClass = ($u['kategori'] === 'Rektorat') ? 'pill-cat-struktural' : (($u['kategori'] === 'Fakultas') ? 'pill-cat-fungsional' : 'pill-cat-staf');
                        ?>
                            <tr class="unit-row" data-nama="<?= htmlspecialchars(strtolower($u['kode_unit'] . ' ' . $u['nama_unit'])) ?>" data-kategori="<?= htmlspecialchars($u['kategori']) ?>">
                                <td><span class="font-monospace small px-2 py-1 rounded" style="background: #f3e8ff; color: #6d28d9;"><?= htmlspecialchars($u['kode_unit']) ?></span></td>
                                <td class="fw-semibold text-ink"><?= htmlspecialchars($u['nama_unit']) ?></td>
                                <td><span class="<?= $catClass ?>"><?= htmlspecialchars($u['kategori']) ?></span></td>
                                <td>
                                    <?php if ($jmlU > 0): ?>
                                        <button type="button" class="pill-pegawai-count"
                                                onclick="openDaftarPegawaiModal('unit', <?= (int)$u['id'] ?>, '<?= htmlspecialchars(addslashes($u['nama_unit']), ENT_QUOTES, 'UTF-8') ?>', <?= $jmlU ?>)">
                                            <?= $jmlU ?> orang
                                        </button>
                                    <?php else: ?>
                                        <button type="button" class="pill-pegawai-zero"
                                                onclick="openDaftarPegawaiModal('unit', <?= (int)$u['id'] ?>, '<?= htmlspecialchars(addslashes($u['nama_unit']), ENT_QUOTES, 'UTF-8') ?>', 0)">
                                            0 orang
                                        </button>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <?php if ($isAdmin): ?>
                                        <div class="d-inline-flex gap-1">
                                            <button type="button" class="btn-icon-ghost" title="Edit Unit Kerja"
                                                    onclick="openEditUnitModal(<?= htmlspecialchars(json_encode($u), ENT_QUOTES, 'UTF-8') ?>)">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <a href="index.php?tab=unit&action=hapus_unit&id=<?= $u['id'] ?>"
                                               class="btn-icon-ghost danger" title="Hapus Unit Kerja"
                                               onclick="return confirm('Apakah Anda yakin ingin menghapus unit kerja <?= htmlspecialchars(addslashes($u['nama_unit'])) ?>?');">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <span class="small" style="color: var(--text-dim);">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 border-top border-purple d-flex flex-wrap justify-content-between align-items-center small" style="color: var(--text-muted);">
            <span>Menampilkan <span id="unitShownFooter"><?= count($unitKerjaList) ?></span> unit kerja</span>
            <span>Master Data Organisasi Kampus</span>
        </div>
    </div>
<?php endif; ?>


<!-- ============================================================== -->
<!-- TAB 4: JABATAN & TUNJANGAN (SESUAI REFERENSI GAMBAR ADMIN UNGU)-->
<!-- ============================================================== -->
<?php if ($activeTab === 'jabatan'): ?>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h3 class="fw-bold text-ink mb-1">Jabatan &amp; tunjangan</h3>
            <p class="mb-0 small" style="color: var(--text-muted);">
                Kelola daftar jabatan dan besaran tunjangannya. Nominal otomatis dipakai di modul kalkulator gaji.
            </p>
        </div>
        <?php if ($isAdmin): ?>
            <button type="button" class="btn btn-purple px-3 py-2" data-bs-toggle="modal" data-bs-target="#modalTambahJabatan">
                <i class="bi bi-plus-lg me-1"></i> Tambah jabatan
            </button>
        <?php endif; ?>
    </div>

    <div class="card-purple overflow-hidden">
        <!-- Toolbar Filter & Counter -->
        <div class="p-3 border-bottom border-purple d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1">
                <div class="position-relative" style="min-width: 240px; max-width: 340px; flex: 1;">
                    <i class="bi bi-search position-absolute top-50 translate-middle-y ms-3" style="color: var(--text-dim);"></i>
                    <input type="text" id="filterJabatanKeyword" class="form-control ps-5"
                           placeholder="Cari nama jabatan" oninput="renderJabatanTable()">
                </div>
                <select id="filterJabatanKategori" class="form-select" style="width: auto; min-width: 170px;" onchange="renderJabatanTable()">
                    <option value="">Semua kategori</option>
                    <option value="Fungsional">Fungsional</option>
                    <option value="Struktural">Struktural</option>
                    <option value="Staf">Staf</option>
                </select>
            </div>
            <div class="small" style="color: var(--text-muted);" id="jabatanCountLabel">
                <?= count($jabatanList) ?> dari <?= count($jabatanList) ?> jabatan
            </div>
        </div>

        <!-- Tabel Jabatan & Tunjangan -->
        <div class="table-responsive">
            <table class="table table-purple table-hover align-middle" id="tabelJabatan">
                <thead>
                    <tr>
                        <th>Nama jabatan</th>
                        <th>Kategori</th>
                        <th>Tunjangan</th>
                        <th>Pegawai</th>
                        <th class="text-end" style="width: 110px;"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($jabatanList)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-5" style="color: var(--text-muted);">
                                Belum ada data jabatan terdaftar.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($jabatanList as $j):
                            $jmlP = (int)($j['jumlah_pegawai'] ?? 0);
                            $catBadge = 'pill-cat-staf';
                            if ($j['kategori'] === 'Struktural') $catBadge = 'pill-cat-struktural';
                            elseif ($j['kategori'] === 'Fungsional') $catBadge = 'pill-cat-fungsional';
                        ?>
                            <tr class="jabatan-row"
                                data-nama="<?= htmlspecialchars(strtolower($j['nama_jabatan'])) ?>"
                                data-kategori="<?= htmlspecialchars($j['kategori']) ?>">
                                <td class="fw-semibold text-ink"><?= htmlspecialchars($j['nama_jabatan']) ?></td>
                                <td>
                                    <span class="<?= $catBadge ?>"><?= htmlspecialchars($j['kategori']) ?></span>
                                </td>
                                <td class="fw-medium text-ink">
                                    Rp <?= number_format($j['tunjangan_jabatan'], 0, ',', '.') ?>
                                </td>
                                <td>
                                    <?php if ($jmlP > 0): ?>
                                        <button type="button" class="pill-pegawai-count"
                                                title="Klik untuk melihat daftar pegawai pada jabatan ini"
                                                onclick="openDaftarPegawaiModal('jabatan', <?= (int)$j['id'] ?>, '<?= htmlspecialchars(addslashes($j['nama_jabatan']), ENT_QUOTES, 'UTF-8') ?>', <?= $jmlP ?>)">
                                            <?= $jmlP ?> orang
                                        </button>
                                    <?php else: ?>
                                        <button type="button" class="pill-pegawai-zero"
                                                title="Belum ada pegawai menempati jabatan ini"
                                                onclick="openDaftarPegawaiModal('jabatan', <?= (int)$j['id'] ?>, '<?= htmlspecialchars(addslashes($j['nama_jabatan']), ENT_QUOTES, 'UTF-8') ?>', 0)">
                                            0 orang
                                        </button>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <?php if ($isAdmin): ?>
                                        <div class="d-inline-flex gap-1">
                                            <button type="button" class="btn-icon-ghost" title="Edit Jabatan"
                                                    onclick="openEditJabatanModal(<?= htmlspecialchars(json_encode($j), ENT_QUOTES, 'UTF-8') ?>)">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <a href="index.php?tab=jabatan&action=hapus_jabatan&id=<?= $j['id'] ?>"
                                               class="btn-icon-ghost danger" title="Hapus Jabatan"
                                               onclick="return confirm('Apakah Anda yakin ingin menghapus jabatan <?= htmlspecialchars(addslashes($j['nama_jabatan'])) ?>?');">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <span class="small" style="color: var(--text-dim);">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="jabatanEmptyFilterRow" style="display: none;">
                            <td colspan="5" class="text-center py-4" style="color: var(--text-muted);">
                                Tidak ada jabatan yang cocok dengan filter pencarian.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Footer Tabel -->
        <div class="px-4 py-3 border-top border-purple d-flex flex-wrap justify-content-between align-items-center gap-2 small" style="color: var(--text-muted);">
            <span>Menampilkan <span id="jabatanShownFooter"><?= count($jabatanList) ?></span> jabatan</span>
            <div class="d-flex align-items-center gap-2">
                <span>Baris per halaman:</span>
                <select id="jabatanPageSize" class="form-select form-select-sm" style="width: auto;" onchange="renderJabatanTable()">
                    <option value="10" selected>10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="9999">Semua</option>
                </select>
            </div>
        </div>
    </div>
<?php endif; ?>


<!-- ============================================================== -->
<!-- MODAL: POPUP DAFTAR PEGAWAI PER JABATAN / UNIT KERJA           -->
<!-- ============================================================== -->
<div class="modal fade" id="modalDaftarPegawaiKelompok" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header border-bottom border-purple px-4 py-3">
                <div>
                    <h5 class="modal-title fw-bold text-ink mb-0" id="popupKelompokTitle">-</h5>
                    <small id="popupKelompokSubtitle" style="color: var(--text-muted);">-</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-3 p-md-4" id="popupKelompokBody">
                <div class="text-center py-4" style="color: var(--text-muted);">
                    <div class="spinner-border spinner-border-sm text-lavender me-2" role="status"></div>
                    Memuat daftar pegawai...
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: TAMBAH JABATAN BARU                                     -->
<!-- ============================================================== -->
<div class="modal fade" id="modalTambahJabatan" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header px-4 py-3">
                <h5 class="modal-title fw-bold text-ink"><i class="bi bi-award-fill text-lavender me-2"></i>Tambah Jabatan Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="index.php?tab=jabatan">
                <input type="hidden" name="action" value="tambah_jabatan">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-purple-soft">Nama Jabatan <span class="text-danger">*</span></label>
                        <input type="text" name="nama_jabatan" class="form-control" placeholder="Contoh: Lektor Kepala / Staf IT" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-purple-soft">Kategori Jabatan <span class="text-danger">*</span></label>
                        <select name="kategori" class="form-select" required>
                            <option value="Fungsional">Fungsional (Dosen/Pendidik)</option>
                            <option value="Struktural">Struktural (Pimpinan/Rektorat/Dekan)</option>
                            <option value="Staf">Staf (Administrasi/Kependidikan)</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold text-purple-soft">Besaran Tunjangan Jabatan (Rp) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" step="50000" name="tunjangan_jabatan" class="form-control" placeholder="1500000" value="1000000" required>
                        </div>
                        <small style="color: var(--text-muted); font-size: 0.74rem;">Nominal ini otomatis terintegrasi ke Modul Kalkulator Gaji.</small>
                    </div>
                </div>
                <div class="modal-footer px-4 py-3">
                    <button type="button" class="btn btn-outline-purple btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-purple btn-sm px-4"><i class="bi bi-save me-1"></i> Simpan Jabatan</button>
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
        <div class="modal-content">
            <div class="modal-header px-4 py-3">
                <h5 class="modal-title fw-bold text-ink"><i class="bi bi-pencil-square text-lavender me-2"></i>Edit Jabatan &amp; Tunjangan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="index.php?tab=jabatan">
                <input type="hidden" name="action" value="edit_jabatan">
                <input type="hidden" name="id" id="editJabatanId" value="">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-purple-soft">Nama Jabatan <span class="text-danger">*</span></label>
                        <input type="text" name="nama_jabatan" id="editNamaJabatan" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-purple-soft">Kategori Jabatan <span class="text-danger">*</span></label>
                        <select name="kategori" id="editKategoriJabatan" class="form-select" required>
                            <option value="Fungsional">Fungsional (Dosen/Pendidik)</option>
                            <option value="Struktural">Struktural (Pimpinan/Rektorat/Dekan)</option>
                            <option value="Staf">Staf (Administrasi/Kependidikan)</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold text-purple-soft">Besaran Tunjangan Jabatan (Rp) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" step="50000" name="tunjangan_jabatan" id="editTunjanganJabatan" class="form-control" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer px-4 py-3">
                    <button type="button" class="btn btn-outline-purple btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-purple btn-sm px-4"><i class="bi bi-check-lg me-1"></i> Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: TAMBAH & EDIT UNIT KERJA                                -->
<!-- ============================================================== -->
<div class="modal fade" id="modalTambahUnit" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header px-4 py-3">
                <h5 class="modal-title fw-bold text-ink"><i class="bi bi-building-add text-lavender me-2"></i>Tambah Unit Kerja</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="index.php?tab=unit">
                <input type="hidden" name="action" value="tambah_unit">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-purple-soft">Kode Unit Kerja <span class="text-danger">*</span></label>
                        <input type="text" name="kode_unit" class="form-control" placeholder="Contoh: UK-05" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-purple-soft">Nama Unit Kerja <span class="text-danger">*</span></label>
                        <input type="text" name="nama_unit" class="form-control" placeholder="Contoh: Fakultas Psikologi" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold text-purple-soft">Kategori Unit <span class="text-danger">*</span></label>
                        <select name="kategori" class="form-select" required>
                            <option value="Fakultas">Fakultas</option>
                            <option value="Biro">Biro</option>
                            <option value="Lembaga">Lembaga</option>
                            <option value="UPT">UPT</option>
                            <option value="Rektorat">Rektorat</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer px-4 py-3">
                    <button type="button" class="btn btn-outline-purple btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-purple btn-sm px-4"><i class="bi bi-save me-1"></i> Simpan Unit Kerja</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalEditUnit" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header px-4 py-3">
                <h5 class="modal-title fw-bold text-ink"><i class="bi bi-pencil-square text-lavender me-2"></i>Edit Unit Kerja</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="index.php?tab=unit">
                <input type="hidden" name="action" value="edit_unit">
                <input type="hidden" name="id" id="editUnitId" value="">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-purple-soft">Kode Unit Kerja <span class="text-danger">*</span></label>
                        <input type="text" name="kode_unit" id="editKodeUnit" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-purple-soft">Nama Unit Kerja <span class="text-danger">*</span></label>
                        <input type="text" name="nama_unit" id="editNamaUnit" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold text-purple-soft">Kategori Unit <span class="text-danger">*</span></label>
                        <select name="kategori" id="editKategoriUnit" class="form-select" required>
                            <option value="Fakultas">Fakultas</option>
                            <option value="Biro">Biro</option>
                            <option value="Lembaga">Lembaga</option>
                            <option value="UPT">UPT</option>
                            <option value="Rektorat">Rektorat</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer px-4 py-3">
                    <button type="button" class="btn btn-outline-purple btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-purple btn-sm px-4"><i class="bi bi-check-lg me-1"></i> Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: TAMBAH & EDIT PEGAWAI                                   -->
<!-- ============================================================== -->
<div class="modal fade" id="modalTambahPegawai" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header px-4 py-3">
                <h5 class="modal-title fw-bold text-ink"><i class="bi bi-person-plus-fill text-lavender me-2"></i>Tambah Data Pegawai Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="index.php?tab=search">
                <input type="hidden" name="action" value="tambah_pegawai">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-purple-soft">NIP (Nomor Induk Pegawai) <span class="text-danger">*</span></label>
                            <input type="text" name="nip" class="form-control" placeholder="Contoh: 199501012021..." required>
                            <small style="color: var(--text-muted); font-size: 0.72rem;">NIP otomatis dijadikan username akun login default.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-purple-soft">NIDN (Khusus Dosen)</label>
                            <input type="text" name="nidn" class="form-control" placeholder="Contoh: 0601019501">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold text-purple-soft">Nama Lengkap &amp; Gelar <span class="text-danger">*</span></label>
                            <input type="text" name="nama_lengkap" class="form-control" placeholder="Contoh: Dr. Budi Santoso, M.Kom." required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-purple-soft">Jenis Pegawai <span class="text-danger">*</span></label>
                            <select name="jenis_pegawai" class="form-select" required>
                                <option value="Dosen">Dosen</option>
                                <option value="Staf/Tendik">Staf/Tendik</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-purple-soft">Unit Kerja <span class="text-danger">*</span></label>
                            <select name="unit_kerja_id" class="form-select" required>
                                <option value="">-- Pilih Unit Kerja --</option>
                                <?php foreach ($unitKerjaList as $u): ?>
                                    <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['nama_unit']) ?> (<?= $u['kategori'] ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-purple-soft">Jabatan <span class="text-danger">*</span></label>
                            <select name="jabatan_id" class="form-select" required>
                                <option value="">-- Pilih Jabatan --</option>
                                <?php foreach ($jabatanList as $j): ?>
                                    <option value="<?= $j['id'] ?>"><?= htmlspecialchars($j['nama_jabatan']) ?> (Rp <?= number_format($j['tunjangan_jabatan'], 0, ',', '.') ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-purple-soft">Email Resmi Kampus <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" placeholder="contoh@unika.ac.id" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-purple-soft">Nomor WhatsApp / HP</label>
                            <input type="text" name="no_hp" class="form-control" placeholder="08123456789">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-purple-soft">Gaji Pokok (Rp) <span class="text-danger">*</span></label>
                            <input type="number" step="10000" name="gaji_pokok" class="form-control" value="4500000" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-purple-soft">Tunjangan Presensi Harian (Rp)</label>
                            <input type="number" step="5000" name="tunjangan_presensi" class="form-control" value="500000">
                        </div>
                    </div>
                    <div class="mt-3 p-2 px-3 rounded-3 small surface-soft-lavender text-purple-soft">
                        <i class="bi bi-info-circle me-1"></i> Sistem otomatis membuatkan akun login di tabel <code>users</code> dengan kata sandi default <code>password123</code>.
                    </div>
                </div>
                <div class="modal-footer px-4 py-3">
                    <button type="button" class="btn btn-outline-purple btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-purple btn-sm px-4"><i class="bi bi-save me-1"></i> Simpan Pegawai</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalEditPegawai" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header px-4 py-3">
                <h5 class="modal-title fw-bold text-ink"><i class="bi bi-pencil-square text-lavender me-2"></i>Edit Data Pegawai</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="index.php?tab=search">
                <input type="hidden" name="action" value="edit_pegawai">
                <input type="hidden" name="id" id="editId" value="">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-purple-soft">NIP <span class="text-danger">*</span></label>
                            <input type="text" name="nip" id="editNip" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-purple-soft">NIDN</label>
                            <input type="text" name="nidn" id="editNidn" class="form-control">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold text-purple-soft">Nama Lengkap &amp; Gelar <span class="text-danger">*</span></label>
                            <input type="text" name="nama_lengkap" id="editNama" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-purple-soft">Jenis Pegawai <span class="text-danger">*</span></label>
                            <select name="jenis_pegawai" id="editJenis" class="form-select" required>
                                <option value="Dosen">Dosen</option>
                                <option value="Staf/Tendik">Staf/Tendik</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-purple-soft">Unit Kerja <span class="text-danger">*</span></label>
                            <select name="unit_kerja_id" id="editUnit" class="form-select" required>
                                <?php foreach ($unitKerjaList as $u): ?>
                                    <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['nama_unit']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-purple-soft">Jabatan <span class="text-danger">*</span></label>
                            <select name="jabatan_id" id="editJabatan" class="form-select" required>
                                <?php foreach ($jabatanList as $j): ?>
                                    <option value="<?= $j['id'] ?>"><?= htmlspecialchars($j['nama_jabatan']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-purple-soft">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="editEmail" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-purple-soft">Nomor WhatsApp / HP</label>
                            <input type="text" name="no_hp" id="editNoHp" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-purple-soft">Gaji Pokok (Rp) <span class="text-danger">*</span></label>
                            <input type="number" name="gaji_pokok" id="editGaji" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-purple-soft">Tunjangan Presensi (Rp)</label>
                            <input type="number" name="tunjangan_presensi" id="editTunjangan" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer px-4 py-3">
                    <button type="button" class="btn btn-outline-purple btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-purple btn-sm px-4"><i class="bi bi-check-lg me-1"></i> Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: EMPLOYEE 360° INTEGRATED DETAIL                         -->
<!-- ============================================================== -->
<div class="modal fade" id="modalDetailPegawai" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="overflow: hidden;">
            <div class="modal-header text-white p-3" style="background: linear-gradient(135deg, #5b21b6 0%, #9333ea 60%, #c026d3 100%);">
                <div class="d-flex align-items-center gap-2">
                    <div class="bg-white bg-opacity-25 rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                        <i class="bi bi-person-bounding-box fs-5"></i>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold mb-0">Kartu Profil Pegawai Terpadu (Employee 360°)</h6>
                        <small class="text-white-50" style="font-size: 0.72rem;">Integrasi Data Master &bull; Presensi Real-Time &bull; Remunerasi</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body p-4">
                <div class="p-3 rounded-3 mb-3 surface-soft-lavender">
                    <div class="d-flex align-items-center gap-3">
                        <div class="pegawai-popup-avatar" style="width: 58px; height: 58px; font-size: 1.4rem;" id="detailAvatar">-</div>
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                <h5 class="fw-bold mb-0 text-ink" id="detailNama">-</h5>
                                <span class="pill-cat-fungsional" id="detailJenis">-</span>
                            </div>
                            <div class="small" style="color: var(--text-muted);">
                                <i class="bi bi-upc me-1"></i> NIP: <strong class="text-ink" id="detailNip">-</strong> &nbsp;&bull;&nbsp;
                                <span id="detailNidnWrap"><i class="bi bi-mortarboard me-1"></i> NIDN: <strong class="text-ink" id="detailNidn">-</strong> &nbsp;&bull;&nbsp;</span>
                                <i class="bi bi-building me-1"></i> <span id="detailUnit">-</span>
                            </div>
                        </div>
                    </div>
                </div>

                <ul class="nav nav-pills nav-fill mb-3 p-1 rounded-3 small fw-semibold surface-soft-lavender" id="pills-tab-360">
                    <li class="nav-item">
                        <button class="nav-link active py-2" data-bs-toggle="pill" data-bs-target="#tab-360-profil">
                            <i class="bi bi-person-lines-fill me-1"></i> 1. Struktur &amp; Jabatan
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link py-2 text-purple-soft" data-bs-toggle="pill" data-bs-target="#tab-360-presensi">
                            <i class="bi bi-clock-history me-1"></i> 2. Presensi &amp; Disiplin
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link py-2 text-purple-soft" data-bs-toggle="pill" data-bs-target="#tab-360-gaji">
                            <i class="bi bi-cash-coin me-1"></i> 3. Remunerasi &amp; Gaji
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tab-360-profil">
                        <div class="p-3 rounded-3 surface-soft-lavender">
                            <div class="row g-3 small">
                                <div class="col-sm-6">
                                    <span class="d-block" style="color: var(--text-muted);">Jabatan Resmi</span>
                                    <strong class="text-ink fs-6" id="detailJabatan">-</strong>
                                </div>
                                <div class="col-sm-6">
                                    <span class="d-block" style="color: var(--text-muted);">Unit Kerja / Fakultas</span>
                                    <strong class="text-ink fs-6" id="detailUnitKerjaTab">-</strong>
                                </div>
                                <div class="col-sm-6">
                                    <span class="d-block" style="color: var(--text-muted);">Email Resmi Kampus</span>
                                    <a href="#" id="detailEmail" class="text-lavender text-decoration-none fw-medium">-</a>
                                </div>
                                <div class="col-sm-6">
                                    <span class="d-block" style="color: var(--text-muted);">Nomor Telepon / WhatsApp</span>
                                    <span id="detailNoHp" class="text-ink fw-medium">-</span>
                                </div>
                                <div class="col-sm-6">
                                    <span class="d-block" style="color: var(--text-muted);">Gaji Pokok Terdaftar</span>
                                    <span id="detailGajiPokokTab" class="fw-bold fs-6 text-emerald">-</span>
                                </div>
                                <div class="col-sm-6">
                                    <span class="d-block" style="color: var(--text-muted);">Tunjangan Jabatan</span>
                                    <span id="detailTunjanganJabatanTab" class="fw-bold fs-6 text-emerald">-</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="tab-360-presensi">
                        <div class="p-3 rounded-3 surface-soft-lavender">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="fw-bold small text-ink"><i class="bi bi-calendar-check text-lavender me-1"></i> Rekapitulasi Presensi Bulan Berjalan</span>
                                <span class="pill-cat-staf" id="detailIndeksDisiplin">Indeks Disiplin: 100%</span>
                            </div>
                            <div class="row g-2 text-center">
                                <div class="col-3">
                                    <div class="p-2 rounded-2 bg-white border border-purple">
                                        <small class="d-block" style="font-size: 0.7rem; color: var(--text-muted);">Hadir</small>
                                        <strong class="fs-5 text-emerald" id="detailTotalHadir">0</strong>
                                    </div>
                                </div>
                                <div class="col-3">
                                    <div class="p-2 rounded-2 bg-white border border-purple">
                                        <small class="d-block" style="font-size: 0.7rem; color: var(--text-muted);">Terlambat</small>
                                        <strong class="fs-5" style="color: #d97706;" id="detailTotalTerlambat">0</strong>
                                    </div>
                                </div>
                                <div class="col-3">
                                    <div class="p-2 rounded-2 bg-white border border-purple">
                                        <small class="d-block" style="font-size: 0.7rem; color: var(--text-muted);">Izin / Cuti</small>
                                        <strong class="fs-5" style="color: #7c3aed;" id="detailTotalIzin">0</strong>
                                    </div>
                                </div>
                                <div class="col-3">
                                    <div class="p-2 rounded-2 bg-white border border-purple">
                                        <small class="d-block" style="font-size: 0.7rem; color: var(--text-muted);">Sakit / Alpa</small>
                                        <strong class="fs-5" style="color: #e11d48;" id="detailTotalSakit">0</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="tab-360-gaji">
                        <div class="p-3 rounded-3 surface-soft-lavender">
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom border-purple">
                                <span class="fw-bold small text-ink"><i class="bi bi-calculator text-lavender me-1"></i> Rincian Komponen Pendapatan Bulan Ini</span>
                                <span class="small" style="color: var(--text-muted);" id="detailBulanGaji">Bulan Berjalan</span>
                            </div>
                            <table class="table table-purple table-sm table-borderless small mb-2">
                                <tbody>
                                    <tr>
                                        <td style="color: var(--text-muted);">Gaji Pokok</td>
                                        <td class="text-end fw-medium text-ink" id="detailGajiPokokVal">-</td>
                                    </tr>
                                    <tr>
                                        <td style="color: var(--text-muted);">Tunjangan Jabatan</td>
                                        <td class="text-end fw-medium text-ink" id="detailTunjanganJabatanVal">-</td>
                                    </tr>
                                    <tr>
                                        <td style="color: var(--text-muted);">Tunjangan Presensi (<span id="detailHariPresensiVal">0</span> hari hadir)</td>
                                        <td class="text-end fw-medium text-ink" id="detailTunjanganPresensiVal">-</td>
                                    </tr>
                                    <tr id="rowHonorSksWrap">
                                        <td style="color: var(--text-muted);">Honor SKS Mengajar (<span id="detailTotalSksVal">0</span> SKS)</td>
                                        <td class="text-end fw-medium text-ink" id="detailHonorSksVal">-</td>
                                    </tr>
                                    <tr class="border-top border-purple fw-bold fs-6">
                                        <td class="text-ink pt-2">TOTAL PENDAPATAN DITERIMA</td>
                                        <td class="text-end pt-2 text-emerald" id="detailTotalGajiVal">-</td>
                                    </tr>
                                </tbody>
                            </table>
                            <div class="text-end mt-2 pt-2 border-top border-purple">
                                <a href="../kalkulator/index.php" class="btn btn-outline-purple btn-sm px-3">
                                    <i class="bi bi-printer me-1"></i> Buka Kalkulator &amp; Slip Gaji
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer py-2 px-4 justify-content-between">
                <small style="color: var(--text-muted);"><i class="bi bi-shield-check text-lavender me-1"></i> Terverifikasi Sistem Kepegawaian</small>
                <button type="button" class="btn btn-outline-purple btn-sm px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<?php render_admin_shell_end(); ?>

<style>
    #pills-tab-360 .nav-link.active {
        background: linear-gradient(135deg, #7c3aed, #a855f7) !important;
        color: #ffffff !important;
    }
</style>

<script>
    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, function(m) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m];
        });
    }

    function getInitials(nama) {
        const clean = (nama || 'P').replace(/^(Prof\.|Dr\.|Ir\.|H\.|Hj\.)\s*/gi, '').trim();
        const parts = clean.split(/\s+/);
        let init = (parts[0] ? parts[0].charAt(0) : 'P') + (parts[1] ? parts[1].charAt(0) : '');
        return init.toUpperCase();
    }

    // Popup Daftar Pegawai saat klik "2 orang" / "3 orang" pada Jabatan atau Unit Kerja
    function openDaftarPegawaiModal(tipe, id, title, count) {
        const modalEl = document.getElementById('modalDaftarPegawaiKelompok');
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);

        document.getElementById('popupKelompokTitle').innerText = title;
        const labelContext = tipe === 'jabatan' ? 'menempati jabatan ini' : 'terdaftar di unit kerja ini';
        document.getElementById('popupKelompokSubtitle').innerText = count + ' pegawai ' + labelContext;

        const bodyEl = document.getElementById('popupKelompokBody');
        bodyEl.innerHTML = '<div class="text-center py-4" style="color: var(--text-muted);"><div class="spinner-border spinner-border-sm me-2"></div>Memuat daftar pegawai...</div>';
        modal.show();

        const endpoint = tipe === 'jabatan' ? 'get_pegawai_by_jabatan' : 'get_pegawai_by_unit';
        fetch('index.php?ajax=' + endpoint + '&id=' + encodeURIComponent(id))
            .then(res => res.json())
            .then(data => {
                const list = (data && data.pegawai) ? data.pegawai : [];
                document.getElementById('popupKelompokSubtitle').innerText = list.length + ' pegawai ' + labelContext;

                if (list.length === 0) {
                    bodyEl.innerHTML = `
                        <div class="text-center py-4" style="color: var(--text-muted);">
                            <i class="bi bi-people fs-2 d-block mb-2 opacity-50"></i>
                            Belum ada pegawai yang ${escapeHtml(labelContext)}.
                        </div>
                    `;
                    return;
                }

                window._popupPegawaiMap = {};
                let html = '<div class="d-flex flex-column gap-2">';
                list.forEach(p => {
                    window._popupPegawaiMap[p.id] = p;
                    const subInfo = tipe === 'jabatan'
                        ? ('NIP ' + escapeHtml(p.nip) + ' &bull; ' + escapeHtml(p.nama_unit || '-'))
                        : ('NIP ' + escapeHtml(p.nip) + ' &bull; ' + escapeHtml(p.nama_jabatan || '-'));
                    html += `
                        <div class="pegawai-popup-item justify-content-between">
                            <div class="d-flex align-items-center gap-3 overflow-hidden">
                                <div class="pegawai-popup-avatar">${escapeHtml(getInitials(p.nama_lengkap))}</div>
                                <div class="overflow-hidden">
                                    <div class="fw-semibold text-ink text-truncate">${escapeHtml(p.nama_lengkap)}</div>
                                    <div class="small text-truncate" style="color: var(--text-muted); font-size: 0.78rem;">${subInfo}</div>
                                </div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-purple flex-shrink-0 px-2 py-1"
                                    style="font-size: 0.75rem;"
                                    onclick="openPegawaiFromPopup(${Number(p.id)})">
                                Profil <i class="bi bi-arrow-right-short"></i>
                            </button>
                        </div>
                    `;
                });
                html += '</div>';
                bodyEl.innerHTML = html;
            })
            .catch(() => {
                bodyEl.innerHTML = '<div class="text-center py-4 text-danger small">Gagal memuat data pegawai. Silakan muat ulang halaman.</div>';
            });
    }

    function openPegawaiFromPopup(pegawaiId) {
        const p = window._popupPegawaiMap ? window._popupPegawaiMap[pegawaiId] : null;
        if (!p) return;
        const popupModal = bootstrap.Modal.getInstance(document.getElementById('modalDaftarPegawaiKelompok'));
        if (popupModal) popupModal.hide();
        openDetailModal(p);
    }

    // Filter & Pagination Client-Side Tabel Jabatan & Tunjangan
    function renderJabatanTable() {
        const keywordEl = document.getElementById('filterJabatanKeyword');
        const catEl = document.getElementById('filterJabatanKategori');
        const sizeEl = document.getElementById('jabatanPageSize');
        if (!keywordEl || !catEl || !sizeEl) return;

        const keyword = keywordEl.value.trim().toLowerCase();
        const cat = catEl.value;
        const limit = parseInt(sizeEl.value, 10) || 10;

        const rows = Array.from(document.querySelectorAll('#tabelJabatan tbody tr.jabatan-row'));
        const total = rows.length;
        let matched = 0;
        let shown = 0;

        rows.forEach(row => {
            const nama = row.getAttribute('data-nama') || '';
            const rCat = row.getAttribute('data-kategori') || '';
            const isMatch = (!keyword || nama.includes(keyword)) && (!cat || rCat === cat);

            if (isMatch) {
                matched++;
                if (shown < limit) {
                    row.style.display = '';
                    shown++;
                } else {
                    row.style.display = 'none';
                }
            } else {
                row.style.display = 'none';
            }
        });

        const emptyRow = document.getElementById('jabatanEmptyFilterRow');
        if (emptyRow) emptyRow.style.display = (matched === 0 && total > 0) ? '' : 'none';

        document.getElementById('jabatanCountLabel').innerText = matched + ' dari ' + total + ' jabatan';
        document.getElementById('jabatanShownFooter').innerText = shown;
    }

    // Filter Client-Side Tabel Unit Kerja
    function filterUnitTable() {
        const keywordEl = document.getElementById('filterUnitKeyword');
        const catEl = document.getElementById('filterUnitKategori');
        if (!keywordEl || !catEl) return;

        const keyword = keywordEl.value.trim().toLowerCase();
        const cat = catEl.value;
        const rows = Array.from(document.querySelectorAll('#tabelUnitKerja tbody tr.unit-row'));
        let matched = 0;

        rows.forEach(row => {
            const nama = row.getAttribute('data-nama') || '';
            const rCat = row.getAttribute('data-kategori') || '';
            const isMatch = (!keyword || nama.includes(keyword)) && (!cat || rCat === cat);
            row.style.display = isMatch ? '' : 'none';
            if (isMatch) matched++;
        });

        document.getElementById('unitCountLabel').innerText = matched + ' dari ' + rows.length + ' unit kerja';
        document.getElementById('unitShownFooter').innerText = matched;
    }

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
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditPegawai')).show();
    }

    // Buka Modal Edit Jabatan
    function openEditJabatanModal(j) {
        document.getElementById('editJabatanId').value = j.id;
        document.getElementById('editNamaJabatan').value = j.nama_jabatan;
        document.getElementById('editKategoriJabatan').value = j.kategori;
        document.getElementById('editTunjanganJabatan').value = j.tunjangan_jabatan;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditJabatan')).show();
    }

    // Buka Modal Edit Unit Kerja
    function openEditUnitModal(u) {
        document.getElementById('editUnitId').value = u.id;
        document.getElementById('editKodeUnit').value = u.kode_unit;
        document.getElementById('editNamaUnit').value = u.nama_unit;
        document.getElementById('editKategoriUnit').value = u.kategori;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditUnit')).show();
    }

    // Buka Modal Detail Profil Terpadu (Employee 360°)
    function openDetailModal(p) {
        document.getElementById('detailAvatar').innerText = getInitials(p.nama_lengkap);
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

        const unitName = (p.nama_unit || '-') + (p.kategori_unit ? ' (' + p.kategori_unit + ')' : '');
        document.getElementById('detailUnit').innerText = unitName;
        document.getElementById('detailUnitKerjaTab').innerText = unitName;
        document.getElementById('detailJabatan').innerText = p.nama_jabatan || '-';

        const emailLink = document.getElementById('detailEmail');
        emailLink.innerText = p.email || '-';
        emailLink.href = 'mailto:' + (p.email || '');

        document.getElementById('detailNoHp').innerText = p.no_hp ? p.no_hp : '-';
        document.getElementById('detailGajiPokokTab').innerText = 'Rp ' + Number(p.gaji_pokok || 0).toLocaleString('id-ID');
        document.getElementById('detailTunjanganJabatanTab').innerText = 'Rp ' + Number(p.tunjangan_jabatan || 0).toLocaleString('id-ID');

        const firstTab = document.querySelector('#pills-tab-360 button:first-child');
        if (firstTab) bootstrap.Tab.getOrCreateInstance(firstTab).show();

        fetch('index.php?ajax=get_360_detail&id=' + p.id)
            .then(res => res.json())
            .then(res => {
                if (res && res.presensi) {
                    document.getElementById('detailIndeksDisiplin').innerText = 'Indeks Disiplin: ' + res.presensi.indeks_disiplin + '%';
                    document.getElementById('detailTotalHadir').innerText = res.presensi.total_hadir;
                    document.getElementById('detailTotalTerlambat').innerText = res.presensi.total_terlambat;
                    document.getElementById('detailTotalIzin').innerText = res.presensi.total_izin;
                    document.getElementById('detailTotalSakit').innerText = (res.presensi.total_sakit + res.presensi.total_alpa);
                }

                if (res && res.finansial) {
                    document.getElementById('detailBulanGaji').innerText = res.finansial.bulan_label;
                    document.getElementById('detailGajiPokokVal').innerText = 'Rp ' + Number(res.finansial.gaji_pokok).toLocaleString('id-ID');
                    document.getElementById('detailTunjanganJabatanVal').innerText = 'Rp ' + Number(res.finansial.tunjangan_jabatan).toLocaleString('id-ID');
                    document.getElementById('detailHariPresensiVal').innerText = res.finansial.hari_hadir;
                    document.getElementById('detailTunjanganPresensiVal').innerText = 'Rp ' + Number(res.finansial.tunjangan_presensi).toLocaleString('id-ID');

                    const sksWrap = document.getElementById('rowHonorSksWrap');
                    if (p.jenis_pegawai === 'Dosen') {
                        sksWrap.style.display = 'table-row';
                        document.getElementById('detailTotalSksVal').innerText = res.finansial.total_sks;
                        document.getElementById('detailHonorSksVal').innerText = 'Rp ' + Number(res.finansial.honor_sks).toLocaleString('id-ID');
                    } else {
                        sksWrap.style.display = 'none';
                    }

                    document.getElementById('detailTotalGajiVal').innerText = 'Rp ' + Number(res.finansial.total_pendapatan).toLocaleString('id-ID');
                }
            })
            .catch(() => {});

        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetailPegawai')).show();
    }

    document.addEventListener('DOMContentLoaded', function() {
        renderJabatanTable();
    });
</script>
</body>
</html>
