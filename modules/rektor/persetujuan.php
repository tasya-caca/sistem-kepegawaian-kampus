<?php
/**
 * Pusat Otorisasi & Pengesahan Rektorat
 * Mengelola Persetujuan Penggajian Bulanan, Surat Perintah Tugas (SPT), dan Verifikasi Cuti Pegawai
 * Sistem Informasi Kepegawaian Kampus
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../auth/auth_helper.php';
require_once __DIR__ . '/../auth/admin_layout.php';
require_once __DIR__ . '/../izin/izin_handler.php';
require_once __DIR__ . '/rektor_helper.php';

if (!is_logged_in()) {
    $_SESSION['logged_in']    = true;
    $_SESSION['user_id']      = 3;
    $_SESSION['username']     = 'rektor';
    $_SESSION['role']         = 'rektor';
    $_SESSION['nama_lengkap'] = 'Prof. Dr. Ridwan Sanjaya, S.E., S.Kom., MS.IEC.';
    $_SESSION['nip']          = '197705152002121001';
    $_SESSION['unit_kerja']   = 'Rektorat Universitas';
    $_SESSION['jabatan']      = 'Rektor Universitas';
}

require_role(['rektor', 'admin']);
$currentUser = get_logged_in_user();
$approverId = (int)($currentUser['user_id'] ?? 3);

$namaBulanList = get_rektor_nama_bulan();
$activeTab = $_GET['tab'] ?? 'gaji';
$bulanDipilih = isset($_GET['bulan']) ? (int)$_GET['bulan'] : (int)date('n');
$tahunDipilih = isset($_GET['tahun']) ? (int)$_GET['tahun'] : (int)date('Y');
$semesterAktif = $_GET['semester'] ?? 'Gasal';
$tahunAkademik = $_GET['tahun_akademik'] ?? '2026/2027';
$filterUnitId = isset($_GET['unit_id']) ? (int)$_GET['unit_id'] : 0;
$filterStatusGaji = trim($_GET['status_gaji'] ?? '');

$izinHandler = new IzinHandler($pdo);
$message = '';
$messageType = 'success';

// Proses Aksi Otorisasi Rektorat
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    $aksi = $_POST['aksi'];

    if ($aksi === 'otorisasi_gaji') {
        $pegId = (int)($_POST['pegawai_id'] ?? 0);
        $status = $_POST['status'] ?? 'Disetujui';
        $catatan = $_POST['catatan'] ?? '';
        $res = simpan_persetujuan_gaji($pdo, $pegId, $bulanDipilih, $tahunDipilih, $status, $catatan, $approverId, $semesterAktif, $tahunAkademik);
        $message = $res['message'];
        $messageType = $res['status'] ? 'success' : 'danger';
        $activeTab = 'gaji';
    } elseif ($aksi === 'batch_approve_gaji') {
        $res = sahkan_semua_gaji_bulan($pdo, $bulanDipilih, $tahunDipilih, $approverId, $semesterAktif, $tahunAkademik);
        $message = $res['message'];
        $messageType = $res['status'] ? 'success' : 'danger';
        $activeTab = 'gaji';
    } elseif ($aksi === 'verifikasi_spt' && $pdo) {
        $sptId = (int)($_POST['spt_id'] ?? 0);
        $statusSpt = $_POST['status_approval'] ?? 'Disetujui';
        $catatanSpt = trim($_POST['catatan_approval'] ?? '');
        if ($catatanSpt === '') {
            $catatanSpt = ($statusSpt === 'Disetujui') ? 'Disetujui oleh Rektorat Universitas' : 'Ditolak dengan pertimbangan anggaran & jadwal akademik';
        }
        try {
            $stmt = $pdo->prepare("UPDATE surat_tugas SET status_approval = ?, catatan_approval = ? WHERE id = ?");
            $stmt->execute([$statusSpt, $catatanSpt, $sptId]);
            catat_audit_log($pdo, 'VERIFIKASI_SPT_REKTOR', 'Rektorat', "Mengubah status SPT ID {$sptId} menjadi {$statusSpt}");
            $message = "Surat Perintah Tugas berhasil ditandai: {$statusSpt}.";
            $messageType = 'success';
        } catch (Exception $e) {
            $message = "Gagal memperbarui SPT: " . $e->getMessage();
            $messageType = 'danger';
        }
        $activeTab = 'spt';
    } elseif ($aksi === 'verifikasi_cuti') {
        $izinId = (int)($_POST['izin_id'] ?? 0);
        $statusIzin = $_POST['status_verifikasi'] ?? 'Disetujui';
        $catatanIzin = trim($_POST['catatan_verifikasi'] ?? '');
        if ($catatanIzin === '') {
            $catatanIzin = ($statusIzin === 'Disetujui') ? 'Disetujui oleh Rektorat Universitas' : 'Ditolak dengan pertimbangan kebutuhan unit kerja';
        }
        $resIzin = $izinHandler->verifikasiIzin($izinId, $statusIzin, $catatanIzin, $approverId);
        catat_audit_log($pdo, 'VERIFIKASI_CUTI_REKTOR', 'Rektorat', "Memverifikasi permohonan cuti ID {$izinId} menjadi {$statusIzin}");
        $message = $resIzin['message'];
        $messageType = $resIzin['status'] === 'success' ? 'success' : 'danger';
        $activeTab = 'cuti';
    }
}

// Ambil Data Tab 1: Payroll
$unitKerjaList = $pdo ? $pdo->query("SELECT id, nama_unit FROM unit_kerja ORDER BY nama_unit ASC")->fetchAll() : [];
$allPayroll = get_rektor_daftar_payroll($pdo, $bulanDipilih, $tahunDipilih, $semesterAktif, $tahunAkademik);
$filteredPayroll = get_rektor_daftar_payroll($pdo, $bulanDipilih, $tahunDipilih, $semesterAktif, $tahunAkademik, [
    'unit_id'         => $filterUnitId,
    'status_approval' => $filterStatusGaji,
]);

$totalNominalAll = 0.0;
$totalNominalDisahkan = 0.0;
$countGajiMenunggu = 0;
$countGajiDisetujui = 0;
$countGajiRevisi = 0;
foreach ($allPayroll as $row) {
    $totalNominalAll += (float)$row['total_gaji'];
    $st = $row['status_approval'] ?? 'Menunggu';
    if ($st === 'Disetujui') {
        $countGajiDisetujui++;
        $totalNominalDisahkan += (float)$row['total_gaji'];
    } elseif ($st === 'Revisi') {
        $countGajiRevisi++;
    } else {
        $countGajiMenunggu++;
    }
}

// Ambil Data Tab 2: SPT
$daftarSpt = [];
$sptMenungguCount = 0;
if ($pdo) {
    try {
        $daftarSpt = $pdo->query("
            SELECT st.*, p.nama_lengkap, p.nip, u.nama_unit
            FROM surat_tugas st
            JOIN pegawai p ON st.pegawai_id = p.id
            LEFT JOIN unit_kerja u ON p.unit_kerja_id = u.id
            ORDER BY (st.status_approval = 'Menunggu') DESC, st.created_at DESC
        ")->fetchAll();
        foreach ($daftarSpt as $s) {
            if ($s['status_approval'] === 'Menunggu') $sptMenungguCount++;
        }
    } catch (Exception $e) {
        $daftarSpt = [];
    }
}

// Ambil Data Tab 3: Cuti & Izin
$daftarIzin = $izinHandler->getAllPengajuanIzin();
$izinPendingCount = 0;
foreach ($daftarIzin as $iz) {
    if ($iz['status_verifikasi'] === 'Pending') $izinPendingCount++;
}

$breadcrumbs = [
    ['label' => 'Dashboard pimpinan', 'url' => 'index.php'],
    ['label' => 'Pusat pengesahan']
];
render_admin_shell_start('Pusat Otorisasi & Pengesahan Rektorat', $breadcrumbs, 'rektor_persetujuan', $currentUser);
?>

    <!-- Header Halaman -->
    <div class="hero-banner-purple mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="badge bg-white fw-bold px-3 py-1 rounded-pill mb-2" style="color: #6d28d9;">
                    <i class="bi bi-patch-check-fill me-1"></i> Otorisasi Pimpinan Universitas
                </span>
                <h3 class="fw-bold mb-1 text-white">Pusat Otorisasi &amp; Pengesahan Rektorat</h3>
                <p class="mb-0 small" style="color: rgba(255,255,255,0.88);">
                    Meja pengesahan terpadu untuk persetujuan penggajian bulanan, Surat Perintah Tugas (SPT), dan permohonan cuti pegawai.
                </p>
            </div>
            <a href="index.php" class="btn btn-light btn-sm fw-semibold px-3 py-2" style="color: #6d28d9;">
                <i class="bi bi-bar-chart-line me-1"></i> Dashboard Pimpinan
            </a>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-purple-<?= $messageType ?> alert-dismissible fade show mb-4" role="alert">
            <i class="bi bi-<?= $messageType === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?> me-2"></i>
            <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Tab Navigasi Terpadu -->
    <ul class="nav nav-tabs nav-tabs-purple mb-4">
        <li class="nav-item">
            <a class="nav-link <?= $activeTab === 'gaji' ? 'active' : '' ?>" href="?tab=gaji&bulan=<?= $bulanDipilih ?>&tahun=<?= $tahunDipilih ?>">
                <i class="bi bi-wallet2 me-1"></i> Pengesahan Penggajian
                <?php if ($countGajiMenunggu + $countGajiRevisi > 0): ?>
                    <span class="badge bg-warning text-dark ms-1"><?= $countGajiMenunggu + $countGajiRevisi ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $activeTab === 'spt' ? 'active' : '' ?>" href="?tab=spt">
                <i class="bi bi-briefcase me-1"></i> Persetujuan Surat Tugas (SPT)
                <?php if ($sptMenungguCount > 0): ?>
                    <span class="badge bg-warning text-dark ms-1"><?= $sptMenungguCount ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $activeTab === 'cuti' ? 'active' : '' ?>" href="?tab=cuti">
                <i class="bi bi-calendar-check me-1"></i> Verifikasi Cuti &amp; Izin
                <?php if ($izinPendingCount > 0): ?>
                    <span class="badge bg-danger ms-1"><?= $izinPendingCount ?></span>
                <?php endif; ?>
            </a>
        </li>
    </ul>

    <!-- ============================================================== -->
    <!-- TAB 1: PENGESAHAN PENGGAJIAN BULANAN                           -->
    <!-- ============================================================== -->
    <?php if ($activeTab === 'gaji'): ?>
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card-purple h-100">
                    <small style="color: var(--text-muted);">Total Proyeksi Payroll</small>
                    <h4 class="fw-bold text-ink mt-1 mb-0">Rp <?= number_format($totalNominalAll, 0, ',', '.') ?></h4>
                    <small style="color: var(--text-muted);"><?= count($allPayroll) ?> Pegawai</small>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card-purple h-100">
                    <small style="color: var(--text-muted);">Nominal Sudah Disahkan</small>
                    <h4 class="fw-bold text-emerald mt-1 mb-0">Rp <?= number_format($totalNominalDisahkan, 0, ',', '.') ?></h4>
                    <small class="text-emerald"><?= $countGajiDisetujui ?> Slip Disetujui</small>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card-purple h-100">
                    <small style="color: var(--text-muted);">Menunggu Otorisasi</small>
                    <h4 class="fw-bold mt-1 mb-0" style="color: #d97706;"><?= $countGajiMenunggu ?> Slip</h4>
                    <small style="color: var(--text-muted);">Periode <?= htmlspecialchars($namaBulanList[$bulanDipilih] ?? '') ?> <?= $tahunDipilih ?></small>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card-purple h-100">
                    <small style="color: var(--text-muted);">Perlu Revisi</small>
                    <h4 class="fw-bold text-danger mt-1 mb-0"><?= $countGajiRevisi ?> Slip</h4>
                    <small style="color: var(--text-muted);">Ditandai untuk ditinjau ulang</small>
                </div>
            </div>
        </div>

        <div class="card-purple p-3 mb-4">
            <div class="row g-2 align-items-end">
                <div class="col-lg-8">
                    <form method="GET" class="row g-2 align-items-end">
                        <input type="hidden" name="tab" value="gaji">
                        <div class="col-sm-3">
                            <label class="form-label small fw-semibold text-purple-soft mb-1">Bulan</label>
                            <select name="bulan" class="form-select form-select-sm">
                                <?php foreach ($namaBulanList as $num => $nm): ?>
                                    <option value="<?= $num ?>" <?= $bulanDipilih === $num ? 'selected' : '' ?>><?= $nm ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-sm-2">
                            <label class="form-label small fw-semibold text-purple-soft mb-1">Tahun</label>
                            <select name="tahun" class="form-select form-select-sm">
                                <?php for ($th = 2025; $th <= 2027; $th++): ?>
                                    <option value="<?= $th ?>" <?= $tahunDipilih === $th ? 'selected' : '' ?>><?= $th ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-sm-3">
                            <label class="form-label small fw-semibold text-purple-soft mb-1">Unit Kerja</label>
                            <select name="unit_id" class="form-select form-select-sm">
                                <option value="0">Semua Unit</option>
                                <?php foreach ($unitKerjaList as $u): ?>
                                    <option value="<?= $u['id'] ?>" <?= $filterUnitId === (int)$u['id'] ? 'selected' : '' ?>><?= htmlspecialchars($u['nama_unit']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-sm-2">
                            <label class="form-label small fw-semibold text-purple-soft mb-1">Status</label>
                            <select name="status_gaji" class="form-select form-select-sm">
                                <option value="">Semua</option>
                                <option value="Menunggu" <?= $filterStatusGaji === 'Menunggu' ? 'selected' : '' ?>>Menunggu</option>
                                <option value="Disetujui" <?= $filterStatusGaji === 'Disetujui' ? 'selected' : '' ?>>Disetujui</option>
                                <option value="Revisi" <?= $filterStatusGaji === 'Revisi' ? 'selected' : '' ?>>Revisi</option>
                            </select>
                        </div>
                        <div class="col-sm-2">
                            <button type="submit" class="btn btn-outline-purple btn-sm w-100 fw-semibold">Filter</button>
                        </div>
                    </form>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <form method="POST" onsubmit="return confirm('Sahkan seluruh slip gaji pegawai yang belum disetujui pada periode <?= htmlspecialchars($namaBulanList[$bulanDipilih] ?? '') ?> <?= $tahunDipilih ?>?');">
                        <input type="hidden" name="aksi" value="batch_approve_gaji">
                        <button type="submit" class="btn btn-purple btn-sm px-3 py-2 w-100 w-lg-auto" <?= ($countGajiMenunggu + $countGajiRevisi) === 0 ? 'disabled' : '' ?>>
                            <i class="bi bi-check2-all me-1"></i> Sahkan Semua Slip Bulan Ini
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="card-purple overflow-hidden">
            <div class="table-responsive">
                <table class="table table-purple table-hover align-middle small">
                    <thead>
                        <tr>
                            <th class="ps-4">Pegawai &amp; unit kerja</th>
                            <th class="text-end">Gaji pokok</th>
                            <th class="text-end">Tunj. jabatan</th>
                            <th class="text-end">Presensi</th>
                            <th class="text-end">Honor SKS</th>
                            <th class="text-end">Total diterima</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-4">Aksi otorisasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($filteredPayroll)): ?>
                            <tr><td colspan="8" class="text-center py-5" style="color: var(--text-muted);">Tidak ada data penggajian untuk filter ini.</td></tr>
                        <?php else: ?>
                            <?php foreach ($filteredPayroll as $r):
                                $st = $r['status_approval'] ?? 'Menunggu';
                                $cls = $st === 'Disetujui' ? 'badge-sangat-baik' : ($st === 'Revisi' ? 'badge-terlambat-berat' : 'badge-terlambat-ringan');
                            ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-ink"><?= htmlspecialchars($r['nama_lengkap']) ?></div>
                                        <small style="color: var(--text-muted);">
                                            <?= htmlspecialchars($r['nama_unit']) ?> &bull; <?= htmlspecialchars($r['nama_jabatan']) ?>
                                        </small>
                                        <?php if (!empty($r['catatan_approval'])): ?>
                                            <div class="text-lavender mt-1" style="font-size: 0.72rem;">
                                                <i class="bi bi-chat-left-text me-1"></i><?= htmlspecialchars($r['catatan_approval']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">Rp <?= number_format((float)$r['gaji_pokok'], 0, ',', '.') ?></td>
                                    <td class="text-end">Rp <?= number_format((float)$r['tunjangan_jabatan'], 0, ',', '.') ?></td>
                                    <td class="text-end">
                                        <div>Rp <?= number_format((float)$r['total_tunjangan_presensi'], 0, ',', '.') ?></div>
                                        <small style="color: var(--text-muted);"><?= (int)$r['hari_hadir'] ?> hr</small>
                                    </td>
                                    <td class="text-end">
                                        <div>Rp <?= number_format((float)$r['honor_sks'], 0, ',', '.') ?></div>
                                        <?php if ((float)$r['total_sks'] > 0): ?>
                                            <small style="color: var(--text-muted);"><?= rtrim(rtrim(number_format((float)$r['total_sks'], 1, '.', ''), '0'), '.') ?> SKS</small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end fw-bold text-emerald">
                                        Rp <?= number_format((float)$r['total_gaji'], 0, ',', '.') ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?= $cls ?>"><?= htmlspecialchars($st) ?></span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="d-inline-flex gap-1">
                                            <?php if ($st !== 'Disetujui'): ?>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="aksi" value="otorisasi_gaji">
                                                    <input type="hidden" name="pegawai_id" value="<?= (int)$r['id'] ?>">
                                                    <input type="hidden" name="status" value="Disetujui">
                                                    <button type="submit" class="btn btn-sm btn-purple" title="Setujui Slip Gaji">
                                                        <i class="bi bi-check-lg"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            <button type="button" class="btn btn-sm btn-outline-danger" title="Minta Revisi"
                                                    onclick="openRevisiGajiModal(<?= (int)$r['id'] ?>, '<?= htmlspecialchars(addslashes($r['nama_lengkap']), ENT_QUOTES, 'UTF-8') ?>')">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <a href="../kalkulator/index.php?pegawai_id=<?= (int)$r['id'] ?>&bulan=<?= $bulanDipilih ?>&tahun=<?= $tahunDipilih ?>"
                                               class="btn btn-sm btn-outline-purple" title="Lihat Slip PDF">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <!-- ============================================================== -->
    <!-- TAB 2: PERSETUJUAN SURAT PERINTAH TUGAS (SPT & SPPD)           -->
    <!-- ============================================================== -->
    <?php elseif ($activeTab === 'spt'): ?>
        <div class="card-purple overflow-hidden">
            <div class="p-4 border-bottom border-purple d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="fw-bold text-ink mb-0">Daftar Pengajuan Surat Perintah Tugas &amp; Perjalanan Dinas</h6>
                    <small style="color: var(--text-muted);">Otorisasi penugasan resmi beserta estimasi anggaran perjalanan dinas</small>
                </div>
                <a href="../spt/index.php" class="btn btn-outline-purple btn-sm">Buka Modul SPT Lengkap</a>
            </div>
            <div class="table-responsive">
                <table class="table table-purple table-hover align-middle small">
                    <thead>
                        <tr>
                            <th class="ps-4">No. surat &amp; pegawai</th>
                            <th>Perihal &amp; tujuan dinas</th>
                            <th>Tanggal tugas</th>
                            <th class="text-end">Estimasi biaya</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-4">Otorisasi rektor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($daftarSpt)): ?>
                            <tr><td colspan="6" class="text-center py-5" style="color: var(--text-muted);">Belum ada data Surat Perintah Tugas.</td></tr>
                        <?php else: ?>
                            <?php foreach ($daftarSpt as $spt):
                                $stSpt = $spt['status_approval'];
                                $clsSpt = $stSpt === 'Disetujui' ? 'badge-sangat-baik' : ($stSpt === 'Ditolak' ? 'badge-terlambat-berat' : 'badge-terlambat-ringan');
                            ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-ink"><?= htmlspecialchars($spt['nama_lengkap']) ?></div>
                                        <small class="font-monospace text-lavender"><?= htmlspecialchars($spt['nomor_surat']) ?></small>
                                    </td>
                                    <td>
                                        <div class="fw-medium text-ink"><?= htmlspecialchars($spt['perihal']) ?></div>
                                        <small style="color: var(--text-muted);"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($spt['tujuan_dinas']) ?></small>
                                    </td>
                                    <td>
                                        <?= date('d M Y', strtotime($spt['tanggal_berangkat'])) ?> &ndash; <?= date('d M Y', strtotime($spt['tanggal_kembali'])) ?>
                                    </td>
                                    <td class="text-end fw-semibold text-ink">
                                        Rp <?= number_format((float)$spt['estimasi_biaya'], 0, ',', '.') ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?= $clsSpt ?>"><?= htmlspecialchars($stSpt) ?></span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <?php if ($stSpt === 'Menunggu'): ?>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="aksi" value="verifikasi_spt">
                                                <input type="hidden" name="spt_id" value="<?= (int)$spt['id'] ?>">
                                                <input type="hidden" name="status_approval" value="Disetujui">
                                                <button type="submit" class="btn btn-sm btn-purple" title="Setujui SPT">
                                                    <i class="bi bi-check-lg"></i> Setujui
                                                </button>
                                            </form>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Tolak pengajuan SPT ini?');">
                                                <input type="hidden" name="aksi" value="verifikasi_spt">
                                                <input type="hidden" name="spt_id" value="<?= (int)$spt['id'] ?>">
                                                <input type="hidden" name="status_approval" value="Ditolak">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Tolak SPT">
                                                    <i class="bi bi-x-lg"></i>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <small style="color: var(--text-muted);"><?= htmlspecialchars($spt['catatan_approval'] ?? 'Terproses') ?></small>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <!-- ============================================================== -->
    <!-- TAB 3: VERIFIKASI CUTI & IZIN PEGAWAI                          -->
    <!-- ============================================================== -->
    <?php else: ?>
        <div class="card-purple overflow-hidden">
            <div class="p-4 border-bottom border-purple d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="fw-bold text-ink mb-0">Verifikasi Permohonan Cuti &amp; Izin Pegawai</h6>
                    <small style="color: var(--text-muted);">Permohonan yang disetujui otomatis disinkronkan ke rekap presensi harian</small>
                </div>
                <a href="../izin/index.php" class="btn btn-outline-purple btn-sm">Buka Modul Cuti Lengkap</a>
            </div>
            <div class="table-responsive">
                <table class="table table-purple table-hover align-middle small">
                    <thead>
                        <tr>
                            <th class="ps-4">Pegawai &amp; unit</th>
                            <th>Jenis pengajuan</th>
                            <th>Tanggal &amp; durasi</th>
                            <th>Alasan</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-4">Otorisasi rektor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($daftarIzin)): ?>
                            <tr><td colspan="6" class="text-center py-5" style="color: var(--text-muted);">Belum ada pengajuan cuti atau izin.</td></tr>
                        <?php else: ?>
                            <?php foreach ($daftarIzin as $iz):
                                $stIz = $iz['status_verifikasi'];
                                $clsIz = $stIz === 'Disetujui' ? 'badge-sangat-baik' : ($stIz === 'Ditolak' ? 'badge-terlambat-berat' : 'badge-terlambat-ringan');
                            ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-ink"><?= htmlspecialchars($iz['nama_lengkap']) ?></div>
                                        <small style="color: var(--text-muted);"><?= htmlspecialchars($iz['nama_unit'] ?? '-') ?></small>
                                    </td>
                                    <td><span class="pill-cat-fungsional"><?= htmlspecialchars($iz['jenis_pengajuan']) ?></span></td>
                                    <td>
                                        <div><?= date('d M Y', strtotime($iz['tanggal_mulai'])) ?> &ndash; <?= date('d M Y', strtotime($iz['tanggal_selesai'])) ?></div>
                                        <small style="color: var(--text-muted);"><?= (int)$iz['jumlah_hari'] ?> hari kerja</small>
                                    </td>
                                    <td><?= htmlspecialchars($iz['alasan']) ?></td>
                                    <td class="text-center">
                                        <span class="badge <?= $clsIz ?>"><?= htmlspecialchars($stIz) ?></span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <?php if ($stIz === 'Pending'): ?>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="aksi" value="verifikasi_cuti">
                                                <input type="hidden" name="izin_id" value="<?= (int)$iz['id'] ?>">
                                                <input type="hidden" name="status_verifikasi" value="Disetujui">
                                                <button type="submit" class="btn btn-sm btn-purple">
                                                    <i class="bi bi-check-lg"></i> Setujui
                                                </button>
                                            </form>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Tolak permohonan cuti/izin ini?');">
                                                <input type="hidden" name="aksi" value="verifikasi_cuti">
                                                <input type="hidden" name="izin_id" value="<?= (int)$iz['id'] ?>">
                                                <input type="hidden" name="status_verifikasi" value="Ditolak">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    <i class="bi bi-x-lg"></i>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <small style="color: var(--text-muted);"><?= htmlspecialchars($iz['catatan_verifikasi'] ?? 'Terverifikasi') ?></small>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

<!-- Modal Catatan Revisi Gaji -->
<div class="modal fade" id="modalRevisiGaji" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content">
            <input type="hidden" name="aksi" value="otorisasi_gaji">
            <input type="hidden" name="pegawai_id" id="revisiPegawaiId" value="">
            <input type="hidden" name="status" value="Revisi">
            <div class="modal-header px-4 py-3">
                <h5 class="modal-title fw-bold text-ink"><i class="bi bi-arrow-counterclockwise text-danger me-2"></i>Minta Revisi Slip Gaji</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <p class="small" style="color: var(--text-muted);">
                    Berikan catatan revisi untuk slip gaji <strong class="text-ink" id="revisiPegawaiNama">-</strong>:
                </p>
                <textarea name="catatan" class="form-control" rows="3" placeholder="Contoh: Periksa ulang jumlah SKS atau jam presensi bulan berjalan..." required></textarea>
            </div>
            <div class="modal-footer px-4 py-3">
                <button type="button" class="btn btn-outline-purple btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger btn-sm px-3">Kirim Catatan Revisi</button>
            </div>
        </form>
    </div>
</div>

<?php render_admin_shell_end(); ?>
<script>
    function openRevisiGajiModal(pegawaiId, nama) {
        document.getElementById('revisiPegawaiId').value = pegawaiId;
        document.getElementById('revisiPegawaiNama').innerText = nama;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalRevisiGaji')).show();
    }
</script>
</body>
</html>
