<?php
/**
 * Sistem Informasi Kepegawaian Kampus (SIMPEG)
 * Dashboard Utama Portal Pegawai & Dosen
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/modules/auth/auth_helper.php';
require_once __DIR__ . '/modules/presensi/presensi_handler.php';
require_once __DIR__ . '/modules/izin/izin_handler.php';
require_once __DIR__ . '/modules/sks/sks_handler.php';

$message = '';
$messageType = '';

// Profil Pegawai Aktif (Dinamis dari Sesi atau Default Dosen Dr. Aulia Rahmawati)
$pegawaiAktif = [
    'id'            => 1,
    'nip'           => '199208152020122001',
    'nidn'          => '0615089201',
    'nama'          => 'Dr. Aulia Rahmawati, S.Kom., M.Kom.',
    'jenis_pegawai' => 'Dosen Tetap',
    'unit_kerja'    => 'Fakultas Ilmu Komputer',
    'prodi'         => 'S1 Sistem Informasi',
    'jabatan'       => 'Lektor / Dosen Sistem Informasi',
    'status'        => 'Pegawai Aktif',
    'email'         => 'aulia.rahmawati@unika.ac.id'
];

if ($pdo) {
    try {
        $targetPegawaiId = 1;
        if (is_logged_in() && !empty($_SESSION['user_id'])) {
            $stmtUserPegawai = $pdo->prepare("SELECT id FROM pegawai WHERE user_id = ? LIMIT 1");
            $stmtUserPegawai->execute([$_SESSION['user_id']]);
            $rowUserP = $stmtUserPegawai->fetch();
            if ($rowUserP) {
                $targetPegawaiId = (int)$rowUserP['id'];
            }
        }
        
        $stmtP = $pdo->prepare("
            SELECT p.*, uk.nama_unit, j.nama_jabatan 
            FROM pegawai p
            LEFT JOIN unit_kerja uk ON p.unit_kerja_id = uk.id
            LEFT JOIN jabatan j ON p.jabatan_id = j.id
            WHERE p.id = ?
            LIMIT 1
        ");
        $stmtP->execute([$targetPegawaiId]);
        $rowP = $stmtP->fetch();
        if ($rowP) {
            $pegawaiAktif = [
                'id'            => (int)$rowP['id'],
                'nip'           => $rowP['nip'] ?? '199208152020122001',
                'nidn'          => $rowP['nidn'] ?? '0615089201',
                'nama'          => $rowP['nama_lengkap'],
                'jenis_pegawai' => $rowP['jenis_pegawai'] ?? 'Dosen Tetap',
                'unit_kerja'    => $rowP['nama_unit'] ?? 'Fakultas Ilmu Komputer',
                'prodi'         => 'S1 Sistem Informasi',
                'jabatan'       => $rowP['nama_jabatan'] ?? 'Lektor / Dosen Sistem Informasi',
                'status'        => 'Pegawai Aktif',
                'email'         => $rowP['email'] ?? 'aulia.rahmawati@unika.ac.id'
            ];
        }
    } catch (Exception $e) {
        // Gunakan fallback profil default
    }
}

// Inisialisasi Handler jika Database terhubung
$dataPresensi = ['statistik' => ['total_hadir' => 18, 'total_terlambat' => 1, 'total_sangat_baik' => 17, 'total_terlambat_ringan' => 1, 'total_terlambat_berat' => 0, 'total_izin' => 1, 'total_sakit' => 0, 'total_alpa' => 0, 'indeks_disiplin' => 97.2], 'riwayat' => []];
$riwayatIzin = [];
$dataSks = ['daftar' => [], 'total_sks' => 12, 'total_honor' => 1200000];
$statusHariIni = [
    'sudah_masuk'       => false,
    'sudah_keluar'      => false,
    'jam_masuk'         => null,
    'jam_keluar'        => null,
    'kategori_disiplin' => null,
    'bisa_absen_masuk'  => true,
    'bisa_absen_keluar' => false,
    'status_label'      => 'Belum Melakukan Presensi'
];

if ($pdo) {
    $presensiHandler = new PresensiHandler($pdo);
    $izinHandler = new IzinHandler($pdo);
    $sksHandler = new SksHandler($pdo);

    // Proses Quick Action Absen dari Dashboard
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quick_absen'])) {
        $aksi = $_POST['quick_absen'];
        if ($aksi === 'masuk') {
            $res = $presensiHandler->absenMasuk($pegawaiAktif['id'], $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
            $message = $res['message'];
            $messageType = $res['status'];
        } elseif ($aksi === 'keluar') {
            $res = $presensiHandler->absenKeluar($pegawaiAktif['id']);
            $message = $res['message'];
            $messageType = $res['status'];
        }
    }

    // Proses Ganti Kata Sandi Mandiri
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'ganti_password') {
        if (!is_logged_in() || empty($_SESSION['user_id'])) {
            $message = 'Anda harus login terlebih dahulu untuk mengganti kata sandi.';
            $messageType = 'danger';
        } else {
            $passLama = $_POST['password_lama'] ?? '';
            $passBaru = $_POST['password_baru'] ?? '';
            $passKonf = $_POST['konfirmasi_password'] ?? '';

            if (empty($passLama) || empty($passBaru) || empty($passKonf)) {
                $message = 'Semua kolom kata sandi wajib diisi!';
                $messageType = 'danger';
            } elseif ($passBaru !== $passKonf) {
                $message = 'Konfirmasi kata sandi baru tidak cocok!';
                $messageType = 'danger';
            } elseif (strlen($passBaru) < 6) {
                $message = 'Kata sandi baru minimal 6 karakter.';
                $messageType = 'danger';
            } else {
                $stmtUser = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
                $stmtUser->execute([$_SESSION['user_id']]);
                $userDb = $stmtUser->fetch();

                if ($userDb) {
                    $validLama = password_verify($passLama, $userDb['password']) || (md5($passLama) === $userDb['password']);
                    if (!$validLama) {
                        $message = 'Kata sandi saat ini (lama) yang Anda masukkan salah.';
                        $messageType = 'danger';
                    } else {
                        $newHash = password_hash($passBaru, PASSWORD_DEFAULT);
                        $stmtUp = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                        $stmtUp->execute([$newHash, $_SESSION['user_id']]);
                        $message = 'Kata sandi Anda berhasil diperbarui!';
                        $messageType = 'success';
                    }
                }
            }
        }
    }

    try {
        $dataPresensi = $presensiHandler->getRekapBulanan($pegawaiAktif['id'], date('m'), date('Y'));
        $statusHariIni = $presensiHandler->getStatusHariIni($pegawaiAktif['id']);
        $riwayatIzin = $izinHandler->getRiwayatIzinPegawai($pegawaiAktif['id']);
        $dataSks = $sksHandler->getBebanMengajarDosen($pegawaiAktif['id']);

        // Hitung sisa kuota cuti tahunan secara dinamis dari database
        $totalCutiDisetujui = 0;
        foreach ($riwayatIzin as $rIzin) {
            if (($rIzin['status_verifikasi'] ?? '') === 'Disetujui' && ($rIzin['jenis_pengajuan'] ?? '') === 'Cuti Tahunan') {
                $totalCutiDisetujui += (int)($rIzin['jumlah_hari'] ?? 0);
            }
        }
        $sisaCutiTahunan = max(0, 12 - $totalCutiDisetujui);
    } catch (Exception $e) {
        $sisaCutiTahunan = 11;
    }
} else {
    $sisaCutiTahunan = 11;
}

// Ambil 2 Pengumuman Resmi Kampus Terbaru
$pengumumanTerbaru = [];
if ($pdo) {
    try {
        $pengumumanTerbaru = $pdo->query("SELECT * FROM pengumuman ORDER BY (prioritas = 'Mendesak') DESC, (prioritas = 'Penting') DESC, tanggal_terbit DESC LIMIT 2")->fetchAll();
    } catch (Exception $e) {
        $pengumumanTerbaru = [];
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Kepegawaian Kampus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-color: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary-color: #475569;
            --bg-body: #f8fafc;
            --surface-card: #ffffff;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-main);
            min-height: 100vh;
        }

        .navbar-simpeg {
            background-color: #ffffff;
            border-bottom: 1px solid var(--border-color);
        }

        .brand-logo {
            width: 38px;
            height: 38px;
            background: linear-gradient(135deg, #2563eb, #1e40af);
            color: white;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            font-size: 1.25rem;
            box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.2);
        }

        .profile-banner {
            background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 50%, #2563eb 100%);
            border-radius: 16px;
            color: white;
            padding: 2rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 25px -5px rgba(30, 58, 138, 0.25);
        }

        .profile-banner::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 320px;
            height: 320px;
            background: radial-gradient(circle, rgba(255,255,255,0.12) 0%, rgba(255,255,255,0) 70%);
            border-radius: 50%;
        }

        .stat-card {
            background: var(--surface-card);
            border: 1px solid var(--border-color);
            border-radius: 14px;
            padding: 1.3rem;
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
            cursor: pointer;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05);
            border-color: #93c5fd;
        }

        .icon-circle {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
        }

        .menu-portal-card {
            background: var(--surface-card);
            border: 1px solid var(--border-color);
            border-radius: 14px;
            padding: 1.5rem;
            text-decoration: none;
            color: inherit;
            display: flex;
            align-items: center;
            gap: 1.25rem;
            transition: all 0.2s ease;
        }

        .menu-portal-card:hover {
            border-color: var(--primary-color);
            background-color: #f1f5f9;
            transform: translateY(-2px);
            box-shadow: 0 8px 16px -4px rgba(37, 99, 235, 0.08);
            color: inherit;
        }

        .clock-display {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary-color);
            letter-spacing: 1px;
        }

        .badge-soft-success { background-color: #dcfce7; color: #15803d; }
        .badge-soft-warning { background-color: #fef9c3; color: #854d0e; }
        .badge-soft-info { background-color: #e0f2fe; color: #0369a1; }
        .badge-soft-primary { background-color: #dbeafe; color: #1d4ed8; }
    </style>
</head>
<body>

<!-- Navbar Atas -->
<nav class="navbar navbar-expand-lg navbar-simpeg sticky-top py-2 shadow-sm">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-dark" href="dashboard.php">
            <span class="brand-logo"><i class="bi bi-buildings"></i></span>
            <div>
                <span class="d-block lh-1 fs-5">SISTEM KEPEGAWAIAN</span>
                <small class="text-muted fw-normal" style="font-size: 0.75rem;">Sistem Kepegawaian Terpadu</small>
            </div>
        </a>

        <div class="d-flex align-items-center gap-3 ms-auto">
            <div class="d-none d-md-flex flex-column text-end">
                <div class="d-flex align-items-center justify-content-end gap-2">
                    <span class="fw-semibold small"><?= htmlspecialchars($pegawaiAktif['nama']) ?></span>
                    <?php if (is_logged_in()): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.65rem;">
                            <i class="bi bi-circle-fill" style="font-size: 0.4rem;"></i> <?= ucfirst($_SESSION['role'] ?? 'pegawai') ?>
                        </span>
                    <?php endif; ?>
                </div>
                <span class="text-muted" style="font-size: 0.75rem;"><?= htmlspecialchars($pegawaiAktif['jabatan']) ?></span>
            </div>
            <div class="dropdown">
                <button class="btn btn-light rounded-circle p-1 border shadow-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Menu Akun Pegawai">
                    <img src="assets/img/dosen_aulia.svg" alt="Avatar" class="rounded-circle" style="width: 34px; height: 34px; object-fit: cover;">
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2 p-2" style="min-width: 285px;">
                    <li class="px-3 py-2 bg-light rounded-2 mb-2 d-flex align-items-center gap-2">
                        <img src="assets/img/dosen_aulia.svg" alt="Avatar" class="rounded-circle border shadow-sm" style="width: 44px; height: 44px; object-fit: cover; background: #e0f2fe;">
                        <div class="overflow-hidden">
                            <div class="fw-bold text-dark small text-truncate"><?= htmlspecialchars($pegawaiAktif['nama']) ?></div>
                            <div class="text-muted" style="font-size: 0.72rem;">NIP: <?= $pegawaiAktif['nip'] ?></div>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle mt-1" style="font-size: 0.68rem;"><?= $pegawaiAktif['unit_kerja'] ?></span>
                        </div>
                    </li>
                    <li><h6 class="dropdown-header text-uppercase text-muted fw-bold px-3 py-1" style="font-size: 0.7rem; letter-spacing: 0.5px;">Menu Kepegawaian</h6></li>
                    <?php if (isset($_SESSION['role']) && in_array(strtolower($_SESSION['role']), ['rektor', 'admin'])): ?>
                        <li><a class="dropdown-item py-2 px-3 rounded-2 fw-semibold text-primary bg-primary-subtle mb-1" href="modules/rektor/index.php"><i class="bi bi-speedometer2 me-2"></i> Executive Dashboard Rektor</a></li>
                    <?php endif; ?>
                    <?php if (isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin'): ?>
                        <li><a class="dropdown-item py-2 px-3 rounded-2 fw-semibold text-primary mb-1" href="modules/users/index.php"><i class="bi bi-people-fill me-2 text-primary"></i> Kelola User & Hak Akses</a></li>
                        <li><a class="dropdown-item py-2 px-3 rounded-2 fw-semibold text-primary mb-1" href="modules/pegawai/index.php"><i class="bi bi-person-lines-fill me-2 text-primary"></i> Master Data Pegawai</a></li>
                    <?php endif; ?>
                    <li><a class="dropdown-item py-2 px-3 rounded-2" href="modules/presensi/index.php"><i class="bi bi-clock-history text-primary me-2"></i> Presensi & Kehadiran</a></li>
                    <li><a class="dropdown-item py-2 px-3 rounded-2" href="modules/izin/index.php"><i class="bi bi-file-earmark-medical text-info me-2"></i> Layanan Cuti & Izin</a></li>
                    <li><a class="dropdown-item py-2 px-3 rounded-2" href="modules/sks/index.php"><i class="bi bi-mortarboard text-success me-2"></i> Beban SKS Dosen</a></li>
                    <li><a class="dropdown-item py-2 px-3 rounded-2" href="modules/kalkulator/index.php"><i class="bi bi-calculator text-danger me-2"></i> Kalkulator Gaji Dosen</a></li>
                    <li><a class="dropdown-item py-2 px-3 rounded-2" href="modules/spt/index.php"><i class="bi bi-briefcase text-secondary me-2"></i> Surat Tugas & SPPD</a></li>
                    <li><a class="dropdown-item py-2 px-3 rounded-2" href="modules/pengumuman/index.php"><i class="bi bi-megaphone text-warning me-2"></i> Pengumuman Kampus</a></li>
                    <?php if (isset($_SESSION['role']) && in_array(strtolower($_SESSION['role']), ['rektor', 'admin'])): ?>
                        <li><a class="dropdown-item py-2 px-3 rounded-2 text-danger" href="modules/audit/index.php"><i class="bi bi-shield-shaded me-2"></i> Audit Trail & Log Keamanan</a></li>
                    <?php endif; ?>
                    <?php if (is_logged_in()): ?>
                        <li><hr class="dropdown-divider my-2"></li>
                        <li><a class="dropdown-item py-2 px-3 rounded-2 text-warning fw-semibold" href="#" data-bs-toggle="modal" data-bs-target="#modalGantiPassword"><i class="bi bi-key-fill me-2"></i> Ganti Kata Sandi</a></li>
                        <li><a class="dropdown-item py-2 px-3 rounded-2 text-danger fw-semibold" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Keluar Sistem (Logout)</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</nav>

<div class="container py-4">

    <!-- Notifikasi Alert jika ada aksi -->
    <?php if ($message): ?>
        <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i> <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Banner Profil Dosen Profesional Kampus -->
    <div class="profile-banner mb-4">
        <div class="row align-items-center g-3">
            <div class="col-lg-8">
                <div class="d-flex align-items-center gap-3 flex-wrap flex-sm-nowrap">
                    <!-- Foto Formal Dosen dengan Status Online -->
                    <div class="position-relative flex-shrink-0">
                        <img src="assets/img/dosen_aulia.svg" alt="Foto Formal Dosen" class="rounded-circle border border-3 border-white shadow" style="width: 86px; height: 86px; object-fit: cover; background: #e0f2fe;">
                        <span class="position-absolute bottom-0 end-0 p-1 bg-success border border-2 border-white rounded-circle" title="Status: Online & Aktif" style="width: 15px; height: 15px;"></span>
                    </div>
                    <!-- Data Lengkap Identitas Dosen -->
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                            <span class="badge bg-white text-primary px-2.5 py-1 rounded-pill fw-semibold shadow-sm" style="font-size: 0.72rem;">
                                <i class="bi bi-check-circle-fill me-1 text-success"></i> <?= $pegawaiAktif['status'] ?>
                            </span>
                            <span class="badge bg-white bg-opacity-25 text-white px-2.5 py-1 rounded-pill" style="font-size: 0.72rem;">
                                <i class="bi bi-patch-check me-1 text-warning"></i> <?= $pegawaiAktif['jenis_pegawai'] ?>
                            </span>
                        </div>
                        <h3 class="fw-bold mb-1 text-white text-truncate"><?= htmlspecialchars($pegawaiAktif['nama']) ?></h3>
                        <div class="d-flex flex-wrap align-items-center gap-2 gap-sm-3 text-white-50 small mt-1">
                            <span><i class="bi bi-upc-scan me-1 text-white"></i> <strong>NIP:</strong> <?= $pegawaiAktif['nip'] ?></span>
                            <span class="d-none d-sm-inline opacity-50">&bull;</span>
                            <span><i class="bi bi-person-badge me-1 text-white"></i> <strong>NIDN:</strong> <?= $pegawaiAktif['nidn'] ?></span>
                            <span class="d-none d-sm-inline opacity-50">&bull;</span>
                            <span><i class="bi bi-mortarboard me-1 text-white"></i> <?= $pegawaiAktif['jabatan'] ?></span>
                        </div>
                        <div class="text-white-50 small mt-1">
                            <i class="bi bi-buildings me-1 text-white"></i> <?= $pegawaiAktif['unit_kerja'] ?> &bull; <span class="text-white"><?= $pegawaiAktif['prodi'] ?? 'S1 Sistem Informasi' ?></span>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Kalender & Semester Akademik Kampus -->
            <div class="col-lg-4 text-lg-end">
                <div class="d-inline-flex flex-column align-items-lg-end bg-white bg-opacity-10 p-3 rounded-3 border border-white border-opacity-25 shadow-sm text-start text-lg-end">
                    <span class="badge bg-warning text-dark fw-bold px-2 py-1 rounded-pill mb-1 d-inline-block align-self-start align-self-lg-end" style="font-size: 0.7rem;">
                        <i class="bi bi-calendar2-check me-1"></i> TAHUN AKADEMIK AKTIF
                    </span>
                    <div class="fw-bold fs-6 text-white">Semester Gasal 2026/2027</div>
                    <small class="text-white-50 mt-1"><i class="bi bi-clock me-1"></i> <?= date('l, d F Y') ?></small>
                </div>
            </div>
        </div>
    </div>

    <!-- Baris 1: Widget Presensi Real-Time & Ringkasan Metrik -->
    <div class="row g-3 mb-4">
        <!-- Widget Presensi Harian -->
        <div class="col-lg-5">
            <div class="stat-card h-100 d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-fingerprint text-primary me-1"></i> Presensi Harian Real-Time</h6>
                        <small class="text-muted">Pencatatan stempel waktu server otomatis</small>
                    </div>
                    <span class="badge badge-soft-primary px-2 py-1 small">WIB</span>
                </div>

                <div class="text-center py-2">
                    <div id="liveClock" class="clock-display mb-1"><?= date('H:i:s') ?> WIB</div>
                    
                    <!-- Indikator Toleransi 3-Tier -->
                    <div class="d-flex justify-content-center gap-1 my-2 flex-wrap" style="font-size: 0.72rem;">
                        <span class="badge bg-success-subtle text-success border border-success-subtle" title="Disiplin Penuh">
                            <i class="bi bi-check-circle"></i> &le; 08:15 Tepat Waktu
                        </span>
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" title="Toleransi Terlambat Ringan">
                            <i class="bi bi-exclamation-circle"></i> 08:16-08:30 Toleransi
                        </span>
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle" title="Terlambat Berat Evaluasi Pimpinan">
                            <i class="bi bi-x-circle"></i> &gt; 08:30 Terlambat
                        </span>
                    </div>

                    <form method="POST" class="d-flex gap-2 justify-content-center mt-3">
                        <button type="submit" name="quick_absen" value="masuk" class="btn btn-success px-3 py-2 fw-medium shadow-sm" <?= !$statusHariIni['bisa_absen_masuk'] ? 'disabled' : '' ?>>
                            <i class="bi bi-box-arrow-in-right me-1"></i> Absen Masuk
                        </button>
                        <button type="submit" name="quick_absen" value="keluar" class="btn btn-outline-danger px-3 py-2 fw-medium shadow-sm" <?= !$statusHariIni['bisa_absen_keluar'] ? 'disabled' : '' ?>>
                            <i class="bi bi-box-arrow-right me-1"></i> Absen Keluar
                        </button>
                    </form>
                </div>

                <div class="border-top pt-2 mt-3 d-flex justify-content-between align-items-center small">
                    <span class="text-muted">Status Hari Ini:</span>
                    <?php if ($statusHariIni['sudah_keluar']): ?>
                        <span class="badge bg-secondary-subtle text-secondary fw-semibold border"><i class="bi bi-check-all"></i> <?= htmlspecialchars($statusHariIni['status_label']) ?></span>
                    <?php elseif ($statusHariIni['sudah_masuk']): ?>
                        <?php 
                            $badgeColor = ($statusHariIni['kategori_disiplin'] === 'Sangat Baik') ? 'success' : (($statusHariIni['kategori_disiplin'] === 'Terlambat Ringan') ? 'warning' : 'danger');
                        ?>
                        <span class="badge bg-<?= $badgeColor ?>-subtle text-<?= $badgeColor ?>-emphasis fw-semibold border"><i class="bi bi-clock-history"></i> <?= htmlspecialchars($statusHariIni['status_label']) ?></span>
                    <?php else: ?>
                        <span class="badge bg-primary-subtle text-primary fw-semibold border"><i class="bi bi-shield-check"></i> Siap Catat Kehadiran</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- 4 Kotak Metrik Ringkasan -->
        <div class="col-lg-7">
            <div class="row g-3 h-100">
                <div class="col-sm-6">
                    <a href="modules/presensi/index.php" class="stat-card h-100 d-flex align-items-center gap-3 text-decoration-none text-reset" title="Buka Modul Presensi & Kehadiran">
                        <div class="icon-circle bg-primary bg-opacity-10 text-primary">
                            <i class="bi bi-calendar-check"></i>
                        </div>
                        <div>
                            <span class="text-muted small d-block">Kehadiran Bulan Ini</span>
                            <h4 class="fw-bold mb-0 text-dark"><?= $dataPresensi['statistik']['total_hadir'] ?? 18 ?> Hari</h4>
                            <small class="text-success"><i class="bi bi-award"></i> Indeks Disiplin: <?= $dataPresensi['statistik']['indeks_disiplin'] ?? 100 ?>%</small>
                        </div>
                    </a>
                </div>

                <div class="col-sm-6">
                    <a href="modules/presensi/index.php" class="stat-card h-100 d-flex align-items-center gap-3 text-decoration-none text-reset" title="Buka Detail Kedisiplinan">
                        <div class="icon-circle bg-warning bg-opacity-10 text-warning">
                            <i class="bi bi-hourglass-split"></i>
                        </div>
                        <div>
                            <span class="text-muted small d-block">Evaluasi Kedisiplinan</span>
                            <h4 class="fw-bold mb-0 text-dark"><?= $dataPresensi['statistik']['total_terlambat'] ?? 1 ?> Kali</h4>
                            <small class="text-muted"><?= $dataPresensi['statistik']['total_sangat_baik'] ?? 0 ?> Sangat Baik | <?= $dataPresensi['statistik']['total_terlambat_ringan'] ?? 0 ?> Ringan</small>
                        </div>
                    </a>
                </div>

                <div class="col-sm-6">
                    <a href="modules/izin/index.php" class="stat-card h-100 d-flex align-items-center gap-3 text-decoration-none text-reset" title="Buka Modul Pengajuan Cuti & Izin">
                        <div class="icon-circle bg-info bg-opacity-10 text-info">
                            <i class="bi bi-file-earmark-medical"></i>
                        </div>
                        <div>
                            <span class="text-muted small d-block">Sisa Cuti Tahunan</span>
                            <h4 class="fw-bold mb-0 text-dark"><?= $sisaCutiTahunan ?> Hari</h4>
                            <small class="text-muted">Dari total 12 hari</small>
                        </div>
                    </a>
                </div>

                <div class="col-sm-6">
                    <a href="modules/sks/index.php" class="stat-card h-100 d-flex align-items-center gap-3 text-decoration-none text-reset" title="Buka Modul Beban SKS Dosen">
                        <div class="icon-circle bg-success bg-opacity-10 text-success">
                            <i class="bi bi-mortarboard"></i>
                        </div>
                        <div>
                            <span class="text-muted small d-block">Beban Mengajar</span>
                            <h4 class="fw-bold mb-0 text-dark"><?= $dataSks['total_sks'] ?? 12 ?> SKS</h4>
                            <small class="text-muted">Semester Gasal</small>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Baris Pengumuman & Edaran Resmi Kampus Terkini -->
    <div class="stat-card p-3 p-md-4 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-danger p-1.5 rounded-circle"><i class="bi bi-megaphone-fill text-white"></i></span>
                <h6 class="fw-bold mb-0 text-dark">Papan Pengumuman & Edaran Resmi Kampus</h6>
            </div>
            <a href="modules/pengumuman/index.php" class="text-decoration-none small fw-semibold">
                Lihat Semua Pengumuman <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        <div class="row g-3">
            <?php if (empty($pengumumanTerbaru)): ?>
                <div class="col-12 text-center text-muted py-3 small">
                    Belum ada edaran baru yang diterbitkan.
                </div>
            <?php else: ?>
                <?php foreach ($pengumumanTerbaru as $pItem): 
                    $pBg = ($pItem['prioritas'] === 'Mendesak') ? 'danger' : (($pItem['prioritas'] === 'Penting') ? 'warning' : 'primary');
                ?>
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 border bg-light h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="badge bg-<?= $pBg ?> text-white" style="font-size: 0.68rem;"><?= $pItem['prioritas'] ?></span>
                                    <span class="badge bg-white text-secondary border" style="font-size: 0.68rem;"><?= htmlspecialchars($pItem['kategori']) ?></span>
                                    <small class="text-muted ms-auto" style="font-size: 0.72rem;"><i class="bi bi-calendar3 me-1"></i><?= date('d M Y', strtotime($pItem['tanggal_terbit'])) ?></small>
                                </div>
                                <h6 class="fw-bold text-dark mb-1 small"><?= htmlspecialchars($pItem['judul']) ?></h6>
                                <p class="text-secondary small mb-2 lh-sm" style="font-size: 0.8rem;">
                                    <?= htmlspecialchars(mb_strimwidth($pItem['isi'], 0, 140, '...')) ?>
                                </p>
                            </div>
                            <div class="d-flex justify-content-between align-items-center border-top pt-2 mt-2" style="font-size: 0.75rem;">
                                <span class="text-muted"><i class="bi bi-building me-1"></i><?= htmlspecialchars($pItem['dibuat_oleh']) ?></span>
                                <a href="modules/pengumuman/index.php" class="fw-semibold text-primary text-decoration-none">Baca Lengkap &rarr;</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Baris 2: Tabel Aktivitas Terkini -->
    <div class="row g-3">
        <!-- Ringkasan Presensi Terkini -->
        <div class="col-lg-7">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-list-check text-primary me-2"></i>Catatan Presensi Terkini</h6>
                    <a href="modules/presensi/index.php" class="text-decoration-none small fw-semibold">Lihat Semua <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Tanggal</th>
                                <th>Jam Masuk</th>
                                <th>Jam Keluar</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($dataPresensi['riwayat'])): ?>
                                <tr>
                                    <td><strong>16 Nov 2026</strong></td>
                                    <td>07:45:10</td>
                                    <td>16:30:20</td>
                                    <td><span class="badge bg-success">Hadir</span></td>
                                </tr>
                                <tr>
                                    <td><strong>15 Nov 2026</strong></td>
                                    <td>07:50:00</td>
                                    <td>16:05:15</td>
                                    <td><span class="badge bg-success">Hadir</span></td>
                                </tr>
                                <tr>
                                    <td><strong>14 Nov 2026</strong></td>
                                    <td>08:15:30</td>
                                    <td>16:00:00</td>
                                    <td><span class="badge bg-warning text-dark">Terlambat</span></td>
                                </tr>
                            <?php else: ?>
                                <?php foreach (array_slice($dataPresensi['riwayat'], 0, 4) as $row): ?>
                                    <tr>
                                        <td><strong><?= date('d M Y', strtotime($row['tanggal'])) ?></strong></td>
                                        <td><?= $row['jam_masuk'] ?? '-' ?></td>
                                        <td><?= $row['jam_keluar'] ?? '-' ?></td>
                                        <td><span class="badge bg-success"><?= $row['status_kehadiran'] ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Ringkasan Status Pengajuan Terakhir -->
        <div class="col-lg-5">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-bell text-primary me-2"></i>Status Izin / Cuti Terakhir</h6>
                    <a href="modules/izin/index.php" class="text-decoration-none small fw-semibold">Ajukan Izin <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="list-group list-group-flush small">
                    <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold">Cuti Tahunan (3 Hari)</div>
                            <small class="text-muted">10 Nov 2026 - 12 Nov 2026</small>
                        </div>
                        <span class="badge bg-success">Disetujui</span>
                    </div>
                    <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold">Izin Seminar Nasional</div>
                            <small class="text-muted">04 Nov 2026 (1 Hari)</small>
                        </div>
                        <span class="badge bg-success">Disetujui</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Footer Resmi Portal -->
<footer class="mt-5 py-3 bg-white border-top text-center text-muted small">
    <div class="container">
        <span>&copy; 2026 Sistem Kepegawaian — Universitas. Hak Cipta Dilindungi.</span>
    </div>
</footer>

<!-- Modal Ganti Kata Sandi Mandiri -->
<div class="modal fade" id="modalGantiPassword" tabindex="-1" aria-labelledby="modalGantiPasswordLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold text-dark" id="modalGantiPasswordLabel"><i class="bi bi-shield-lock-fill text-warning me-2"></i>Ganti Kata Sandi Akun</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="dashboard.php">
                <input type="hidden" name="action" value="ganti_password">
                <div class="modal-body p-4">
                    <p class="small text-muted mb-3">Demi keamanan akun Anda, silakan ubah kata sandi secara berkala.</p>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Kata Sandi Saat Ini (Lama) <span class="text-danger">*</span></label>
                        <input type="password" name="password_lama" class="form-control" placeholder="Masukkan kata sandi saat ini" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Kata Sandi Baru <span class="text-danger">*</span></label>
                        <input type="password" name="password_baru" class="form-control" placeholder="Minimal 6 karakter" required minlength="6">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Ulangi Kata Sandi Baru <span class="text-danger">*</span></label>
                        <input type="password" name="konfirmasi_password" class="form-control" placeholder="Ketik ulang kata sandi baru" required minlength="6">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3 fw-semibold"><i class="bi bi-check-lg me-1"></i> Simpan Kata Sandi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function updateLiveClock() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('id-ID', { hour12: false }) + ' WIB';
        const el = document.getElementById('liveClock');
        if (el) el.innerText = timeString;
    }
    setInterval(updateLiveClock, 1000);
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
