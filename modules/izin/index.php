<?php
require_once __DIR__ . '/izin_handler.php';

$handler = new IzinHandler($pdo);
$message = '';
$messageType = '';

$pegawaiIdAktif = 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'ajukan') {
    $jenis      = $_POST['jenis_pengajuan'] ?? 'Izin Penting';
    $tglMulai   = $_POST['tanggal_mulai'] ?? date('Y-m-d');
    $tglSelesai = $_POST['tanggal_selesai'] ?? date('Y-m-d');
    $alasan     = $_POST['alasan'] ?? '';
    $fileDoc    = $_FILES['dokumen'] ?? null;

    $res = $handler->ajukanIzin($pegawaiIdAktif, $jenis, $tglMulai, $tglSelesai, $alasan, $fileDoc);
    $message = $res['message'];
    $messageType = $res['status'];
}

$riwayatIzin = $handler->getRiwayatIzinPegawai($pegawaiIdAktif);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modul Pengajuan Izin & Cuti - Tasya</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
        <div>
            <h3 class="mb-0 text-primary"><i class="bi bi-file-earmark-medical"></i> Modul Pengajuan & Verifikasi Izin / Cuti</h3>
            <small class="text-muted">Modul Pengerjaan: <strong>Agustina Tasya Tara (24.N1.0019)</strong> - Backend & Database Specialist</small>
        </div>
        <div>
            <a href="../presensi/index.php" class="btn btn-outline-secondary btn-sm me-1"><i class="bi bi-clock-history"></i> Presensi Harian</a>
            <a href="../sks/index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-mortarboard"></i> Beban SKS Dosen</a>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show">
            <i class="bi bi-check-circle me-1"></i> <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Form Pengajuan Izin -->
        <div class="col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3">
                    <h5 class="card-title mb-0"><i class="bi bi-pencil-square text-primary"></i> Form Pengajuan Cuti / Izin</h5>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="aksi" value="ajukan">
                        
                        <div class="mb-3">
                            <label class="form-label">Jenis Pengajuan</label>
                            <select name="jenis_pengajuan" class="form-select" required>
                                <option value="Izin Penting">Izin Penting</option>
                                <option value="Sakit">Sakit</option>
                                <option value="Cuti Tahunan">Cuti Tahunan</option>
                                <option value="Cuti Melahirkan">Cuti Melahirkan</option>
                            </select>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col">
                                <label class="form-label">Tanggal Mulai</label>
                                <input type="date" name="tanggal_mulai" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="col">
                                <label class="form-label">Tanggal Selesai</label>
                                <input type="date" name="tanggal_selesai" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Alasan Cuti / Izin</label>
                            <textarea name="alasan" class="form-control" rows="3" placeholder="Tuliskan alasan lengkap..." required></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Dokumen Pendukung (Opsional)</label>
                            <input type="file" name="dokumen" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                            <small class="text-muted">Surat dokter atau surat pengantar (PDF/Gambar).</small>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-send me-1"></i> Kirim Pengajuan
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tabel Riwayat & Status Verifikasi -->
        <div class="col-lg-7">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3">
                    <h5 class="card-title mb-0"><i class="bi bi-clock-history text-primary"></i> Riwayat Pengajuan Izin & Status Verifikasi</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Jenis</th>
                                    <th>Rentang Tanggal</th>
                                    <th>Durasi</th>
                                    <th>Alasan</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($riwayatIzin)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">Belum ada pengajuan cuti/izin.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($riwayatIzin as $izin): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($izin['jenis_pengajuan']) ?></strong></td>
                                            <td><small><?= date('d/m/Y', strtotime($izin['tanggal_mulai'])) ?> s/d <?= date('d/m/Y', strtotime($izin['tanggal_selesai'])) ?></small></td>
                                            <td><?= $izin['jumlah_hari'] ?> hari</td>
                                            <td><?= htmlspecialchars($izin['alasan']) ?></td>
                                            <td>
                                                <?php if ($izin['status_verifikasi'] === 'Disetujui'): ?>
                                                    <span class="badge bg-success">Disetujui</span>
                                                <?php elseif ($izin['status_verifikasi'] === 'Ditolak'): ?>
                                                    <span class="badge bg-danger">Ditolak</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning text-dark">Pending</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
