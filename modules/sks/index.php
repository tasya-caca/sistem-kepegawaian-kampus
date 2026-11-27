<?php
require_once __DIR__ . '/sks_handler.php';
require_once __DIR__ . '/../auth/auth_helper.php';

$handler = new SksHandler($pdo);
$message = '';
$messageType = '';

$dosenIdAktif = $_SESSION['pegawai_id'] ?? 1;

// Filter Periode Semester, Tahun Akademik, & Tahap Mengajar
$filterSemester    = $_GET['semester'] ?? 'Gasal';
$filterThnAkademik = $_GET['tahun_akademik'] ?? '2026/2027';
$filterTahap       = $_GET['tahap'] ?? 'Semua';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    if ($_POST['aksi'] === 'tambah') {
        $semester        = $_POST['semester'] ?? 'Gasal';
        $thnAkademik     = $_POST['tahun_akademik'] ?? '2026/2027';
        $kodeMk          = strtoupper(trim($_POST['kode_mk'] ?? ''));
        $namaMk          = trim($_POST['nama_mk'] ?? '');
        $sks             = (int)($_POST['sks'] ?? 1);
        $kelas           = strtoupper(trim($_POST['kelas'] ?? 'A'));
        $periodeMengajar = $_POST['periode_mengajar'] ?? 'Semester Penuh';
        $dosenMitra      = !empty($_POST['dosen_mitra']) ? trim($_POST['dosen_mitra']) : null;
        $statusTahap     = $_POST['status_tahap'] ?? 'Sedang Berjalan';

        $res = $handler->tambahBebanMengajar($dosenIdAktif, $semester, $thnAkademik, $kodeMk, $namaMk, $sks, $kelas, $periodeMengajar, $dosenMitra, $statusTahap);
        $message = $res['message'];
        $messageType = $res['status'];
    } elseif ($_POST['aksi'] === 'hapus') {
        $id = (int)$_POST['id'];
        $res = $handler->hapusBebanMengajar($id, $dosenIdAktif);
        $message = $res['message'];
        $messageType = $res['status'];
    }
}

