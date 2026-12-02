<?php
require_once __DIR__ . '/izin_handler.php';
require_once __DIR__ . '/../auth/auth_helper.php';
require_once __DIR__ . '/../auth/admin_layout.php';

$handler = new IzinHandler($pdo);
$message = '';
$messageType = '';

$pegawaiIdAktif = $_SESSION['pegawai_id'] ?? 1;
$userRole       = strtolower($_SESSION['role'] ?? 'pegawai');
$currentUserId  = $_SESSION['user_id'] ?? 1;
$isVerifier     = in_array($userRole, ['admin', 'rektor']);
$currentUser    = get_logged_in_user();

// Filter status untuk verifikator
$statusFilter = $_GET['status_filter'] ?? '';

// Proses Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    if ($_POST['aksi'] === 'ajukan') {
        $jenis      = $_POST['jenis_pengajuan'] ?? 'Izin Penting';
        $tglMulai   = $_POST['tanggal_mulai'] ?? date('Y-m-d');
        $tglSelesai = $_POST['tanggal_selesai'] ?? date('Y-m-d');
        $alasan     = $_POST['alasan'] ?? '';
        $fileDoc    = $_FILES['dokumen'] ?? null;

        $res = $handler->ajukanIzin($pegawaiIdAktif, $jenis, $tglMulai, $tglSelesai, $alasan, $fileDoc);
        $message = $res['message'];
        $messageType = $res['status'];
    } elseif ($_POST['aksi'] === 'verifikasi') {
        $izinId      = (int)$_POST['izin_id'];
        $statusVerif = $_POST['status_verifikasi'];
        $catatan     = trim($_POST['catatan_verifikasi'] ?? '');
        if (empty($catatan)) {
            $catatan = ($statusVerif === 'Disetujui') ? 'Disetujui oleh ' . ucfirst($userRole) : 'Ditolak dengan pertimbangan operasional';
        }

        $res = $handler->verifikasiIzin($izinId, $statusVerif, $catatan, $currentUserId);
        $message = $res['message'];
        $messageType = $res['status'];
        if ($res['status'] === 'success' && function_exists('catat_audit_log')) {
            catat_audit_log($pdo, 'VERIFIKASI_CUTI', 'Izin', "Memverifikasi izin ID #{$izinId} menjadi {$statusVerif}");
        }
    } elseif ($_POST['aksi'] === 'batalkan') {
        $izinId = (int)$_POST['izin_id'];
        $res = $handler->batalkanIzin($izinId, $pegawaiIdAktif);
        $message = $res['message'];
        $messageType = $res['status'];
    }
}

// Data permohonan pribadi pegawai
$riwayatIzin = $handler->getRiwayatIzinPegawai($pegawaiIdAktif);

// Hitung rekap kuota cuti pegawai aktif
$totalHariDisetujui = 0;
$totalPending = 0;
foreach ($riwayatIzin as $r) {
    if ($r['status_verifikasi'] === 'Disetujui' && $r['jenis_pengajuan'] === 'Cuti Tahunan') {
        $totalHariDisetujui += (int)$r['jumlah_hari'];
    } elseif ($r['status_verifikasi'] === 'Pending') {
        $totalPending++;
    }
}
$kuotaTahunan = 12;
$sisaCuti = max(0, $kuotaTahunan - $totalHariDisetujui);

// Jika role Admin atau Rektor, ambil daftar semua pengajuan pegawai se-universitas
$semuaPengajuan = [];
$totalPendingUniv = 0;
$totalDisetujuiUniv = 0;
$totalDitolakUniv = 0;

if ($isVerifier) {
    $semuaPengajuan = $handler->getAllPengajuanIzin($statusFilter);
    $semuaTanpaFilter = $handler->getAllPengajuanIzin();
    foreach ($semuaTanpaFilter as $p) {
        if ($p['status_verifikasi'] === 'Pending') $totalPendingUniv++;
        elseif ($p['status_verifikasi'] === 'Disetujui') $totalDisetujuiUniv++;
        elseif ($p['status_verifikasi'] === 'Ditolak') $totalDitolakUniv++;
    }
}

