<?php
/**
 * Executive Dashboard Rektor & Pimpinan Universitas
 * Sistem Informasi Kepegawaian Kampus
 * Fitur Analitik Makro: Sebaran SDM, Struktur Fungsional, Realisasi Anggaran, Kedisiplinan, & Otorisasi Pimpinan
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../auth/auth_helper.php';
require_once __DIR__ . '/../auth/admin_layout.php';
require_once __DIR__ . '/rektor_helper.php';

// Inisialisasi sesi rektor otomatis jika dibuka langsung (untuk peninjauan lokal)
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

$namaBulanList = get_rektor_nama_bulan();
$filterBulan = isset($_GET['bulan']) ? (int)$_GET['bulan'] : 0; // 0 = Semua Bulan Tahun Berjalan
$filterTahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : (int)date('Y');
$filterSemester = $_GET['semester'] ?? 'Gasal';
$filterTahunAkademik = $_GET['tahun_akademik'] ?? '2026/2027';

$analytics = get_rektor_executive_analytics($pdo, $filterBulan, $filterTahun, $filterSemester, $filterTahunAkademik);
$kpi = $analytics['kpi'];
$pending = $analytics['pending'];
$sebaranUnit = $analytics['sebaran_unit'];
$strukturJabatan = $analytics['struktur_jabatan'];
$rekapPresensi = $analytics['rekap_presensi'];
$monitoringSks = $analytics['monitoring_sks'];

$labelsUnit = [];
$dataDosenUnit = [];
$dataTendikUnit = [];
$dataAnggaranUnit = [];
foreach ($sebaranUnit as $u) {
    $labelsUnit[] = $u['nama_unit'];
    $dataDosenUnit[] = (int)$u['jumlah_dosen'];
    $dataTendikUnit[] = (int)$u['jumlah_tendik'];
    $dataAnggaranUnit[] = (float)$u['estimasi_anggaran'];
}

$labelsJabatan = [];
$dataJabatan = [];
foreach ($strukturJabatan as $sj) {
    $labelsJabatan[] = $sj['kategori'];
    $dataJabatan[] = (int)$sj['jumlah_sdm'];
}

$periodeLabel = ($filterBulan > 0 ? ($namaBulanList[$filterBulan] . ' ') : 'Kumulatif ') . $filterTahun;

$breadcrumbs = [
    ['label' => 'Executive Portal', 'url' => 'index.php'],
    ['label' => 'Dashboard pimpinan']
];

$extraHeadHtml = '
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
    .executive-banner {
        background: linear-gradient(135deg, #4c1d95 0%, #6d28d9 50%, #9333ea 100%);
        border-radius: 18px;
        color: #ffffff;
        padding: 2rem 2.25rem;
        box-shadow: 0 12px 28px -6px rgba(109, 40, 217, 0.35);
        position: relative;
        overflow: hidden;
    }
    .executive-banner::after {
        content: "";
        position: absolute;
        top: -45%;
        right: -8%;
        width: 360px;
        height: 360px;
        background: radial-gradient(circle, rgba(255,255,255,0.14) 0%, rgba(255,255,255,0) 70%);
        border-radius: 50%;
        pointer-events: none;
    }
    .stat-card {
        background: #ffffff;
        border: 1px solid var(--border-subtle);
        border-radius: 16px;
        padding: 1.35rem;
        box-shadow: 0 4px 10px -2px rgba(109, 40, 217, 0.04);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 22px -5px rgba(109, 40, 217, 0.1);
    }
    .icon-box {
        width: 50px;
        height: 50px;
        border-radius: 14px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        flex-shrink: 0;
    }
    .chart-card {
        background: #ffffff;
        border: 1px solid var(--border-subtle);
        border-radius: 16px;
        box-shadow: 0 4px 10px -2px rgba(109, 40, 217, 0.04);
    }
    .action-tile {
        background: #ffffff;
        border: 1px solid var(--border-subtle);
        border-radius: 14px;
        padding: 1rem 1.15rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        text-decoration: none;
        color: inherit;
        transition: all 0.2s ease;
    }
    .action-tile:hover {
        border-color: #a855f7;
        background: #faf5ff;
        transform: translateY(-2px);
    }
</style>
';

render_admin_shell_start('Executive Dashboard Rektor', $breadcrumbs, 'rektor', $currentUser, '', $extraHeadHtml);
?>

    <!-- Kop Resmi Saat Dicetak PDF -->
    <div class="print-header">
        <h4 class="fw-bold mb-1">UNIVERSITAS — REKTORAT &amp; PIMPINAN</h4>
        <h5 class="fw-semibold mb-1">LAPORAN EKSEKUTIF SUMBER DAYA MANUSIA &amp; REALISASI BELANJA PEGAWAI</h5>
        <small>Periode Analitik: <?= htmlspecialchars($periodeLabel) ?> &bull; Semester <?= htmlspecialchars($filterSemester) ?> (<?= htmlspecialchars($filterTahunAkademik) ?>)</small>
    </div>

    <!-- Banner Eksekutif Pimpinan -->
    <div class="executive-banner mb-4">
        <div class="row align-items-center g-3">
            <div class="col-lg-8">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="badge bg-white px-3 py-1 rounded-pill fw-bold" style="color: #6d28d9;">
                        <i class="bi bi-award-fill me-1"></i> Executive Information System
                    </span>
                    <span class="badge bg-white bg-opacity-25 text-white px-3 py-1 rounded-pill">
                        Tahun Akademik <?= htmlspecialchars($filterTahunAkademik) ?> &bull; <?= htmlspecialchars($filterSemester) ?>
                    </span>
                </div>
                <h3 class="fw-bold mb-1 text-white">Executive Dashboard Rektor &amp; Pimpinan</h3>
                <p class="mb-0 small" style="color: rgba(255,255,255,0.88);">
                    Pemantauan strategis sebaran sumber daya manusia, kedisiplinan civitas akademika, beban pengajaran dosen, realisasi anggaran belanja pegawai, dan pusat otorisasi pimpinan universitas.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <div class="d-inline-flex flex-column align-items-lg-end gap-2">
                    <div class="bg-white bg-opacity-10 px-3 py-2 rounded-3 border border-white border-opacity-25 text-start">
                        <small class="d-block" style="font-size: 0.7rem; color: rgba(255,255,255,0.82);">Periode Analitik</small>
                        <span class="fw-semibold text-white"><i class="bi bi-calendar3 me-1"></i> <?= htmlspecialchars($periodeLabel) ?></span>
                    </div>
                    <div class="d-flex gap-2 no-print">
                        <a href="persetujuan.php" class="btn btn-light btn-sm fw-semibold px-3" style="color: #6d28d9;">
                            <i class="bi bi-patch-check-fill me-1"></i> Pusat Pengesahan
                        </a>
                        <button type="button" onclick="window.print()" class="btn btn-outline-light btn-sm fw-semibold px-3">
                            <i class="bi bi-printer me-1"></i> Cetak PDF
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Periode Eksekutif -->
    <div class="card-purple p-3 mb-4 no-print">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-sm-6 col-md-3">
                <label class="form-label small fw-semibold text-purple-soft mb-1">Periode Bulan Presensi</label>
                <select name="bulan" class="form-select form-select-sm">
                    <option value="0" <?= $filterBulan === 0 ? 'selected' : '' ?>>Semua Bulan Aktif (<?= $filterTahun ?>)</option>
                    <?php foreach ($namaBulanList as $num => $nm): ?>
                        <option value="<?= $num ?>" <?= $filterBulan === $num ? 'selected' : '' ?>><?= $nm ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6 col-md-2">
                <label class="form-label small fw-semibold text-purple-soft mb-1">Tahun</label>
                <select name="tahun" class="form-select form-select-sm">
                    <?php for ($th = 2024; $th <= 2027; $th++): ?>
                        <option value="<?= $th ?>" <?= $filterTahun === $th ? 'selected' : '' ?>><?= $th ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-sm-6 col-md-2">
                <label class="form-label small fw-semibold text-purple-soft mb-1">Semester SKS</label>
                <select name="semester" class="form-select form-select-sm">
                    <option value="Gasal" <?= $filterSemester === 'Gasal' ? 'selected' : '' ?>>Gasal</option>
                    <option value="Genap" <?= $filterSemester === 'Genap' ? 'selected' : '' ?>>Genap</option>
                    <option value="Semua" <?= $filterSemester === 'Semua' ? 'selected' : '' ?>>Semua</option>
                </select>
            </div>
            <div class="col-sm-6 col-md-3">
                <label class="form-label small fw-semibold text-purple-soft mb-1">Tahun Akademik</label>
                <select name="tahun_akademik" class="form-select form-select-sm">
                    <option value="2026/2027" <?= $filterTahunAkademik === '2026/2027' ? 'selected' : '' ?>>2026/2027</option>
                    <option value="2025/2026" <?= $filterTahunAkademik === '2025/2026' ? 'selected' : '' ?>>2025/2026</option>
                    <option value="Semua" <?= $filterTahunAkademik === 'Semua' ? 'selected' : '' ?>>Semua T.A.</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-purple btn-sm w-100 fw-semibold">
                    <i class="bi bi-funnel me-1"></i> Terapkan
                </button>
            </div>
        </form>
    </div>

    <!-- Baris 1: 4 Metrik Ringkasan KPI Utama (100% Real Database) -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card h-100">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <div class="icon-box" style="background: #f3e8ff; color: #7e22ce;">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div>
                        <span class="small d-block" style="color: var(--text-muted);">Total SDM Aktif</span>
                        <h3 class="fw-bold mb-0 text-ink"><?= $kpi['total_pegawai'] ?> Orang</h3>
                    </div>
                </div>
                <div class="d-flex justify-content-between small mt-2 pt-2 border-top border-purple" style="color: var(--text-muted);">
                    <span><?= $kpi['total_dosen'] ?> Dosen (<?= $kpi['rasio_dosen_pct'] ?>%)</span>
                    <span><?= $kpi['total_tendik'] ?> Tendik</span>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="stat-card h-100">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <div class="icon-box" style="background: #d1fae5; color: #059669;">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <div>
                        <span class="small d-block" style="color: var(--text-muted);">Proyeksi Belanja Pegawai</span>
                        <h4 class="fw-bold mb-0 text-emerald">Rp <?= number_format($kpi['total_anggaran_gaji'], 0, ',', '.') ?></h4>
                    </div>
                </div>
                <div class="d-flex justify-content-between small mt-2 pt-2 border-top border-purple" style="color: var(--text-muted);">
                    <span>Rata-rata / SDM:</span>
                    <strong class="text-ink">Rp <?= number_format($kpi['rata_rata_gaji'], 0, ',', '.') ?></strong>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="stat-card h-100">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <div class="icon-box" style="background: #ede9fe; color: #6d28d9;">
                        <i class="bi bi-award"></i>
                    </div>
                    <div>
                        <span class="small d-block" style="color: var(--text-muted);">Indeks Disiplin Kampus</span>
                        <h3 class="fw-bold mb-0 text-lavender"><?= $kpi['rata_rata_disiplin'] ?>%</h3>
                    </div>
                </div>
                <div class="d-flex justify-content-between small mt-2 pt-2 border-top border-purple">
                    <span class="text-emerald fw-semibold"><i class="bi bi-check-circle-fill me-1"></i><?= htmlspecialchars($kpi['kategori_disiplin']) ?></span>
                    <span style="color: var(--text-muted);"><?= $rekapPresensi['total_log'] ?> log</span>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="stat-card h-100">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <div class="icon-box" style="background: #fce7f3; color: #be185d;">
                        <i class="bi bi-mortarboard-fill"></i>
                    </div>
                    <div>
                        <span class="small d-block" style="color: var(--text-muted);">Beban Pengajaran Aktif</span>
                        <h3 class="fw-bold mb-0 text-ink"><?= rtrim(rtrim(number_format($kpi['total_sks_aktif'], 1, '.', ''), '0'), '.') ?> SKS</h3>
                    </div>
                </div>
                <div class="d-flex justify-content-between small mt-2 pt-2 border-top border-purple" style="color: var(--text-muted);">
                    <span><?= $kpi['total_mk_aktif'] ?> Kelas / MK</span>
                    <?php if ($kpi['jumlah_dosen_overload'] > 0): ?>
                        <span class="text-danger fw-semibold"><?= $kpi['jumlah_dosen_overload'] ?> Overload</span>
                    <?php else: ?>
                        <span class="text-emerald fw-semibold">Beban Normal</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Baris 2: Executive Action Center (Antrean Otorisasi & Perhatian Pimpinan) -->
    <div class="mb-4 no-print">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="fw-bold text-ink mb-0"><i class="bi bi-lightning-charge-fill text-lavender me-1"></i> Pusat Perhatian &amp; Otorisasi Pimpinan</h6>
            <small style="color: var(--text-muted);">Klik kartu untuk menindaklanjuti pengesahan langsung</small>
        </div>
        <div class="row g-3">
            <div class="col-sm-6 col-xl-3">
                <a href="persetujuan.php?tab=gaji" class="action-tile h-100">
                    <div>
                        <small class="d-block" style="color: var(--text-muted);">Pengesahan Slip Gaji</small>
                        <div class="fw-bold text-ink fs-6">
                            <?= $pending['gaji_belum_disetujui'] ?> Menunggu
                        </div>
                        <small class="text-lavender"><?= $pending['gaji_disetujui'] ?> / <?= $pending['total_pegawai_gaji'] ?> sudah disahkan</small>
                    </div>
                    <span class="icon-box" style="width: 42px; height: 42px; background: #f3e8ff; color: #7c3aed; font-size: 1.1rem;">
                        <i class="bi bi-wallet2"></i>
                    </span>
                </a>
            </div>
            <div class="col-sm-6 col-xl-3">
                <a href="persetujuan.php?tab=spt" class="action-tile h-100">
                    <div>
                        <small class="d-block" style="color: var(--text-muted);">Surat Tugas Dinas (SPT)</small>
                        <div class="fw-bold text-ink fs-6"><?= $pending['spt_pending'] ?> Menunggu</div>
                        <small style="color: var(--text-muted);">Perlu persetujuan Rektor</small>
                    </div>
                    <span class="icon-box" style="width: 42px; height: 42px; background: #fef3c7; color: #b45309; font-size: 1.1rem;">
                        <i class="bi bi-briefcase"></i>
                    </span>
                </a>
            </div>
            <div class="col-sm-6 col-xl-3">
                <a href="persetujuan.php?tab=cuti" class="action-tile h-100">
                    <div>
                        <small class="d-block" style="color: var(--text-muted);">Permohonan Cuti &amp; Izin</small>
                        <div class="fw-bold text-ink fs-6"><?= $pending['cuti_pending'] ?> Pending</div>
                        <small style="color: var(--text-muted);">Menunggu verifikasi atasan</small>
                    </div>
                    <span class="icon-box" style="width: 42px; height: 42px; background: #e0f2fe; color: #0369a1; font-size: 1.1rem;">
                        <i class="bi bi-calendar-check"></i>
                    </span>
                </a>
            </div>
            <div class="col-sm-6 col-xl-3">
                <a href="#monitoringSksSection" class="action-tile h-100">
                    <div>
                        <small class="d-block" style="color: var(--text-muted);">Evaluasi Beban Mengajar</small>
                        <div class="fw-bold text-ink fs-6"><?= $kpi['jumlah_dosen_overload'] ?> Dosen Overload</div>
                        <small style="color: var(--text-muted);">Batas standar maks. 16 SKS</small>
                    </div>
                    <span class="icon-box" style="width: 42px; height: 42px; background: <?= $kpi['jumlah_dosen_overload'] > 0 ? '#ffe4e6' : '#d1fae5' ?>; color: <?= $kpi['jumlah_dosen_overload'] > 0 ? '#be123c' : '#047857' ?>; font-size: 1.1rem;">
                        <i class="bi bi-exclamation-diamond"></i>
                    </span>
                </a>
            </div>
        </div>
    </div>

    <!-- Baris 3: Visualisasi Grafik Utama (SDM Stacked & Komposisi Anggaran) -->
    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="chart-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom border-purple">
                    <div>
                        <h6 class="fw-bold text-ink mb-0"><i class="bi bi-bar-chart-fill text-lavender me-2"></i>Sebaran Dosen vs Tendik per Unit Kerja</h6>
                        <small style="color: var(--text-muted);">Perbandingan komposisi tenaga pendidik dan kependidikan</small>
                    </div>
                </div>
                <div style="height: 290px;">
                    <canvas id="chartUnitKerja"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="chart-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom border-purple">
                    <div>
                        <h6 class="fw-bold text-ink mb-0"><i class="bi bi-pie-chart-fill text-emerald me-2"></i>Komposisi Anggaran Belanja Pegawai</h6>
                        <small style="color: var(--text-muted);">Proporsi Gaji Pokok, Tunjangan, &amp; Honor SKS</small>
                    </div>
                </div>
                <div style="height: 235px;" class="d-flex align-items-center justify-content-center">
                    <canvas id="chartAnggaran"></canvas>
                </div>
                <div class="mt-3 pt-2 border-top border-purple d-flex justify-content-between small" style="color: var(--text-muted);">
                    <span>Total Realisasi Anggaran:</span>
                    <strong class="text-emerald">Rp <?= number_format($kpi['total_anggaran_gaji'], 0, ',', '.') ?></strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Baris 4: Grafik Realisasi Anggaran per Unit & Profil Jabatan/Disiplin -->
    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="chart-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom border-purple">
                    <div>
                        <h6 class="fw-bold text-ink mb-0"><i class="bi bi-graph-up text-lavender me-2"></i>Realisasi Belanja Pegawai per Unit Kerja (Rp)</h6>
                        <small style="color: var(--text-muted);">Akumulasi gaji pokok, tunjangan jabatan, presensi, &amp; honor SKS tiap unit</small>
                    </div>
                </div>
                <div style="height: 260px;">
                    <canvas id="chartAnggaranUnit"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="chart-card p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom border-purple">
                        <div>
                            <h6 class="fw-bold text-ink mb-0"><i class="bi bi-diagram-3-fill text-lavender me-2"></i>Struktur Jabatan &amp; Disiplin</h6>
                            <small style="color: var(--text-muted);">Distribusi kategori jabatan &amp; rekap presensi</small>
                        </div>
                    </div>
                    <div style="height: 170px;" class="d-flex align-items-center justify-content-center mb-3">
                        <canvas id="chartJabatan"></canvas>
                    </div>
                </div>
                <div class="surface-soft-lavender rounded-3 p-3 small">
                    <div class="fw-semibold text-ink mb-2">Rekap Kehadiran Kampus (<?= $rekapPresensi['total_log'] ?> Log)</div>
                    <div class="row g-2 text-center">
                        <div class="col-3">
                            <div class="fw-bold text-emerald"><?= $rekapPresensi['hadir_tepat'] ?></div>
                            <span style="font-size: 0.7rem; color: var(--text-muted);">Tepat Waktu</span>
                        </div>
                        <div class="col-3">
                            <div class="fw-bold" style="color: #d97706;"><?= $rekapPresensi['terlambat'] ?></div>
                            <span style="font-size: 0.7rem; color: var(--text-muted);">Terlambat</span>
                        </div>
                        <div class="col-3">
                            <div class="fw-bold text-lavender"><?= $rekapPresensi['izin_sakit'] ?></div>
                            <span style="font-size: 0.7rem; color: var(--text-muted);">Izin/Sakit</span>
                        </div>
                        <div class="col-3">
                            <div class="fw-bold text-danger"><?= $rekapPresensi['alpa'] ?></div>
                            <span style="font-size: 0.7rem; color: var(--text-muted);">Alpa</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Baris 5: Tabel Rekapitulasi Unit Kerja & Realisasi Belanja Pegawai -->
    <div class="chart-card overflow-hidden mb-4">
        <div class="p-4 border-bottom border-purple d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h6 class="fw-bold text-ink mb-0"><i class="bi bi-table text-lavender me-2"></i>Rekapitulasi Unit Kerja &amp; Realisasi Belanja Pegawai</h6>
                <small style="color: var(--text-muted);">Agregasi beban belanja SDM dan rata-rata remunerasi per unit kerja</small>
            </div>
            <div class="d-flex gap-2 no-print">
                <a href="pegawai.php" class="btn btn-outline-purple btn-sm px-3 fw-medium">
                    <i class="bi bi-people me-1"></i> Buka Direktori Pegawai
                </a>
                <a href="persetujuan.php?tab=gaji" class="btn btn-purple btn-sm px-3 fw-medium">
                    <i class="bi bi-check2-all me-1"></i> Sahkan Penggajian
                </a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-purple table-hover align-middle small">
                <thead>
                    <tr>
                        <th class="ps-4">Kode &amp; nama unit</th>
                        <th>Kategori</th>
                        <th class="text-center">Dosen</th>
                        <th class="text-center">Tendik</th>
                        <th class="text-center">Total SDM</th>
                        <th class="text-center">Porsi anggaran</th>
                        <th class="text-end">Rata-rata / SDM</th>
                        <th class="text-end pe-4">Estimasi beban/bulan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($sebaranUnit)): ?>
                        <tr><td colspan="8" class="text-center py-4" style="color: var(--text-muted);">Belum ada data unit kerja terdaftar.</td></tr>
                    <?php else: ?>
                        <?php foreach ($sebaranUnit as $u): ?>
                            <tr>
                                <td class="ps-4">
                                    <a href="pegawai.php?unit_id=<?= $u['id'] ?>" class="fw-bold text-ink text-decoration-none">
                                        <?= htmlspecialchars($u['nama_unit']) ?>
                                    </a>
                                    <small class="d-block font-monospace" style="color: var(--text-muted);"><?= htmlspecialchars($u['kode_unit']) ?></small>
                                </td>
                                <td><span class="pill-cat-fungsional"><?= htmlspecialchars($u['kategori']) ?></span></td>
                                <td class="text-center fw-medium"><?= $u['jumlah_dosen'] ?></td>
                                <td class="text-center fw-medium"><?= $u['jumlah_tendik'] ?></td>
                                <td class="text-center"><span class="pill-pegawai-count"><?= $u['jumlah_pegawai'] ?> Orang</span></td>
                                <td class="text-center">
                                    <div class="d-flex align-items-center justify-content-center gap-2">
                                        <div class="progress" style="width: 60px; height: 6px; background: #ede9fe;">
                                            <div class="progress-bar" style="width: <?= $u['porsi_anggaran_pct'] ?>%; background: linear-gradient(90deg, #7c3aed, #c026d3);"></div>
                                        </div>
                                        <span class="fw-semibold" style="color: var(--text-muted);"><?= $u['porsi_anggaran_pct'] ?>%</span>
                                    </div>
                                </td>
                                <td class="text-end" style="color: var(--text-muted);">
                                    Rp <?= number_format($u['rata_gaji_sdm'], 0, ',', '.') ?>
                                </td>
                                <td class="text-end pe-4 fw-bold text-emerald">
                                    Rp <?= number_format($u['estimasi_anggaran'], 0, ',', '.') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Baris 6: Monitoring Beban Mengajar & SKS Dosen -->
    <div class="chart-card overflow-hidden mb-4" id="monitoringSksSection">
        <div class="p-4 border-bottom border-purple d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h6 class="fw-bold text-ink mb-0"><i class="bi bi-mortarboard-fill text-lavender me-2"></i>Monitoring Beban Mengajar Dosen (<?= htmlspecialchars($filterSemester) ?> <?= htmlspecialchars($filterTahunAkademik) ?>)</h6>
                <small style="color: var(--text-muted);">Pemantauan rasio beban SKS reguler (maksimal 16 SKS), keterlibatan team teaching, dan honorarium pengajaran</small>
            </div>
            <a href="../sks/index.php" class="btn btn-outline-purple btn-sm px-3 fw-medium no-print">
                <i class="bi bi-journal-text me-1"></i> Detail Modul SKS
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-purple table-hover align-middle small">
                <thead>
                    <tr>
                        <th class="ps-4">Nama dosen &amp; NIP</th>
                        <th>Unit kerja</th>
                        <th class="text-center">Jumlah MK</th>
                        <th class="text-center">Team teaching</th>
                        <th class="text-center">Total SKS</th>
                        <th class="text-center">Status beban</th>
                        <th class="text-end pe-4">Honor mengajar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($monitoringSks)): ?>
                        <tr><td colspan="7" class="text-center py-4" style="color: var(--text-muted);">Belum ada data dosen aktif.</td></tr>
                    <?php else: ?>
                        <?php foreach ($monitoringSks as $ms): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold text-ink"><?= htmlspecialchars($ms['nama_lengkap']) ?></div>
                                    <small class="font-monospace" style="color: var(--text-muted);"><?= htmlspecialchars($ms['nip']) ?> &bull; <?= htmlspecialchars($ms['nama_jabatan']) ?></small>
                                </td>
                                <td><?= htmlspecialchars($ms['nama_unit']) ?></td>
                                <td class="text-center fw-medium"><?= $ms['total_mk'] ?> MK</td>
                                <td class="text-center">
                                    <?php if ((int)$ms['team_teaching_count'] > 0): ?>
                                        <span class="pill-cat-fungsional"><?= (int)$ms['team_teaching_count'] ?> Kelas Mitra</span>
                                    <?php else: ?>
                                        <span style="color: var(--text-dim);">Mandiri</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center fw-bold text-ink">
                                    <?= rtrim(rtrim(number_format($ms['total_sks'], 1, '.', ''), '0'), '.') ?> SKS
                                </td>
                                <td class="text-center">
                                    <?php if ($ms['is_overload']): ?>
                                        <span class="badge badge-terlambat-berat">Overload (&gt;16 SKS)</span>
                                    <?php elseif ($ms['total_sks'] > 0): ?>
                                        <span class="badge badge-sangat-baik">Normal</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-secondary border">Belum Input</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4 fw-bold text-emerald">
                                    Rp <?= number_format($ms['total_honor'], 0, ',', '.') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Baris 7: Antrean Persetujuan Terbaru (SPT & Cuti Pending) -->
    <div class="row g-4 no-print">
        <div class="col-lg-6">
            <div class="chart-card overflow-hidden h-100">
                <div class="p-3 px-4 border-bottom border-purple d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold text-ink mb-0"><i class="bi bi-briefcase-fill text-lavender me-2"></i>Antrean Surat Perintah Tugas (SPT)</h6>
                    <a href="persetujuan.php?tab=spt" class="btn btn-outline-purple btn-sm">Kelola</a>
                </div>
                <div class="p-3">
                    <?php if (empty($pending['daftar_spt_pending'])): ?>
                        <div class="text-center py-4 small" style="color: var(--text-muted);">
                            <i class="bi bi-check-circle fs-4 text-emerald d-block mb-1"></i>
                            Tidak ada permohonan SPT yang menunggu persetujuan.
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($pending['daftar_spt_pending'] as $spt): ?>
                                <div class="list-group-item px-0 py-2 border-purple d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <div class="fw-semibold text-ink small"><?= htmlspecialchars($spt['perihal']) ?></div>
                                        <small style="color: var(--text-muted);">
                                            <?= htmlspecialchars($spt['nama_lengkap']) ?> &bull; <?= htmlspecialchars($spt['tujuan_dinas']) ?>
                                        </small>
                                    </div>
                                    <span class="badge badge-terlambat-ringan">Menunggu</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="chart-card overflow-hidden h-100">
                <div class="p-3 px-4 border-bottom border-purple d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold text-ink mb-0"><i class="bi bi-calendar-check-fill text-lavender me-2"></i>Antrean Verifikasi Cuti &amp; Izin</h6>
                    <a href="persetujuan.php?tab=cuti" class="btn btn-outline-purple btn-sm">Kelola</a>
                </div>
                <div class="p-3">
                    <?php if (empty($pending['daftar_cuti_pending'])): ?>
                        <div class="text-center py-4 small" style="color: var(--text-muted);">
                            <i class="bi bi-check-circle fs-4 text-emerald d-block mb-1"></i>
                            Seluruh permohonan cuti &amp; izin sudah diverifikasi.
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($pending['daftar_cuti_pending'] as $ct): ?>
                                <div class="list-group-item px-0 py-2 border-purple d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <div class="fw-semibold text-ink small"><?= htmlspecialchars($ct['nama_lengkap']) ?> (<?= htmlspecialchars($ct['jenis_pengajuan']) ?>)</div>
                                        <small style="color: var(--text-muted);">
                                            <?= date('d M Y', strtotime($ct['tanggal_mulai'])) ?> - <?= date('d M Y', strtotime($ct['tanggal_selesai'])) ?> (<?= (int)$ct['jumlah_hari'] ?> hari)
                                        </small>
                                    </div>
                                    <span class="badge badge-terlambat-ringan">Pending</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

<?php render_admin_shell_end(); ?>
<script>
    const labelsUnit = <?= json_encode($labelsUnit) ?>;

    // 1. Stacked Bar: Sebaran Dosen vs Tendik per Unit Kerja
    new Chart(document.getElementById('chartUnitKerja').getContext('2d'), {
        type: 'bar',
        data: {
            labels: labelsUnit,
            datasets: [
                {
                    label: 'Dosen',
                    data: <?= json_encode($dataDosenUnit) ?>,
                    backgroundColor: '#7c3aed',
                    borderRadius: 6
                },
                {
                    label: 'Staf / Tendik',
                    data: <?= json_encode($dataTendikUnit) ?>,
                    backgroundColor: '#c026d3',
                    borderRadius: 6
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { stacked: true },
                y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } }
            },
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
            }
        }
    });

    // 2. Doughnut: Komposisi Anggaran Gaji
    new Chart(document.getElementById('chartAnggaran').getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: ['Gaji Pokok', 'Tunjangan Jabatan', 'Tunjangan Presensi', 'Honor SKS'],
            datasets: [{
                data: [
                    <?= $kpi['total_gaji_pokok'] ?>,
                    <?= $kpi['total_tunjangan_jabatan'] ?>,
                    <?= $kpi['total_tunjangan_presensi'] ?>,
                    <?= $kpi['total_honor_sks'] ?>
                ],
                backgroundColor: ['#7c3aed', '#c026d3', '#10b981', '#f59e0b'],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
            }
        }
    });

    // 3. Horizontal Bar: Realisasi Belanja per Unit Kerja
    new Chart(document.getElementById('chartAnggaranUnit').getContext('2d'), {
        type: 'bar',
        data: {
            labels: labelsUnit,
            datasets: [{
                label: 'Estimasi Belanja (Rp)',
                data: <?= json_encode($dataAnggaranUnit) ?>,
                backgroundColor: 'rgba(16, 185, 129, 0.85)',
                borderColor: '#059669',
                borderWidth: 1,
                borderRadius: 6
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => 'Rp ' + Number(ctx.raw).toLocaleString('id-ID')
                    }
                }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: {
                        callback: (val) => 'Rp ' + (Number(val) / 1000000).toFixed(1) + ' jt'
                    }
                }
            }
        }
    });

    // 4. Doughnut: Struktur Kategori Jabatan
    new Chart(document.getElementById('chartJabatan').getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($labelsJabatan) ?>,
            datasets: [{
                data: <?= json_encode($dataJabatan) ?>,
                backgroundColor: ['#6d28d9', '#ec4899', '#0ea5e9'],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'right', labels: { boxWidth: 12, font: { size: 11 } } }
            }
        }
    });
</script>
</body>
</html>