$dataSks = $handler->getBebanMengajarDosen($dosenIdAktif, $filterThnAkademik, $filterSemester, $filterTahap);
$isOverload = $dataSks['is_overload'] ?? false;
$sksOverload = $dataSks['sks_overload'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beban Mengajar Dosen (SKS) & Honorarium - Sistem Kepegawaian</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1e40af;
            --bg-body: #f8fafc;
            --card-border: #e2e8f0;
        }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-body); color: #0f172a; }
        .main-card { border-radius: 16px; border: 1px solid var(--card-border); background: #ffffff; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.04); }
        .stat-card { border-radius: 14px; border: 1px solid var(--card-border); background: #ffffff; padding: 1.25rem; }
    </style>
</head>
<body>
<div class="container py-4" style="max-width: 1140px;">

    <!-- Header Halaman -->
    <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
        <div class="d-flex align-items-center gap-3">
            <a href="../../dashboard.php" class="btn btn-outline-secondary rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;" title="Kembali ke Dashboard">
                <i class="bi bi-arrow-left fs-5"></i>
            </a>
            <div>
                <h4 class="mb-0 fw-bold text-dark"><i class="bi bi-mortarboard text-primary me-2"></i>Beban Mengajar Dosen (SKS) & Honorarium</h4>
                <small class="text-muted">Pencatatan mata kuliah per semester, validasi ambang batas beban kerja, dan komputasi honor</small>
            </div>
        </div>
        <div>
            <a href="../../dashboard.php" class="btn btn-outline-primary btn-sm px-3 py-2 fw-medium">
                <i class="bi bi-house me-1"></i> Dashboard Pegawai
            </a>
        </div>
    </div>

    <!-- Notifikasi Alert -->
    <?php if ($message): ?>
        <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <div class="d-flex align-items-center">
                <i class="bi bi-<?= $messageType === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?> fs-5 me-2"></i>
                <div><?= htmlspecialchars($message) ?></div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Soft Warning: Peringatan Ambang Batas Maksimal SKS -->
    <?php if ($isOverload): ?>
        <div class="alert alert-warning border-0 shadow-sm mb-4 p-3 d-flex align-items-start gap-3">
            <i class="bi bi-exclamation-triangle-fill fs-3 text-warning-emphasis"></i>
            <div>
                <h6 class="fw-bold mb-1 text-warning-emphasis">Pemberitahuan Beban Mengajar Berlebih (Overload SKS)</h6>
                <p class="mb-1 small text-dark">
                    Total beban mengajar dosen pada semester ini telah mencapai <strong><?= $dataSks['total_sks'] ?> SKS</strong>, melampaui ambang batas standar reguler rekomendasi akademik (maksimal 16 SKS). 
                </p>
                <div class="small text-muted">
                    <i class="bi bi-info-circle me-1"></i>
                    <strong>Ketentuan Sistem:</strong> Sesuai kebijakan tata kelola, penginputan beban tetap <strong>diizinkan dan tidak diblokir</strong>. Seluruh kelebihan <?= $sksOverload ?> SKS tetap tercatat resmi dan honorarium mengajar dihitung penuh.
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Filter Periode Semester, Tahun Akademik, & Tahap Mengajar (Dukungan Team Teaching) -->
    <div class="main-card p-3 mb-4">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-3">
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted"><i class="bi bi-calendar2-range"></i></span>
                    <select name="semester" class="form-select" onchange="this.form.submit()">
                        <option value="Gasal" <?= $filterSemester === 'Gasal' ? 'selected' : '' ?>>Semester Gasal (Aktif)</option>
                        <option value="Genap" <?= $filterSemester === 'Genap' ? 'selected' : '' ?>>Semester Genap</option>
                        <option value="Semua" <?= $filterSemester === 'Semua' ? 'selected' : '' ?>>Semua Semester</option>
                    </select>
                </div>
            </div>
            <div class="col-md-3">
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted"><i class="bi bi-calendar3"></i></span>
                    <select name="tahun_akademik" class="form-select" onchange="this.form.submit()">
                        <option value="2026/2027" <?= $filterThnAkademik === '2026/2027' ? 'selected' : '' ?>>T.A. 2026/2027 (Berjalan)</option>
                        <option value="2025/2026" <?= $filterThnAkademik === '2025/2026' ? 'selected' : '' ?>>T.A. 2025/2026 (Riwayat)</option>
                        <option value="2024/2025" <?= $filterThnAkademik === '2024/2025' ? 'selected' : '' ?>>T.A. 2024/2025 (Riwayat)</option>
                    </select>
                </div>
            </div>
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted"><i class="bi bi-clock-history"></i></span>
                    <select name="tahap" class="form-select" onchange="this.form.submit()">
                        <option value="Semua" <?= $filterTahap === 'Semua' ? 'selected' : '' ?>>Semua Tahap Pembelajaran</option>
                        <option value="Sedang Berjalan" <?= $filterTahap === 'Sedang Berjalan' ? 'selected' : '' ?>>Sedang Berjalan (Aktif Mengajar)</option>
                        <option value="Selesai Mengajar" <?= $filterTahap === 'Selesai Mengajar' ? 'selected' : '' ?>>Selesai Mengajar (Arsip Riwayat Pra-UTS)</option>
                        <option value="Akan Datang" <?= $filterTahap === 'Akan Datang' ? 'selected' : '' ?>>Akan Datang (Pasca-UTS / UAS)</option>
                    </select>
                </div>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill py-2 fw-semibold shadow-sm">
                    <i class="bi bi-filter me-1"></i> Terapkan
                </button>
                <?php if ($filterSemester !== 'Gasal' || $filterThnAkademik !== '2026/2027' || $filterTahap !== 'Semua'): ?>
                    <a href="index.php" class="btn btn-outline-secondary py-2" title="Kembali ke Semester Aktif">
                        <i class="bi bi-arrow-repeat"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Ringkasan Statistik Beban SKS & Honor -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="stat-card d-flex align-items-center gap-3">
                <div class="bg-primary bg-opacity-10 text-primary rounded-3 p-3 fs-3">
                    <i class="bi bi-journal-bookmark-fill"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Total Beban Semester Ini</span>
                    <h3 class="fw-bold mb-0 text-dark"><?= $dataSks['total_sks'] ?? 0 ?> SKS</h3>
                    <small class="<?= $isOverload ? 'text-warning fw-semibold' : 'text-success' ?>">
                        <i class="bi bi-<?= $isOverload ? 'exclamation-triangle' : 'check-circle' ?>"></i>
                        <?= $isOverload ? "Overload (+{$sksOverload} SKS dari batas 16)" : "Beban Ideal (&le; 16 SKS)" ?>
                    </small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card d-flex align-items-center gap-3">
                <div class="bg-success bg-opacity-10 text-success rounded-3 p-3 fs-3">
                    <i class="bi bi-cash-stack"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Estimasi Honor SKS</span>
                    <h3 class="fw-bold mb-0 text-success">Rp <?= number_format($dataSks['total_honor'] ?? 0, 0, ',', '.') ?></h3>
                    <small class="text-muted">Tarif standar: Rp 100.000 / SKS</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card d-flex align-items-center gap-3">
                <div class="bg-info bg-opacity-10 text-info rounded-3 p-3 fs-3">
                    <i class="bi bi-mortarboard-fill"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Jumlah Kelas Diampu</span>
                    <h3 class="fw-bold mb-0 text-dark"><?= count($dataSks['daftar'] ?? []) ?> Kelas</h3>
                    <small class="text-muted">Semester Gasal 2026/2027</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Form Input Beban Mengajar -->
        <div class="col-lg-5">
            <div class="main-card p-4">
                <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                    <i class="bi bi-plus-circle text-primary fs-5"></i>
                    <h5 class="fw-bold mb-0 text-dark">Tambah Beban Mengajar</h5>
                </div>

                <form method="POST">
                    <input type="hidden" name="aksi" value="tambah">

                    <div class="row g-2 mb-3">
                        <div class="col">
                            <label class="form-label small fw-semibold">Semester</label>
                            <select name="semester" class="form-select">
                                <option value="Gasal" <?= ($filterSemester === 'Gasal' || $filterSemester === 'Semua') ? 'selected' : '' ?>>Gasal</option>
                                <option value="Genap" <?= ($filterSemester === 'Genap') ? 'selected' : '' ?>>Genap</option>
                                <option value="Pendek" <?= ($filterSemester === 'Pendek') ? 'selected' : '' ?>>Pendek</option>
                            </select>
                        </div>
                        <div class="col">
                            <label class="form-label small fw-semibold">Tahun Akademik</label>
                            <input type="text" name="tahun_akademik" class="form-control" value="<?= htmlspecialchars($filterThnAkademik !== 'Semua' ? $filterThnAkademik : '2026/2027') ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kode Mata Kuliah</label>
                        <input type="text" name="kode_mk" class="form-control" placeholder="Contoh: SI-204" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Mata Kuliah</label>
                        <input type="text" name="nama_mk" class="form-control" placeholder="Contoh: Manajemen Proyek SI" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col">
                            <label class="form-label small fw-semibold">Jumlah SKS</label>
                            <input type="number" name="sks" class="form-control" min="1" max="6" value="3" required>
                        </div>
                        <div class="col">
                            <label class="form-label small fw-semibold">Kelas</label>
                            <input type="text" name="kelas" class="form-control" placeholder="Contoh: A / 01" required>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Sistem Perkuliahan</label>
                            <select name="periode_mengajar" class="form-select">
                                <option value="Semester Penuh">Semester Penuh (16 Pertemuan)</option>
                                <option value="Pra-UTS (Paruh 1)">Pra-UTS (Paruh 1: Pertemuan 1 - 7)</option>
                                <option value="Pasca-UTS (Paruh 2)">Pasca-UTS (Paruh 2: Pertemuan 9 - 15)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Status Tahap</label>
                            <select name="status_tahap" class="form-select">
                                <option value="Sedang Berjalan">Sedang Berjalan (Aktif)</option>
                                <option value="Selesai Mengajar">Selesai Mengajar (Masuk Riwayat)</option>
                                <option value="Akan Datang">Akan Datang (Pasca-UTS)</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Dosen Mitra Team Teaching <small class="text-muted">(Opsional)</small></label>
                        <input type="text" name="dosen_mitra" class="form-control" placeholder="Contoh: Bambang Wijanarko, S.T., M.T.">
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold shadow-sm">
                        <i class="bi bi-save me-1"></i> Simpan Beban Mengajar
                    </button>
                </form>
            </div>
        </div>

        <!-- Tabel Daftar Mata Kuliah Diampu -->
        <div class="col-lg-7">
            <div class="main-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-table text-primary fs-5"></i>
                        <h5 class="fw-bold mb-0 text-dark">Daftar Mata Kuliah Diampu</h5>
                    </div>
                    <span class="badge bg-light text-dark border small px-2 py-1">T.A. <?= htmlspecialchars($filterThnAkademik) ?></span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Mata Kuliah & Kode</th>
                                <th>Kelas</th>
                                <th>Beban SKS</th>
                                <th>Honor</th>
                                <th class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($dataSks['daftar'])): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">Belum ada mata kuliah yang diinput pada semester ini.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($dataSks['daftar'] as $mk): ?>
                                    <tr>
                                        <td class="ps-3 py-3">
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($mk['nama_mata_kuliah']) ?></div>
                                            <div class="d-flex align-items-center gap-1.5 mt-1 flex-wrap">
                                                <small class="text-muted font-monospace me-1"><?= htmlspecialchars($mk['kode_mata_kuliah']) ?></small>
                                                <?php 
                                                    $periode = $mk['periode_mengajar'] ?? 'Semester Penuh';
                                                    $badgePeriode = (strpos($periode, 'Pra-UTS') !== false) ? 'warning' : ((strpos($periode, 'Pasca-UTS') !== false) ? 'info' : 'primary');
                                                ?>
                                                <span class="badge bg-<?= $badgePeriode ?>-subtle text-<?= $badgePeriode ?> border border-<?= $badgePeriode ?>-subtle" style="font-size: 0.68rem;">
                                                    <?= htmlspecialchars($periode) ?>
                                                </span>
                                                <?php 
                                                    $tahap = $mk['status_tahap'] ?? 'Sedang Berjalan';
                                                    $badgeTahap = ($tahap === 'Sedang Berjalan') ? 'success' : (($tahap === 'Selesai Mengajar') ? 'secondary' : 'light');
                                                ?>
                                                <span class="badge bg-<?= $badgeTahap ?>-subtle text-<?= $badgeTahap ?> border" style="font-size: 0.68rem;">
                                                    <i class="bi bi-circle-fill" style="font-size: 0.35rem;"></i> <?= htmlspecialchars($tahap) ?>
                                                </span>
                                            </div>
                                            <?php if (!empty($mk['dosen_mitra'])): ?>
                                                <small class="text-muted d-block mt-1" style="font-size: 0.73rem;">
                                                    <i class="bi bi-people-fill text-primary me-1"></i>Team Teaching Mitra: <strong><?= htmlspecialchars($mk['dosen_mitra']) ?></strong>
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border px-2 py-1">Kelas <?= htmlspecialchars($mk['kelas']) ?></span>
                                        </td>
                                        <td>
                                            <span class="fw-semibold text-primary"><?= $mk['jumlah_sks'] ?> SKS</span>
                                            <?php if (($mk['proporsi'] ?? 1.0) < 1.0): ?>
                                                <small class="text-muted d-block" style="font-size: 0.7rem;">(Paruh <?= (float)($mk['jumlah_sks'] * 0.5) ?> SKS)</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="text-success fw-medium">Rp <?= number_format($mk['item_honor'] ?? ($mk['jumlah_sks'] * $mk['honor_per_sks']), 0, ',', '.') ?></span>
                                        </td>
                                        <td class="text-end pe-3">
                                            <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus mata kuliah <?= htmlspecialchars($mk['nama_mata_kuliah']) ?> ini?');">
                                                <input type="hidden" name="aksi" value="hapus">
                                                <input type="hidden" name="id" value="<?= $mk['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Mata Kuliah">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                        <tfoot class="table-light border-top">
                            <tr>
                                <th class="ps-3" colspan="2">TOTAL KESELURUHAN</th>
                                <th class="text-primary"><?= $dataSks['total_sks'] ?? 0 ?> SKS</th>
                                <th class="text-success" colspan="2">Rp <?= number_format($dataSks['total_honor'] ?? 0, 0, ',', '.') ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="mt-3 p-3 bg-light rounded-3 border">
                    <small class="text-muted d-block">
                        <i class="bi bi-info-circle text-primary me-1"></i>
                        <strong>Informasi Sinkronisasi Finansial:</strong> Data beban SKS ini terhubung langsung ke modul <em>Kalkulator Gaji & Honorarium</em> untuk merekap total penghasilan dosen secara transparan setiap bulannya.
                    </small>
                </div>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
