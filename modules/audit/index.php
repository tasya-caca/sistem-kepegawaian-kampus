<?php
/**
 * Modul Audit Trail & Log Keamanan Forensik
 * Sistem Informasi Kepegawaian Kampus (SIMPEG)
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../auth/auth_helper.php';

// Hak Akses Khusus: Hanya Admin dan Rektor
$userRole = strtolower($_SESSION['role'] ?? '');
if (!in_array($userRole, ['admin', 'rektor'])) {
    header("Location: ../../dashboard.php");
    exit;
}

$filterModul = $_GET['modul'] ?? '';
$searchQuery = trim($_GET['q'] ?? '');

$query = "SELECT * FROM audit_logs WHERE 1=1";
$params = [];

if (!empty($filterModul)) {
    $query .= " AND modul = ?";
    $params[] = $filterModul;
}

if (!empty($searchQuery)) {
    $query .= " AND (aksi LIKE ? OR rincian LIKE ? OR username LIKE ? OR ip_address LIKE ?)";
    $params[] = "%$searchQuery%";
    $params[] = "%$searchQuery%";
    $params[] = "%$searchQuery%";
    $params[] = "%$searchQuery%";
}

$query .= " ORDER BY id DESC LIMIT 100";

$logs = [];
if ($pdo) {
    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $logs = $stmt->fetchAll();
    } catch (Exception $e) {
        $logs = [];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Trail & Jejak Keamanan Sistem - SIMPEG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #1e3a8a;
            --primary-light: #2563eb;
            --bg-body: #f8fafc;
            --card-border: #e2e8f0;
            --text-dark: #0f172a;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-dark);
        }

        .main-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid var(--card-border);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.04);
            overflow: hidden;
        }

        .table-custom tbody tr:hover {
            background-color: #f8fafc;
        }
    </style>
</head>
<body>

<div class="container py-4" style="max-width: 1140px;">

    <!-- Top Navigation Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
        <div class="d-flex align-items-center gap-3">
            <a href="../../dashboard.php" class="btn btn-outline-secondary rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;" title="Kembali ke Dashboard">
                <i class="bi bi-arrow-left fs-5"></i>
            </a>
            <div>
                <h4 class="fw-bold mb-0 text-dark"><i class="bi bi-shield-shaded text-danger me-2"></i>Audit Trail & Jejak Forensik Keamanan</h4>
                <small class="text-muted">Rekam jejak transparansi manipulasi data, perubahan gaji, dan aktivitas otorisasi sistem</small>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="../../dashboard.php" class="btn btn-outline-primary btn-sm px-3 py-2 fw-medium">
                <i class="bi bi-house me-1"></i> Dashboard
            </a>
            <button onclick="window.print()" class="btn btn-outline-secondary btn-sm px-3 py-2 fw-medium">
                <i class="bi bi-printer me-1"></i> Cetak Log
            </button>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="main-card p-3 mb-4">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Cari user, aksi, rincian, atau IP..." value="<?= htmlspecialchars($searchQuery) ?>">
                </div>
            </div>
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted"><i class="bi bi-folder2"></i></span>
                    <select name="modul" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua Modul</option>
                        <option value="Pegawai" <?= $filterModul === 'Pegawai' ? 'selected' : '' ?>>Pegawai</option>
                        <option value="Presensi" <?= $filterModul === 'Presensi' ? 'selected' : '' ?>>Presensi</option>
                        <option value="Izin" <?= $filterModul === 'Izin' ? 'selected' : '' ?>>Izin / Cuti</option>
                        <option value="Surat Tugas" <?= $filterModul === 'Surat Tugas' ? 'selected' : '' ?>>Surat Tugas</option>
                        <option value="Pengumuman" <?= $filterModul === 'Pengumuman' ? 'selected' : '' ?>>Pengumuman</option>
                        <option value="Auth" <?= $filterModul === 'Auth' ? 'selected' : '' ?>>Autentikasi</option>
                    </select>
                </div>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill py-2 fw-semibold shadow-sm">
                    <i class="bi bi-filter me-1"></i> Saring Log
                </button>
                <?php if (!empty($filterModul) || !empty($searchQuery)): ?>
                    <a href="index.php" class="btn btn-outline-secondary py-2" title="Reset Filter">
                        <i class="bi bi-arrow-repeat"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Tabel Audit Log -->
    <div class="main-card mb-4">
        <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
            <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-journal-code text-primary me-2"></i>Log Aktivitas Terbaru (Maks. 100 Rekaman)</h6>
            <span class="badge bg-success-subtle text-success border border-success-subtle">
                <i class="bi bi-shield-check me-1"></i> Audit Real-Time Aktif
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-custom table-sm align-middle mb-0 font-monospace" style="font-size: 0.85rem;">
                <thead class="table-light text-muted small font-sans-serif">
                    <tr>
                        <th class="ps-4 py-3" style="width: 18%;">WAKTU & TANGGAL</th>
                        <th style="width: 14%;">PENGGUNA</th>
                        <th style="width: 15%;">AKSI & MODUL</th>
                        <th style="width: 40%;">RINCIAN AKTIVITAS</th>
                        <th class="pe-4" style="width: 13%;">ALAMAT IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                Belum ada catatan log aktivitas yang cocok dengan filter.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td class="ps-4 py-2.5 text-muted">
                                    <i class="bi bi-clock me-1"></i> <?= $log['created_at'] ?>
                                </td>
                                <td>
                                    <span class="fw-bold text-dark"><?= htmlspecialchars($log['username']) ?></span>
                                    <small class="text-muted d-block font-sans-serif" style="font-size: 0.72rem;">ID: #<?= $log['user_id'] ?? 'SYS' ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                        <?= htmlspecialchars($log['modul']) ?>
                                    </span>
                                    <small class="d-block text-secondary mt-0.5"><?= htmlspecialchars($log['aksi']) ?></small>
                                </td>
                                <td class="text-dark lh-sm">
                                    <?= htmlspecialchars($log['rincian']) ?>
                                </td>
                                <td class="pe-4 text-muted">
                                    <?= htmlspecialchars($log['ip_address']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
