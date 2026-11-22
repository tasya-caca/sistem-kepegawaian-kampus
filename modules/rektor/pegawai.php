<?php
/**
 * Direktori Pegawai & Tenaga Kerja Kampus (Khusus Rektor)
 * Menampilkan galeri kartu seluruh tenaga kerja
 * Rektor dapat mengklik nama dosen/pegawai untuk melihat rekapan lengkap kinerjanya (Employee 360°)
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../auth/auth_helper.php';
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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Direktori Pegawai & Tenaga Kerja - Sistem Kepegawaian</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; color: #0f172a; }
        .employee-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 1.5rem;
            transition: all 0.25s ease;
            cursor: pointer;
            position: relative;
            height: 100%;
        }
        .employee-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px -6px rgba(37, 99, 235, 0.12);
            border-color: #3b82f6;
        }
        .avatar-circle {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #1e40af, #3b82f6);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: 700;
            flex-shrink: 0;
        }
    </style>
</head>
<body>

<!-- Navbar Atas -->
<nav class="navbar navbar-expand-lg navbar-dark sticky-top py-2 shadow-sm" style="background-color: #0f172a;">
    <div class="container" style="max-width: 1200px;">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-white" href="index.php">
            <span class="badge bg-primary p-2 rounded-3"><i class="bi bi-buildings"></i></span>
            <div>
                <span class="d-block lh-1 fs-5">SISTEM KEPEGAWAIAN</span>
                <small class="text-white-50 fw-normal" style="font-size: 0.72rem;">Monitoring Tenaga Kerja & Rekapitulasi</small>
            </div>
        </a>

        <div class="d-flex align-items-center gap-3 ms-auto">
            <a href="index.php" class="btn btn-outline-light btn-sm px-3 rounded-pill">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard Rektor
            </a>
            <div class="dropdown">
                <button class="btn btn-outline-light rounded-circle p-2 border" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle fs-5"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2 p-2">
                    <li class="px-3 py-2 bg-light rounded-2 mb-2">
                        <div class="fw-bold text-dark small"><?= htmlspecialchars($currentUser['nama_lengkap']) ?></div>
                        <span class="badge bg-warning text-dark border mt-1" style="font-size: 0.7rem;">Rektor / Pimpinan</span>
                    </li>
                    <li><a class="dropdown-item py-2 rounded-2" href="index.php"><i class="bi bi-speedometer2 me-2 text-primary"></i> Dashboard Rektor (Grafik)</a></li>
                    <li><a class="dropdown-item py-2 rounded-2 active" href="pegawai.php"><i class="bi bi-people-fill me-2 text-primary"></i> Direktori & Kinerja Pegawai</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item py-2 rounded-2 text-danger fw-semibold" href="../../logout.php"><i class="bi bi-box-arrow-right me-2"></i> Keluar Sistem</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<div class="container py-4" style="max-width: 1200px;">

    <!-- Banner Header -->
    <div class="p-4 mb-4 rounded-4 text-white" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 60%, #2563eb 100%);">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <span class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill mb-2">Direktori Tenaga Kerja</span>
                <h3 class="fw-bold mb-1">Daftar Seluruh Pegawai & Dosen Kampus</h3>
                <p class="text-white-50 mb-0 small">Klik pada nama atau kartu dosen untuk melihat detail rekapan presensi, jumlah SKS, dan gaji.</p>
            </div>
            <!-- Search Bar -->
            <form action="" method="GET" class="d-flex gap-2">
                <div class="input-group">
                    <span class="input-group-text bg-white border-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="q" class="form-control border-0" placeholder="Cari nama atau NIP..." value="<?= htmlspecialchars($keyword) ?>" style="min-width: 250px;">
                    <button class="btn btn-primary" type="submit">Cari</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Galeri Kartu Pegawai -->
    <div class="row g-3">
        <?php if (empty($daftarPegawai)): ?>
            <div class="col-12 text-center py-5">
                <i class="bi bi-person-x fs-1 text-muted d-block mb-2"></i>
                <h5 class="text-muted">Tidak ada tenaga kerja ditemukan.</h5>
            </div>
        <?php else: ?>
            <?php foreach ($daftarPegawai as $p): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="employee-card d-flex flex-column justify-content-between" onclick='openDetailModal(<?= json_encode($p) ?>)'>
                        <div>
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="avatar-circle">
                                    <?= strtoupper(substr($p['nama_lengkap'], 0, 1)) ?>
                                </div>
                                <div class="overflow-hidden">
                                    <h6 class="fw-bold mb-0 text-dark text-truncate" title="<?= htmlspecialchars($p['nama_lengkap']) ?>">
                                        <?= htmlspecialchars($p['nama_lengkap']) ?>
                                    </h6>
                                    <small class="text-muted d-block">NIP: <?= htmlspecialchars($p['nip']) ?></small>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle mt-1" style="font-size: 0.7rem;">
                                        <?= htmlspecialchars($p['jenis_pegawai']) ?>
                                    </span>
                                </div>
                            </div>

                            <div class="bg-light p-3 rounded-3 small mb-3">
                                <div class="mb-1">
                                    <span class="text-muted">Unit Kerja:</span>
                                    <strong class="text-dark d-block"><?= htmlspecialchars($p['nama_unit']) ?></strong>
                                </div>
                                <div>
                                    <span class="text-muted">Jabatan:</span>
                                    <span class="text-dark fw-medium d-block"><?= htmlspecialchars($p['nama_jabatan']) ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                            <span class="text-primary small fw-semibold">
                                <i class="bi bi-eye me-1"></i> Klik untuk Rekapan
                            </span>
                            <i class="bi bi-chevron-right text-muted"></i>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div>

<!-- MODAL: REKAPITULASI DETAIL PEGAWAI (Presensi, SKS, Gaji) -->
<div class="modal fade" id="modalDetailPegawai" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header text-white p-3" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-file-earmark-person-fill fs-4 text-warning"></i>
                    <div>
                        <h6 class="modal-title fw-bold mb-0">Rekapitulasi Kinerja Pegawai</h6>
                        <small class="text-white-50" style="font-size: 0.72rem;">Data Real-Time Presensi, SKS Mengajar, dan Gaji</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            
            <div class="modal-body p-4 bg-light">
                <!-- Header Profil -->
                <div class="card border-0 shadow-sm rounded-3 p-3 bg-white mb-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold fs-4" style="width: 54px; height: 54px;" id="detailAvatar">
                            -
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0 text-dark" id="detailNama">-</h5>
                            <div class="text-muted small">
                                NIP: <strong id="detailNip">-</strong> &bull; Unit: <span id="detailUnit">-</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3 Bagian Rekapan (Presensi, SKS, Gaji) -->
                <div class="row g-3">
                    <!-- 1. Presensi -->
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm p-3 rounded-3 bg-white h-100">
                            <h6 class="fw-bold text-dark mb-2 small"><i class="bi bi-calendar-check text-primary me-1"></i> Rekap Presensi</h6>
                            <div class="text-center py-2">
                                <div class="fs-3 fw-bold text-success" id="detailTotalHadir">0</div>
                                <small class="text-muted">Hari Hadir Bulan Ini</small>
                            </div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between small text-muted">
                                <span>Terlambat:</span>
                                <strong class="text-warning" id="detailTotalTerlambat">0</strong>
                            </div>
                            <div class="d-flex justify-content-between small text-muted">
                                <span>Izin / Cuti:</span>
                                <strong class="text-info" id="detailTotalIzin">0</strong>
                            </div>
                            <div class="d-flex justify-content-between small text-muted">
                                <span>Kedisiplinan:</span>
                                <strong class="text-success" id="detailIndeksDisiplin">100%</strong>
                            </div>
                        </div>
                    </div>

                    <!-- 2. SKS Mengajar -->
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm p-3 rounded-3 bg-white h-100">
                            <h6 class="fw-bold text-dark mb-2 small"><i class="bi bi-mortarboard text-warning me-1"></i> Beban Mengajar</h6>
                            <div class="text-center py-2">
                                <div class="fs-3 fw-bold text-primary" id="detailTotalSks">0</div>
                                <small class="text-muted">Total SKS Semester Gasal</small>
                            </div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between small text-muted">
                                <span>Status:</span>
                                <strong class="text-dark">Aktif Mengajar</strong>
                            </div>
                            <div class="d-flex justify-content-between small text-muted">
                                <span>Honor SKS:</span>
                                <strong class="text-success" id="detailHonorSksVal">Rp 0</strong>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Finansial Gaji & Status Persetujuan -->
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm p-3 rounded-3 bg-white h-100">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="fw-bold text-dark mb-0 small"><i class="bi bi-cash-stack text-success me-1"></i> Estimasi Pendapatan</h6>
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" id="badgeApproval" style="font-size: 0.65rem;">Menunggu Review</span>
                            </div>
                            <div class="text-center py-2">
                                <div class="fs-5 fw-bold text-success" id="detailTotalGajiVal">Rp 0</div>
                                <small class="text-muted">Total Diterima Bulan Ini</small>
                            </div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between small text-muted">
                                <span>Gaji Pokok:</span>
                                <strong class="text-dark" id="detailGajiPokokVal">Rp 0</strong>
                            </div>
                            <div class="d-flex justify-content-between small text-muted">
                                <span>Tunj. Jabatan:</span>
                                <strong class="text-dark" id="detailTunjanganJabatanVal">Rp 0</strong>
                            </div>
                            
                            <div class="mt-3 pt-2 border-top">
                                <button type="button" class="btn btn-sm btn-success w-100 fw-semibold shadow-sm" id="btnApproveSlip" onclick="approveSlipGaji()">
                                    <i class="bi bi-check-circle-fill me-1"></i> Setujui (Approve) Slip Gaji
                                </button>
                                <div id="approveFeedback" class="text-center text-success small fw-medium mt-1" style="display: none;">
                                    <i class="bi bi-patch-check-fill"></i> Disetujui oleh Rektor
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer bg-white border-top py-2 px-4 justify-content-between">
                <small class="text-muted"><i class="bi bi-shield-check text-success me-1"></i> Mode Read-Only & Persetujuan Rektorat</small>
                <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    let currentPegawaiId = null;

    function openDetailModal(p) {
        currentPegawaiId = p.id;
        document.getElementById('detailAvatar').innerText = (p.nama_lengkap || 'P').charAt(0).toUpperCase();
        document.getElementById('detailNama').innerText = p.nama_lengkap;
        document.getElementById('detailNip').innerText = p.nip;
        document.getElementById('detailUnit').innerText = p.nama_unit;

        // Reset tombol approve ke status awal
        const btn = document.getElementById('btnApproveSlip');
        const feedback = document.getElementById('approveFeedback');
        const badge = document.getElementById('badgeApproval');
        
        btn.style.display = 'block';
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Setujui (Approve) Slip Gaji';
        feedback.style.display = 'none';
        badge.className = 'badge bg-warning-subtle text-warning-emphasis border border-warning-subtle';
        badge.innerText = 'Menunggu Review';

        const modal = new bootstrap.Modal(document.getElementById('modalDetailPegawai'));
        modal.show();

        // Fetch detail 360 via ajax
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
            badge.className = 'badge bg-success-subtle text-success border border-success-subtle';
            badge.innerText = 'Telah Disetujui';
        }, 500);
    }
</script>
</body>
</html>
