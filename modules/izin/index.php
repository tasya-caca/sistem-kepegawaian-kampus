<?php
require_once __DIR__ . '/izin_handler.php';
require_once __DIR__ . '/../auth/auth_helper.php';

$handler = new IzinHandler($pdo);
$message = '';
$messageType = '';

$pegawaiIdAktif = $_SESSION['pegawai_id'] ?? 1;
$userRole       = strtolower($_SESSION['role'] ?? 'pegawai');
$currentUserId  = $_SESSION['user_id'] ?? 1;
$isVerifier     = in_array($userRole, ['admin', 'rektor']);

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
    
    // Hitung statistik seluruh pengajuan
    $semuaTanpaFilter = $handler->getAllPengajuanIzin();
    foreach ($semuaTanpaFilter as $p) {
        if ($p['status_verifikasi'] === 'Pending') $totalPendingUniv++;
        elseif ($p['status_verifikasi'] === 'Disetujui') $totalDisetujuiUniv++;
        elseif ($p['status_verifikasi'] === 'Ditolak') $totalDitolakUniv++;
    }
}

// Cek tab aktif dari URL atau default
$activeTab = $_GET['tab'] ?? ($isVerifier ? 'verifikasi' : 'mandiri');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Layanan Pengajuan & Verifikasi Cuti / Izin - Sistem Kepegawaian</title>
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
        .nav-tabs .nav-link { color: #64748b; font-weight: 500; border: none; border-bottom: 2px solid transparent; padding: 0.75rem 1.25rem; }
        .nav-tabs .nav-link.active { color: var(--primary); font-weight: 600; background: transparent; border-bottom: 2px solid var(--primary); }
    </style>
</head>
<body>
<div class="container py-4" style="max-width: 1180px;">

    <!-- Header Halaman -->
    <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
        <div class="d-flex align-items-center gap-3">
            <a href="../../dashboard.php" class="btn btn-outline-secondary rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;" title="Kembali ke Dashboard">
                <i class="bi bi-arrow-left fs-5"></i>
            </a>
            <div>
                <h4 class="mb-0 fw-bold text-dark"><i class="bi bi-file-earmark-medical text-primary me-2"></i>Pengajuan & Verifikasi Cuti Pegawai</h4>
                <small class="text-muted">Formulir permohonan izin mandiri, tracking status persetujuan, dan sinkronisasi presensi</small>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <?php if ($userRole === 'admin'): ?>
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2 fw-semibold">
                    <i class="bi bi-shield-lock me-1"></i> Mode Admin Kepegawaian
                </span>
            <?php elseif ($userRole === 'rektor'): ?>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 fw-semibold">
                    <i class="bi bi-award me-1"></i> Mode Pimpinan / Rektor
                </span>
            <?php endif; ?>
            <a href="../../dashboard.php" class="btn btn-outline-primary btn-sm px-3 py-2 fw-medium">
                <i class="bi bi-house me-1"></i> Dashboard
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

    <!-- Nav Tabs Jika Pengguna adalah Verifikator (Admin / Rektor) -->
    <?php if ($isVerifier): ?>
        <ul class="nav nav-tabs mb-4">
            <li class="nav-item">
                <a class="nav-link <?= $activeTab === 'verifikasi' ? 'active' : '' ?>" href="?tab=verifikasi">
                    <i class="bi bi-shield-check me-1"></i> Pusat Verifikasi Cuti Se-Universitas
                    <?php if ($totalPendingUniv > 0): ?>
                        <span class="badge bg-danger ms-1"><?= $totalPendingUniv ?></span>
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
        <!-- Kartu Statistik Universitas -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="stat-card d-flex align-items-center gap-3">
                    <div class="bg-warning bg-opacity-10 text-warning rounded-3 p-3 fs-3">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                    <div>
                        <span class="text-muted small d-block">Perlu Tindakan (Pending)</span>
                        <h3 class="fw-bold mb-0 text-dark"><?= $totalPendingUniv ?> Berkas</h3>
                        <small class="text-muted">Menunggu persetujuan Anda</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card d-flex align-items-center gap-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-3 p-3 fs-3">
                        <i class="bi bi-check2-circle"></i>
                    </div>
                    <div>
                        <span class="text-muted small d-block">Disetujui</span>
                        <h3 class="fw-bold mb-0 text-success"><?= $totalDisetujuiUniv ?> Permohonan</h3>
                        <small class="text-muted">Tersinkron ke presensi resmi</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card d-flex align-items-center gap-3">
                    <div class="bg-danger bg-opacity-10 text-danger rounded-3 p-3 fs-3">
                        <i class="bi bi-x-circle"></i>
                    </div>
                    <div>
                        <span class="text-muted small d-block">Ditolak</span>
                        <h3 class="fw-bold mb-0 text-danger"><?= $totalDitolakUniv ?> Permohonan</h3>
                        <small class="text-muted">Tidak memenuhi syarat</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="main-card p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
                <div>
                    <h5 class="fw-bold mb-1 text-dark"><i class="bi bi-patch-check-fill text-primary me-2"></i>Daftar Pengajuan Cuti & Izin Pegawai</h5>
                    <p class="text-muted small mb-0">Klik tombol <strong>Verifikasi</strong> untuk menyetujui atau menolak permohonan beserta catatan resmi.</p>
                </div>
                <!-- Filter Status -->
                <div class="d-flex align-items-center gap-2">
                    <label class="small text-muted fw-semibold">Filter Status:</label>
                    <div class="btn-group btn-group-sm">
                        <a href="?tab=verifikasi" class="btn <?= empty($statusFilter) ? 'btn-primary' : 'btn-outline-secondary' ?>">Semua</a>
                        <a href="?tab=verifikasi&status_filter=Pending" class="btn <?= $statusFilter === 'Pending' ? 'btn-warning text-dark' : 'btn-outline-secondary' ?>">Pending</a>
                        <a href="?tab=verifikasi&status_filter=Disetujui" class="btn <?= $statusFilter === 'Disetujui' ? 'btn-success' : 'btn-outline-secondary' ?>">Disetujui</a>
                        <a href="?tab=verifikasi&status_filter=Ditolak" class="btn <?= $statusFilter === 'Ditolak' ? 'btn-danger' : 'btn-outline-secondary' ?>">Ditolak</a>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Data Pegawai</th>
                            <th>Jenis & Periode Cuti</th>
                            <th>Alasan & Dokumen</th>
                            <th>Status & Verifikator</th>
                            <th class="text-end pe-3">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($semuaPengajuan)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    Tidak ada data pengajuan permohonan cuti pada kategori ini.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($semuaPengajuan as $p): ?>
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($p['nama_lengkap']) ?></div>
                                        <div class="small text-muted">NIP: <?= htmlspecialchars($p['nip']) ?></div>
                                        <small class="badge bg-light text-dark border">
                                            <?= htmlspecialchars($p['nama_unit'] ?? '-') ?> &bull; <?= htmlspecialchars($p['nama_jabatan'] ?? '-') ?>
                                        </small>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle mb-1">
                                            <?= htmlspecialchars($p['jenis_pengajuan']) ?>
                                        </span>
                                        <div class="small fw-semibold text-dark">
                                            <i class="bi bi-calendar3 me-1 text-muted"></i>
                                            <?= date('d M Y', strtotime($p['tanggal_mulai'])) ?> - <?= date('d M Y', strtotime($p['tanggal_selesai'])) ?>
                                        </div>
                                        <small class="text-muted"><?= $p['jumlah_hari'] ?> hari kerja</small>
                                    </td>
                                    <td style="max-width: 240px;">
                                        <div class="small text-dark mb-1" title="<?= htmlspecialchars($p['alasan']) ?>">
                                            <?= htmlspecialchars($p['alasan']) ?>
                                        </div>
                                        <?php if (!empty($p['dokumen_pendukung'])): ?>
                                            <a href="../../<?= htmlspecialchars($p['dokumen_pendukung']) ?>" target="_blank" class="badge bg-light text-primary border text-decoration-none">
                                                <i class="bi bi-paperclip"></i> Lihat Lampiran
                                            </a>
                                        <?php endif; ?>
                                        <?php if (!empty($p['catatan_verifikasi'])): ?>
                                            <div class="small text-muted fst-italic mt-1 border-start border-2 ps-2">
                                                <i class="bi bi-chat-left-text me-1"></i>"<?= htmlspecialchars($p['catatan_verifikasi']) ?>"
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($p['status_verifikasi'] === 'Disetujui'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                                <i class="bi bi-check-circle-fill me-1"></i> Disetujui
                                            </span>
                                        <?php elseif ($p['status_verifikasi'] === 'Ditolak'): ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                                <i class="bi bi-x-circle-fill me-1"></i> Ditolak
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1">
                                                <i class="bi bi-hourglass-split me-1"></i> Pending
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($p['nama_verifikator'])): ?>
                                            <div class="text-muted" style="font-size: 0.72rem;">Oleh: <?= htmlspecialchars($p['nama_verifikator']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end pe-3">
                                        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalVerif<?= $p['id'] ?>">
                                            <i class="bi bi-pencil-square me-1"></i> Verifikasi
                                        </button>

                                        <!-- Modal Verifikasi Izin -->
                                        <div class="modal fade text-start" id="modalVerif<?= $p['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content border-0 shadow">
                                                    <div class="modal-header bg-light">
                                                        <h5 class="modal-title fw-bold text-dark fs-6">
                                                            <i class="bi bi-shield-check text-primary me-2"></i>Verifikasi Permohonan Cuti
                                                        </h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form method="POST">
                                                        <div class="modal-body p-4">
                                                            <input type="hidden" name="aksi" value="verifikasi">
                                                            <input type="hidden" name="izin_id" value="<?= $p['id'] ?>">

                                                            <!-- Info Pegawai -->
                                                            <div class="p-3 bg-light rounded-3 mb-3 border">
                                                                <div class="fw-bold text-dark"><?= htmlspecialchars($p['nama_lengkap']) ?> (<?= htmlspecialchars($p['nip']) ?>)</div>
                                                                <div class="small text-muted"><?= htmlspecialchars($p['nama_unit'] ?? '-') ?> &bull; <?= htmlspecialchars($p['nama_jabatan'] ?? '-') ?></div>
                                                                <hr class="my-2">
                                                                <div class="small">
                                                                    <strong>Jenis:</strong> <?= htmlspecialchars($p['jenis_pengajuan']) ?><br>
                                                                    <strong>Periode:</strong> <?= date('d M Y', strtotime($p['tanggal_mulai'])) ?> s/d <?= date('d M Y', strtotime($p['tanggal_selesai'])) ?> (<?= $p['jumlah_hari'] ?> hari)<br>
                                                                    <strong>Alasan:</strong> <?= htmlspecialchars($p['alasan']) ?>
                                                                </div>
                                                            </div>

                                                            <div class="mb-3">
                                                                <label class="form-label small fw-semibold">Keputusan Verifikasi <span class="text-danger">*</span></label>
                                                                <select name="status_verifikasi" class="form-select" required>
                                                                    <option value="Disetujui" <?= $p['status_verifikasi'] === 'Disetujui' ? 'selected' : '' ?>>Setujui Permohonan (Sinkron ke Presensi)</option>
                                                                    <option value="Ditolak" <?= $p['status_verifikasi'] === 'Ditolak' ? 'selected' : '' ?>>Tolak Permohonan</option>
                                                                    <option value="Pending" <?= $p['status_verifikasi'] === 'Pending' ? 'selected' : '' ?>>Pending (Tangguhkan)</option>
                                                                </select>
                                                            </div>

                                                            <div class="mb-3">
                                                                <label class="form-label small fw-semibold">Catatan / Alasan Keputusan</label>
                                                                <textarea name="catatan_verifikasi" class="form-control" rows="3" placeholder="Masukkan catatan resmi verifikasi atau alasan penolakan..."><?= htmlspecialchars($p['catatan_verifikasi'] ?? '') ?></textarea>
                                                                <small class="text-muted" style="font-size: 0.75rem;">Catatan ini akan dapat dilihat langsung oleh pegawai yang bersangkutan.</small>
                                                            </div>

                                                            <div class="alert alert-info py-2 px-3 small mb-0">
                                                                <i class="bi bi-info-circle me-1"></i>
                                                                Permohonan yang <strong>Disetujui</strong> akan otomatis mengisi kehadiran pegawai sebagai <em><?= $p['jenis_pengajuan'] === 'Sakit' ? 'Sakit' : 'Izin' ?></em> pada modul Presensi.
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer bg-light">
                                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                                            <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold">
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
        <!-- Ringkasan Kuota Cuti & Status Pegawai Aktif -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="stat-card d-flex align-items-center gap-3">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-3 p-3 fs-3">
                        <i class="bi bi-calendar2-heart"></i>
                    </div>
                    <div>
                        <span class="text-muted small d-block">Sisa Kuota Cuti Tahunan</span>
                        <h3 class="fw-bold mb-0 text-dark"><?= $sisaCuti ?> Hari</h3>
                        <small class="text-muted">Dari total alokasi <?= $kuotaTahunan ?> hari/tahun</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card d-flex align-items-center gap-3">
                    <div class="bg-warning bg-opacity-10 text-warning rounded-3 p-3 fs-3">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                    <div>
                        <span class="text-muted small d-block">Menunggu Persetujuan</span>
                        <h3 class="fw-bold mb-0 text-dark"><?= $totalPending ?> Pengajuan</h3>
                        <small class="text-muted">Proses verifikasi oleh atasan</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card d-flex align-items-center gap-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-3 p-3 fs-3">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <div>
                        <span class="text-muted small d-block">Sinkronisasi Presensi</span>
                        <h3 class="fw-bold mb-0 text-success">Otomatis</h3>
                        <small class="text-muted">Terdaftar resmi di rekap kehadiran</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Form Pengajuan Izin -->
            <div class="col-lg-5">
                <div class="main-card p-4">
                    <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                        <i class="bi bi-pencil-square text-primary fs-5"></i>
                        <h5 class="fw-bold mb-0 text-dark">Form Pengajuan Izin / Cuti</h5>
                    </div>

                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="aksi" value="ajukan">

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Jenis Pengajuan</label>
                            <select name="jenis_pengajuan" class="form-select" required>
                                <option value="Izin Penting">Izin Penting (Keperluan Pribadi)</option>
                                <option value="Sakit">Sakit (Keterangan Dokter)</option>
                                <option value="Cuti Tahunan">Cuti Tahunan Pegawai</option>
                                <option value="Cuti Melahirkan">Cuti Melahirkan</option>
                            </select>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col">
                                <label class="form-label small fw-semibold">Tanggal Mulai</label>
                                <input type="date" name="tanggal_mulai" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="col">
                                <label class="form-label small fw-semibold">Tanggal Selesai</label>
                                <input type="date" name="tanggal_selesai" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Alasan / Keperluan Permohonan</label>
                            <textarea name="alasan" class="form-control" rows="3" placeholder="Tuliskan keterangan dan alasan permohonan secara jelas..." required></textarea>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Lampiran Dokumen Pendukung (Opsional)</label>
                            <input type="file" name="dokumen" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                            <small class="text-muted" style="font-size: 0.75rem;">Surat keterangan dokter atau surat dinas (PDF/Gambar maks. 2MB).</small>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold shadow-sm">
                            <i class="bi bi-send me-1"></i> Kirim Permohonan Izin
                        </button>
                    </form>
                </div>
            </div>

            <!-- Tabel Riwayat Permohonan Mandiri -->
            <div class="col-lg-7">
                <div class="main-card p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-card-checklist text-primary fs-5"></i>
                            <h5 class="fw-bold mb-0 text-dark">Riwayat Permohonan Saya</h5>
                        </div>
                        <span class="badge bg-light text-dark border small px-2 py-1">Pegawai ID: <?= $pegawaiIdAktif ?></span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Jenis & Periode</th>
                                    <th>Alasan</th>
                                    <th>Status</th>
                                    <th class="text-end pe-3">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($riwayatIzin)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">Belum ada riwayat permohonan izin atau cuti.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($riwayatIzin as $izin): ?>
                                        <tr>
                                            <td class="ps-3">
                                                <div class="fw-bold text-dark"><?= htmlspecialchars($izin['jenis_pengajuan']) ?></div>
                                                <small class="text-muted">
                                                    <i class="bi bi-calendar-event me-1"></i>
                                                    <?= date('d M Y', strtotime($izin['tanggal_mulai'])) ?> - <?= date('d M Y', strtotime($izin['tanggal_selesai'])) ?>
                                                    (<?= $izin['jumlah_hari'] ?> hari)
                                                </small>
                                                <?php if (!empty($izin['dokumen_pendukung'])): ?>
                                                    <div class="mt-1">
                                                        <a href="../../<?= htmlspecialchars($izin['dokumen_pendukung']) ?>" target="_blank" class="badge bg-light text-primary border text-decoration-none">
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
                                                    <small class="text-primary d-block fst-italic">
                                                        <i class="bi bi-chat-quote"></i> "<?= htmlspecialchars($izin['catatan_verifikasi']) ?>"
                                                    </small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($izin['status_verifikasi'] === 'Disetujui'): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                                        <i class="bi bi-check-circle me-1"></i> Disetujui
                                                    </span>
                                                <?php elseif ($izin['status_verifikasi'] === 'Ditolak'): ?>
                                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                                        <i class="bi bi-x-circle me-1"></i> Ditolak
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1">
                                                        <i class="bi bi-hourglass me-1"></i> Menunggu
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end pe-3">
                                                <?php if ($izin['status_verifikasi'] === 'Pending'): ?>
                                                    <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan permohonan ini?');">
                                                        <input type="hidden" name="aksi" value="batalkan">
                                                        <input type="hidden" name="izin_id" value="<?= $izin['id'] ?>">
                                                        <button type="submit" class="btn btn-outline-danger btn-sm">
                                                            <i class="bi bi-trash me-1"></i> Batalkan
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <small class="text-muted"><i class="bi bi-lock-fill"></i> Terverifikasi</small>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3 p-3 bg-light rounded-3 border">
                        <small class="text-muted d-block">
                            <i class="bi bi-info-circle text-primary me-1"></i>
                            <strong>Catatan Integrasi:</strong> Apabila permohonan berstatus <strong>Disetujui</strong>, sistem Kepegawaian secara otomatis memasukkan jadwal tersebut ke rekapitulasi presensi harian sebagai status <em>Izin</em> atau <em>Sakit</em> sehingga pegawai tidak tercatat Alpa.
                        </small>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
