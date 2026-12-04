<?php
/**
 * Modul Papan Pengumuman & Edaran Resmi Kampus
 * Sistem Informasi Kepegawaian Kampus (SIMPEG)
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../auth/auth_helper.php';
require_once __DIR__ . '/../auth/admin_layout.php';

$message = '';
$messageType = '';

$userRole = strtolower($_SESSION['role'] ?? 'pegawai');
$isManager = in_array($userRole, ['admin', 'rektor']);
$currentUsername = $_SESSION['username'] ?? 'Pegawai';

// Proses Aksi Tambah / Edit / Hapus Pengumuman (Khusus Admin & Rektor)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $isManager) {
    if ($_POST['aksi'] === 'tambah') {
        $judul    = trim($_POST['judul'] ?? '');
        $isi      = trim($_POST['isi'] ?? '');
        $kategori = $_POST['kategori'] ?? 'Kepegawaian';
        $prioritas= $_POST['prioritas'] ?? 'Normal';
        $tgl      = $_POST['tanggal_terbit'] ?? date('Y-m-d');
        $pembuat  = trim($_POST['dibuat_oleh'] ?? ($userRole === 'rektor' ? 'Rektorat Universitas' : 'Biro Kepegawaian & BAUK'));

        if (!empty($judul) && !empty($isi)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO pengumuman (judul, isi, kategori, prioritas, tanggal_terbit, dibuat_oleh) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$judul, $isi, $kategori, $prioritas, $tgl, $pembuat]);
                catat_audit_log($pdo, 'TAMBAH_PENGUMUMAN', 'Pengumuman', "Menerbitkan pengumuman: $judul");
                $message = "Pengumuman kampus berhasil diterbitkan!";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Gagal menerbitkan pengumuman: " . $e->getMessage();
                $messageType = "danger";
            }
        } else {
            $message = "Judul dan isi pengumuman wajib diisi!";
            $messageType = "warning";
        }
    } elseif ($_POST['aksi'] === 'hapus') {
        $id = (int)$_POST['id'];
        try {
            $stmt = $pdo->prepare("DELETE FROM pengumuman WHERE id = ?");
            $stmt->execute([$id]);
            catat_audit_log($pdo, 'HAPUS_PENGUMUMAN', 'Pengumuman', "Menghapus pengumuman ID: $id");
            $message = "Pengumuman berhasil dihapus.";
            $messageType = "success";
        } catch (Exception $e) {
            $message = "Gagal menghapus: " . $e->getMessage();
            $messageType = "danger";
        }
    }
}

// Filter dan Pencarian
$filterKategori = $_GET['kategori'] ?? '';
$searchKeyword  = trim($_GET['q'] ?? '');

$query = "SELECT * FROM pengumuman WHERE 1=1";
$params = [];

if (!empty($filterKategori)) {
    $query .= " AND kategori = ?";
    $params[] = $filterKategori;
}

if (!empty($searchKeyword)) {
    $query .= " AND (judul LIKE ? OR isi LIKE ? OR dibuat_oleh LIKE ?)";
    $params[] = "%$searchKeyword%";
    $params[] = "%$searchKeyword%";
    $params[] = "%$searchKeyword%";
}

$query .= " ORDER BY (prioritas = 'Mendesak') DESC, (prioritas = 'Penting') DESC, tanggal_terbit DESC, id DESC";

$daftarPengumuman = [];
if ($pdo) {
    try {
        $stmtP = $pdo->prepare($query);
        $stmtP->execute($params);
        $daftarPengumuman = $stmtP->fetchAll();
    } catch (Exception $e) {
        $daftarPengumuman = [];
    }
}

$currentUser = get_logged_in_user();
$breadcrumbs = [
    ['label' => $isManager ? 'Layanan' : 'Dashboard', 'url' => $isManager ? '../pegawai/index.php?tab=dashboard' : '../../dashboard.php'],
    ['label' => 'Pengumuman kampus']
];
render_admin_shell_start('Papan Pengumuman Kampus', $breadcrumbs, 'pengumuman', $currentUser, $searchKeyword);
?>

    <!-- Top Navigation Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h3 class="fw-bold mb-1 text-ink">Papan pengumuman &amp; edaran kampus</h3>
            <small style="color: var(--text-muted);">Kanal resmi informasi akademik, kepegawaian, dan kebijakan universitas</small>
        </div>
        <div class="d-flex gap-2">
            <a href="../../dashboard.php" class="btn btn-outline-purple btn-sm px-3 py-2 fw-medium">
                <i class="bi bi-house me-1"></i> Dashboard
            </a>
            <?php if ($isManager): ?>
                <button type="button" class="btn btn-purple btn-sm px-3 py-2" data-bs-toggle="modal" data-bs-target="#modalTambahPengumuman">
                    <i class="bi bi-plus-lg me-1"></i> Terbitkan Pengumuman
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-purple-<?= $messageType === 'success' ? 'success' : ($messageType === 'warning' ? 'warning' : 'danger') ?> alert-dismissible fade show mb-4" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i> <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Filter & Pencarian -->
    <div class="main-card p-3 mb-4">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Cari judul atau isi pengumuman..." value="<?= htmlspecialchars($searchKeyword) ?>">
                </div>
            </div>
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-funnel"></i></span>
                    <select name="kategori" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua Kategori</option>
                        <option value="Rektorat" <?= $filterKategori === 'Rektorat' ? 'selected' : '' ?>>Rektorat</option>
                        <option value="Akademik" <?= $filterKategori === 'Akademik' ? 'selected' : '' ?>>Akademik</option>
                        <option value="Kepegawaian" <?= $filterKategori === 'Kepegawaian' ? 'selected' : '' ?>>Kepegawaian</option>
                        <option value="Hari Libur" <?= $filterKategori === 'Hari Libur' ? 'selected' : '' ?>>Hari Libur</option>
                    </select>
                </div>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-purple flex-fill py-2">
                    <i class="bi bi-filter me-1"></i> Terapkan
                </button>
                <?php if (!empty($filterKategori) || !empty($searchKeyword)): ?>
                    <a href="index.php" class="btn btn-outline-purple py-2" title="Reset Filter">
                        <i class="bi bi-arrow-repeat"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Daftar Pengumuman -->
    <?php if (empty($daftarPengumuman)): ?>
        <div class="main-card p-5 text-center my-4">
            <div class="icon-box mx-auto mb-3" style="width: 64px; height: 64px; font-size: 2rem; border-radius: 50%; background: #f3e8ff; color: #7e22ce;">
                <i class="bi bi-inbox"></i>
            </div>
            <h5 class="fw-bold mb-1 text-ink">Belum Ada Pengumuman</h5>
            <p class="small" style="color: var(--text-muted);">Tidak ada pengumuman yang sesuai dengan kriteria pencarian Anda.</p>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($daftarPengumuman as $p):
                $priorityClass = ($p['prioritas'] === 'Mendesak') ? 'urgent' : (($p['prioritas'] === 'Penting') ? 'important' : 'normal');
                $pillPrio = ($p['prioritas'] === 'Mendesak') ? 'pill-cat-struktural' : (($p['prioritas'] === 'Penting') ? 'badge badge-terlambat-ringan rounded-pill' : 'pill-cat-fungsional');
            ?>
                <div class="col-12">
                    <div class="notice-card <?= $priorityClass ?> p-3 p-md-4">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-2 mb-2">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                                    <span class="<?= $pillPrio ?>" style="font-size: 0.7rem;">
                                        <i class="bi bi-flag-fill me-1"></i> <?= $p['prioritas'] ?>
                                    </span>
                                    <span class="pill-cat-fungsional" style="font-size: 0.7rem; background: #faf8ff;">
                                        <?= htmlspecialchars($p['kategori']) ?>
                                    </span>
                                    <small style="color: var(--text-muted);"><i class="bi bi-calendar3 me-1"></i> <?= date('d M Y', strtotime($p['tanggal_terbit'])) ?></small>
                                </div>
                                <h5 class="fw-bold text-ink mb-1"><?= htmlspecialchars($p['judul']) ?></h5>
                                <small class="d-block" style="color: var(--text-muted);"><i class="bi bi-building me-1"></i> Penerbit: <strong><?= htmlspecialchars($p['dibuat_oleh']) ?></strong></small>
                            </div>
                            <?php if ($isManager): ?>
                                <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengumuman ini?');" class="mt-2 mt-md-0">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                    <button type="submit" class="btn-icon-ghost danger" title="Hapus Pengumuman">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>

                        <p class="small mb-3 mt-2 lh-base" style="color: var(--text-muted);">
                            <?= nl2br(htmlspecialchars($p['isi'])) ?>
                        </p>

                        <div class="border-top border-purple pt-2 d-flex justify-content-between align-items-center small" style="color: var(--text-muted);">
                            <span><i class="bi bi-check-circle-fill text-emerald me-1"></i> Resmi Terverifikasi Sistem</span>
                            <span class="font-monospace">#EDARAN-<?= sprintf('%04d', $p['id']) ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

<!-- Modal Tambah Pengumuman (Admin & Rektor) -->
<?php if ($isManager): ?>
<div class="modal fade" id="modalTambahPengumuman" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" class="modal-content">
            <input type="hidden" name="aksi" value="tambah">
            <div class="modal-header px-4 py-3">
                <h5 class="modal-title fw-bold text-ink"><i class="bi bi-pencil-square text-lavender me-2"></i>Terbitkan Pengumuman Resmi Kampus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-semibold small text-purple-soft">Judul Pengumuman / Edaran <span class="text-danger">*</span></label>
                    <input type="text" name="judul" class="form-control" placeholder="Contoh: Edaran Pelaporan BKD Semester Gasal 2026/2027" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-purple-soft">Kategori</label>
                        <select name="kategori" class="form-select">
                            <option value="Kepegawaian">Kepegawaian</option>
                            <option value="Rektorat">Rektorat</option>
                            <option value="Akademik">Akademik</option>
                            <option value="Hari Libur">Hari Libur</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-purple-soft">Tingkat Prioritas</label>
                        <select name="prioritas" class="form-select">
                            <option value="Normal">Normal</option>
                            <option value="Penting">Penting</option>
                            <option value="Mendesak">Mendesak</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-purple-soft">Tanggal Terbit</label>
                        <input type="date" name="tanggal_terbit" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small text-purple-soft">Pihak Penerbit</label>
                    <input type="text" name="dibuat_oleh" class="form-control" value="<?= $userRole === 'rektor' ? 'Rektorat Universitas' : 'Biro Kepegawaian & BAUK' ?>">
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold small text-purple-soft">Isi Lengkap Pengumuman <span class="text-danger">*</span></label>
                    <textarea name="isi" class="form-control" rows="5" placeholder="Tuliskan rincian edaran atau pengumuman secara rinci..." required></textarea>
                </div>
            </div>
            <div class="modal-footer px-4 py-3">
                <button type="button" class="btn btn-outline-purple btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-purple btn-sm px-4"><i class="bi bi-send me-1"></i> Terbitkan Sekarang</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php render_admin_shell_end(); ?>
</body>
</html>
