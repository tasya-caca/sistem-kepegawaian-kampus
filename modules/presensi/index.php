<?php
require_once __DIR__ . '/presensi_handler.php';
require_once __DIR__ . '/../auth/auth_helper.php';
require_once __DIR__ . '/../auth/admin_layout.php';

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

$currentUser = get_logged_in_user();
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => '../../dashboard.php'],
    ['label' => 'Presensi & kehadiran']
];
render_admin_shell_start('Presensi Harian & Kedisiplinan', $breadcrumbs, 'presensi', $currentUser);
?>

    <!-- Header Halaman -->
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h3 class="mb-1 fw-bold text-ink">Presensi harian &amp; kedisiplinan</h3>
            <small style="color: var(--text-muted);">Pencatatan stempel waktu server otomatis &amp; pemantauan grading kinerja kedisiplinan</small>
        </div>
        <a href="../../dashboard.php" class="btn btn-outline-purple btn-sm px-3 py-2 fw-medium">
            <i class="bi bi-house me-1"></i> Dashboard saya
        </a>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-purple-<?= $messageType === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show mb-4" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i> <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Panduan Tingkat Kedisiplinan Kampus -->
    <div class="card-purple p-3 mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-info-circle text-lavender fs-5"></i>
            <span class="small" style="color: var(--text-muted);"><strong>Kriteria Penilaian Jam Masuk:</strong></span>
        </div>
        <div class="d-flex flex-wrap gap-2 small">
            <span class="badge badge-sangat-baik px-2 py-1"><i class="bi bi-check-circle me-1"></i> &le; 08:15 WIB : Sangat Baik</span>
            <span class="badge badge-terlambat-ringan px-2 py-1"><i class="bi bi-exclamation-circle me-1"></i> 08:16 - 08:30 WIB : Cukup (Toleransi)</span>
            <span class="badge badge-terlambat-berat px-2 py-1"><i class="bi bi-x-circle me-1"></i> &gt; 08:30 WIB : Kurang</span>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Terminal Presensi Cerdas -->
        <div class="col-lg-5">
            <div class="main-card p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold mb-0 text-ink"><i class="bi bi-fingerprint text-lavender me-2"></i>Terminal Presensi</h6>
                        <span class="pill-cat-fungsional">Real-Time Server</span>
                    </div>
                    <small class="d-block mb-3" style="color: var(--text-muted);"><?= date('l, d F Y') ?></small>
                </div>

                <div class="text-center py-2">
                    <div class="small mb-1" style="color: var(--text-muted);">Stempel Waktu Server:</div>
                    <div id="liveClock" class="clock-box mb-2"><?= date('H:i:s') ?> WIB</div>

                    <div id="tierIndicator" class="mb-4">
                        <?php
                        $jamIni = date('H:i:s');
                        if ($jamIni <= '08:15:00') {
                            echo '<span class="badge badge-sangat-baik px-3 py-2 rounded-pill"><i class="bi bi-shield-check me-1"></i> Periode Tepat Waktu (Disiplin Tinggi)</span>';
                        } elseif ($jamIni <= '08:30:00') {
                            echo '<span class="badge badge-terlambat-ringan px-3 py-2 rounded-pill"><i class="bi bi-hourglass-split me-1"></i> Masa Toleransi Keterlambatan</span>';
                        } else {
                            echo '<span class="badge badge-terlambat-berat px-3 py-2 rounded-pill"><i class="bi bi-exclamation-triangle me-1"></i> Terlambat (&gt;30 Menit - Evaluasi)</span>';
                        }
                        ?>
                    </div>

                    <form method="POST" class="d-grid gap-2 d-sm-flex justify-content-sm-center">
                        <button type="submit" name="aksi" value="masuk" class="btn btn-purple px-4 py-2 fw-semibold" <?= !$statusHariIni['bisa_absen_masuk'] ? 'disabled' : '' ?>>
                            <i class="bi bi-box-arrow-in-right me-1"></i> Absen Masuk
                        </button>
                        <button type="submit" name="aksi" value="keluar" class="btn btn-outline-danger px-4 py-2 fw-semibold" style="border-radius: 10px;" <?= !$statusHariIni['bisa_absen_keluar'] ? 'disabled' : '' ?>>
                            <i class="bi bi-box-arrow-right me-1"></i> Absen Keluar
                        </button>
                    </form>
                </div>

                <div class="border-top border-purple pt-3 mt-3">
                    <div class="d-flex justify-content-between align-items-center small">
                        <span style="color: var(--text-muted);">Status Kehadiran Hari Ini:</span>
                        <?php if ($statusHariIni['sudah_keluar']): ?>
                            <span class="pill-cat-staf"><i class="bi bi-check-all me-1"></i>Lengkap (Pulang: <?= $statusHariIni['jam_keluar'] ?>)</span>
                        <?php elseif ($statusHariIni['sudah_masuk']): ?>
                            <span class="pill-cat-fungsional"><i class="bi bi-clock me-1"></i>Masuk: <?= $statusHariIni['jam_masuk'] ?> (<?= $statusHariIni['kategori_disiplin'] ?>)</span>
                        <?php else: ?>
                            <span class="badge badge-terlambat-ringan px-2 py-1 rounded-pill"><i class="bi bi-dash-circle me-1"></i>Belum Presensi</span>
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
                        <h6 class="fw-bold mb-0 text-ink"><i class="bi bi-speedometer2 text-lavender me-2"></i>Evaluasi Kedisiplinan Pegawai</h6>
                        <small style="color: var(--text-muted);">Metrik evaluasi kinerja untuk pimpinan &amp; admin</small>
                    </div>
                    <span class="pill-cat-fungsional">Bulan <?= date('F Y') ?></span>
                </div>

                <div class="p-3 mb-3 surface-soft-lavender rounded-3 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="small d-block" style="color: var(--text-muted);">Indeks Kedisiplinan Kerja (KPI):</span>
                        <h3 class="fw-bold mb-0 text-lavender"><?= $dataPresensi['statistik']['indeks_disiplin'] ?>%</h3>
                    </div>
                    <div class="text-end">
                        <?php
                        $skor = $dataPresensi['statistik']['indeks_disiplin'];
                        if ($skor >= 90) {
                            echo '<span class="pill-cat-staf fs-6 px-3 py-2"><i class="bi bi-star-fill me-1"></i> Sangat Disiplin</span>';
                        } elseif ($skor >= 75) {
                            echo '<span class="badge badge-terlambat-ringan fs-6 px-3 py-2 rounded-pill"><i class="bi bi-check-circle me-1"></i> Disiplin Baik</span>';
                        } else {
                            echo '<span class="badge badge-terlambat-berat fs-6 px-3 py-2 rounded-pill"><i class="bi bi-exclamation-triangle me-1"></i> Perlu Evaluasi</span>';
                        }
                        ?>
                    </div>
                </div>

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

                <div class="row g-2 text-center mt-2">
                    <div class="col-6">
                        <div class="p-2 rounded-3 surface-soft-lavender">
                            <small style="color: var(--text-muted);">Total Kehadiran:</small>
                            <span class="fw-bold text-ink ms-1"><?= $dataPresensi['statistik']['total_hadir'] ?> Hari</span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 rounded-3 surface-soft-lavender">
                            <small style="color: var(--text-muted);">Pulang Lebih Awal (&lt;16:00):</small>
                            <span class="fw-bold text-danger ms-1"><?= $dataPresensi['statistik']['total_pulang_cepat'] ?> Kali</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Riwayat Kehadiran Lengkap -->
    <div class="main-card overflow-hidden">
        <div class="p-3 px-4 border-bottom border-purple d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0 text-ink"><i class="bi bi-table text-lavender me-2"></i>Log Riwayat Presensi Mandiri</h6>
            <span class="small" style="color: var(--text-muted);">Periode: <?= $bulanDipilih ?> / <?= $tahunDipilih ?></span>
        </div>
        <div class="table-responsive">
            <table class="table table-purple table-hover align-middle">
                <thead>
                    <tr>
                        <th class="ps-4">Tanggal</th>
                        <th>Jam masuk</th>
                        <th>Jam keluar</th>
                        <th>Kategori kedisiplinan</th>
                        <th>Keterangan sistem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dataPresensi['riwayat'])): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4" style="color: var(--text-muted);">Belum ada catatan presensi pada bulan ini.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($dataPresensi['riwayat'] as $row): ?>
                            <tr>
                                <td class="ps-4"><strong><?= date('d M Y', strtotime($row['tanggal'])) ?></strong></td>
                                <td>
                                    <?php if ($row['jam_masuk']): ?>
                                        <span class="fw-semibold text-ink"><i class="bi bi-box-arrow-in-right text-emerald me-1"></i><?= htmlspecialchars($row['jam_masuk']) ?></span>
                                    <?php else: ?>
                                        <span style="color: var(--text-dim);">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($row['jam_keluar']): ?>
                                        <span class="fw-semibold text-ink"><i class="bi bi-box-arrow-right text-danger me-1"></i><?= htmlspecialchars($row['jam_keluar']) ?></span>
                                    <?php else: ?>
                                        <span class="small fst-italic" style="color: var(--text-dim);">Belum Checkout</span>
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
                                        echo '<span class="pill-cat-fungsional">' . htmlspecialchars($row['status_kehadiran']) . '</span>';
                                    }
                                    ?>
                                </td>
                                <td class="small" style="color: var(--text-muted);"><?= htmlspecialchars($row['keterangan'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php render_admin_shell_end(); ?>
<script>
    function updateClock() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('id-ID', { hour12: false }) + ' WIB';
        const el = document.getElementById('liveClock');
        if (el) el.innerText = timeString;
    }
    setInterval(updateClock, 1000);
</script>
</body>
</html>
