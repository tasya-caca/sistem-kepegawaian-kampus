<?php
require_once __DIR__ . '/izin_handler.php';

$handler = new IzinHandler($pdo);
$message = '';
$messageType = '';

$pegawaiIdAktif = 1;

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
        $catatan     = $_POST['catatan_verifikasi'] ?? 'Disetujui oleh Atasan Langsung';

        $res = $handler->verifikasiIzin($izinId, $statusVerif, $catatan, 1);
        $message = $res['message'];
        $messageType = $res['status'];
    } elseif ($_POST['aksi'] === 'batalkan') {
        $izinId = (int)$_POST['izin_id'];
        $res = $handler->batalkanIzin($izinId, $pegawaiIdAktif);
        $message = $res['message'];
        $messageType = $res['status'];
    }
}

$riwayatIzin = $handler->getRiwayatIzinPegawai($pegawaiIdAktif);

// Hitung rekap kuota cuti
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
                <h4 class="mb-0 fw-bold text-dark"><i class="bi bi-file-earmark-medical text-primary me-2"></i>Pengajuan & Verifikasi Cuti Pegawai</h4>
                <small class="text-muted">Formulir permohonan izin mandiri, tracking status persetujuan, dan sinkronisasi presensi</small>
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

    <!-- Ringkasan Kuota Cuti & Status -->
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

        <!-- Tabel Riwayat & Status Verifikasi -->
        <div class="col-lg-7">
            <div class="main-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-card-checklist text-primary fs-5"></i>
                        <h5 class="fw-bold mb-0 text-dark">Riwayat Permohonan & Verifikasi</h5>
                    </div>
                    <span class="badge bg-light text-dark border small px-2 py-1">Role: Pegawai & Reviewer</span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Jenis & Periode</th>
                                <th>Alasan</th>
                                <th>Status</th>
                                <th class="text-end pe-3">Aksi / Verifikasi</th>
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
                                                <small class="text-success d-block fst-italic">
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
                                                <div class="dropdown d-inline-block">
                                                    <button class="btn btn-sm btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                        Tindakan
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                                        <li><h6 class="dropdown-header">Verifikasi Atasan/Admin</h6></li>
                                                        <li>
                                                            <form method="POST">
                                                                <input type="hidden" name="aksi" value="verifikasi">
                                                                <input type="hidden" name="izin_id" value="<?= $izin['id'] ?>">
                                                                <input type="hidden" name="status_verifikasi" value="Disetujui">
                                                                <input type="hidden" name="catatan_verifikasi" value="Disetujui oleh Pimpinan Fakultas">
                                                                <button type="submit" class="dropdown-item text-success">
                                                                    <i class="bi bi-check-lg me-2"></i> Setujui Permohonan
                                                                </button>
                                                            </form>
                                                        </li>
                                                        <li>
                                                            <form method="POST">
                                                                <input type="hidden" name="aksi" value="verifikasi">
                                                                <input type="hidden" name="izin_id" value="<?= $izin['id'] ?>">
                                                                <input type="hidden" name="status_verifikasi" value="Ditolak">
                                                                <input type="hidden" name="catatan_verifikasi" value="Tidak dapat disetujui karena bentrok jadwal perkuliahan">
                                                                <button type="submit" class="dropdown-item text-danger">
                                                                    <i class="bi bi-x-lg me-2"></i> Tolak Permohonan
                                                                </button>
                                                            </form>
                                                        </li>
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li>
                                                            <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan permohonan ini?');">
                                                                <input type="hidden" name="aksi" value="batalkan">
                                                                <input type="hidden" name="izin_id" value="<?= $izin['id'] ?>">
                                                                <button type="submit" class="dropdown-item text-muted">
                                                                    <i class="bi bi-trash me-2"></i> Batalkan Pengajuan
                                                                </button>
                                                            </form>
                                                        </li>
                                                    </ul>
                                                </div>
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

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
