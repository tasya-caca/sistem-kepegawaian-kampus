<?php
require_once __DIR__ . '/sks_handler.php';
require_once __DIR__ . '/../auth/auth_helper.php';
require_once __DIR__ . '/../auth/admin_layout.php';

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

$currentUser = get_logged_in_user();
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => '../../dashboard.php'],
    ['label' => 'Beban SKS dosen']
];
render_admin_shell_start('Beban Mengajar Dosen (SKS) & Honorarium', $breadcrumbs, 'sks', $currentUser);
?>

    <!-- Header Halaman -->
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h3 class="mb-1 fw-bold text-ink">Beban mengajar dosen (SKS) &amp; honorarium</h3>
            <small style="color: var(--text-muted);">Pencatatan mata kuliah per semester, validasi ambang batas beban kerja, dan komputasi honor</small>
        </div>
        <a href="../../dashboard.php" class="btn btn-outline-purple btn-sm px-3 py-2 fw-medium">
            <i class="bi bi-house me-1"></i> Dashboard saya
        </a>
    </div>

    <!-- Notifikasi Alert -->
    <?php if ($message): ?>
        <div class="alert alert-purple-<?= $messageType === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show mb-4" role="alert">
            <i class="bi bi-<?= $messageType === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?> me-2"></i>
            <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Soft Warning: Peringatan Ambang Batas Maksimal SKS -->
    <?php if ($isOverload): ?>
        <div class="alert alert-purple-warning mb-4 p-3 d-flex align-items-start gap-3">
            <i class="bi bi-exclamation-triangle-fill fs-3"></i>
            <div>
                <h6 class="fw-bold mb-1">Pemberitahuan Beban Mengajar Berlebih (Overload SKS)</h6>
                <p class="mb-1 small">
                    Total beban mengajar dosen pada semester ini telah mencapai <strong><?= $dataSks['total_sks'] ?> SKS</strong>, melampaui ambang batas standar reguler (maksimal 16 SKS).
                </p>
                <div class="small">
                    <i class="bi bi-info-circle me-1"></i>
                    Penginputan beban tetap <strong>diizinkan</strong> dan kelebihan <?= $sksOverload ?> SKS tetap dihitung penuh.
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Filter Periode Semester, Tahun Akademik, & Tahap Mengajar -->
    <div class="main-card p-3 mb-4">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-3">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-calendar2-range"></i></span>
                    <select name="semester" class="form-select" onchange="this.form.submit()">
                        <option value="Gasal" <?= $filterSemester === 'Gasal' ? 'selected' : '' ?>>Semester Gasal (Aktif)</option>
                        <option value="Genap" <?= $filterSemester === 'Genap' ? 'selected' : '' ?>>Semester Genap</option>
                        <option value="Semua" <?= $filterSemester === 'Semua' ? 'selected' : '' ?>>Semua Semester</option>
                    </select>
                </div>
            </div>
            <div class="col-md-3">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-calendar3"></i></span>
                    <select name="tahun_akademik" class="form-select" onchange="this.form.submit()">
                        <option value="2026/2027" <?= $filterThnAkademik === '2026/2027' ? 'selected' : '' ?>>T.A. 2026/2027 (Berjalan)</option>
                        <option value="2025/2026" <?= $filterThnAkademik === '2025/2026' ? 'selected' : '' ?>>T.A. 2025/2026 (Riwayat)</option>
                        <option value="2024/2025" <?= $filterThnAkademik === '2024/2025' ? 'selected' : '' ?>>T.A. 2024/2025 (Riwayat)</option>
                    </select>
                </div>
            </div>
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-clock-history"></i></span>
                    <select name="tahap" class="form-select" onchange="this.form.submit()">
                        <option value="Semua" <?= $filterTahap === 'Semua' ? 'selected' : '' ?>>Semua Tahap Pembelajaran</option>
                        <option value="Sedang Berjalan" <?= $filterTahap === 'Sedang Berjalan' ? 'selected' : '' ?>>Sedang Berjalan (Aktif Mengajar)</option>
                        <option value="Selesai Mengajar" <?= $filterTahap === 'Selesai Mengajar' ? 'selected' : '' ?>>Selesai Mengajar (Arsip Pra-UTS)</option>
                        <option value="Akan Datang" <?= $filterTahap === 'Akan Datang' ? 'selected' : '' ?>>Akan Datang (Pasca-UTS / UAS)</option>
                    </select>
                </div>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-purple flex-fill py-2">
                    <i class="bi bi-filter me-1"></i> Terapkan
                </button>
                <?php if ($filterSemester !== 'Gasal' || $filterThnAkademik !== '2026/2027' || $filterTahap !== 'Semua'): ?>
                    <a href="index.php" class="btn btn-outline-purple py-2" title="Reset Filter">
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
                <div class="icon-circle" style="background: #f3e8ff; color: #7e22ce;">
                    <i class="bi bi-journal-bookmark-fill"></i>
                </div>
                <div>
                    <span class="small d-block" style="color: var(--text-muted);">Total Beban Semester Ini</span>
                    <h3 class="fw-bold mb-0 text-ink"><?= $dataSks['total_sks'] ?? 0 ?> SKS</h3>
                    <small class="<?= $isOverload ? 'text-warning fw-semibold' : 'text-emerald' ?>">
                        <i class="bi bi-<?= $isOverload ? 'exclamation-triangle' : 'check-circle' ?>"></i>
                        <?= $isOverload ? "Overload (+{$sksOverload} SKS)" : "Beban Ideal (&le; 16 SKS)" ?>
                    </small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card d-flex align-items-center gap-3">
                <div class="icon-circle" style="background: #d1fae5; color: #059669;">
                    <i class="bi bi-cash-stack"></i>
                </div>
                <div>
                    <span class="small d-block" style="color: var(--text-muted);">Estimasi Honor SKS</span>
                    <h3 class="fw-bold mb-0 text-emerald">Rp <?= number_format($dataSks['total_honor'] ?? 0, 0, ',', '.') ?></h3>
                    <small style="color: var(--text-muted);">Tarif standar: Rp 100.000 / SKS</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card d-flex align-items-center gap-3">
                <div class="icon-circle" style="background: #fce7f3; color: #be185d;">
                    <i class="bi bi-mortarboard-fill"></i>
                </div>
                <div>
                    <span class="small d-block" style="color: var(--text-muted);">Jumlah Kelas Diampu</span>
                    <h3 class="fw-bold mb-0 text-ink"><?= count($dataSks['daftar'] ?? []) ?> Kelas</h3>
                    <small style="color: var(--text-muted);">Semester <?= htmlspecialchars($filterSemester) ?> <?= htmlspecialchars($filterThnAkademik) ?></small>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Form Input Beban Mengajar -->
        <div class="col-lg-5">
            <div class="main-card p-4">
                <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom border-purple">
                    <i class="bi bi-plus-circle text-lavender fs-5"></i>
                    <h5 class="fw-bold mb-0 text-ink">Tambah Beban Mengajar</h5>
                </div>

                <form method="POST">
                    <input type="hidden" name="aksi" value="tambah">

                    <div class="row g-2 mb-3">
                        <div class="col">
                            <label class="form-label small fw-semibold text-purple-soft">Semester</label>
                            <select name="semester" class="form-select">
                                <option value="Gasal" <?= ($filterSemester === 'Gasal' || $filterSemester === 'Semua') ? 'selected' : '' ?>>Gasal</option>
                                <option value="Genap" <?= ($filterSemester === 'Genap') ? 'selected' : '' ?>>Genap</option>
                                <option value="Pendek" <?= ($filterSemester === 'Pendek') ? 'selected' : '' ?>>Pendek</option>
                            </select>
                        </div>
                        <div class="col">
                            <label class="form-label small fw-semibold text-purple-soft">Tahun Akademik</label>
                            <input type="text" name="tahun_akademik" class="form-control" value="<?= htmlspecialchars($filterThnAkademik !== 'Semua' ? $filterThnAkademik : '2026/2027') ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-purple-soft">Kode Mata Kuliah</label>
                        <input type="text" name="kode_mk" class="form-control" placeholder="Contoh: SI-204" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-purple-soft">Nama Mata Kuliah</label>
                        <input type="text" name="nama_mk" class="form-control" placeholder="Contoh: Manajemen Proyek SI" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col">
                            <label class="form-label small fw-semibold text-purple-soft">Jumlah SKS</label>
                            <input type="number" name="sks" class="form-control" min="1" max="6" value="3" required>
                        </div>
                        <div class="col">
                            <label class="form-label small fw-semibold text-purple-soft">Kelas</label>
                            <input type="text" name="kelas" class="form-control" placeholder="Contoh: A / 01" required>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-purple-soft">Sistem Perkuliahan</label>
                            <select name="periode_mengajar" class="form-select">
                                <option value="Semester Penuh">Semester Penuh (16 Pertemuan)</option>
                                <option value="Pra-UTS (Paruh 1)">Pra-UTS (Paruh 1: Pertemuan 1 - 7)</option>
                                <option value="Pasca-UTS (Paruh 2)">Pasca-UTS (Paruh 2: Pertemuan 9 - 15)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-purple-soft">Status Tahap</label>
                            <select name="status_tahap" class="form-select">
                                <option value="Sedang Berjalan">Sedang Berjalan (Aktif)</option>
                                <option value="Selesai Mengajar">Selesai Mengajar (Masuk Riwayat)</option>
                                <option value="Akan Datang">Akan Datang (Pasca-UTS)</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-semibold text-purple-soft">Dosen Mitra Team Teaching <small style="color: var(--text-muted);">(Opsional)</small></label>
                        <input type="text" name="dosen_mitra" class="form-control" placeholder="Contoh: Bambang Wijanarko, S.T., M.T.">
                    </div>

                    <button type="submit" class="btn btn-purple w-100 py-2">
                        <i class="bi bi-save me-1"></i> Simpan Beban Mengajar
                    </button>
                </form>
            </div>
        </div>

        <!-- Tabel Daftar Mata Kuliah Diampu -->
        <div class="col-lg-7">
            <div class="main-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom border-purple">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-table text-lavender fs-5"></i>
                        <h5 class="fw-bold mb-0 text-ink">Daftar Mata Kuliah Diampu</h5>
                    </div>
                    <span class="pill-cat-fungsional">T.A. <?= htmlspecialchars($filterThnAkademik) ?></span>
                </div>

                <div class="table-responsive">
                    <table class="table table-purple table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Mata kuliah &amp; kode</th>
                                <th>Kelas</th>
                                <th>Beban SKS</th>
                                <th>Honor</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($dataSks['daftar'])): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4" style="color: var(--text-muted);">Belum ada mata kuliah yang diinput pada semester ini.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($dataSks['daftar'] as $mk): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-ink"><?= htmlspecialchars($mk['nama_mata_kuliah']) ?></div>
                                            <div class="d-flex align-items-center gap-1 mt-1 flex-wrap">
                                                <small class="font-monospace me-1" style="color: var(--text-muted);"><?= htmlspecialchars($mk['kode_mata_kuliah']) ?></small>
                                                <?php
                                                    $periode = $mk['periode_mengajar'] ?? 'Semester Penuh';
                                                    $pillPeriode = (strpos($periode, 'Pra-UTS') !== false) ? 'badge-terlambat-ringan badge rounded-pill' : ((strpos($periode, 'Pasca-UTS') !== false) ? 'pill-cat-struktural' : 'pill-cat-fungsional');
                                                ?>
                                                <span class="<?= $pillPeriode ?>" style="font-size: 0.68rem; padding: 0.15rem 0.55rem;">
                                                    <?= htmlspecialchars($periode) ?>
                                                </span>
                                                <?php
                                                    $tahap = $mk['status_tahap'] ?? 'Sedang Berjalan';
                                                ?>
                                                <span class="pill-cat-staf" style="font-size: 0.68rem; padding: 0.15rem 0.55rem;">
                                                    <?= htmlspecialchars($tahap) ?>
                                                </span>
                                            </div>
                                            <?php if (!empty($mk['dosen_mitra'])): ?>
                                                <small class="d-block mt-1" style="font-size: 0.73rem; color: var(--text-muted);">
                                                    <i class="bi bi-people-fill text-lavender me-1"></i>Team Teaching Mitra: <strong><?= htmlspecialchars($mk['dosen_mitra']) ?></strong>
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="pill-cat-fungsional" style="font-size: 0.72rem;">Kelas <?= htmlspecialchars($mk['kelas']) ?></span>
                                        </td>
                                        <td>
                                            <span class="fw-semibold text-lavender"><?= $mk['jumlah_sks'] ?> SKS</span>
                                            <?php if (($mk['proporsi'] ?? 1.0) < 1.0): ?>
                                                <small class="d-block" style="font-size: 0.7rem; color: var(--text-muted);">(Paruh <?= (float)($mk['jumlah_sks'] * 0.5) ?> SKS)</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="text-emerald fw-semibold">Rp <?= number_format($mk['item_honor'] ?? ($mk['jumlah_sks'] * $mk['honor_per_sks']), 0, ',', '.') ?></span>
                                        </td>
                                        <td class="text-end">
                                            <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus mata kuliah <?= htmlspecialchars($mk['nama_mata_kuliah']) ?> ini?');">
                                                <input type="hidden" name="aksi" value="hapus">
                                                <input type="hidden" name="id" value="<?= $mk['id'] ?>">
                                                <button type="submit" class="btn-icon-ghost danger" title="Hapus Mata Kuliah">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                        <tfoot class="border-top border-purple" style="background: #faf8ff;">
                            <tr>
                                <th colspan="2" class="text-ink">TOTAL KESELURUHAN</th>
                                <th class="text-lavender"><?= $dataSks['total_sks'] ?? 0 ?> SKS</th>
                                <th class="text-emerald" colspan="2">Rp <?= number_format($dataSks['total_honor'] ?? 0, 0, ',', '.') ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="mt-3 p-3 rounded-3 surface-soft-lavender">
                    <small class="d-block" style="color: var(--text-muted);">
                        <i class="bi bi-info-circle text-lavender me-1"></i>
                        <strong>Informasi Sinkronisasi Finansial:</strong> Data beban SKS ini terhubung langsung ke modul <em>Kalkulator Gaji &amp; Honorarium</em>.
                    </small>
                </div>
            </div>
        </div>
    </div>

<?php render_admin_shell_end(); ?>
</body>
</html>
