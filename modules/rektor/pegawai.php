<?php
/**
 * Direktori Pegawai & Tenaga Kerja Kampus (Khusus Rektor)
 * Menampilkan galeri kartu seluruh tenaga kerja
 * Rektor dapat mengklik nama dosen/pegawai untuk melihat rekapan lengkap kinerjanya (Employee 360°)
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../auth/auth_helper.php';
require_once __DIR__ . '/../auth/admin_layout.php';
require_once __DIR__ . '/../pegawai/pegawai_handler.php';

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

$pegawaiHandler = new PegawaiHandler($pdo);
$keyword = $_GET['q'] ?? '';
$daftarPegawai = $pegawaiHandler->searchPegawai($keyword);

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
                <span class="badge bg-white fw-bold px-3 py-1 rounded-pill mb-2" style="color: #6d28d9;">Direktori Tenaga Kerja</span>
                <h3 class="fw-bold mb-1 text-white">Daftar Seluruh Pegawai &amp; Dosen Kampus</h3>
                <p class="mb-0 small" style="color: rgba(255,255,255,0.85);">Klik pada kartu pegawai untuk melihat detail rekapan presensi, beban SKS, dan persetujuan gaji.</p>
            </div>
            <form action="" method="GET" class="d-flex gap-2">
                <div class="input-group">
                    <span class="input-group-text border-0"><i class="bi bi-search text-lavender"></i></span>
                    <input type="text" name="q" class="form-control border-0" placeholder="Cari nama atau NIP..." value="<?= htmlspecialchars($keyword) ?>" style="min-width: 240px;">
                    <button class="btn btn-light fw-semibold" style="color: #6d28d9;" type="submit">Cari</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Galeri Kartu Pegawai -->
    <div class="row g-3">
        <?php if (empty($daftarPegawai)): ?>
            <div class="col-12 text-center py-5">
                <i class="bi bi-person-x fs-1 d-block mb-2" style="color: var(--text-dim);"></i>
                <h5 style="color: var(--text-muted);">Tidak ada tenaga kerja ditemukan.</h5>
            </div>
        <?php else: ?>
            <?php foreach ($daftarPegawai as $p):
                $parts = preg_split('/\s+/', trim($p['nama_lengkap']));
                $initP = strtoupper(substr($parts[0] ?? 'P', 0, 1) . substr($parts[1] ?? '', 0, 1));
            ?>
                <div class="col-md-6 col-lg-4">
                    <div class="employee-card d-flex flex-column justify-content-between" onclick='openDetailModal(<?= htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8') ?>)'>
                        <div>
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="pegawai-popup-avatar" style="width: 54px; height: 54px; font-size: 1.1rem;">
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

                            <div class="surface-soft-lavender p-3 rounded-3 small mb-3">
                                <div class="mb-1">
                                    <span style="color: var(--text-muted);">Unit Kerja:</span>
                                    <strong class="text-ink d-block"><?= htmlspecialchars($p['nama_unit']) ?></strong>
                                </div>
                                <div>
                                    <span style="color: var(--text-muted);">Jabatan:</span>
                                    <span class="text-ink fw-medium d-block"><?= htmlspecialchars($p['nama_jabatan']) ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center pt-2 border-top border-purple">
                            <span class="text-lavender small fw-semibold">
                                <i class="bi bi-eye me-1"></i> Klik untuk Rekapan 360°
                            </span>
                            <i class="bi bi-chevron-right" style="color: var(--text-dim);"></i>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

<!-- MODAL: REKAPITULASI DETAIL PEGAWAI (Presensi, SKS, Gaji) -->
<div class="modal fade" id="modalDetailPegawai" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="overflow: hidden;">
            <div class="modal-header text-white p-3" style="background: linear-gradient(135deg, #5b21b6 0%, #9333ea 60%, #c026d3 100%);">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-file-earmark-person-fill fs-4"></i>
                    <div>
                        <h6 class="modal-title fw-bold mb-0">Rekapitulasi Kinerja Pegawai</h6>
                        <small class="text-white-50" style="font-size: 0.72rem;">Data Real-Time Presensi, SKS Mengajar, dan Gaji</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body p-4">
                <div class="surface-soft-lavender rounded-3 p-3 mb-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="pegawai-popup-avatar" style="width: 52px; height: 52px; font-size: 1.2rem;" id="detailAvatar">-</div>
                        <div>
                            <h5 class="fw-bold mb-0 text-ink" id="detailNama">-</h5>
                            <div class="small" style="color: var(--text-muted);">
                                NIP: <strong class="text-ink" id="detailNip">-</strong> &bull; Unit: <span id="detailUnit">-</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="card-purple p-3 h-100">
                            <h6 class="fw-bold text-ink mb-2 small"><i class="bi bi-calendar-check text-lavender me-1"></i> Rekap Presensi</h6>
                            <div class="text-center py-2">
                                <div class="fs-3 fw-bold text-emerald" id="detailTotalHadir">0</div>
                                <small style="color: var(--text-muted);">Hari Hadir Bulan Ini</small>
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
                                <small style="color: var(--text-muted);">Total SKS Semester Gasal</small>
                            </div>
                            <hr class="my-2 border-purple">
                            <div class="d-flex justify-content-between small" style="color: var(--text-muted);">
                                <span>Status:</span>
                                <strong class="text-ink">Aktif Mengajar</strong>
                            </div>
                            <div class="d-flex justify-content-between small" style="color: var(--text-muted);">
                                <span>Honor SKS:</span>
                                <strong class="text-emerald" id="detailHonorSksVal">Rp 0</strong>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card-purple p-3 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="fw-bold text-ink mb-0 small"><i class="bi bi-cash-stack text-emerald me-1"></i> Estimasi Pendapatan</h6>
                                <span class="badge badge-terlambat-ringan" id="badgeApproval" style="font-size: 0.65rem;">Menunggu Review</span>
                            </div>
                            <div class="text-center py-2">
                                <div class="fs-5 fw-bold text-emerald" id="detailTotalGajiVal">Rp 0</div>
                                <small style="color: var(--text-muted);">Total Diterima Bulan Ini</small>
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

                            <div class="mt-3 pt-2 border-top border-purple">
                                <button type="button" class="btn btn-sm btn-purple w-100" id="btnApproveSlip" onclick="approveSlipGaji()">
                                    <i class="bi bi-check-circle-fill me-1"></i> Setujui Slip Gaji
                                </button>
                                <div id="approveFeedback" class="text-center text-emerald small fw-medium mt-1" style="display: none;">
                                    <i class="bi bi-patch-check-fill"></i> Disetujui oleh Rektor
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer py-2 px-4 justify-content-between">
                <small style="color: var(--text-muted);"><i class="bi bi-shield-check text-lavender me-1"></i> Mode Read-Only &amp; Persetujuan Rektorat</small>
                <button type="button" class="btn btn-outline-purple btn-sm px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<?php render_admin_shell_end(); ?>
<script>
    let currentPegawaiId = null;

    function openDetailModal(p) {
        currentPegawaiId = p.id;
        document.getElementById('detailAvatar').innerText = (p.nama_lengkap || 'P').charAt(0).toUpperCase();
        document.getElementById('detailNama').innerText = p.nama_lengkap;
        document.getElementById('detailNip').innerText = p.nip;
        document.getElementById('detailUnit').innerText = p.nama_unit;

        const btn = document.getElementById('btnApproveSlip');
        const feedback = document.getElementById('approveFeedback');
        const badge = document.getElementById('badgeApproval');

        btn.style.display = 'block';
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Setujui Slip Gaji';
        feedback.style.display = 'none';
        badge.className = 'badge badge-terlambat-ringan';
        badge.innerText = 'Menunggu Review';

        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetailPegawai')).show();

        fetch('../pegawai/index.php?ajax=get_360_detail&id=' + p.id)
            .then(res => res.json())
            .then(res => {
                if (res && res.presensi) {
                    document.getElementById('detailTotalHadir').innerText = res.presensi.total_hadir;
                    document.getElementById('detailTotalTerlambat').innerText = res.presensi.total_terlambat + ' kali';
                    document.getElementById('detailTotalIzin').innerText = res.presensi.total_izin + ' hari';
                    document.getElementById('detailIndeksDisiplin').innerText = res.presensi.indeks_disiplin + '%';
                }

                if (res && res.finansial) {
                    document.getElementById('detailTotalSks').innerText = res.finansial.total_sks + ' SKS';
                    document.getElementById('detailHonorSksVal').innerText = 'Rp ' + Number(res.finansial.honor_sks).toLocaleString('id-ID');
                    document.getElementById('detailGajiPokokVal').innerText = 'Rp ' + Number(res.finansial.gaji_pokok).toLocaleString('id-ID');
                    document.getElementById('detailTunjanganJabatanVal').innerText = 'Rp ' + Number(res.finansial.tunjangan_jabatan).toLocaleString('id-ID');
                    document.getElementById('detailTotalGajiVal').innerText = 'Rp ' + Number(res.finansial.total_pendapatan).toLocaleString('id-ID');
                }
            })
            .catch(err => console.error("Gagal memuat rekap:", err));
    }

    function approveSlipGaji() {
        const btn = document.getElementById('btnApproveSlip');
        const feedback = document.getElementById('approveFeedback');
        const badge = document.getElementById('badgeApproval');

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Memproses...';

        setTimeout(() => {
            btn.style.display = 'none';
            feedback.style.display = 'block';
            badge.className = 'pill-cat-staf';
            badge.innerText = 'Telah Disetujui';
        }, 500);
    }
</script>
</body>
</html>
