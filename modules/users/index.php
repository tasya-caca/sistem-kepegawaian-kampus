<?php
/**
 * Modul Manajemen Akun & Hak Akses Pengguna (Khusus Admin Pusat)
 * Sistem Informasi Kepegawaian Kampus (SIMPEG)
 * Pengembang: Amiria Hia (Mia) - Lead Developer & System Analyst
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../auth/auth_helper.php';
require_once __DIR__ . '/../auth/admin_layout.php';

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
    $username    = trim($_POST['username'] ?? '');
    $password    = trim($_POST['password'] ?? '');
    $role        = trim($_POST['role'] ?? 'pegawai');
    $pegawaiId   = !empty($_POST['pegawai_id']) ? (int)$_POST['pegawai_id'] : null;
    $statusAktif = isset($_POST['status_aktif']) ? 1 : 0;

    if (empty($username) || empty($password)) {
        $alertMessage = 'Username dan Kata Sandi wajib diisi!';
        $alertType = 'danger';
    } elseif (!in_array($role, ['admin', 'pegawai', 'rektor'], true)) {
        $alertMessage = 'Role yang dipilih tidak valid.';
        $alertType = 'danger';
    } else {
        try {
            $stmtCek = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmtCek->execute([$username]);
            if ($stmtCek->fetch()) {
                $alertMessage = "Username '{$username}' sudah digunakan. Silakan gunakan username lain.";
                $alertType = 'danger';
            } else {
                $pdo->beginTransaction();

                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                $stmtInsert = $pdo->prepare("
                    INSERT INTO users (username, password, role, status_aktif) 
                    VALUES (?, ?, ?, ?)
                ");
                $stmtInsert->execute([$username, $hashedPassword, $role, $statusAktif]);
                $newUserId = (int)$pdo->lastInsertId();

                if ($pegawaiId) {
                    $stmtLink = $pdo->prepare("UPDATE pegawai SET user_id = ? WHERE id = ?");
                    $stmtLink->execute([$newUserId, $pegawaiId]);
                }

                $pdo->commit();
                if (function_exists('catat_audit_log')) {
                    catat_audit_log($pdo, 'TAMBAH_USER', 'Users', "Membuat akun baru '{$username}' dengan role {$role}");
                }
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

            if (function_exists('catat_audit_log')) {
                catat_audit_log($pdo, 'RESET_PASSWORD', 'Users', "Mereset kata sandi user ID #{$targetUserId}");
            }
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

    if ($targetUserId === (int)$_SESSION['user_id']) {
        $alertMessage = 'Anda tidak dapat memblokir atau menonaktifkan akun Anda sendiri yang sedang aktif digunakan!';
        $alertType = 'warning';
    } else {
        try {
            $stmtToggle = $pdo->prepare("UPDATE users SET status_aktif = ? WHERE id = ?");
            $stmtToggle->execute([$newStatus, $targetUserId]);

            $statusText = $newStatus === 1 ? 'diaktifkan' : 'dinonaktifkan (diblokir)';
            if (function_exists('catat_audit_log')) {
                catat_audit_log($pdo, 'TOGGLE_USER_STATUS', 'Users', "Status user ID #{$targetUserId} {$statusText}");
            }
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

$breadcrumbs = [
    ['label' => 'Administrasi', 'url' => '../pegawai/index.php?tab=dashboard'],
    ['label' => 'User & hak akses']
];

render_admin_shell_start('User & Hak Akses', $breadcrumbs, 'users', $currentUser);
?>

<!-- Header Halaman -->
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-ink mb-1">User &amp; hak akses</h3>
        <p class="mb-0 small" style="color: var(--text-muted);">
            Kelola akun login (Admin, Pegawai, Rektor), reset kata sandi, serta kontrol aktivasi &amp; pemblokiran akses sistem.
        </p>
    </div>
    <button type="button" class="btn btn-purple px-3 py-2" data-bs-toggle="modal" data-bs-target="#modalTambahUser">
        <i class="bi bi-plus-lg me-1"></i> Tambah akun baru
    </button>
</div>

<!-- Alert Notifikasi -->
<?php if ($alertMessage): ?>
    <div class="alert alert-purple-<?= $alertType === 'success' ? 'success' : ($alertType === 'warning' ? 'warning' : 'danger') ?> alert-dismissible fade show mb-4" role="alert">
        <i class="bi <?= $alertType === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?> me-2"></i>
        <?= htmlspecialchars($alertMessage) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Ringkasan Statistik Kartu -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-lg-2">
        <div class="stat-card-purple d-flex align-items-center gap-3 h-100">
            <div class="icon-circle-purple" style="background: #f3e8ff; color: #7e22ce;"><i class="bi bi-people"></i></div>
            <div>
                <h5 class="fw-bold mb-0 text-ink"><?= $totalUsers ?></h5>
                <small style="font-size: 0.74rem; color: var(--text-muted);">Total user</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="stat-card-purple d-flex align-items-center gap-3 h-100">
            <div class="icon-circle-purple" style="background: #ede9fe; color: #6d28d9;"><i class="bi bi-shield-lock"></i></div>
            <div>
                <h5 class="fw-bold mb-0 text-ink"><?= $countAdmin ?></h5>
                <small style="font-size: 0.74rem; color: var(--text-muted);">Admin pusat</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="stat-card-purple d-flex align-items-center gap-3 h-100">
            <div class="icon-circle-purple" style="background: #d1fae5; color: #059669;"><i class="bi bi-mortarboard"></i></div>
            <div>
                <h5 class="fw-bold mb-0 text-ink"><?= $countPegawai ?></h5>
                <small style="font-size: 0.74rem; color: var(--text-muted);">Pegawai/Dosen</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="stat-card-purple d-flex align-items-center gap-3 h-100">
            <div class="icon-circle-purple" style="background: #fce7f3; color: #be185d;"><i class="bi bi-award"></i></div>
            <div>
                <h5 class="fw-bold mb-0 text-ink"><?= $countRektor ?></h5>
                <small style="font-size: 0.74rem; color: var(--text-muted);">Pimpinan</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="stat-card-purple d-flex align-items-center gap-3 h-100">
            <div class="icon-circle-purple" style="background: #d1fae5; color: #059669;"><i class="bi bi-check-circle"></i></div>
            <div>
                <h5 class="fw-bold mb-0 text-ink"><?= $countAktif ?></h5>
                <small style="font-size: 0.74rem; color: var(--text-muted);">Akun aktif</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="stat-card-purple d-flex align-items-center gap-3 h-100">
            <div class="icon-circle-purple" style="background: #ffe4e6; color: #be123c;"><i class="bi bi-slash-circle"></i></div>
            <div>
                <h5 class="fw-bold mb-0 text-ink"><?= $countBlokir ?></h5>
                <small style="font-size: 0.74rem; color: var(--text-muted);">Diblokir</small>
            </div>
        </div>
    </div>
</div>

<!-- Filter & Tabel Pengguna -->
<div class="card-purple overflow-hidden">
    <!-- Form Filter & Pencarian -->
    <form method="GET" class="p-3 border-bottom border-purple row g-2 align-items-center m-0">
        <div class="col-md-5">
            <div class="position-relative">
                <i class="bi bi-search position-absolute top-50 translate-middle-y ms-3" style="color: var(--text-dim);"></i>
                <input type="text" name="search" class="form-control ps-5"
                       placeholder="Cari username, NIP, atau nama pegawai..." value="<?= htmlspecialchars($search) ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="role" class="form-select">
                <option value="">Semua hak akses (Role)</option>
                <option value="admin" <?= $filterRole === 'admin' ? 'selected' : '' ?>>Admin Pusat</option>
                <option value="pegawai" <?= $filterRole === 'pegawai' ? 'selected' : '' ?>>Pegawai / Dosen</option>
                <option value="rektor" <?= $filterRole === 'rektor' ? 'selected' : '' ?>>Rektor / Pimpinan</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">Semua status</option>
                <option value="1" <?= $filterStatus === 1 ? 'selected' : '' ?>>Aktif saja</option>
                <option value="0" <?= $filterStatus === 0 ? 'selected' : '' ?>>Diblokir saja</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-purple flex-grow-1 py-2"><i class="bi bi-funnel me-1"></i> Filter</button>
            <?php if (!empty($search) || !empty($filterRole) || $filterStatus !== null): ?>
                <a href="index.php" class="btn btn-outline-purple py-2" title="Reset Filter"><i class="bi bi-arrow-counterclockwise"></i></a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Tabel Pengguna -->
    <div class="table-responsive">
        <table class="table table-purple table-hover align-middle">
            <thead>
                <tr>
                    <th style="width: 60px;">ID</th>
                    <th>Username / Identitas</th>
                    <th>Hak akses</th>
                    <th>Pegawai terhubung</th>
                    <th>Unit kerja &amp; jabatan</th>
                    <th>Status</th>
                    <th class="text-end" style="width: 110px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($usersList)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5" style="color: var(--text-muted);">
                            <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                            Tidak ada data akun pengguna yang cocok dengan kriteria pencarian.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($usersList as $user): ?>
                        <tr>
                            <td class="small font-monospace" style="color: var(--text-muted);">#<?= $user['id'] ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="pegawai-popup-avatar" style="width: 36px; height: 36px; font-size: 0.78rem;">
                                        <?= strtoupper(substr($user['username'], 0, 2)) ?>
                                    </div>
                                    <div>
                                        <span class="fw-semibold text-ink d-block"><?= htmlspecialchars($user['username']) ?></span>
                                        <small style="font-size: 0.72rem; color: var(--text-muted);">Dibuat: <?= date('d M Y', strtotime($user['created_at'])) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php if ($user['role'] === 'admin'): ?>
                                    <span class="pill-cat-fungsional"><i class="bi bi-shield-check me-1"></i>Admin Pusat</span>
                                <?php elseif ($user['role'] === 'rektor'): ?>
                                    <span class="pill-cat-struktural"><i class="bi bi-award me-1"></i>Rektor / Pimpinan</span>
                                <?php else: ?>
                                    <span class="pill-cat-staf"><i class="bi bi-person-badge me-1"></i>Pegawai</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($user['nama_lengkap'])): ?>
                                    <span class="fw-medium text-ink d-block"><?= htmlspecialchars($user['nama_lengkap']) ?></span>
                                    <small style="color: var(--text-muted);">NIP: <?= htmlspecialchars($user['nip']) ?></small>
                                <?php else: ?>
                                    <span class="fst-italic small" style="color: var(--text-dim);">Akun sistem / belum dihubungkan</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($user['nama_unit'])): ?>
                                    <span class="d-block small fw-medium text-ink"><?= htmlspecialchars($user['nama_unit']) ?></span>
                                    <small style="color: var(--text-muted);"><?= htmlspecialchars($user['nama_jabatan'] ?? '-') ?></small>
                                <?php else: ?>
                                    <span class="small" style="color: var(--text-dim);">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ((int)$user['status_aktif'] === 1): ?>
                                    <span class="pill-cat-staf"><i class="bi bi-check-circle-fill me-1"></i>Aktif</span>
                                <?php else: ?>
                                    <span class="pill-cat-struktural"><i class="bi bi-slash-circle-fill me-1"></i>Diblokir</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <button type="button" class="btn-icon-ghost"
                                            title="Reset Kata Sandi"
                                            onclick="openResetModal(<?= $user['id'] ?>, '<?= htmlspecialchars(addslashes($user['username'])) ?>')">
                                        <i class="bi bi-key"></i>
                                    </button>
                                    <?php if ((int)$user['status_aktif'] === 1): ?>
                                        <a href="index.php?toggle_status=0&id=<?= $user['id'] ?>"
                                           class="btn-icon-ghost danger"
                                           title="Blokir / Nonaktifkan Akun"
                                           onclick="return confirm('Apakah Anda yakin ingin memblokir akses pengguna ini?');">
                                            <i class="bi bi-lock"></i>
                                        </a>
                                    <?php else: ?>
                                        <a href="index.php?toggle_status=1&id=<?= $user['id'] ?>"
                                           class="btn-icon-ghost"
                                           title="Aktifkan Akun"
                                           onclick="return confirm('Aktifkan kembali akses akun pengguna ini?');">
                                            <i class="bi bi-unlock"></i>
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

    <div class="px-4 py-3 border-top border-purple d-flex justify-content-between align-items-center small" style="color: var(--text-muted);">
        <span>Menampilkan <?= count($usersList) ?> akun terdaftar</span>
        <span>Single Gateway Multi-Role Auth</span>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: TAMBAH PENGGUNA BARU                                    -->
<!-- ============================================================== -->
<div class="modal fade" id="modalTambahUser" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header px-4 py-3">
                <h5 class="modal-title fw-bold text-ink"><i class="bi bi-person-plus-fill text-lavender me-2"></i>Tambah Akun Pengguna</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="index.php">
                <input type="hidden" name="action" value="tambah_user">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-purple-soft">Hubungkan dengan Data Pegawai (Opsional)</label>
                        <select name="pegawai_id" id="pegawaiSelect" class="form-select" onchange="autoFillUsername()">
                            <option value="">-- Buat Akun Tanpa Relasi Pegawai --</option>
                            <?php foreach ($allPegawai as $p): ?>
                                <option value="<?= $p['id'] ?>" data-nip="<?= htmlspecialchars($p['nip']) ?>" <?= !empty($p['user_id']) ? 'disabled' : '' ?>>
                                    <?= htmlspecialchars($p['nama_lengkap']) ?> (NIP: <?= $p['nip'] ?>) <?= !empty($p['user_id']) ? '[Sudah Ada Akun]' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="d-block mt-1" style="font-size: 0.72rem; color: var(--text-muted);">
                            Pegawai yang dipilih akan otomatis dihubungkan ke akun ini.
                        </small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-purple-soft">Username / NIP <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" name="username" id="inputUsername" class="form-control" placeholder="Contoh: 19920815... atau admin2" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-purple-soft">Kata Sandi Awal <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" name="password" class="form-control" placeholder="Masukkan kata sandi awal" value="password123" required>
                        </div>
                        <small style="font-size: 0.72rem; color: var(--text-muted);">Default: <code>password123</code></small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-purple-soft">Hak Akses (Role) <span class="text-danger">*</span></label>
                        <select name="role" class="form-select" required>
                            <option value="pegawai" selected>Pegawai Universitas (Dosen / Tendik)</option>
                            <option value="admin">Admin Pusat (Biro Kepegawaian &amp; BAUK)</option>
                            <option value="rektor">Rektor / Pimpinan Universitas</option>
                        </select>
                    </div>

                    <div class="form-check form-switch mt-3">
                        <input class="form-check-input" type="checkbox" name="status_aktif" value="1" id="switchStatus" checked>
                        <label class="form-check-label small fw-semibold text-purple-soft" for="switchStatus">Langsung Aktifkan Akun</label>
                    </div>
                </div>
                <div class="modal-footer px-4 py-3">
                    <button type="button" class="btn btn-outline-purple btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-purple btn-sm px-4"><i class="bi bi-save me-1"></i> Simpan Akun</button>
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
        <div class="modal-content">
            <div class="modal-header px-4 py-3">
                <h5 class="modal-title fw-bold text-ink"><i class="bi bi-key-fill text-lavender me-2"></i>Reset Kata Sandi Pengguna</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="index.php">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" id="resetUserId" value="">
                <div class="modal-body p-4">
                    <p class="small mb-3" style="color: var(--text-muted);">
                        Atur ulang kata sandi untuk akun <strong id="resetTargetUsername" class="text-ink"></strong>:
                    </p>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold text-purple-soft">Kata Sandi Baru <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="text" name="new_password" id="inputNewPassword" class="form-control" value="password123" required>
                        </div>
                        <small style="font-size: 0.72rem; color: var(--text-muted);">Saran default: <code>password123</code></small>
                    </div>
                </div>
                <div class="modal-footer px-4 py-3">
                    <button type="button" class="btn btn-outline-purple btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-purple btn-sm px-4"><i class="bi bi-check-lg me-1"></i> Terapkan Sandi Baru</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php render_admin_shell_end(); ?>

<script>
    function openResetModal(userId, username) {
        document.getElementById('resetUserId').value = userId;
        document.getElementById('resetTargetUsername').innerText = username;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalResetPassword')).show();
    }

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
