<?php
/**
 * Sistem Informasi Kepegawaian Kampus (SIMPEG)
 * Dashboard Utama Portal Pegawai & Dosen
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/modules/auth/auth_helper.php';
require_once __DIR__ . '/modules/auth/admin_layout.php';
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
$currentUser = get_logged_in_user() ?? [
    'nama_lengkap' => $pegawaiAktif['nama'],
    'role'         => $_SESSION['role'] ?? 'pegawai'
];
render_admin_shell_start('Portal Pegawai & Dosen', [['label' => 'Dashboard saya']], 'portal', $currentUser);
?>

    <!-- Notifikasi Alert jika ada aksi -->
    <?php if ($message): ?>
        <div class="alert alert-purple-<?= $messageType === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show mb-4" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i> <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Banner Profil Dosen Profesional Kampus -->
    <div class="profile-banner mb-4">
        <div class="row align-items-center g-3">
            <div class="col-lg-8">
                <div class="d-flex align-items-center gap-3 flex-wrap flex-sm-nowrap">
                    <div class="position-relative flex-shrink-0">
                        <img src="assets/img/dosen_aulia.svg" alt="Foto Formal Dosen" class="rounded-circle border border-3 border-white shadow" style="width: 82px; height: 82px; object-fit: cover; background: #f3e8ff;">
                        <span class="position-absolute bottom-0 end-0 p-1 bg-success border border-2 border-white rounded-circle" title="Status: Online & Aktif" style="width: 15px; height: 15px;"></span>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                            <span class="badge bg-white px-2.5 py-1 rounded-pill fw-semibold shadow-sm" style="font-size: 0.72rem; color: #6d28d9;">
                                <i class="bi bi-check-circle-fill me-1 text-success"></i> <?= $pegawaiAktif['status'] ?>
                            </span>
                            <span class="badge bg-white bg-opacity-25 text-white px-2.5 py-1 rounded-pill" style="font-size: 0.72rem;">
                                <i class="bi bi-patch-check me-1 text-warning"></i> <?= $pegawaiAktif['jenis_pegawai'] ?>
                            </span>
                        </div>
                        <h3 class="fw-bold mb-1 text-white text-truncate"><?= htmlspecialchars($pegawaiAktif['nama']) ?></h3>
                        <div class="d-flex flex-wrap align-items-center gap-2 gap-sm-3 small mt-1" style="color: rgba(255,255,255,0.85);">
                            <span><i class="bi bi-upc-scan me-1 text-white"></i> <strong>NIP:</strong> <?= $pegawaiAktif['nip'] ?></span>
                            <?php if (!empty($pegawaiAktif['nidn'])): ?>
                                <span class="d-none d-sm-inline opacity-50">&bull;</span>
                                <span><i class="bi bi-person-badge me-1 text-white"></i> <strong>NIDN:</strong> <?= $pegawaiAktif['nidn'] ?></span>
                            <?php endif; ?>
                            <span class="d-none d-sm-inline opacity-50">&bull;</span>
                            <span><i class="bi bi-mortarboard me-1 text-white"></i> <?= $pegawaiAktif['jabatan'] ?></span>
                        </div>
                        <div class="small mt-1" style="color: rgba(255,255,255,0.85);">
                            <i class="bi bi-buildings me-1 text-white"></i> <?= $pegawaiAktif['unit_kerja'] ?> &bull; <span class="text-white"><?= $pegawaiAktif['prodi'] ?? 'S1 Sistem Informasi' ?></span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 text-lg-end">
                <div class="d-inline-flex flex-column align-items-lg-end bg-white bg-opacity-10 p-3 rounded-3 border border-white border-opacity-25 shadow-sm text-start text-lg-end">
                    <span class="badge bg-white fw-bold px-2 py-1 rounded-pill mb-1 d-inline-block align-self-start align-self-lg-end" style="font-size: 0.7rem; color: #6d28d9;">
                        <i class="bi bi-calendar2-check me-1"></i> TAHUN AKADEMIK AKTIF
                    </span>
                    <div class="fw-bold fs-6 text-white">Semester Gasal 2026/2027</div>
                    <small class="mt-1" style="color: rgba(255,255,255,0.85);"><i class="bi bi-clock me-1"></i> <?= date('l, d F Y') ?></small>
                </div>
            </div>
        </div>
    </div>

    <!-- Baris 1: Widget Presensi Real-Time & Ringkasan Metrik -->
    <div class="row g-3 mb-4">
        <div class="col-lg-5">
            <div class="stat-card h-100 d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold mb-0 text-ink"><i class="bi bi-fingerprint text-lavender me-1"></i> Presensi Harian Real-Time</h6>
                        <small style="color: var(--text-muted);">Pencatatan stempel waktu server otomatis</small>
                    </div>
                    <span class="pill-cat-fungsional">WIB</span>
                </div>

                <div class="text-center py-2">
                    <div id="liveClock" class="clock-display mb-1"><?= date('H:i:s') ?> WIB</div>

                    <div class="d-flex justify-content-center gap-1 my-2 flex-wrap" style="font-size: 0.72rem;">
                        <span class="badge badge-sangat-baik"><i class="bi bi-check-circle"></i> &le; 08:15 Tepat Waktu</span>
                        <span class="badge badge-terlambat-ringan"><i class="bi bi-exclamation-circle"></i> 08:16-08:30 Toleransi</span>
                        <span class="badge badge-terlambat-berat"><i class="bi bi-x-circle"></i> &gt; 08:30 Terlambat</span>
                    </div>

                    <form method="POST" class="d-flex gap-2 justify-content-center mt-3">
                        <button type="submit" name="quick_absen" value="masuk" class="btn btn-purple px-3 py-2 fw-medium" <?= !$statusHariIni['bisa_absen_masuk'] ? 'disabled' : '' ?>>
                            <i class="bi bi-box-arrow-in-right me-1"></i> Absen Masuk
                        </button>
                        <button type="submit" name="quick_absen" value="keluar" class="btn btn-outline-danger px-3 py-2 fw-medium" style="border-radius: 10px;" <?= !$statusHariIni['bisa_absen_keluar'] ? 'disabled' : '' ?>>
                            <i class="bi bi-box-arrow-right me-1"></i> Absen Keluar
                        </button>
                    </form>
                </div>

                <div class="border-top border-purple pt-2 mt-3 d-flex justify-content-between align-items-center small">
                    <span style="color: var(--text-muted);">Status Hari Ini:</span>
                    <?php if ($statusHariIni['sudah_keluar']): ?>
                        <span class="pill-cat-staf"><i class="bi bi-check-all me-1"></i><?= htmlspecialchars($statusHariIni['status_label']) ?></span>
                    <?php elseif ($statusHariIni['sudah_masuk']): ?>
                        <span class="pill-cat-fungsional"><i class="bi bi-clock-history me-1"></i><?= htmlspecialchars($statusHariIni['status_label']) ?></span>
                    <?php else: ?>
                        <span class="pill-cat-fungsional"><i class="bi bi-shield-check me-1"></i>Siap Catat Kehadiran</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="row g-3 h-100">
                <div class="col-sm-6">
                    <a href="modules/presensi/index.php" class="stat-card h-100 d-flex align-items-center gap-3 text-decoration-none text-reset">
                        <div class="icon-circle" style="background: #f3e8ff; color: #7e22ce;">
                            <i class="bi bi-calendar-check"></i>
                        </div>
                        <div>
                            <span class="small d-block" style="color: var(--text-muted);">Kehadiran Bulan Ini</span>
                            <h4 class="fw-bold mb-0 text-ink"><?= $dataPresensi['statistik']['total_hadir'] ?? 18 ?> Hari</h4>
                            <small class="text-emerald"><i class="bi bi-award"></i> Indeks Disiplin: <?= $dataPresensi['statistik']['indeks_disiplin'] ?? 100 ?>%</small>
                        </div>
                    </a>
                </div>

                <div class="col-sm-6">
                    <a href="modules/presensi/index.php" class="stat-card h-100 d-flex align-items-center gap-3 text-decoration-none text-reset">
                        <div class="icon-circle" style="background: #fef3c7; color: #b45309;">
                            <i class="bi bi-hourglass-split"></i>
                        </div>
                        <div>
                            <span class="small d-block" style="color: var(--text-muted);">Evaluasi Kedisiplinan</span>
                            <h4 class="fw-bold mb-0 text-ink"><?= $dataPresensi['statistik']['total_terlambat'] ?? 1 ?> Kali</h4>
                            <small style="color: var(--text-muted);"><?= $dataPresensi['statistik']['total_sangat_baik'] ?? 0 ?> Sangat Baik | <?= $dataPresensi['statistik']['total_terlambat_ringan'] ?? 0 ?> Ringan</small>
                        </div>
                    </a>
                </div>

                <div class="col-sm-6">
                    <a href="modules/izin/index.php" class="stat-card h-100 d-flex align-items-center gap-3 text-decoration-none text-reset">
                        <div class="icon-circle" style="background: #fce7f3; color: #be185d;">
                            <i class="bi bi-file-earmark-medical"></i>
                        </div>
                        <div>
                            <span class="small d-block" style="color: var(--text-muted);">Sisa Cuti Tahunan</span>
                            <h4 class="fw-bold mb-0 text-ink"><?= $sisaCutiTahunan ?> Hari</h4>
                            <small style="color: var(--text-muted);">Dari total 12 hari</small>
                        </div>
                    </a>
                </div>

                <div class="col-sm-6">
                    <a href="modules/sks/index.php" class="stat-card h-100 d-flex align-items-center gap-3 text-decoration-none text-reset">
                        <div class="icon-circle" style="background: #d1fae5; color: #059669;">
                            <i class="bi bi-mortarboard"></i>
                        </div>
                        <div>
                            <span class="small d-block" style="color: var(--text-muted);">Beban Mengajar</span>
                            <h4 class="fw-bold mb-0 text-ink"><?= $dataSks['total_sks'] ?? 12 ?> SKS</h4>
                            <small style="color: var(--text-muted);">Semester Gasal</small>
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
                <span class="icon-circle" style="width: 34px; height: 34px; font-size: 0.95rem; background: #fce7f3; color: #be185d;"><i class="bi bi-megaphone-fill"></i></span>
                <h6 class="fw-bold mb-0 text-ink">Papan Pengumuman &amp; Edaran Resmi Kampus</h6>
            </div>
            <a href="modules/pengumuman/index.php" class="text-decoration-none small fw-semibold text-lavender">
                Lihat Semua Pengumuman <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        <div class="row g-3">
            <?php if (empty($pengumumanTerbaru)): ?>
                <div class="col-12 text-center py-3 small" style="color: var(--text-muted);">
                    Belum ada edaran baru yang diterbitkan.
                </div>
            <?php else: ?>
                <?php foreach ($pengumumanTerbaru as $pItem):
                    $pClass = ($pItem['prioritas'] === 'Mendesak') ? 'pill-cat-struktural' : (($pItem['prioritas'] === 'Penting') ? 'badge-terlambat-ringan badge rounded-pill' : 'pill-cat-fungsional');
                ?>
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 surface-soft-lavender h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="<?= $pClass ?>" style="font-size: 0.68rem;"><?= $pItem['prioritas'] ?></span>
                                    <span class="pill-cat-fungsional" style="font-size: 0.68rem; background: #fff;"><?= htmlspecialchars($pItem['kategori']) ?></span>
                                    <small class="ms-auto" style="font-size: 0.72rem; color: var(--text-muted);"><i class="bi bi-calendar3 me-1"></i><?= date('d M Y', strtotime($pItem['tanggal_terbit'])) ?></small>
                                </div>
                                <h6 class="fw-bold text-ink mb-1 small"><?= htmlspecialchars($pItem['judul']) ?></h6>
                                <p class="small mb-2 lh-sm" style="font-size: 0.8rem; color: var(--text-muted);">
                                    <?= htmlspecialchars(mb_strimwidth($pItem['isi'], 0, 140, '...')) ?>
                                </p>
                            </div>
                            <div class="d-flex justify-content-between align-items-center border-top border-purple pt-2 mt-2" style="font-size: 0.75rem;">
                                <span style="color: var(--text-muted);"><i class="bi bi-building me-1"></i><?= htmlspecialchars($pItem['dibuat_oleh']) ?></span>
                                <a href="modules/pengumuman/index.php" class="fw-semibold text-lavender text-decoration-none">Baca Lengkap &rarr;</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Baris 2: Tabel Aktivitas Terkini -->
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card-purple overflow-hidden h-100">
                <div class="p-3 px-4 border-bottom border-purple d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-ink"><i class="bi bi-list-check text-lavender me-2"></i>Catatan Presensi Terkini</h6>
                    <a href="modules/presensi/index.php" class="text-decoration-none small fw-semibold text-lavender">Lihat Semua <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="table-responsive">
                    <table class="table table-purple table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Jam masuk</th>
                                <th>Jam keluar</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($dataPresensi['riwayat'])): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 small" style="color: var(--text-muted);">Belum ada riwayat presensi bulan ini.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach (array_slice($dataPresensi['riwayat'], 0, 4) as $row): ?>
                                    <tr>
                                        <td><strong><?= date('d M Y', strtotime($row['tanggal'])) ?></strong></td>
                                        <td><?= $row['jam_masuk'] ?? '-' ?></td>
                                        <td><?= $row['jam_keluar'] ?? '-' ?></td>
                                        <td><span class="pill-cat-staf"><?= htmlspecialchars($row['status_kehadiran']) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card-purple p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom border-purple">
                    <h6 class="fw-bold mb-0 text-ink"><i class="bi bi-bell text-lavender me-2"></i>Status Izin / Cuti Terakhir</h6>
                    <a href="modules/izin/index.php" class="text-decoration-none small fw-semibold text-lavender">Ajukan Izin <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="d-flex flex-column gap-2 small">
                    <?php if (empty($riwayatIzin)): ?>
                        <div class="text-center py-3" style="color: var(--text-muted);">Belum ada pengajuan izin/cuti.</div>
                    <?php else: ?>
                        <?php foreach (array_slice($riwayatIzin, 0, 3) as $iz): ?>
                            <div class="p-3 rounded-3 surface-soft-lavender d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold text-ink"><?= htmlspecialchars($iz['jenis_pengajuan']) ?> (<?= $iz['jumlah_hari'] ?> Hari)</div>
                                    <small style="color: var(--text-muted);"><?= date('d M Y', strtotime($iz['tanggal_mulai'])) ?> - <?= date('d M Y', strtotime($iz['tanggal_selesai'])) ?></small>
                                </div>
                                <span class="<?= $iz['status_verifikasi'] === 'Disetujui' ? 'pill-cat-staf' : ($iz['status_verifikasi'] === 'Ditolak' ? 'pill-cat-struktural' : 'badge badge-terlambat-ringan rounded-pill') ?>">
                                    <?= htmlspecialchars($iz['status_verifikasi']) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

<!-- Modal Ganti Kata Sandi Mandiri -->
<div class="modal fade" id="modalGantiPassword" tabindex="-1" aria-labelledby="modalGantiPasswordLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header px-4 py-3">
                <h5 class="modal-title fw-bold text-ink" id="modalGantiPasswordLabel"><i class="bi bi-shield-lock-fill text-lavender me-2"></i>Ganti Kata Sandi Akun</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="dashboard.php">
                <input type="hidden" name="action" value="ganti_password">
                <div class="modal-body p-4">
                    <p class="small mb-3" style="color: var(--text-muted);">Demi keamanan akun Anda, silakan ubah kata sandi secara berkala.</p>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-purple-soft">Kata Sandi Saat Ini (Lama) <span class="text-danger">*</span></label>
                        <input type="password" name="password_lama" class="form-control" placeholder="Masukkan kata sandi saat ini" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-purple-soft">Kata Sandi Baru <span class="text-danger">*</span></label>
                        <input type="password" name="password_baru" class="form-control" placeholder="Minimal 6 karakter" required minlength="6">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold text-purple-soft">Ulangi Kata Sandi Baru <span class="text-danger">*</span></label>
                        <input type="password" name="konfirmasi_password" class="form-control" placeholder="Ketik ulang kata sandi baru" required minlength="6">
                    </div>
                </div>
                <div class="modal-footer px-4 py-3">
                    <button type="button" class="btn btn-outline-purple btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-purple btn-sm px-4"><i class="bi bi-check-lg me-1"></i> Simpan Kata Sandi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php render_admin_shell_end(); ?>
<script>
    function updateLiveClock() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('id-ID', { hour12: false }) + ' WIB';
        const el = document.getElementById('liveClock');
        if (el) el.innerText = timeString;
    }
    setInterval(updateLiveClock, 1000);

    <?php if (isset($_GET['open_password']) && $_GET['open_password'] === '1'): ?>
    document.addEventListener('DOMContentLoaded', function() {
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalGantiPassword')).show();
    });
    <?php endif; ?>
</script>
</body>
</html>
