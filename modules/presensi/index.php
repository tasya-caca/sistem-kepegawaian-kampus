<?php
require_once __DIR__ . '/presensi_handler.php';
require_once __DIR__ . '/../auth/auth_helper.php';

$handler = new PresensiHandler($pdo);
$message = '';
$messageType = '';
$alertBadge = '';

$pegawaiIdAktif = $_SESSION['pegawai_id'] ?? 1;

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

$statusHariIni = $handler->getStatusHariIni($pegawaiIdAktif);

$bulanDipilih = $_GET['bulan'] ?? date('m');
$tahunDipilih = $_GET['tahun'] ?? date('Y');
$dataPresensi = $handler->getRekapBulanan($pegawaiIdAktif, $bulanDipilih, $tahunDipilih);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Presensi Harian & Evaluasi Kedisiplinan - Sistem Kepegawaian</title>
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
        .clock-box { font-size: 2.4rem; font-weight: 700; letter-spacing: 2px; color: var(--primary); }
        .badge-sangat-baik { background-color: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
        .badge-terlambat-ringan { background-color: #fef9c3; color: #854d0e; border: 1px solid #fef08a; }
        .badge-terlambat-berat { background-color: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
    </style>
</head>
<body>
<div class="container py-4" style="max-width: 1080px;">

    <!-- Header Halaman -->
    <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
        <div class="d-flex align-items-center gap-3">
            <a href="../../dashboard.php" class="btn btn-outline-secondary rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;" title="Kembali ke Dashboard">
                <i class="bi bi-arrow-left fs-5"></i>
            </a>
            <div>
                <h4 class="mb-0 fw-bold text-dark"><i class="bi bi-clock-history text-primary me-2"></i>Presensi Harian & Evaluasi Kedisiplinan</h4>
                <small class="text-muted">Pencatatan stempel waktu server otomatis & pemantauan grading kinerja kedisiplinan</small>
            </div>
        </div>
        <div>
            <a href="../../dashboard.php" class="btn btn-outline-primary btn-sm px-3 py-2 fw-medium">
                <i class="bi bi-house me-1"></i> Dashboard Pegawai
            </a>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i> <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Panduan Tingkat Kedisiplinan Kampus -->
    <div class="alert alert-light border shadow-sm p-3 mb-4 rounded-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-info-circle text-primary fs-5"></i>
            <span class="small text-muted"><strong>Kriteria Penilaian Jam Masuk:</strong></span>
        </div>
        <div class="d-flex flex-wrap gap-2 small">
            <span class="badge badge-sangat-baik px-2 py-1"><i class="bi bi-check-circle me-1"></i> &le; 08:15 WIB : Sangat Baik (Tepat Waktu)</span>
            <span class="badge badge-terlambat-ringan px-2 py-1"><i class="bi bi-exclamation-circle me-1"></i> 08:16 - 08:30 WIB : Cukup (Toleransi)</span>
            <span class="badge badge-terlambat-berat px-2 py-1"><i class="bi bi-x-circle me-1"></i> &gt; 08:30 WIB : Kurang (Perlu Evaluasi)</span>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Terminal Presensi Cerdas -->
        <div class="col-lg-5">
            <div class="main-card p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-fingerprint text-primary me-2"></i>Terminal Presensi</h6>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 small">Real-Time Server</span>
                    </div>
                    <small class="text-muted d-block mb-3"><?= date('l, d F Y') ?></small>
                </div>

                <div class="text-center py-2">
                    <div class="text-muted small mb-1">Stempel Waktu Server:</div>
                    <div id="liveClock" class="clock-box mb-2"><?= date('H:i:s') ?> WIB</div>
                    
                    <!-- Indikator Dinamis Kategori Waktu Saat Ini -->
                    <div id="tierIndicator" class="mb-4">
                        <?php
                        $jamIni = date('H:i:s');
                        if ($jamIni <= '08:15:00') {
                            echo '<span class="badge badge-sangat-baik px-3 py-2 rounded-pill"><i class="bi bi-shield-check me-1"></i> Periode Tepat Waktu (Disiplin Tinggi)</span>';
                        } elseif ($jamIni <= '08:30:00') {
                            echo '<span class="badge badge-terlambat-ringan px-3 py-2 rounded-pill"><i class="bi bi-hourglass-split me-1"></i> Masa Toleransi Keterlambatan</span>';
                        } else {
                            echo '<span class="badge badge-terlambat-berat px-3 py-2 rounded-pill"><i class="bi bi-exclamation-triangle me-1"></i> Terlambat (>30 Menit - Evaluasi)</span>';
                        }
                        ?>
                    </div>

                    <!-- Tombol Cerdas dengan Validasi Status -->
                    <form method="POST" class="d-grid gap-2 d-sm-flex justify-content-sm-center">
                        <button type="submit" name="aksi" value="masuk" class="btn btn-success px-4 py-2 fw-semibold shadow-sm" <?= !$statusHariIni['bisa_absen_masuk'] ? 'disabled' : '' ?>>
                            <i class="bi bi-box-arrow-in-right me-1"></i> Absen Masuk
                        </button>
                        <button type="submit" name="aksi" value="keluar" class="btn btn-outline-danger px-4 py-2 fw-semibold" <?= !$statusHariIni['bisa_absen_keluar'] ? 'disabled' : '' ?>>
                            <i class="bi bi-box-arrow-right me-1"></i> Absen Keluar
                        </button>
                    </form>
                </div>

                <div class="border-top pt-3 mt-3">
                    <div class="d-flex justify-content-between align-items-center small">
                        <span class="text-muted">Status Kehadiran Hari Ini:</span>
                        <?php if ($statusHariIni['sudah_keluar']): ?>
                            <span class="badge bg-success-subtle text-success fw-semibold"><i class="bi bi-check-all"></i> Lengkap (Pulang: <?= $statusHariIni['jam_keluar'] ?>)</span>
                        <?php elseif ($statusHariIni['sudah_masuk']): ?>
                            <span class="badge bg-info-subtle text-info-emphasis fw-semibold"><i class="bi bi-clock"></i> Masuk: <?= $statusHariIni['jam_masuk'] ?> (<?= $statusHariIni['kategori_disiplin'] ?>)</span>
                        <?php else: ?>
                            <span class="badge bg-warning-subtle text-warning-emphasis fw-semibold"><i class="bi bi-dash-circle"></i> Belum Presensi</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel Indeks Evaluasi Kedisiplinan (KPI) -->
        <div class="col-lg-7">
            <div class="main-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-speedometer2 text-primary me-2"></i>Evaluasi Kedisiplinan Pegawai</h6>
                        <small class="text-muted">Metrik evaluasi kinerja untuk pimpinan & admin</small>
                    </div>
                    <span class="badge bg-primary px-3 py-1 rounded-pill">Bulan <?= date('F Y') ?></span>
                </div>

                <!-- Skor Indeks Disiplin -->
                <div class="p-3 mb-3 bg-light rounded-3 border d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small d-block">Indeks Kedisiplinan Kerja (KPI):</span>
                        <h3 class="fw-bold mb-0 text-primary"><?= $dataPresensi['statistik']['indeks_disiplin'] ?>%</h3>
                    </div>
                    <div class="text-end">
                        <?php
                        $skor = $dataPresensi['statistik']['indeks_disiplin'];
                        if ($skor >= 90) {
                            echo '<span class="badge bg-success fs-6 px-3 py-2 rounded-pill"><i class="bi bi-star-fill me-1"></i> Sangat Disiplin</span>';
                        } elseif ($skor >= 75) {
                            echo '<span class="badge bg-warning text-dark fs-6 px-3 py-2 rounded-pill"><i class="bi bi-check-circle me-1"></i> Disiplin Baik</span>';
                        } else {
                            echo '<span class="badge bg-danger fs-6 px-3 py-2 rounded-pill"><i class="bi bi-exclamation-triangle me-1"></i> Perlu Evaluasi</span>';
                        }
                        ?>
                    </div>
                </div>

                <!-- 4 Kotak Rincian Kategori Kedisiplinan -->
                <div class="row g-2 text-center">
                    <div class="col-4">
                        <div class="p-3 rounded-3 badge-sangat-baik">
                            <h4 class="mb-0 fw-bold"><?= $dataPresensi['statistik']['total_sangat_baik'] ?? 0 ?></h4>
                            <small class="d-block" style="font-size: 0.75rem;">Sangat Baik (&le;08:15)</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-3 rounded-3 badge-terlambat-ringan">
                            <h4 class="mb-0 fw-bold"><?= $dataPresensi['statistik']['total_terlambat_ringan'] ?? 0 ?></h4>
                            <small class="d-block" style="font-size: 0.75rem;">Cukup (08:16-08:30)</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-3 rounded-3 badge-terlambat-berat">
                            <h4 class="mb-0 fw-bold"><?= $dataPresensi['statistik']['total_terlambat_berat'] ?? 0 ?></h4>
                            <small class="d-block" style="font-size: 0.75rem;">Kurang (&gt;08:30)</small>
                        </div>
                    </div>
                </div>

                <div class="row g-2 text-center mt-1">
                    <div class="col-6">
                        <div class="p-2 border rounded-3 bg-light">
                            <small class="text-muted">Total Kehadiran:</small>
                            <span class="fw-bold text-dark ms-1"><?= $dataPresensi['statistik']['total_hadir'] ?> Hari</span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 border rounded-3 bg-light">
                            <small class="text-muted">Pulang Lebih Awal (<16:00):</small>
                            <span class="fw-bold text-danger ms-1"><?= $dataPresensi['statistik']['total_pulang_cepat'] ?> Kali</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Riwayat Kehadiran Lengkap -->
    <div class="main-card">
        <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
            <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-table text-primary me-2"></i>Log Riwayat Presensi Mandiri</h6>
            <span class="text-muted small">Periode: <?= $bulanDipilih ?> / <?= $tahunDipilih ?></span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-muted small">
                    <tr>
                        <th class="ps-4">TANGGAL</th>
                        <th>JAM MASUK</th>
                        <th>JAM KELUAR</th>
                        <th>KATEGORI KEDISIPLINAN</th>
                        <th>KETERANGAN SISTEM</th>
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
                                <td class="ps-4"><strong><?= date('d M Y', strtotime($row['tanggal'])) ?></strong></td>
                                <td>
                                    <?php if ($row['jam_masuk']): ?>
                                        <span class="fw-semibold text-dark"><i class="bi bi-box-arrow-in-right text-success me-1"></i><?= htmlspecialchars($row['jam_masuk']) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($row['jam_keluar']): ?>
                                        <span class="fw-semibold text-dark"><i class="bi bi-box-arrow-right text-danger me-1"></i><?= htmlspecialchars($row['jam_keluar']) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted small fst-italic">Belum Checkout</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $kat = $row['kategori_disiplin'] ?? 'Sangat Baik';
                                    if ($row['status_kehadiran'] === 'Hadir' || $kat === 'Sangat Baik') {
                                        echo '<span class="badge badge-sangat-baik px-2 py-1"><i class="bi bi-check2-circle me-1"></i>Sangat Baik</span>';
                                    } elseif ($kat === 'Terlambat Ringan') {
                                        echo '<span class="badge badge-terlambat-ringan px-2 py-1"><i class="bi bi-clock-history me-1"></i>Terlambat Ringan</span>';
                                    } elseif ($kat === 'Terlambat Berat') {
                                        echo '<span class="badge badge-terlambat-berat px-2 py-1"><i class="bi bi-exclamation-triangle me-1"></i>Terlambat Berat</span>';
                                    } else {
                                        echo '<span class="badge bg-secondary px-2 py-1">' . htmlspecialchars($row['status_kehadiran']) . '</span>';
                                    }
                                    ?>
                                </td>
                                <td class="small text-muted"><?= htmlspecialchars($row['keterangan'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function updateClock() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('id-ID', { hour12: false }) + ' WIB';
        const el = document.getElementById('liveClock');
        if (el) el.innerText = timeString;
    }
    setInterval(updateClock, 1000);
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
