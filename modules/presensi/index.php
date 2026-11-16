<?php
require_once __DIR__ . '/presensi_handler.php';

$handler = new PresensiHandler($pdo);
$message = '';
$messageType = '';

// Simulasi ID Pegawai untuk demonstrasi modul Tasya
$pegawaiIdAktif = 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['aksi']) && $_POST['aksi'] === 'masuk') {
        $result = $handler->absenMasuk($pegawaiIdAktif, $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $message = $result['message'];
        $messageType = $result['status'];
    } elseif (isset($_POST['aksi']) && $_POST['aksi'] === 'keluar') {
        $result = $handler->absenKeluar($pegawaiIdAktif);
        $message = $result['message'];
        $messageType = $result['status'];
    }
}

$bulanDipilih = $_GET['bulan'] ?? date('m');
$tahunDipilih = $_GET['tahun'] ?? date('Y');
$dataPresensi = $handler->getRekapBulanan($pegawaiIdAktif, $bulanDipilih, $tahunDipilih);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modul Presensi Harian & Rekapitulasi - Tasya</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .clock-box { font-size: 2.2rem; font-weight: bold; letter-spacing: 2px; color: #0d6efd; }
    </style>
</head>
<body>
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
        <div>
            <h3 class="mb-0 text-primary"><i class="bi bi-clock-history"></i> Modul Presensi Harian & Rekapitulasi</h3>
            <small class="text-muted">Modul Pengerjaan: <strong>Agustina Tasya Tara (24.N1.0019)</strong> - Backend & Database Specialist</small>
        </div>
        <div>
            <a href="../izin/index.php" class="btn btn-outline-secondary btn-sm me-1"><i class="bi bi-file-earmark-medical"></i> Modul Izin & Cuti</a>
            <a href="../sks/index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-mortarboard"></i> Modul SKS Dosen</a>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show" role="alert">
            <i class="bi bi-info-circle me-1"></i> <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4 mb-4">
        <!-- Panel Absen Real-time -->
        <div class="col-lg-5">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="card-title mb-0"><i class="bi bi-fingerprint text-primary"></i> Presensi Hari Ini</h5>
                    <small class="text-muted"><?= date('l, d F Y') ?></small>
                </div>
                <div class="card-body text-center d-flex flex-column justify-content-center py-4">
                    <div class="text-muted small mb-1">Stempel Waktu Server Otomatis:</div>
                    <div id="liveClock" class="clock-box mb-4"><?= date('H:i:s') ?> WIB</div>

                    <form method="POST" class="d-grid gap-3 d-sm-flex justify-content-sm-center">
                        <button type="submit" name="aksi" value="masuk" class="btn btn-success btn-lg px-4">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Absen Masuk
                        </button>
                        <button type="submit" name="aksi" value="keluar" class="btn btn-danger btn-lg px-4">
                            <i class="bi bi-box-arrow-right me-1"></i> Absen Keluar
                        </button>
                    </form>
                    <div class="mt-3 text-muted small">
                        * Batas waktu hadir tepat waktu: <strong>08:00 WIB</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel Ringkasan Akumulasi Bulanan -->
        <div class="col-lg-7">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="card-title mb-0"><i class="bi bi-bar-chart-line text-primary"></i> Akumulasi Kehadiran Bulan Ini</h5>
                </div>
                <div class="card-body">
                    <div class="row g-2 text-center">
                        <div class="col">
                            <div class="p-3 bg-success-subtle text-success rounded">
                                <h3 class="mb-0 fw-bold"><?= $dataPresensi['statistik']['total_hadir'] ?? 0 ?></h3>
                                <small>Hadir Tepat</small>
                            </div>
                        </div>
                        <div class="col">
                            <div class="p-3 bg-warning-subtle text-warning-emphasis rounded">
                                <h3 class="mb-0 fw-bold"><?= $dataPresensi['statistik']['total_terlambat'] ?? 0 ?></h3>
                                <small>Terlambat</small>
                            </div>
                        </div>
                        <div class="col">
                            <div class="p-3 bg-info-subtle text-info-emphasis rounded">
                                <h3 class="mb-0 fw-bold"><?= $dataPresensi['statistik']['total_izin'] ?? 0 ?></h3>
                                <small>Izin</small>
                            </div>
                        </div>
                        <div class="col">
                            <div class="p-3 bg-secondary-subtle text-secondary rounded">
                                <h3 class="mb-0 fw-bold"><?= $dataPresensi['statistik']['total_sakit'] ?? 0 ?></h3>
                                <small>Sakit</small>
                            </div>
                        </div>
                        <div class="col">
                            <div class="p-3 bg-danger-subtle text-danger rounded">
                                <h3 class="mb-0 fw-bold"><?= $dataPresensi['statistik']['total_alpa'] ?? 0 ?></h3>
                                <small>Alpa</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Rekap Presensi Mandiri -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0"><i class="bi bi-table text-primary"></i> Riwayat Presensi Mandiri</h5>
            <span class="badge bg-primary">Bulan: <?= $bulanDipilih ?> / <?= $tahunDipilih ?></span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>Jam Masuk</th>
                            <th>Jam Keluar</th>
                            <th>Status Kehadiran</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($dataPresensi['riwayat'])): ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">Belum ada catatan presensi pada bulan ini.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($dataPresensi['riwayat'] as $row): ?>
                                <tr>
                                    <td><strong><?= date('d M Y', strtotime($row['tanggal'])) ?></strong></td>
                                    <td><?= $row['jam_masuk'] ? htmlspecialchars($row['jam_masuk']) : '-' ?></td>
                                    <td><?= $row['jam_keluar'] ? htmlspecialchars($row['jam_keluar']) : '-' ?></td>
                                    <td>
                                        <?php
                                        $badge = 'secondary';
                                        if ($row['status_kehadiran'] === 'Hadir') $badge = 'success';
                                        elseif ($row['status_kehadiran'] === 'Terlambat') $badge = 'warning text-dark';
                                        elseif ($row['status_kehadiran'] === 'Izin') $badge = 'info text-dark';
                                        elseif ($row['status_kehadiran'] === 'Sakit') $badge = 'primary';
                                        elseif ($row['status_kehadiran'] === 'Alpa') $badge = 'danger';
                                        ?>
                                        <span class="badge bg-<?= $badge ?>"><?= htmlspecialchars($row['status_kehadiran']) ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($row['keterangan'] ?? '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    function updateClock() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('id-ID', { hour12: false }) + ' WIB';
        document.getElementById('liveClock').innerText = timeString;
    }
    setInterval(updateClock, 1000);
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
