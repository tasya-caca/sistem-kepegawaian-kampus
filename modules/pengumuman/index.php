<?php
/**
 * Modul Papan Pengumuman & Edaran Resmi Kampus
 * Sistem Informasi Kepegawaian Kampus (SIMPEG)
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../auth/auth_helper.php';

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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Papan Informasi & Pengumuman Kampus - SIMPEG</title>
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

        .hero-banner {
            background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
            color: white;
            padding: 1.75rem 2rem;
            border-radius: 16px;
            box-shadow: 0 10px 20px -5px rgba(37, 99, 235, 0.25);
        }

        .notice-card {
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid var(--card-border);
            transition: all 0.2s ease;
        }

        .notice-card:hover {
            border-color: #93c5fd;
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(37, 99, 235, 0.08);
        }

        .notice-card.urgent {
            border-left: 4px solid #ef4444;
        }

        .notice-card.important {
            border-left: 4px solid #f59e0b;
        }

        .notice-card.normal {
            border-left: 4px solid #3b82f6;
        }
    </style>
</head>
<body>

<div class="container py-4" style="max-width: 1100px;">

    <!-- Top Navigation Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
        <div class="d-flex align-items-center gap-3">
            <a href="../../dashboard.php" class="btn btn-outline-secondary rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;" title="Kembali ke Dashboard">
                <i class="bi bi-arrow-left fs-5"></i>
            </a>
            <div>
                <h4 class="fw-bold mb-0 text-dark"><i class="bi bi-megaphone-fill text-primary me-2"></i>Papan Pengumuman & Edaran Kampus</h4>
                <small class="text-muted">Kanal resmi informasi akademik, kepegawaian, dan kebijakan universitas</small>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="../../dashboard.php" class="btn btn-outline-primary btn-sm px-3 py-2 fw-medium">
                <i class="bi bi-house me-1"></i> Dashboard
            </a>
            <?php if ($isManager): ?>
                <button type="button" class="btn btn-primary btn-sm px-3 py-2 fw-medium shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambahPengumuman">
                    <i class="bi bi-plus-circle me-1"></i> Terbitkan Pengumuman
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?= $messageType ?> alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i> <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Filter & Pencarian -->
    <div class="main-card p-3 mb-4">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Cari judul atau isi pengumuman..." value="<?= htmlspecialchars($searchKeyword) ?>">
                </div>
            </div>
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted"><i class="bi bi-funnel"></i></span>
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
                <button type="submit" class="btn btn-primary flex-fill py-2 fw-semibold shadow-sm">
                    <i class="bi bi-filter me-1"></i> Terapkan
                </button>
                <?php if (!empty($filterKategori) || !empty($searchKeyword)): ?>
                    <a href="index.php" class="btn btn-outline-secondary py-2" title="Reset Filter">
                        <i class="bi bi-arrow-repeat"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Daftar Pengumuman -->
    <?php if (empty($daftarPengumuman)): ?>
        <div class="main-card p-5 text-center my-4">
            <div class="icon-box bg-light text-muted mx-auto mb-3" style="width: 64px; height: 64px; font-size: 2rem; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                <i class="bi bi-inbox"></i>
            </div>
            <h5 class="fw-bold mb-1">Belum Ada Pengumuman</h5>
            <p class="text-muted small">Tidak ada pengumuman yang sesuai dengan kriteria pencarian Anda.</p>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($daftarPengumuman as $p): 
                $priorityClass = ($p['prioritas'] === 'Mendesak') ? 'urgent' : (($p['prioritas'] === 'Penting') ? 'important' : 'normal');
                $badgeBg = ($p['prioritas'] === 'Mendesak') ? 'danger' : (($p['prioritas'] === 'Penting') ? 'warning' : 'primary');
            ?>
                <div class="col-12">
                    <div class="notice-card <?= $priorityClass ?> p-3 p-md-4">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-2 mb-2">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                    <span class="badge bg-<?= $badgeBg ?>-subtle text-<?= $badgeBg ?> border border-<?= $badgeBg ?>-subtle px-2 py-1 rounded-pill" style="font-size: 0.7rem;">
                                        <i class="bi bi-flag-fill me-1"></i> <?= $p['prioritas'] ?>
                                    </span>
                                    <span class="badge bg-light text-secondary border px-2 py-1 rounded-pill" style="font-size: 0.7rem;">
                                        <?= htmlspecialchars($p['kategori']) ?>
                                    </span>
                                    <small class="text-muted"><i class="bi bi-calendar3 me-1"></i> <?= date('d M Y', strtotime($p['tanggal_terbit'])) ?></small>
                                </div>
                                <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars($p['judul']) ?></h5>
                                <small class="text-muted d-block"><i class="bi bi-building me-1"></i> Penerbit: <strong><?= htmlspecialchars($p['dibuat_oleh']) ?></strong></small>
                            </div>
                            <?php if ($isManager): ?>
                                <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengumuman ini?');" class="mt-2 mt-md-0">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus Pengumuman">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>

                        <p class="text-secondary small mb-3 mt-2 lh-base">
                            <?= nl2br(htmlspecialchars($p['isi'])) ?>
                        </p>

                        <div class="border-top pt-2 d-flex justify-content-between align-items-center text-muted small">
                            <span><i class="bi bi-check-circle-fill text-success me-1"></i> Resmi Terverifikasi Sistem</span>
                            <span>#EDARAN-<?= sprintf('%04d', $p['id']) ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<!-- Modal Tambah Pengumuman (Admin & Rektor) -->
<?php if ($isManager): ?>
<div class="modal fade" id="modalTambahPengumuman" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" class="modal-content">
            <input type="hidden" name="aksi" value="tambah">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i>Terbitkan Pengumuman Resmi Kampus</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Judul Pengumuman / Edaran <span class="text-danger">*</span></label>
                    <input type="text" name="judul" class="form-control" placeholder="Contoh: Edaran Pelaporan BKD Semester Gasal 2026/2027" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Kategori</label>
                        <select name="kategori" class="form-select">
                            <option value="Kepegawaian">Kepegawaian</option>
                            <option value="Rektorat">Rektorat</option>
                            <option value="Akademik">Akademik</option>
                            <option value="Hari Libur">Hari Libur</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Tingkat Prioritas</label>
                        <select name="prioritas" class="form-select">
                            <option value="Normal">Normal</option>
                            <option value="Penting">Penting</option>
                            <option value="Mendesak">Mendesak</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Tanggal Terbit</label>
                        <input type="date" name="tanggal_terbit" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Pihak Penerbit</label>
                    <input type="text" name="dibuat_oleh" class="form-control" value="<?= $userRole === 'rektor' ? 'Rektorat Universitas' : 'Biro Kepegawaian & BAUK' ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Isi Lengkap Pengumuman <span class="text-danger">*</span></label>
                    <textarea name="isi" class="form-control" rows="5" placeholder="Tuliskan rincian edaran atau pengumuman secara rinci..." required></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold"><i class="bi bi-send me-1"></i> Terbitkan Sekarang</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
