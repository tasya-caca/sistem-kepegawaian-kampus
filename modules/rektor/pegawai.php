<?php
/**
 * Direktori Pegawai & Tenaga Kerja Kampus (Khusus Rektor)
 * Menampilkan galeri kartu seluruh tenaga kerja, filter multi-kriteria,
 * rekapan kinerja Employee 360°, serta pengesahan slip gaji persisten ke database.
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../auth/auth_helper.php';
require_once __DIR__ . '/../auth/admin_layout.php';
require_once __DIR__ . '/../pegawai/pegawai_handler.php';
require_once __DIR__ . '/rektor_helper.php';

// Inisialisasi sesi rektor otomatis jika dibuka langsung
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
$approverId = (int)($currentUser['user_id'] ?? 3);

$namaBulanList = get_rektor_nama_bulan();
$bulanDipilih = isset($_GET['bulan']) ? (int)$_GET['bulan'] : (int)date('n');
$tahunDipilih = isset($_GET['tahun']) ? (int)$_GET['tahun'] : (int)date('Y');
$semesterAktif = $_GET['semester'] ?? 'Gasal';
$tahunAkademik = $_GET['tahun_akademik'] ?? '2026/2027';

// Endpoint AJAX: Simpan Persetujuan / Revisi Slip Gaji ke Database
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['ajax_action'] ?? '') === 'approve_slip') {
    header('Content-Type: application/json; charset=utf-8');
    $pegId = (int)($_POST['pegawai_id'] ?? 0);
    $bln = (int)($_POST['bulan'] ?? $bulanDipilih);
    $thn = (int)($_POST['tahun'] ?? $tahunDipilih);
    $status = $_POST['status'] ?? 'Disetujui';
    $catatan = $_POST['catatan'] ?? '';
    $res = simpan_persetujuan_gaji($pdo, $pegId, $bln, $thn, $status, $catatan, $approverId, $semesterAktif, $tahunAkademik);
    echo json_encode($res);
    exit;
}

$keyword = trim($_GET['q'] ?? '');
$filterUnitId = isset($_GET['unit_id']) ? (int)$_GET['unit_id'] : 0;
$filterJenis = trim($_GET['jenis'] ?? '');
$filterStatus = trim($_GET['status_approval'] ?? '');

$unitKerjaList = [];
if ($pdo) {
    try {
        $unitKerjaList = $pdo->query("SELECT id, nama_unit FROM unit_kerja ORDER BY nama_unit ASC")->fetchAll();
    } catch (Exception $e) {
        $unitKerjaList = [];
    }
}

// Ambil seluruh payroll bulan terpilih untuk ringkasan status pengesahan
$semuaPayroll = get_rektor_daftar_payroll($pdo, $bulanDipilih, $tahunDipilih, $semesterAktif, $tahunAkademik);
$cntDisetujui = 0;
$cntMenunggu = 0;
$cntRevisi = 0;
foreach ($semuaPayroll as $sp) {
    $st = $sp['status_approval'] ?? 'Menunggu';
    if ($st === 'Disetujui') $cntDisetujui++;
    elseif ($st === 'Revisi') $cntRevisi++;
    else $cntMenunggu++;
}

$daftarPegawai = get_rektor_daftar_payroll($pdo, $bulanDipilih, $tahunDipilih, $semesterAktif, $tahunAkademik, [
    'keyword'         => $keyword,
    'unit_id'         => $filterUnitId,
    'jenis_pegawai'   => $filterJenis,
    'status_approval' => $filterStatus,
]);

$breadcrumbs = [
    ['label' => 'Dashboard pimpinan', 'url' => 'index.php'],
    ['label' => 'Direktori & kinerja pegawai']
];
render_admin_shell_start('Direktori Pegawai & Kinerja', $breadcrumbs, 'rektor_pegawai', $currentUser, $keyword);
?>

    <!-- Banner Header -->
    <div class="hero-banner-purple mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <span class="badge bg-white fw-bold px-3 py-1 rounded-pill mb-2" style="color: #6d28d9;">Direktori Tenaga Kerja &amp; Kinerja 360°</span>
                <h3 class="fw-bold mb-1 text-white">Daftar Seluruh Pegawai &amp; Dosen Kampus</h3>
                <p class="mb-0 small" style="color: rgba(255,255,255,0.88);">
                    Klik kartu pegawai untuk memantau rekap presensi, beban SKS, rincian remunerasi, serta pengesahan slip gaji periode <?= htmlspecialchars($namaBulanList[$bulanDipilih] ?? '') ?> <?= $tahunDipilih ?>.
                </p>
            </div>
            <div class="d-flex gap-2">
                <a href="persetujuan.php?tab=gaji&bulan=<?= $bulanDipilih ?>&tahun=<?= $tahunDipilih ?>" class="btn btn-light fw-semibold btn-sm px-3 py-2" style="color: #6d28d9;">
                    <i class="bi bi-patch-check-fill me-1"></i> Pusat Pengesahan (<?= $cntMenunggu + $cntRevisi ?>)
                </a>
            </div>
        </div>
    </div>

    <!-- Bar Ringkasan Pengesahan & Filter Multi-Kriteria -->
    <div class="card-purple p-3 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom border-purple">
            <div class="d-flex flex-wrap align-items-center gap-2 small">
                <span class="fw-semibold text-ink">Status Slip Gaji (<?= htmlspecialchars($namaBulanList[$bulanDipilih] ?? '') ?> <?= $tahunDipilih ?>):</span>
                <span class="badge badge-sangat-baik"><?= $cntDisetujui ?> Disetujui</span>
                <span class="badge badge-terlambat-ringan"><?= $cntMenunggu ?> Menunggu Review</span>
                <?php if ($cntRevisi > 0): ?>
                    <span class="badge badge-terlambat-berat"><?= $cntRevisi ?> Perlu Revisi</span>
                <?php endif; ?>
            </div>
            <small style="color: var(--text-muted);">Menampilkan <?= count($daftarPegawai) ?> dari <?= count($semuaPayroll) ?> pegawai</small>
        </div>

        <form action="" method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-purple-soft mb-1">Cari Nama / NIP</label>
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Ketik nama, NIP, atau unit..." value="<?= htmlspecialchars($keyword) ?>">
            </div>
            <div class="col-sm-6 col-md-2">
                <label class="form-label small fw-semibold text-purple-soft mb-1">Unit Kerja</label>
                <select name="unit_id" class="form-select form-select-sm">
                    <option value="0">Semua Unit</option>
                    <?php foreach ($unitKerjaList as $u): ?>
                        <option value="<?= $u['id'] ?>" <?= $filterUnitId === (int)$u['id'] ? 'selected' : '' ?>><?= htmlspecialchars($u['nama_unit']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6 col-md-2">
                <label class="form-label small fw-semibold text-purple-soft mb-1">Jenis Pegawai</label>
                <select name="jenis" class="form-select form-select-sm">
                    <option value="">Semua Jenis</option>
                    <option value="Dosen" <?= $filterJenis === 'Dosen' ? 'selected' : '' ?>>Dosen</option>
                    <option value="Staf/Tendik" <?= $filterJenis === 'Staf/Tendik' ? 'selected' : '' ?>>Staf / Tendik</option>
                </select>
            </div>
            <div class="col-sm-6 col-md-2">
                <label class="form-label small fw-semibold text-purple-soft mb-1">Status Slip</label>
                <select name="status_approval" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="Menunggu" <?= $filterStatus === 'Menunggu' ? 'selected' : '' ?>>Menunggu Review</option>
                    <option value="Disetujui" <?= $filterStatus === 'Disetujui' ? 'selected' : '' ?>>Disetujui</option>
                    <option value="Revisi" <?= $filterStatus === 'Revisi' ? 'selected' : '' ?>>Perlu Revisi</option>
                </select>
            </div>
            <div class="col-sm-6 col-md-2">
                <label class="form-label small fw-semibold text-purple-soft mb-1">Periode Slip</label>
                <div class="d-flex gap-1">
                    <select name="bulan" class="form-select form-select-sm">
                        <?php foreach ($namaBulanList as $num => $nm): ?>
                            <option value="<?= $num ?>" <?= $bulanDipilih === $num ? 'selected' : '' ?>><?= substr($nm, 0, 3) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="tahun" class="form-select form-select-sm">
                        <?php for ($th = 2025; $th <= 2027; $th++): ?>
                            <option value="<?= $th ?>" <?= $tahunDipilih === $th ? 'selected' : '' ?>><?= $th ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
            <div class="col-md-1">
                <button class="btn btn-purple btn-sm w-100 fw-semibold" type="submit">Filter</button>
            </div>
        </form>
    </div>

    <!-- Galeri Kartu Pegawai -->
    <div class="row g-3">
        <?php if (empty($daftarPegawai)): ?>
            <div class="col-12 text-center py-5">
                <i class="bi bi-person-x fs-1 d-block mb-2" style="color: var(--text-dim);"></i>
                <h5 style="color: var(--text-muted);">Tidak ada tenaga kerja yang sesuai dengan filter.</h5>
                <a href="pegawai.php" class="btn btn-outline-purple btn-sm mt-2">Reset Filter</a>
            </div>
        <?php else: ?>
            <?php foreach ($daftarPegawai as $p):
                $parts = preg_split('/\s+/', trim($p['nama_lengkap']));
                $initP = strtoupper(substr($parts[0] ?? 'P', 0, 1) . substr($parts[1] ?? '', 0, 1));
                $stApp = $p['status_approval'] ?? 'Menunggu';
                $badgeCls = $stApp === 'Disetujui' ? 'badge-sangat-baik' : ($stApp === 'Revisi' ? 'badge-terlambat-berat' : 'badge-terlambat-ringan');
                $badgeText = $stApp === 'Disetujui' ? 'Disetujui' : ($stApp === 'Revisi' ? 'Revisi' : 'Menunggu');
            ?>
                <div class="col-md-6 col-lg-4">
                    <div class="employee-card d-flex flex-column justify-content-between" onclick='openDetailModal(<?= htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8') ?>)'>
                        <div>
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                <div class="d-flex align-items-center gap-3 overflow-hidden">
                                    <div class="pegawai-popup-avatar" style="width: 50px; height: 50px; font-size: 1rem;">
                                        <?= htmlspecialchars($initP) ?>
                                    </div>
                                    <div class="overflow-hidden">
                                        <h6 class="fw-bold mb-0 text-ink text-truncate" title="<?= htmlspecialchars($p['nama_lengkap']) ?>">
                                            <?= htmlspecialchars($p['nama_lengkap']) ?>
                                        </h6>
                                        <small class="d-block font-monospace" style="color: var(--text-muted);">NIP: <?= htmlspecialchars($p['nip']) ?></small>
                                        <span class="<?= $p['jenis_pegawai'] === 'Dosen' ? 'pill-cat-fungsional' : 'pill-cat-staf' ?> mt-1" style="font-size: 0.7rem; padding: 0.15rem 0.55rem;">
                                            <?= htmlspecialchars($p['jenis_pegawai']) ?>
                                        </span>
                                    </div>
                                </div>
                                <span class="badge <?= $badgeCls ?> flex-shrink-0" id="cardBadge-<?= (int)$p['id'] ?>" style="font-size: 0.68rem;">
                                    <?= $badgeText ?>
                                </span>
                            </div>

                            <div class="surface-soft-lavender p-3 rounded-3 small mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span style="color: var(--text-muted);">Unit Kerja:</span>
                                    <strong class="text-ink text-end"><?= htmlspecialchars($p['nama_unit']) ?></strong>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span style="color: var(--text-muted);">Jabatan:</span>
                                    <span class="text-ink fw-medium text-end"><?= htmlspecialchars($p['nama_jabatan']) ?></span>
                                </div>
                                <div class="d-flex justify-content-between pt-1 border-top border-purple mt-1">
                                    <span style="color: var(--text-muted);">Proyeksi Gaji:</span>
                                    <strong class="text-emerald">Rp <?= number_format((float)$p['total_gaji'], 0, ',', '.') ?></strong>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center pt-2 border-top border-purple">
                            <span class="text-lavender small fw-semibold">
                                <i class="bi bi-eye me-1"></i> Klik untuk Rekapan 360° &amp; Otorisasi
                            </span>
                            <i class="bi bi-chevron-right" style="color: var(--text-dim);"></i>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

<!-- MODAL: REKAPITULASI DETAIL PEGAWAI (Presensi, SKS, Gaji + Persetujuan Persisten) -->
<div class="modal fade" id="modalDetailPegawai" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="overflow: hidden;">
            <div class="modal-header text-white p-3" style="background: linear-gradient(135deg, #5b21b6 0%, #9333ea 60%, #c026d3 100%);">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-file-earmark-person-fill fs-4"></i>
                    <div>
                        <h6 class="modal-title fw-bold mb-0">Rekapitulasi Kinerja &amp; Pengesahan Pegawai</h6>
                        <small class="text-white-50" style="font-size: 0.72rem;">Periode <?= htmlspecialchars($namaBulanList[$bulanDipilih] ?? '') ?> <?= $tahunDipilih ?> &bull; Data Terintegrasi</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body p-4">
                <div class="surface-soft-lavender rounded-3 p-3 mb-3">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="pegawai-popup-avatar" style="width: 52px; height: 52px; font-size: 1.2rem;" id="detailAvatar">-</div>
                            <div>
                                <h5 class="fw-bold mb-0 text-ink" id="detailNama">-</h5>
                                <div class="small" style="color: var(--text-muted);">
                                    NIP: <strong class="text-ink" id="detailNip">-</strong> &bull; <span id="detailUnit">-</span> &bull; <span id="detailJabatan">-</span>
                                </div>
                            </div>
                        </div>
                        <span class="badge badge-terlambat-ringan" id="badgeApproval">Menunggu Review</span>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="card-purple p-3 h-100">
                            <h6 class="fw-bold text-ink mb-2 small"><i class="bi bi-calendar-check text-lavender me-1"></i> Rekap Presensi</h6>
                            <div class="text-center py-2">
                                <div class="fs-3 fw-bold text-emerald" id="detailTotalHadir">0</div>
                                <small style="color: var(--text-muted);">Hari Hadir Periode Ini</small>
                            </div>
                            <hr class="my-2 border-purple">
                            <div class="d-flex justify-content-between small" style="color: var(--text-muted);">
                                <span>Terlambat:</span>
                                <strong style="color: #d97706;" id="detailTotalTerlambat">0</strong>
                            </div>
                            <div class="d-flex justify-content-between small" style="color: var(--text-muted);">
                                <span>Izin / Cuti:</span>
                                <strong class="text-lavender" id="detailTotalIzin">0</strong>
                            </div>
                            <div class="d-flex justify-content-between small" style="color: var(--text-muted);">
                                <span>Kedisiplinan:</span>
                                <strong class="text-emerald" id="detailIndeksDisiplin">100%</strong>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card-purple p-3 h-100">
                            <h6 class="fw-bold text-ink mb-2 small"><i class="bi bi-mortarboard text-lavender me-1"></i> Beban Mengajar</h6>
                            <div class="text-center py-2">
                                <div class="fs-3 fw-bold text-lavender" id="detailTotalSks">0</div>
                                <small style="color: var(--text-muted);">Total SKS Semester <?= htmlspecialchars($semesterAktif) ?></small>
                            </div>
                            <hr class="my-2 border-purple">
                            <div class="d-flex justify-content-between small" style="color: var(--text-muted);">
                                <span>Tunj. Presensi:</span>
                                <strong class="text-ink" id="detailTunjanganPresensiVal">Rp 0</strong>
                            </div>
                            <div class="d-flex justify-content-between small" style="color: var(--text-muted);">
                                <span>Honor SKS:</span>
                                <strong class="text-emerald" id="detailHonorSksVal">Rp 0</strong>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card-purple p-3 h-100">
                            <h6 class="fw-bold text-ink mb-2 small"><i class="bi bi-cash-stack text-emerald me-1"></i> Rincian Remunerasi</h6>
                            <div class="text-center py-2">
                                <div class="fs-5 fw-bold text-emerald" id="detailTotalGajiVal">Rp 0</div>
                                <small style="color: var(--text-muted);">Total Diterima</small>
                            </div>
                            <hr class="my-2 border-purple">
                            <div class="d-flex justify-content-between small" style="color: var(--text-muted);">
                                <span>Gaji Pokok:</span>
                                <strong class="text-ink" id="detailGajiPokokVal">Rp 0</strong>
                            </div>
                            <div class="d-flex justify-content-between small" style="color: var(--text-muted);">
                                <span>Tunj. Jabatan:</span>
                                <strong class="text-ink" id="detailTunjanganJabatanVal">Rp 0</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Panel Otorisasi Rektorat -->
                <div class="card-purple p-3 mt-3">
                    <label class="form-label small fw-semibold text-purple-soft mb-1">Catatan Otorisasi / Revisi Rektorat</label>
                    <div class="row g-2 align-items-center">
                        <div class="col-md-6">
                            <input type="text" id="inputCatatanApproval" class="form-control form-control-sm" placeholder="Contoh: Disetujui untuk pencairan bulan berjalan">
                        </div>
                        <div class="col-md-6 d-flex flex-wrap gap-2 justify-content-md-end">
                            <button type="button" class="btn btn-sm btn-purple" id="btnApproveSlip" onclick="kirimOtorisasiSlip('Disetujui')">
                                <i class="bi bi-check-circle-fill me-1"></i> Setujui Slip Gaji
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger" id="btnRevisiSlip" onclick="kirimOtorisasiSlip('Revisi')">
                                <i class="bi bi-arrow-counterclockwise me-1"></i> Minta Revisi
                            </button>
                            <a href="#" id="linkSlipPdf" class="btn btn-sm btn-outline-purple">
                                <i class="bi bi-printer me-1"></i> Slip PDF
                            </a>
                        </div>
                    </div>
                    <div id="approveFeedback" class="small fw-medium mt-2" style="display: none;"></div>
                </div>
            </div>

            <div class="modal-footer py-2 px-4 justify-content-between">
                <small style="color: var(--text-muted);"><i class="bi bi-shield-check text-lavender me-1"></i> Tersimpan permanen ke basis data &amp; log audit</small>
                <button type="button" class="btn btn-outline-purple btn-sm px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<?php render_admin_shell_end(); ?>
<script>
    let currentPegawaiId = null;
    const activeBulan = <?= (int)$bulanDipilih ?>;
    const activeTahun = <?= (int)$tahunDipilih ?>;

    function applyApprovalBadge(status, catatan) {
        const badge = document.getElementById('badgeApproval');
        const feedback = document.getElementById('approveFeedback');

        if (status === 'Disetujui') {
            badge.className = 'badge badge-sangat-baik';
            badge.innerText = 'Disetujui Rektorat';
        } else if (status === 'Revisi') {
            badge.className = 'badge badge-terlambat-berat';
            badge.innerText = 'Perlu Revisi';
        } else {
            badge.className = 'badge badge-terlambat-ringan';
            badge.innerText = 'Menunggu Review';
        }

        if (catatan) {
            document.getElementById('inputCatatanApproval').value = catatan;
        }
        feedback.style.display = 'none';
    }

    function openDetailModal(p) {
        currentPegawaiId = p.id;
        document.getElementById('detailAvatar').innerText = (p.nama_lengkap || 'P').charAt(0).toUpperCase();
        document.getElementById('detailNama').innerText = p.nama_lengkap;
        document.getElementById('detailNip').innerText = p.nip;
        document.getElementById('detailUnit').innerText = p.nama_unit;
        document.getElementById('detailJabatan').innerText = p.nama_jabatan || '-';
        document.getElementById('inputCatatanApproval').value = p.catatan_approval || '';

        document.getElementById('detailGajiPokokVal').innerText = 'Rp ' + Number(p.gaji_pokok || 0).toLocaleString('id-ID');
        document.getElementById('detailTunjanganJabatanVal').innerText = 'Rp ' + Number(p.tunjangan_jabatan || 0).toLocaleString('id-ID');
        document.getElementById('detailTunjanganPresensiVal').innerText = 'Rp ' + Number(p.total_tunjangan_presensi || 0).toLocaleString('id-ID');
        document.getElementById('detailHonorSksVal').innerText = 'Rp ' + Number(p.honor_sks || 0).toLocaleString('id-ID');
        document.getElementById('detailTotalGajiVal').innerText = 'Rp ' + Number(p.total_gaji || 0).toLocaleString('id-ID');
        document.getElementById('detailTotalSks').innerText = Number(p.total_sks || 0) + ' SKS';
        document.getElementById('detailTotalHadir').innerText = Number(p.hari_hadir || 0);

        document.getElementById('linkSlipPdf').href = '../kalkulator/index.php?pegawai_id=' + p.id + '&bulan=' + activeBulan + '&tahun=' + activeTahun;
        applyApprovalBadge(p.status_approval || 'Menunggu', p.catatan_approval || '');

        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetailPegawai')).show();

        fetch('../pegawai/index.php?ajax=get_360_detail&id=' + p.id + '&bulan=' + activeBulan + '&tahun=' + activeTahun)
            .then(res => res.json())
            .then(res => {
                if (res && res.presensi) {
                    document.getElementById('detailTotalHadir').innerText = res.presensi.total_hadir;
                    document.getElementById('detailTotalTerlambat').innerText = res.presensi.total_terlambat + ' kali';
                    document.getElementById('detailTotalIzin').innerText = res.presensi.total_izin + ' hari';
                    document.getElementById('detailIndeksDisiplin').innerText = res.presensi.indeks_disiplin + '%';
                }
            })
            .catch(err => console.error("Gagal memuat detail presensi:", err));
    }

    function kirimOtorisasiSlip(status) {
        if (!currentPegawaiId) return;
        const btnApp = document.getElementById('btnApproveSlip');
        const btnRev = document.getElementById('btnRevisiSlip');
        const feedback = document.getElementById('approveFeedback');
        const catatan = document.getElementById('inputCatatanApproval').value;

        btnApp.disabled = true;
        btnRev.disabled = true;

        const formData = new FormData();
        formData.append('ajax_action', 'approve_slip');
        formData.append('pegawai_id', currentPegawaiId);
        formData.append('bulan', activeBulan);
        formData.append('tahun', activeTahun);
        formData.append('status', status);
        formData.append('catatan', catatan);

        fetch('pegawai.php?bulan=' + activeBulan + '&tahun=' + activeTahun, {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(res => {
            btnApp.disabled = false;
            btnRev.disabled = false;
            feedback.style.display = 'block';
            if (res && res.status) {
                applyApprovalBadge(status, res.catatan || catatan);
                feedback.className = 'small fw-medium mt-2 text-emerald';
                feedback.innerHTML = '<i class="bi bi-patch-check-fill me-1"></i> ' + res.message;

                const cardBadge = document.getElementById('cardBadge-' + currentPegawaiId);
                if (cardBadge) {
                    if (status === 'Disetujui') {
                        cardBadge.className = 'badge badge-sangat-baik flex-shrink-0';
                        cardBadge.innerText = 'Disetujui';
                    } else if (status === 'Revisi') {
                        cardBadge.className = 'badge badge-terlambat-berat flex-shrink-0';
                        cardBadge.innerText = 'Revisi';
                    }
                }
            } else {
                feedback.className = 'small fw-medium mt-2 text-danger';
                feedback.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i> ' + (res.message || 'Gagal menyimpan persetujuan.');
            }
        })
        .catch(() => {
            btnApp.disabled = false;
            btnRev.disabled = false;
            feedback.style.display = 'block';
            feedback.className = 'small fw-medium mt-2 text-danger';
            feedback.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i> Terjadi gangguan koneksi ke server.';
        });
    }
</script>
</body>
</html>
