<?php
require_once __DIR__ . '/sks_handler.php';

$handler = new SksHandler($pdo);
$message = '';
$messageType = '';

$dosenIdAktif = 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'tambah') {
    $semester    = $_POST['semester'] ?? 'Gasal';
    $thnAkademik = $_POST['tahun_akademik'] ?? '2026/2027';
    $kodeMk      = $_POST['kode_mk'] ?? '';
    $namaMk      = $_POST['nama_mk'] ?? '';
    $sks         = (int)($_POST['sks'] ?? 1);
    $kelas       = $_POST['kelas'] ?? 'A';

    $res = $handler->tambahBebanMengajar($dosenIdAktif, $semester, $thnAkademik, $kodeMk, $namaMk, $sks, $kelas);
    $message = $res['message'];
    $messageType = $res['status'];
}

$dataSks = $handler->getBebanMengajarDosen($dosenIdAktif);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modul Beban Mengajar Dosen (SKS) - Tasya</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
        <div>
            <h3 class="mb-0 text-primary"><i class="bi bi-mortarboard"></i> Modul Beban Mengajar Dosen (SKS)</h3>
            <small class="text-muted">Modul Pengerjaan: <strong>Agustina Tasya Tara (24.N1.0019)</strong> - Backend & Database Specialist</small>
        </div>
        <div>
            <a href="../presensi/index.php" class="btn btn-outline-secondary btn-sm me-1"><i class="bi bi-clock-history"></i> Presensi Harian</a>
            <a href="../izin/index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-earmark-medical"></i> Modul Izin</a>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show">
            <i class="bi bi-check-circle me-1"></i> <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Form Input Beban Mengajar -->
        <div class="col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3">
                    <h5 class="card-title mb-0"><i class="bi bi-plus-circle text-primary"></i> Input Beban Mengajar Dosen</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="aksi" value="tambah">

                        <div class="row g-2 mb-3">
                            <div class="col">
                                <label class="form-label">Semester</label>
                                <select name="semester" class="form-select">
                                    <option value="Gasal">Gasal</option>
                                    <option value="Genap">Genap</option>
                                    <option value="Pendek">Pendek</option>
                                </select>
                            </div>
                            <div class="col">
                                <label class="form-label">Tahun Akademik</label>
                                <input type="text" name="tahun_akademik" class="form-control" value="2026/2027" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Kode Mata Kuliah</label>
                            <input type="text" name="kode_mk" class="form-control" placeholder="Contoh: SI-204" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nama Mata Kuliah</label>
                            <input type="text" name="nama_mk" class="form-control" placeholder="Contoh: Manajemen Proyek SI" required>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col">
                                <label class="form-label">Jumlah SKS</label>
                                <input type="number" name="sks" class="form-control" min="1" max="6" value="3" required>
                            </div>
                            <div class="col">
                                <label class="form-label">Kelas</label>
                                <input type="text" name="kelas" class="form-control" placeholder="Contoh: 01 / A" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-save me-1"></i> Simpan Beban Mengajar
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tabel Rekap Beban SKS & Honor -->
        <div class="col-lg-7">
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-body d-flex justify-content-around text-center py-3">
                    <div>
                        <span class="text-muted small">Total Beban Mengajar</span>
                        <h3 class="mb-0 text-primary fw-bold"><?= $dataSks['total_sks'] ?> SKS</h3>
                    </div>
                    <div class="border-start ps-4">
                        <span class="text-muted small">Estimasi Honor SKS</span>
                        <h3 class="mb-0 text-success fw-bold">Rp <?= number_format($dataSks['total_honor'], 0, ',', '.') ?></h3>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3">
                    <h5 class="card-title mb-0"><i class="bi bi-journal-check text-primary"></i> Daftar Mata Kuliah Diampu</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Kode</th>
                                    <th>Mata Kuliah</th>
                                    <th>Kelas</th>
                                    <th>SKS</th>
                                    <th>Honor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($dataSks['daftar'])): ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">Belum ada mata kuliah yang diinput.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($dataSks['daftar'] as $mk): ?>
                                        <tr>
                                            <td><code><?= htmlspecialchars($mk['kode_mata_kuliah']) ?></code></td>
                                            <td><strong><?= htmlspecialchars($mk['nama_mata_kuliah']) ?></strong></td>
                                            <td><?= htmlspecialchars($mk['kelas']) ?></td>
                                            <td><?= $mk['jumlah_sks'] ?> SKS</td>
                                            <td>Rp <?= number_format($mk['total_honor'], 0, ',', '.') ?></td>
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
