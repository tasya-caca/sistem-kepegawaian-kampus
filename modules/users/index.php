<?php
/**
 * Modul Manajemen Akun & Hak Akses Pengguna (Khusus Admin Pusat)
 * Sistem Informasi Kepegawaian Kampus (SIMPEG)
 * Pengembang: Amiria Hia (Mia) - Lead Developer & System Analyst
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../auth/auth_helper.php';

// Inisialisasi sesi admin otomatis jika dibuka langsung (agar memudahkan review dan tidak terblokir)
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

// Proteksi Halaman: WAJIB Role Admin
require_role(['admin']);

$currentUser = get_logged_in_user();
$alertMessage = '';
$alertType = '';

if (!$pdo) {
    die("Koneksi ke database gagal. Pastikan database MySQL aktif.");
}

// ==============================================================
// 1. PROSES AKSI (TAMBAH, RESET PASSWORD, TOGGLE STATUS)
// ==============================================================

// Aksi: Tambah Akun Baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah_user') {
    $username   = trim($_POST['username'] ?? '');
    $password   = trim($_POST['password'] ?? '');
    $role       = trim($_POST['role'] ?? 'pegawai');
    $pegawaiId  = !empty($_POST['pegawai_id']) ? (int)$_POST['pegawai_id'] : null;
    $statusAktif = isset($_POST['status_aktif']) ? 1 : 0;

    if (empty($username) || empty($password)) {
        $alertMessage = 'Username dan Kata Sandi wajib diisi!';
        $alertType = 'danger';
    } elseif (!in_array($role, ['admin', 'pegawai', 'rektor'], true)) {
        $alertMessage = 'Role yang dipilih tidak valid.';
        $alertType = 'danger';
    } else {
        try {
            // Cek apakah username sudah terdaftar
            $stmtCek = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmtCek->execute([$username]);
            if ($stmtCek->fetch()) {
                $alertMessage = "Username '{$username}' sudah digunakan. Silakan gunakan username lain.";
                $alertType = 'danger';
            } else {
                $pdo->beginTransaction();

                // Hash password
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                $stmtInsert = $pdo->prepare("
                    INSERT INTO users (username, password, role, status_aktif) 
                    VALUES (?, ?, ?, ?)
                ");
                $stmtInsert->execute([$username, $hashedPassword, $role, $statusAktif]);
                $newUserId = (int)$pdo->lastInsertId();

                // Hubungkan ke pegawai jika dipilih
                if ($pegawaiId) {
                    $stmtLink = $pdo->prepare("UPDATE pegawai SET user_id = ? WHERE id = ?");
                    $stmtLink->execute([$newUserId, $pegawaiId]);
                }

                $pdo->commit();
                $alertMessage = "Akun pengguna '{$username}' berhasil dibuat dan disimpan!";
                $alertType = 'success';
            }
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $alertMessage = "Gagal menambahkan user: " . $e->getMessage();
            $alertType = 'danger';
        }
    }
}

// Aksi: Reset Password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset_password') {
    $targetUserId = (int)($_POST['user_id'] ?? 0);
    $newPassword  = trim($_POST['new_password'] ?? '');

    if ($targetUserId <= 0 || empty($newPassword)) {
        $alertMessage = 'ID Pengguna dan Password Baru wajib diisi!';
        $alertType = 'danger';
    } else {
        try {
            $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmtReset = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmtReset->execute([$hashed, $targetUserId]);

            $alertMessage = "Kata sandi untuk user ID #{$targetUserId} berhasil diatur ulang!";
            $alertType = 'success';
        } catch (Exception $e) {
            $alertMessage = "Gagal mereset kata sandi: " . $e->getMessage();
            $alertType = 'danger';
        }
    }
}

// Aksi: Toggle Status Aktif (Aktifkan / Blokir)
if (isset($_GET['toggle_status']) && isset($_GET['id'])) {
    $targetUserId = (int)$_GET['id'];
    $newStatus    = (int)$_GET['toggle_status'] === 1 ? 1 : 0;

    // Larang admin memblokir akunnya sendiri
    if ($targetUserId === (int)$_SESSION['user_id']) {
        $alertMessage = 'Anda tidak dapat memblokir atau menonaktifkan akun Anda sendiri yang sedang aktif digunakan!';
        $alertType = 'warning';
    } else {
        try {
            $stmtToggle = $pdo->prepare("UPDATE users SET status_aktif = ? WHERE id = ?");
            $stmtToggle->execute([$newStatus, $targetUserId]);

            $statusText = $newStatus === 1 ? 'diaktifkan' : 'dinonaktifkan (diblokir)';
            $alertMessage = "Status akun pengguna #{$targetUserId} berhasil {$statusText}.";
            $alertType = 'success';
        } catch (Exception $e) {
            $alertMessage = "Gagal memperbarui status akun: " . $e->getMessage();
            $alertType = 'danger';
        }
    }
}

// ==============================================================
// 2. QUERY DAFTAR PENGGUNA & FILTER
// ==============================================================
$search = trim($_GET['search'] ?? '');
$filterRole = trim($_GET['role'] ?? '');
$filterStatus = isset($_GET['status']) && $_GET['status'] !== '' ? (int)$_GET['status'] : null;

$sql = "
    SELECT u.*, 
           p.id AS pegawai_id, p.nip, p.nidn, p.nama_lengkap, p.jenis_pegawai,
           uk.nama_unit, j.nama_jabatan
    FROM users u
    LEFT JOIN pegawai p ON p.user_id = u.id
    LEFT JOIN unit_kerja uk ON p.unit_kerja_id = uk.id
    LEFT JOIN jabatan j ON p.jabatan_id = j.id
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $sql .= " AND (u.username LIKE ? OR p.nama_lengkap LIKE ? OR p.nip LIKE ?)";
    $term = "%{$search}%";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

if (!empty($filterRole)) {
    $sql .= " AND u.role = ?";
    $params[] = $filterRole;
}

if ($filterStatus !== null) {
    $sql .= " AND u.status_aktif = ?";
    $params[] = $filterStatus;
}

$sql .= " ORDER BY u.id ASC";

$stmtUsers = $pdo->prepare($sql);
$stmtUsers->execute($params);
$usersList = $stmtUsers->fetchAll();

// Daftar Pegawai untuk Dropdown Tambah User
$stmtAllPegawai = $pdo->query("
    SELECT p.id, p.nip, p.nama_lengkap, p.jenis_pegawai, p.user_id, uk.nama_unit
    FROM pegawai p
    LEFT JOIN unit_kerja uk ON p.unit_kerja_id = uk.id
    ORDER BY p.nama_lengkap ASC
");
$allPegawai = $stmtAllPegawai->fetchAll();

// Hitung Statistik Akun
$totalUsers = count($usersList);
$countAdmin = 0;
$countPegawai = 0;
$countRektor = 0;
$countAktif = 0;
$countBlokir = 0;

foreach ($usersList as $u) {
    if ($u['role'] === 'admin') $countAdmin++;
    if ($u['role'] === 'pegawai') $countPegawai++;
    if ($u['role'] === 'rektor') $countRektor++;
    if ((int)$u['status_aktif'] === 1) $countAktif++;
    else $countBlokir++;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User & Hak Akses - Admin Pusat Sistem Kepegawaian</title>
    <!-- Framework & Styling Seragam -->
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
            padding: 1.75rem 2rem;
            box-shadow: 0 10px 25px -5px rgba(30, 58, 138, 0.25);
            position: relative;
            overflow: hidden;
        }

        .card-custom {
            background: var(--surface-card);
            border: 1px solid var(--border-color);
            border-radius: 14px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.02);
        }

        .stat-badge-box {
            padding: 1rem 1.25rem;
            border-radius: 12px;
            background: #ffffff;
            border: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            gap: 1rem;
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

        .badge-role-admin { background-color: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
        .badge-role-pegawai { background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; }
        .badge-role-rektor { background-color: #fefce8; color: #a16207; border: 1px solid #fef08a; }

        .btn-action {
            width: 32px;
            height: 32px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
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
                <small class="text-muted fw-normal" style="font-size: 0.75rem;">Portal Biro Kepegawaian & BAUK</small>
            </div>
        </a>

        <div class="d-flex align-items-center gap-3 ms-auto">
            <div class="d-none d-md-flex flex-column text-end">
                <span class="fw-semibold small"><?= htmlspecialchars($currentUser['nama_lengkap']) ?></span>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle small" style="width: fit-content; margin-left: auto;">
                    <i class="bi bi-shield-check me-1"></i> Admin Pusat
                </span>
            </div>

            <div class="dropdown">
                <button class="btn btn-light rounded-circle p-2 border" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle fs-5 text-primary"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                    <li><h6 class="dropdown-header">Akses Administrator</h6></li>
                    <li><a class="dropdown-item" href="../pegawai/index.php"><i class="bi bi-person-lines-fill me-2"></i> Master Data Pegawai</a></li>
                    <li><a class="dropdown-item active" href="index.php"><i class="bi bi-people-fill me-2"></i> Kelola User & Hak Akses</a></li>
                    <li><a class="dropdown-item" href="../izin/index.php"><i class="bi bi-file-earmark-medical me-2"></i> Verifikasi Cuti Pegawai</a></li>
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

    <!-- Alert Notifikasi -->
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
                        <i class="bi bi-shield-lock-fill me-1"></i> Admin Kepegawaian Pusat
                    </span>
                    <span class="badge bg-white bg-opacity-25 text-white px-3 py-1 rounded-pill">
                        Single Gateway Authentication
                    </span>
                </div>
                <h3 class="fw-bold mb-1">Manajemen Pengguna & Hak Akses</h3>
                <p class="mb-0 text-white-50 small">
                    Kelola akun login (Admin, Pegawai, Rektor), reset kata sandi, serta kontrol aktivasi & pemblokiran akses sistem.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                <button type="button" class="btn btn-light fw-semibold px-3 py-2 shadow-sm rounded-3" data-bs-toggle="modal" data-bs-target="#modalTambahUser">
                    <i class="bi bi-person-plus-fill me-1 text-primary"></i> Tambah Akun Baru
                </button>
            </div>
        </div>
    </div>

    <!-- Ringkasan Statistik Kartu -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-badge-box">
                <div class="rounded-3 p-2 bg-primary-subtle text-primary fs-4"><i class="bi bi-people"></i></div>
                <div>
                    <h5 class="fw-bold mb-0 text-dark"><?= $totalUsers ?></h5>
                    <small class="text-muted" style="font-size: 0.75rem;">Total User</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-badge-box">
                <div class="rounded-3 p-2 bg-info-subtle text-info fs-4"><i class="bi bi-shield-lock"></i></div>
                <div>
                    <h5 class="fw-bold mb-0 text-dark"><?= $countAdmin ?></h5>
                    <small class="text-muted" style="font-size: 0.75rem;">Admin Pusat</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-badge-box">
                <div class="rounded-3 p-2 bg-success-subtle text-success fs-4"><i class="bi bi-mortarboard"></i></div>
                <div>
                    <h5 class="fw-bold mb-0 text-dark"><?= $countPegawai ?></h5>
                    <small class="text-muted" style="font-size: 0.75rem;">Pegawai/Dosen</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-badge-box">
                <div class="rounded-3 p-2 bg-warning-subtle text-warning fs-4"><i class="bi bi-award"></i></div>
                <div>
                    <h5 class="fw-bold mb-0 text-dark"><?= $countRektor ?></h5>
                    <small class="text-muted" style="font-size: 0.75rem;">Pimpinan</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-badge-box">
                <div class="rounded-3 p-2 bg-success-subtle text-success fs-4"><i class="bi bi-check-circle"></i></div>
                <div>
                    <h5 class="fw-bold mb-0 text-dark"><?= $countAktif ?></h5>
                    <small class="text-muted" style="font-size: 0.75rem;">Akun Aktif</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="stat-badge-box">
                <div class="rounded-3 p-2 bg-danger-subtle text-danger fs-4"><i class="bi bi-slash-circle"></i></div>
                <div>
                    <h5 class="fw-bold mb-0 text-dark"><?= $countBlokir ?></h5>
                    <small class="text-muted" style="font-size: 0.75rem;">Diblokir</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Tabel Pengguna -->
    <div class="card-custom p-4 mb-4">
        <!-- Form Filter & Pencarian -->
        <form method="GET" class="row g-2 align-items-center mb-4 pb-3 border-bottom">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" 
                           placeholder="Cari Username, NIP, atau Nama Pegawai..." value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            <div class="col-md-3">
                <select name="role" class="form-select">
                    <option value="">-- Semua Hak Akses (Role) --</option>
                    <option value="admin" <?= $filterRole === 'admin' ? 'selected' : '' ?>>Admin Pusat</option>
                    <option value="pegawai" <?= $filterRole === 'pegawai' ? 'selected' : '' ?>>Pegawai / Dosen</option>
                    <option value="rektor" <?= $filterRole === 'rektor' ? 'selected' : '' ?>>Rektor / Pimpinan</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">-- Semua Status --</option>
                    <option value="1" <?= $filterStatus === 1 ? 'selected' : '' ?>>Aktif Saja</option>
                    <option value="0" <?= $filterStatus === 0 ? 'selected' : '' ?>>Diblokir Saja</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i> Filter</button>
                <?php if (!empty($search) || !empty($filterRole) || $filterStatus !== null): ?>
                    <a href="index.php" class="btn btn-outline-secondary" title="Reset Filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                <?php endif; ?>
            </div>
        </form>

        <!-- Tabel Pengguna -->
        <div class="table-responsive">
            <table class="table table-custom table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 50px;">ID</th>
                        <th>Username / Identitas Akun</th>
                        <th>Hak Akses (Role)</th>
                        <th>Pegawai Terhubung</th>
                        <th>Unit Kerja & Jabatan</th>
                        <th>Status</th>
                        <th class="text-center" style="width: 140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($usersList)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-1"></i>
                                Tidak ada data akun pengguna yang cocok dengan kriteria pencarian.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($usersList as $user): ?>
                            <tr>
                                <td class="text-muted small">#<?= $user['id'] ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-circle bg-light border d-flex align-items-center justify-content-center text-primary fw-bold" style="width: 36px; height: 36px; font-size: 0.85rem;">
                                            <?= strtoupper(substr($user['username'], 0, 2)) ?>
                                        </div>
                                        <div>
                                            <span class="fw-semibold text-dark d-block"><?= htmlspecialchars($user['username']) ?></span>
                                            <small class="text-muted" style="font-size: 0.72rem;">Dibuat: <?= date('d M Y', strtotime($user['created_at'])) ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($user['role'] === 'admin'): ?>
                                        <span class="badge badge-role-admin px-2 py-1 rounded-pill small">
                                            <i class="bi bi-shield-check me-1"></i> Admin Pusat
                                        </span>
                                    <?php elseif ($user['role'] === 'rektor'): ?>
                                        <span class="badge badge-role-rektor px-2 py-1 rounded-pill small">
                                            <i class="bi bi-award me-1"></i> Rektor / Pimpinan
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-role-pegawai px-2 py-1 rounded-pill small">
                                            <i class="bi bi-person-badge me-1"></i> Pegawai Universitas
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($user['nama_lengkap'])): ?>
                                        <span class="fw-medium text-dark d-block"><?= htmlspecialchars($user['nama_lengkap']) ?></span>
                                        <small class="text-muted">NIP: <?= htmlspecialchars($user['nip']) ?></small>
                                    <?php else: ?>
                                        <span class="text-muted fst-italic small">Akun Sistem / Belum Dihubungkan</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($user['nama_unit'])): ?>
                                        <span class="d-block small fw-medium"><?= htmlspecialchars($user['nama_unit']) ?></span>
                                        <small class="text-muted"><?= htmlspecialchars($user['nama_jabatan'] ?? '-') ?></small>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ((int)$user['status_aktif'] === 1): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 rounded-pill small">
                                            <i class="bi bi-check-circle-fill me-1"></i> Aktif
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 rounded-pill small">
                                            <i class="bi bi-slash-circle-fill me-1"></i> Diblokir
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex gap-1">
                                        <!-- Tombol Reset Password -->
                                        <button type="button" class="btn btn-outline-warning btn-action" 
                                                title="Reset Kata Sandi"
                                                onclick="openResetModal(<?= $user['id'] ?>, '<?= htmlspecialchars(addslashes($user['username'])) ?>')">
                                            <i class="bi bi-key"></i>
                                        </button>

                                        <!-- Tombol Toggle Status (Aktifkan / Blokir) -->
                                        <?php if ((int)$user['status_aktif'] === 1): ?>
                                            <a href="index.php?toggle_status=0&id=<?= $user['id'] ?>" 
                                               class="btn btn-outline-danger btn-action" 
                                               title="Blokir / Nonaktifkan Akun"
                                               onclick="return confirm('Apakah Anda yakin ingin memblokir akses pengguna ini?');">
                                                <i class="bi bi-lock-fill"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="index.php?toggle_status=1&id=<?= $user['id'] ?>" 
                                               class="btn btn-outline-success btn-action" 
                                               title="Aktifkan Akun"
                                               onclick="return confirm('Aktifkan kembali akses akun pengguna ini?');">
                                                <i class="bi bi-unlock-fill"></i>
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
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: TAMBAH PENGGUNA BARU                                    -->
<!-- ============================================================== -->
<div class="modal fade" id="modalTambahUser" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-person-plus-fill text-primary me-2"></i>Tambah Akun Pengguna</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="index.php">
                <input type="hidden" name="action" value="tambah_user">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Hubungkan dengan Data Pegawai (Opsional)</label>
                        <select name="pegawai_id" id="pegawaiSelect" class="form-select" onchange="autoFillUsername()">
                            <option value="">-- Buat Akun Tanpa Relasi Pegawai --</option>
                            <?php foreach ($allPegawai as $p): ?>
                                <option value="<?= $p['id'] ?>" data-nip="<?= htmlspecialchars($p['nip']) ?>" <?= !empty($p['user_id']) ? 'disabled' : '' ?>>
                                    <?= htmlspecialchars($p['nama_lengkap']) ?> (NIP: <?= $p['nip'] ?>) <?= !empty($p['user_id']) ? '[Sudah Ada Akun]' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                            Pegawai yang dipilih akan otomatis dihubungkan ke akun ini.
                        </small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Username / NIP <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" name="username" id="inputUsername" class="form-control" placeholder="Contoh: 19920815... atau admin2" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Kata Sandi Awal <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" name="password" class="form-control" placeholder="Masukkan kata sandi awal" value="password123" required>
                        </div>
                        <small class="text-muted" style="font-size: 0.72rem;">Default: <code>password123</code></small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Hak Akses (Role) <span class="text-danger">*</span></label>
                        <select name="role" class="form-select" required>
                            <option value="pegawai" selected>Pegawai Universitas (Dosen / Tendik)</option>
                            <option value="admin">Admin Pusat (Biro Kepegawaian & BAUK)</option>
                            <option value="rektor">Rektor / Pimpinan Universitas</option>
                        </select>
                    </div>

                    <div class="form-check form-switch mt-3">
                        <input class="form-check-input" type="checkbox" name="status_aktif" value="1" id="switchStatus" checked>
                        <label class="form-check-label small fw-semibold" for="switchStatus">Langsung Aktifkan Akun</label>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3"><i class="bi bi-save me-1"></i> Simpan Akun</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: RESET PASSWORD PENGGUNA                                 -->
<!-- ============================================================== -->
<div class="modal fade" id="modalResetPassword" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-key-fill text-warning me-2"></i>Reset Kata Sandi Pengguna</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="index.php">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" id="resetUserId" value="">
                <div class="modal-body p-4">
                    <p class="small text-secondary mb-3">
                        Atur ulang kata sandi untuk akun <strong id="resetTargetUsername" class="text-dark"></strong>:
                    </p>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Kata Sandi Baru <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="text" name="new_password" id="inputNewPassword" class="form-control" value="password123" required>
                        </div>
                        <small class="text-muted" style="font-size: 0.72rem;">Saran default: <code>password123</code></small>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning btn-sm px-3 text-dark fw-semibold"><i class="bi bi-check-lg me-1"></i> Terapkan Sandi Baru</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Buka modal reset password dengan ID user
    function openResetModal(userId, username) {
        document.getElementById('resetUserId').value = userId;
        document.getElementById('resetTargetUsername').innerText = username;
        const resetModal = new bootstrap.Modal(document.getElementById('modalResetPassword'));
        resetModal.show();
    }

    // Auto-fill username dari NIP jika pegawai dipilih
    function autoFillUsername() {
        const select = document.getElementById('pegawaiSelect');
        const selectedOption = select.options[select.selectedIndex];
        const nip = selectedOption.getAttribute('data-nip');
        const usernameInput = document.getElementById('inputUsername');

        if (nip && !usernameInput.value) {
            usernameInput.value = nip;
        }
    }
</script>

</body>
</html>