$activeTab = $_GET['tab'] ?? ($isVerifier ? 'verifikasi' : 'mandiri');

$breadcrumbs = [
    ['label' => $isVerifier ? 'Layanan' : 'Dashboard', 'url' => $isVerifier ? '../pegawai/index.php?tab=dashboard' : '../../dashboard.php'],
    ['label' => $isVerifier ? 'Verifikasi cuti' : 'Cuti & izin']
];
render_admin_shell_start('Layanan Pengajuan & Verifikasi Cuti / Izin', $breadcrumbs, 'izin', $currentUser);
?>

    <!-- Header Halaman -->
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h3 class="mb-1 fw-bold text-ink">Pengajuan &amp; verifikasi cuti pegawai</h3>
            <small style="color: var(--text-muted);">Formulir permohonan izin mandiri, tracking status persetujuan, dan sinkronisasi presensi otomatis</small>
        </div>
        <div class="d-flex align-items-center gap-2">
            <?php if ($userRole === 'admin'): ?>
                <span class="pill-cat-struktural"><i class="bi bi-shield-lock me-1"></i>Mode Admin Kepegawaian</span>
            <?php elseif ($userRole === 'rektor'): ?>
                <span class="pill-cat-fungsional"><i class="bi bi-award me-1"></i>Mode Pimpinan / Rektor</span>
            <?php endif; ?>
            <a href="../../dashboard.php" class="btn btn-outline-purple btn-sm px-3 py-2 fw-medium">
                <i class="bi bi-house me-1"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- Notifikasi Alert -->
    <?php if ($message): ?>
        <div class="alert alert-purple-<?= $messageType === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show mb-4" role="alert">
            <i class="bi bi-<?= $messageType === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?> me-2"></i>
            <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Nav Tabs Jika Pengguna adalah Verifikator (Admin / Rektor) -->
    <?php if ($isVerifier): ?>
        <ul class="nav nav-tabs nav-tabs-purple mb-4 border-bottom border-purple">
            <li class="nav-item">
                <a class="nav-link <?= $activeTab === 'verifikasi' ? 'active' : '' ?>" href="?tab=verifikasi">
                    <i class="bi bi-shield-check me-1"></i> Pusat Verifikasi Cuti Se-Universitas
                    <?php if ($totalPendingUniv > 0): ?>
                        <span class="badge bg-danger rounded-pill ms-1"><?= $totalPendingUniv ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $activeTab === 'mandiri' ? 'active' : '' ?>" href="?tab=mandiri">
                    <i class="bi bi-person-circle me-1"></i> Pengajuan Mandiri Saya
                </a>
            </li>
        </ul>
    <?php endif; ?>

    <!-- ========================================== -->
    <!-- PANEL 1: PUSAT VERIFIKASI (ADMIN & REKTOR) -->
    <!-- ========================================== -->
    <?php if ($isVerifier && $activeTab === 'verifikasi'): ?>
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="stat-card d-flex align-items-center gap-3">
                    <div class="icon-circle" style="background: #fef3c7; color: #b45309;">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                    <div>
                        <span class="small d-block" style="color: var(--text-muted);">Perlu Tindakan (Pending)</span>
                        <h3 class="fw-bold mb-0 text-ink"><?= $totalPendingUniv ?> Berkas</h3>
                        <small style="color: var(--text-muted);">Menunggu persetujuan Anda</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card d-flex align-items-center gap-3">
                    <div class="icon-circle" style="background: #d1fae5; color: #059669;">
                        <i class="bi bi-check2-circle"></i>
                    </div>
                    <div>
                        <span class="small d-block" style="color: var(--text-muted);">Disetujui</span>
                        <h3 class="fw-bold mb-0 text-emerald"><?= $totalDisetujuiUniv ?> Permohonan</h3>
                        <small style="color: var(--text-muted);">Tersinkron ke presensi resmi</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card d-flex align-items-center gap-3">
                    <div class="icon-circle" style="background: #ffe4e6; color: #be123c;">
                        <i class="bi bi-x-circle"></i>
                    </div>
                    <div>
                        <span class="small d-block" style="color: var(--text-muted);">Ditolak</span>
                        <h3 class="fw-bold mb-0 text-danger"><?= $totalDitolakUniv ?> Permohonan</h3>
                        <small style="color: var(--text-muted);">Tidak memenuhi syarat</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="main-card overflow-hidden">
            <div class="p-4 border-bottom border-purple d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h5 class="fw-bold mb-1 text-ink">Daftar Pengajuan Cuti &amp; Izin Pegawai</h5>
                    <p class="small mb-0" style="color: var(--text-muted);">Klik tombol <strong>Verifikasi</strong> untuk menyetujui atau menolak permohonan beserta catatan resmi.</p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <div class="btn-group btn-group-sm">
                        <a href="?tab=verifikasi" class="btn <?= empty($statusFilter) ? 'btn-purple' : 'btn-outline-purple' ?>">Semua</a>
                        <a href="?tab=verifikasi&status_filter=Pending" class="btn <?= $statusFilter === 'Pending' ? 'btn-purple' : 'btn-outline-purple' ?>">Pending</a>
                        <a href="?tab=verifikasi&status_filter=Disetujui" class="btn <?= $statusFilter === 'Disetujui' ? 'btn-purple' : 'btn-outline-purple' ?>">Disetujui</a>
                        <a href="?tab=verifikasi&status_filter=Ditolak" class="btn <?= $statusFilter === 'Ditolak' ? 'btn-purple' : 'btn-outline-purple' ?>">Ditolak</a>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-purple table-hover align-middle">
                    <thead>
                        <tr>
                            <th class="ps-4">Data pegawai</th>
                            <th>Jenis &amp; periode cuti</th>
                            <th>Alasan &amp; dokumen</th>
                            <th>Status &amp; verifikator</th>
                            <th class="text-end pe-4">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($semuaPengajuan)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-5" style="color: var(--text-muted);">
                                    <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                                    Tidak ada data pengajuan permohonan cuti pada kategori ini.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($semuaPengajuan as $p): ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-ink"><?= htmlspecialchars($p['nama_lengkap']) ?></div>
                                        <div class="small" style="color: var(--text-muted);">NIP: <?= htmlspecialchars($p['nip']) ?></div>
                                        <small class="pill-cat-fungsional mt-1" style="font-size: 0.7rem; padding: 0.15rem 0.55rem;">
                                            <?= htmlspecialchars($p['nama_unit'] ?? '-') ?>
                                        </small>
                                    </td>
                                    <td>
                                        <span class="pill-cat-fungsional mb-1" style="font-size: 0.72rem;"><?= htmlspecialchars($p['jenis_pengajuan']) ?></span>
                                        <div class="small fw-semibold text-ink">
                                            <i class="bi bi-calendar3 me-1 text-lavender"></i>
                                            <?= date('d M Y', strtotime($p['tanggal_mulai'])) ?> - <?= date('d M Y', strtotime($p['tanggal_selesai'])) ?>
                                        </div>
                                        <small style="color: var(--text-muted);"><?= $p['jumlah_hari'] ?> hari kerja</small>
                                    </td>
                                    <td style="max-width: 240px;">
                                        <div class="small text-ink mb-1"><?= htmlspecialchars($p['alasan']) ?></div>
                                        <?php if (!empty($p['dokumen_pendukung'])): ?>
                                            <a href="../../<?= htmlspecialchars($p['dokumen_pendukung']) ?>" target="_blank" class="pill-pegawai-count" style="font-size: 0.72rem; padding: 0.15rem 0.55rem;">
                                                <i class="bi bi-paperclip"></i> Lihat Lampiran
                                            </a>
                                        <?php endif; ?>
                                        <?php if (!empty($p['catatan_verifikasi'])): ?>
                                            <div class="small fst-italic mt-1 ps-2" style="color: var(--text-muted); border-left: 2px solid #c084fc;">
                                                "<?= htmlspecialchars($p['catatan_verifikasi']) ?>"
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($p['status_verifikasi'] === 'Disetujui'): ?>
                                            <span class="pill-cat-staf"><i class="bi bi-check-circle-fill me-1"></i>Disetujui</span>
                                        <?php elseif ($p['status_verifikasi'] === 'Ditolak'): ?>
                                            <span class="pill-cat-struktural"><i class="bi bi-x-circle-fill me-1"></i>Ditolak</span>
                                        <?php else: ?>
                                            <span class="badge badge-terlambat-ringan px-2 py-1 rounded-pill"><i class="bi bi-hourglass-split me-1"></i>Pending</span>
                                        <?php endif; ?>
                                        <?php if (!empty($p['nama_verifikator'])): ?>
                                            <div class="mt-1" style="font-size: 0.72rem; color: var(--text-muted);">Oleh: <?= htmlspecialchars($p['nama_verifikator']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end pe-4">
                                        <button type="button" class="btn btn-sm btn-purple px-3" data-bs-toggle="modal" data-bs-target="#modalVerif<?= $p['id'] ?>">
                                            <i class="bi bi-pencil-square me-1"></i> Verifikasi
                                        </button>

                                        <!-- Modal Verifikasi Izin -->
                                        <div class="modal fade text-start" id="modalVerif<?= $p['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content">
                                                    <div class="modal-header px-4 py-3">
                                                        <h5 class="modal-title fw-bold text-ink fs-6">
                                                            <i class="bi bi-shield-check text-lavender me-2"></i>Verifikasi Permohonan Cuti
                                                        </h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form method="POST">
                                                        <div class="modal-body p-4">
                                                            <input type="hidden" name="aksi" value="verifikasi">
                                                            <input type="hidden" name="izin_id" value="<?= $p['id'] ?>">

                                                            <div class="p-3 rounded-3 mb-3 surface-soft-lavender">
                                                                <div class="fw-bold text-ink"><?= htmlspecialchars($p['nama_lengkap']) ?> (<?= htmlspecialchars($p['nip']) ?>)</div>
                                                                <div class="small" style="color: var(--text-muted);"><?= htmlspecialchars($p['nama_unit'] ?? '-') ?> &bull; <?= htmlspecialchars($p['nama_jabatan'] ?? '-') ?></div>
                                                                <hr class="my-2 border-purple">
                                                                <div class="small">
                                                                    <strong>Jenis:</strong> <?= htmlspecialchars($p['jenis_pengajuan']) ?><br>
                                                                    <strong>Periode:</strong> <?= date('d M Y', strtotime($p['tanggal_mulai'])) ?> s/d <?= date('d M Y', strtotime($p['tanggal_selesai'])) ?> (<?= $p['jumlah_hari'] ?> hari)<br>
                                                                    <strong>Alasan:</strong> <?= htmlspecialchars($p['alasan']) ?>
                                                                </div>
                                                            </div>

                                                            <div class="mb-3">
                                                                <label class="form-label small fw-semibold text-purple-soft">Keputusan Verifikasi <span class="text-danger">*</span></label>
                                                                <select name="status_verifikasi" class="form-select" required>
                                                                    <option value="Disetujui" <?= $p['status_verifikasi'] === 'Disetujui' ? 'selected' : '' ?>>Setujui Permohonan (Sinkron ke Presensi)</option>
                                                                    <option value="Ditolak" <?= $p['status_verifikasi'] === 'Ditolak' ? 'selected' : '' ?>>Tolak Permohonan</option>
                                                                    <option value="Pending" <?= $p['status_verifikasi'] === 'Pending' ? 'selected' : '' ?>>Pending (Tangguhkan)</option>
                                                                </select>
                                                            </div>

                                                            <div class="mb-3">
                                                                <label class="form-label small fw-semibold text-purple-soft">Catatan / Alasan Keputusan</label>
                                                                <textarea name="catatan_verifikasi" class="form-control" rows="3" placeholder="Masukkan catatan resmi verifikasi atau alasan penolakan..."><?= htmlspecialchars($p['catatan_verifikasi'] ?? '') ?></textarea>
                                                            </div>

                                                            <div class="p-2 px-3 rounded-3 small surface-soft-lavender text-purple-soft">
                                                                <i class="bi bi-info-circle me-1"></i>
                                                                Permohonan yang <strong>Disetujui</strong> otomatis mengisi kehadiran pegawai sebagai <em><?= $p['jenis_pengajuan'] === 'Sakit' ? 'Sakit' : 'Izin' ?></em> pada modul Presensi.
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer px-4 py-3">
                                                            <button type="button" class="btn btn-outline-purple btn-sm" data-bs-dismiss="modal">Batal</button>
                                                            <button type="submit" class="btn btn-purple btn-sm px-4">
                                                                <i class="bi bi-save me-1"></i> Simpan Keputusan
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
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

    <!-- ========================================== -->
    <!-- PANEL 2: PENGAJUAN MANDIRI PEGAWAI         -->
    <!-- ========================================== -->
    <?php if (!$isVerifier || $activeTab === 'mandiri'): ?>
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="stat-card d-flex align-items-center gap-3">
                    <div class="icon-circle" style="background: #f3e8ff; color: #7e22ce;">
                        <i class="bi bi-calendar2-heart"></i>
                    </div>
                    <div>
                        <span class="small d-block" style="color: var(--text-muted);">Sisa Kuota Cuti Tahunan</span>
                        <h3 class="fw-bold mb-0 text-ink"><?= $sisaCuti ?> Hari</h3>
                        <small style="color: var(--text-muted);">Dari alokasi <?= $kuotaTahunan ?> hari/tahun</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card d-flex align-items-center gap-3">
                    <div class="icon-circle" style="background: #fef3c7; color: #b45309;">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                    <div>
                        <span class="small d-block" style="color: var(--text-muted);">Menunggu Persetujuan</span>
                        <h3 class="fw-bold mb-0 text-ink"><?= $totalPending ?> Pengajuan</h3>
                        <small style="color: var(--text-muted);">Proses verifikasi atasan</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card d-flex align-items-center gap-3">
                    <div class="icon-circle" style="background: #d1fae5; color: #059669;">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <div>
                        <span class="small d-block" style="color: var(--text-muted);">Sinkronisasi Presensi</span>
                        <h3 class="fw-bold mb-0 text-emerald">Otomatis</h3>
                        <small style="color: var(--text-muted);">Terdaftar resmi di rekap kehadiran</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="main-card p-4">
                    <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom border-purple">
                        <i class="bi bi-pencil-square text-lavender fs-5"></i>
                        <h5 class="fw-bold mb-0 text-ink">Form Pengajuan Izin / Cuti</h5>
                    </div>

                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="aksi" value="ajukan">

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-purple-soft">Jenis Pengajuan</label>
                            <select name="jenis_pengajuan" class="form-select" required>
                                <option value="Izin Penting">Izin Penting (Keperluan Pribadi)</option>
                                <option value="Sakit">Sakit (Keterangan Dokter)</option>
                                <option value="Cuti Tahunan">Cuti Tahunan Pegawai</option>
                                <option value="Cuti Melahirkan">Cuti Melahirkan</option>
                            </select>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col">
                                <label class="form-label small fw-semibold text-purple-soft">Tanggal Mulai</label>
                                <input type="date" name="tanggal_mulai" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="col">
                                <label class="form-label small fw-semibold text-purple-soft">Tanggal Selesai</label>
                                <input type="date" name="tanggal_selesai" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-purple-soft">Alasan / Keperluan Permohonan</label>
                            <textarea name="alasan" class="form-control" rows="3" placeholder="Tuliskan keterangan dan alasan permohonan secara jelas..." required></textarea>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-semibold text-purple-soft">Lampiran Dokumen Pendukung (Opsional)</label>
                            <input type="file" name="dokumen" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                            <small style="color: var(--text-muted); font-size: 0.75rem;">Surat keterangan dokter atau surat dinas (PDF/Gambar maks. 2MB).</small>
                        </div>

                        <button type="submit" class="btn btn-purple w-100 py-2">
                            <i class="bi bi-send me-1"></i> Kirim Permohonan Izin
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="main-card overflow-hidden p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom border-purple">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-card-checklist text-lavender fs-5"></i>
                            <h5 class="fw-bold mb-0 text-ink">Riwayat Permohonan Saya</h5>
                        </div>
                        <span class="pill-cat-fungsional">Pegawai ID: <?= $pegawaiIdAktif ?></span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-purple table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Jenis &amp; periode</th>
                                    <th>Alasan</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($riwayatIzin)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-4" style="color: var(--text-muted);">Belum ada riwayat permohonan izin atau cuti.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($riwayatIzin as $izin): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold text-ink"><?= htmlspecialchars($izin['jenis_pengajuan']) ?></div>
                                                <small style="color: var(--text-muted);">
                                                    <i class="bi bi-calendar-event me-1"></i>
                                                    <?= date('d M Y', strtotime($izin['tanggal_mulai'])) ?> - <?= date('d M Y', strtotime($izin['tanggal_selesai'])) ?>
                                                    (<?= $izin['jumlah_hari'] ?> hari)
                                                </small>
                                                <?php if (!empty($izin['dokumen_pendukung'])): ?>
                                                    <div class="mt-1">
                                                        <a href="../../<?= htmlspecialchars($izin['dokumen_pendukung']) ?>" target="_blank" class="pill-pegawai-count" style="font-size: 0.7rem; padding: 0.15rem 0.5rem;">
                                                            <i class="bi bi-paperclip"></i> Dokumen Lampiran
                                                        </a>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td style="max-width: 180px;">
                                                <span class="small d-block text-truncate" title="<?= htmlspecialchars($izin['alasan']) ?>">
                                                    <?= htmlspecialchars($izin['alasan']) ?>
                                                </span>
                                                <?php if (!empty($izin['catatan_verifikasi'])): ?>
                                                    <small class="text-lavender d-block fst-italic">
                                                        <i class="bi bi-chat-quote"></i> "<?= htmlspecialchars($izin['catatan_verifikasi']) ?>"
                                                    </small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($izin['status_verifikasi'] === 'Disetujui'): ?>
                                                    <span class="pill-cat-staf"><i class="bi bi-check-circle me-1"></i>Disetujui</span>
                                                <?php elseif ($izin['status_verifikasi'] === 'Ditolak'): ?>
                                                    <span class="pill-cat-struktural"><i class="bi bi-x-circle me-1"></i>Ditolak</span>
                                                <?php else: ?>
                                                    <span class="badge badge-terlambat-ringan px-2 py-1 rounded-pill"><i class="bi bi-hourglass me-1"></i>Menunggu</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end">
                                                <?php if ($izin['status_verifikasi'] === 'Pending'): ?>
                                                    <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan permohonan ini?');">
                                                        <input type="hidden" name="aksi" value="batalkan">
                                                        <input type="hidden" name="izin_id" value="<?= $izin['id'] ?>">
                                                        <button type="submit" class="btn-icon-ghost danger" title="Batalkan">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <small style="color: var(--text-dim);"><i class="bi bi-lock-fill"></i> Terverifikasi</small>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3 p-3 rounded-3 surface-soft-lavender">
                        <small class="d-block" style="color: var(--text-muted);">
                            <i class="bi bi-info-circle text-lavender me-1"></i>
                            <strong>Catatan Integrasi:</strong> Permohonan berstatus <strong>Disetujui</strong> otomatis masuk ke rekapitulasi presensi harian sebagai <em>Izin</em> atau <em>Sakit</em>.
                        </small>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

<?php render_admin_shell_end(); ?>
</body>
</html>
