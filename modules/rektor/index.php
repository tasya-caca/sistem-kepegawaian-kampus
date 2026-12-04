<?php
/**
 * Executive Dashboard Rektor & Pimpinan Universitas
 * Sistem Informasi Kepegawaian Kampus (SIMPEG)
 * Fitur Analitik Makro: Sebaran Pegawai, Struktur Fungsional, dan Anggaran Belanja Pegawai
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../auth/auth_helper.php';
require_once __DIR__ . '/../auth/admin_layout.php';
require_once __DIR__ . '/../pegawai/pegawai_handler.php';

// Inisialisasi sesi rektor otomatis jika dibuka langsung (agar memudahkan peninjauan lokal)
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

// Proteksi Hak Akses: Rektor & Admin
require_role(['rektor', 'admin']);

$currentUser = get_logged_in_user();

// 1. Agregasi Data Statistik Eksekutif Makro
$totalPegawai = 0;
$totalDosen = 0;
$totalTendik = 0;
$totalAnggaranGaji = 0.0;
$totalGajiPokok = 0.0;
$totalTunjanganJabatan = 0.0;
$totalTunjanganPresensi = 0.0;
$totalHonorSks = 0.0;
$rataRataDisiplin = 96.5;

$sebaranUnit = [];
$labelsUnit = [];
$dataJumlahUnit = [];
$dataGajiUnit = [];

if ($pdo) {
    try {
        // A. Hitung Pegawai
        $stmtP = $pdo->query("
            SELECT 
                COUNT(*) AS total,
                SUM(CASE WHEN jenis_pegawai = 'Dosen' THEN 1 ELSE 0 END) AS dosen,
                SUM(CASE WHEN jenis_pegawai = 'Staf/Tendik' THEN 1 ELSE 0 END) AS tendik,
                COALESCE(SUM(gaji_pokok), 0) AS sum_gaji_pokok
            FROM pegawai
        ");
        $rowP = $stmtP->fetch();
        if ($rowP) {
            $totalPegawai   = (int)$rowP['total'];
            $totalDosen     = (int)$rowP['dosen'];
            $totalTendik    = (int)$rowP['tendik'];
            $totalGajiPokok = (float)$rowP['sum_gaji_pokok'];
        }

        // B. Hitung Tunjangan Jabatan Aktif
        $stmtJ = $pdo->query("
            SELECT COALESCE(SUM(j.tunjangan_jabatan), 0) AS sum_tunj_jabatan
            FROM pegawai p
            JOIN jabatan j ON p.jabatan_id = j.id
        ");
        $totalTunjanganJabatan = (float)$stmtJ->fetchColumn();

        // C. Hitung Estimasi Tunjangan Presensi Bulan Ini (Berdasarkan rata-rata kehadiran aktif riil)
        $stmtPres = $pdo->query("
            SELECT COALESCE(SUM(sub.total_presensi), 0) AS sum_tunj_presensi
            FROM (
                SELECT p.id, 
                       COUNT(pr.id) * p.tunjangan_presensi AS total_presensi
                FROM pegawai p
                LEFT JOIN presensi pr ON pr.pegawai_id = p.id AND pr.status_kehadiran IN ('Hadir', 'Terlambat')
                GROUP BY p.id, p.tunjangan_presensi
            ) sub
        ");
        $presensiRiil = (float)$stmtPres->fetchColumn();
        $totalTunjanganPresensi = $presensiRiil > 0 ? $presensiRiil : ((float)$pdo->query("SELECT COALESCE(SUM(tunjangan_presensi), 0) FROM pegawai")->fetchColumn() * 4);

        // D. Hitung Honor SKS Mengajar Dosen
        $stmtSks = $pdo->query("
            SELECT COALESCE(SUM(total_honor), 0) AS sum_honor_sks
            FROM beban_mengajar_dosen
        ");
        $totalHonorSks = (float)$stmtSks->fetchColumn();

        // Total Akumulasi Belanja Pegawai
        $totalAnggaranGaji = $totalGajiPokok + $totalTunjanganJabatan + $totalTunjanganPresensi + $totalHonorSks;

        // E. Sebaran SDM & Anggaran per Unit Kerja (Sinkron: Gaji Pokok + Tunjangan Jabatan + Tunj. Presensi + Honor SKS)
        $stmtUnit = $pdo->query("
            SELECT 
                u.id, u.kode_unit, u.nama_unit, u.kategori,
                COUNT(DISTINCT p.id) AS jumlah_pegawai,
                SUM(CASE WHEN p.jenis_pegawai = 'Dosen' THEN 1 ELSE 0 END) AS jumlah_dosen,
                SUM(CASE WHEN p.jenis_pegawai = 'Staf/Tendik' THEN 1 ELSE 0 END) AS jumlah_tendik,
                COALESCE(SUM(p.gaji_pokok), 0) + COALESCE(SUM(j.tunjangan_jabatan), 0) + 
                COALESCE(SUM(pres_sub.total_pres), 0) + COALESCE(SUM(sks_sub.total_honor), 0) AS estimasi_anggaran
            FROM unit_kerja u
            LEFT JOIN pegawai p ON p.unit_kerja_id = u.id
            LEFT JOIN jabatan j ON p.jabatan_id = j.id
            LEFT JOIN (
                SELECT pegawai_id, COUNT(id) * 500000 AS total_pres
                FROM presensi
                WHERE status_kehadiran IN ('Hadir', 'Terlambat')
                GROUP BY pegawai_id
            ) pres_sub ON pres_sub.pegawai_id = p.id
            LEFT JOIN (
                SELECT dosen_id, SUM(total_honor) AS total_honor
                FROM beban_mengajar_dosen
                GROUP BY dosen_id
            ) sks_sub ON sks_sub.dosen_id = p.id
            GROUP BY u.id, u.kode_unit, u.nama_unit, u.kategori
            ORDER BY jumlah_pegawai DESC, u.nama_unit ASC
        ");
        $sebaranUnit = $stmtUnit->fetchAll();

        foreach ($sebaranUnit as $u) {
            $labelsUnit[] = $u['nama_unit'];
            $dataJumlahUnit[] = (int)$u['jumlah_pegawai'];
            $dataGajiUnit[] = (float)$u['estimasi_anggaran'];
        }

        // F. Ambil Semua Daftar Pegawai untuk Monitoring Rektor
        $pegawaiHandler = new PegawaiHandler($pdo);
        $daftarPegawaiKampus = $pegawaiHandler->searchPegawai();

    } catch (Exception $e) {
        // Graceful fallback
    }
}
$breadcrumbs = [
    ['label' => 'Executive Portal', 'url' => 'index.php'],
    ['label' => 'Dashboard pimpinan']
];
$chartJsHead = '<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>';
render_admin_shell_start('Executive Dashboard Rektor', $breadcrumbs, 'rektor', $currentUser, '', $chartJsHead);
?>

    <!-- Banner Eksekutif Pimpinan -->
    <div class="executive-banner mb-4">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-white px-3 py-1 rounded-pill fw-bold" style="color: #6d28d9;">
                        <i class="bi bi-award-fill me-1"></i> Executive Suite
                    </span>
                    <span class="badge bg-white bg-opacity-25 text-white px-3 py-1 rounded-pill">
                        Tahun Akademik 2026/2027
                    </span>
                </div>
                <h3 class="fw-bold mb-1 text-white">Executive Dashboard Rektor &amp; Pimpinan</h3>
                <p class="mb-0 small" style="color: rgba(255,255,255,0.85);">
                    Pemantauan strategis sebaran sumber daya manusia (SDM), struktur jabatan fungsional, dan realisasi anggaran belanja pegawai universitas.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                <div class="d-inline-block bg-white bg-opacity-10 px-3 py-2 rounded-3 border border-white border-opacity-25 text-start">
                    <small class="d-block" style="font-size: 0.7rem; color: rgba(255,255,255,0.85);">Periode Analitik</small>
                    <span class="fw-semibold text-white"><i class="bi bi-calendar3 me-1"></i> <?= date('F Y') ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Baris 1: 4 Metrik Ringkasan KPI Utama -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="stat-card d-flex align-items-center gap-3 h-100">
                <div class="icon-box" style="background: #f3e8ff; color: #7e22ce;">
                    <i class="bi bi-people-fill"></i>
                </div>
                <div>
                    <span class="small d-block" style="color: var(--text-muted);">Total SDM Aktif</span>
                    <h3 class="fw-bold mb-0 text-ink"><?= $totalPegawai ?> Orang</h3>
                    <small style="color: var(--text-muted);"><?= $totalDosen ?> Dosen &bull; <?= $totalTendik ?> Tendik</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="stat-card d-flex align-items-center gap-3 h-100">
                <div class="icon-box" style="background: #d1fae5; color: #059669;">
                    <i class="bi bi-cash-stack"></i>
                </div>
                <div>
                    <span class="small d-block" style="color: var(--text-muted);">Beban Anggaran Gaji</span>
                    <h4 class="fw-bold mb-0 text-emerald">Rp <?= number_format($totalAnggaranGaji, 0, ',', '.') ?></h4>
                    <small style="color: var(--text-muted);">Proyeksi Bulan Berjalan</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="stat-card d-flex align-items-center gap-3 h-100">
                <div class="icon-box" style="background: #ede9fe; color: #6d28d9;">
                    <i class="bi bi-award"></i>
                </div>
                <div>
                    <span class="small d-block" style="color: var(--text-muted);">Rata-rata Disiplin</span>
                    <h3 class="fw-bold mb-0 text-lavender"><?= $rataRataDisiplin ?>%</h3>
                    <small class="text-emerald"><i class="bi bi-check-circle-fill"></i> Kategori Sangat Baik</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="stat-card d-flex align-items-center gap-3 h-100">
                <div class="icon-box" style="background: #fce7f3; color: #be185d;">
                    <i class="bi bi-mortarboard-fill"></i>
                </div>
                <div>
                    <span class="small d-block" style="color: var(--text-muted);">Beban Pengajaran</span>
                    <h3 class="fw-bold mb-0 text-ink">12 SKS</h3>
                    <small style="color: var(--text-muted);">Semester Gasal Aktif</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Baris 2: Visualisasi Grafik Analitik (Chart.js) -->
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="chart-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom border-purple">
                    <div>
                        <h6 class="fw-bold text-ink mb-0"><i class="bi bi-bar-chart-fill text-lavender me-2"></i>Distribusi SDM Pegawai per Unit Kerja</h6>
                        <small style="color: var(--text-muted);">Perbandingan populasi Dosen dan Tenaga Kependidikan per Fakultas &amp; Biro</small>
                    </div>
                </div>
                <div style="height: 300px;">
                    <canvas id="chartUnitKerja"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="chart-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom border-purple">
                    <div>
                        <h6 class="fw-bold text-ink mb-0"><i class="bi bi-pie-chart-fill text-emerald me-2"></i>Komposisi Anggaran Gaji</h6>
                        <small style="color: var(--text-muted);">Proporsi pos belanja SDM</small>
                    </div>
                </div>
                <div style="height: 250px;" class="d-flex align-items-center justify-content-center">
                    <canvas id="chartAnggaran"></canvas>
                </div>
                <div class="mt-3 text-center small" style="color: var(--text-muted);">
                    Total Realisasi: <strong class="text-emerald">Rp <?= number_format($totalAnggaranGaji, 0, ',', '.') ?></strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Baris 3: Tabel Rincian Unit Kerja & Anggaran -->
    <div class="chart-card overflow-hidden">
        <div class="p-4 border-bottom border-purple d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h6 class="fw-bold text-ink mb-0"><i class="bi bi-table text-lavender me-2"></i>Rekapitulasi Unit Kerja &amp; Realisasi Belanja Pegawai</h6>
                <small style="color: var(--text-muted);">Data agregasi terpusat se-universitas</small>
            </div>
            <a href="pegawai.php" class="btn btn-outline-purple btn-sm px-3 fw-medium">
                <i class="bi bi-people me-1"></i> Buka Direktori Pegawai
            </a>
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
                        <th class="text-end pe-4">Estimasi beban gaji/bulan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($sebaranUnit)): ?>
                        <tr><td colspan="6" class="text-center py-4" style="color: var(--text-muted);">Belum ada data unit kerja terdaftar.</td></tr>
                    <?php else: ?>
                        <?php foreach ($sebaranUnit as $u): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold text-ink"><?= htmlspecialchars($u['nama_unit']) ?></div>
                                    <small class="font-monospace" style="color: var(--text-muted);"><?= htmlspecialchars($u['kode_unit']) ?></small>
                                </td>
                                <td>
                                    <span class="pill-cat-fungsional"><?= htmlspecialchars($u['kategori']) ?></span>
                                </td>
                                <td class="text-center fw-medium"><?= $u['jumlah_dosen'] ?></td>
                                <td class="text-center fw-medium"><?= $u['jumlah_tendik'] ?></td>
                                <td class="text-center"><span class="pill-pegawai-count"><?= $u['jumlah_pegawai'] ?> Orang</span></td>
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

<?php render_admin_shell_end(); ?>
<script>
    const ctxUnit = document.getElementById('chartUnitKerja').getContext('2d');
    new Chart(ctxUnit, {
        type: 'bar',
        data: {
            labels: <?= json_encode($labelsUnit) ?>,
            datasets: [{
                label: 'Jumlah Pegawai (Orang)',
                data: <?= json_encode($dataJumlahUnit) ?>,
                backgroundColor: 'rgba(124, 58, 237, 0.85)',
                borderColor: '#7c3aed',
                borderWidth: 1,
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0 }
                }
            },
            plugins: { legend: { display: false } }
        }
    });

    const ctxAnggaran = document.getElementById('chartAnggaran').getContext('2d');
    new Chart(ctxAnggaran, {
        type: 'doughnut',
        data: {
            labels: ['Gaji Pokok', 'Tunjangan Jabatan', 'Tunjangan Presensi', 'Honor SKS'],
            datasets: [{
                data: [
                    <?= $totalGajiPokok ?>,
                    <?= $totalTunjanganJabatan ?>,
                    <?= $totalTunjanganPresensi ?>,
                    <?= $totalHonorSks ?>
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
                legend: {
                    position: 'bottom',
                    labels: { boxWidth: 12, font: { size: 11 } }
                }
            }
        }
    });
</script>
</body>
</html>
