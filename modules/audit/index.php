<?php
/**
 * Modul Audit Trail & Log Keamanan Forensik
 * Sistem Informasi Kepegawaian Kampus (SIMPEG)
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../auth/auth_helper.php';
require_once __DIR__ . '/../auth/admin_layout.php';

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

$currentUser = get_logged_in_user();
$breadcrumbs = [
    ['label' => 'Administrasi', 'url' => get_role_dashboard_url()],
    ['label' => 'Audit trail']
];
render_admin_shell_start('Audit Trail & Log Keamanan', $breadcrumbs, 'audit', $currentUser);
?>

    <!-- Top Navigation Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 no-print">
        <div>
            <h3 class="fw-bold mb-1 text-ink">Audit trail &amp; jejak forensik keamanan</h3>
            <small style="color: var(--text-muted);">Rekam jejak transparansi manipulasi data, perubahan gaji, dan aktivitas otorisasi sistem</small>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= htmlspecialchars(get_role_dashboard_url()) ?>" class="btn btn-outline-purple btn-sm px-3 py-2 fw-medium">
                <i class="bi bi-house me-1"></i> Dashboard
            </a>
            <button onclick="window.print()" class="btn btn-purple btn-sm px-3 py-2">
                <i class="bi bi-printer me-1"></i> Cetak Log
            </button>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="main-card p-3 mb-4 no-print">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Cari user, aksi, rincian, atau IP..." value="<?= htmlspecialchars($searchQuery) ?>">
                </div>
            </div>
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-folder2"></i></span>
                    <select name="modul" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua Modul</option>
                        <option value="Pegawai" <?= $filterModul === 'Pegawai' ? 'selected' : '' ?>>Pegawai</option>
                        <option value="Users" <?= $filterModul === 'Users' ? 'selected' : '' ?>>Users &amp; Hak Akses</option>
                        <option value="Presensi" <?= $filterModul === 'Presensi' ? 'selected' : '' ?>>Presensi</option>
                        <option value="Izin" <?= $filterModul === 'Izin' ? 'selected' : '' ?>>Izin / Cuti</option>
                        <option value="Surat Tugas" <?= $filterModul === 'Surat Tugas' ? 'selected' : '' ?>>Surat Tugas</option>
                        <option value="Pengumuman" <?= $filterModul === 'Pengumuman' ? 'selected' : '' ?>>Pengumuman</option>
                        <option value="Auth" <?= $filterModul === 'Auth' ? 'selected' : '' ?>>Autentikasi</option>
                    </select>
                </div>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-purple flex-fill py-2">
                    <i class="bi bi-filter me-1"></i> Saring Log
                </button>
                <?php if (!empty($filterModul) || !empty($searchQuery)): ?>
                    <a href="index.php" class="btn btn-outline-purple py-2" title="Reset Filter">
                        <i class="bi bi-arrow-repeat"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Tabel Audit Log -->
    <div class="main-card overflow-hidden mb-4">
        <div class="p-3 px-4 border-bottom border-purple d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0 text-ink"><i class="bi bi-journal-code text-lavender me-2"></i>Log Aktivitas Terbaru (Maks. 100 Rekaman)</h6>
            <span class="pill-cat-staf"><i class="bi bi-shield-check me-1"></i>Audit Real-Time Aktif</span>
        </div>

        <div class="table-responsive">
            <table class="table table-purple table-hover table-sm align-middle font-monospace" style="font-size: 0.84rem;">
                <thead>
                    <tr>
                        <th class="ps-4 py-3" style="width: 18%;">Waktu &amp; tanggal</th>
                        <th style="width: 14%;">Pengguna</th>
                        <th style="width: 16%;">Aksi &amp; modul</th>
                        <th style="width: 39%;">Rincian aktivitas</th>
                        <th class="pe-4" style="width: 13%;">Alamat IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-5" style="color: var(--text-muted);">
                                Belum ada catatan log aktivitas yang cocok dengan filter.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td class="ps-4 py-2" style="color: var(--text-muted);">
                                    <i class="bi bi-clock me-1"></i> <?= $log['created_at'] ?>
                                </td>
                                <td>
                                    <span class="fw-bold text-ink"><?= htmlspecialchars($log['username']) ?></span>
                                    <small class="d-block" style="font-size: 0.72rem; color: var(--text-muted);">ID: #<?= $log['user_id'] ?? 'SYS' ?></small>
                                </td>
                                <td>
                                    <span class="pill-cat-fungsional" style="font-size: 0.7rem;"><?= htmlspecialchars($log['modul']) ?></span>
                                    <small class="d-block mt-1" style="color: var(--text-muted);"><?= htmlspecialchars($log['aksi']) ?></small>
                                </td>
                                <td class="text-ink lh-sm">
                                    <?= htmlspecialchars($log['rincian']) ?>
                                </td>
                                <td class="pe-4" style="color: var(--text-muted);">
                                    <?= htmlspecialchars($log['ip_address']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php render_admin_shell_end(); ?>
</body>
</html>
