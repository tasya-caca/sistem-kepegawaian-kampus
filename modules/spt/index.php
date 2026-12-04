<?php
/**
 * Modul Surat Perintah Tugas (SPT) & Perjalanan Dinas (SPPD)
 * Sistem Informasi Kepegawaian Kampus (SIMPEG)
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../auth/auth_helper.php';
require_once __DIR__ . '/../auth/admin_layout.php';

$message = '';
$messageType = '';

$pegawaiIdAktif = $_SESSION['pegawai_id'] ?? 1;
$userRole       = strtolower($_SESSION['role'] ?? 'pegawai');
$isManager      = in_array($userRole, ['admin', 'rektor']);

// Form Submission: Pengajuan SPT Baru atau Verifikasi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    if ($_POST['aksi'] === 'ajukan') {
        $pegId      = $isManager && isset($_POST['pegawai_id']) ? (int)$_POST['pegawai_id'] : $pegawaiIdAktif;
        $perihal    = trim($_POST['perihal'] ?? '');
        $tujuan     = trim($_POST['tujuan_dinas'] ?? '');
        $tglMulai   = $_POST['tanggal_berangkat'] ?? date('Y-m-d');
        $tglSelesai = $_POST['tanggal_kembali'] ?? date('Y-m-d');
        $biaya      = (float)str_replace(['.', ','], ['', '.'], $_POST['estimasi_biaya'] ?? '0');

        if (!empty($perihal) && !empty($tujuan)) {
            try {
                // Generate Nomor Surat Resmi Kampus
                $romawi = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
                $blnRomawi = $romawi[(int)date('n')];
                $randNum = rand(100, 999);
                $nomorSurat = "ST/{$randNum}/REK-UNIKA/{$blnRomawi}/" . date('Y');
                $qrToken = "QR-SPT-" . strtoupper(substr(md5(uniqid()), 0, 10));

                $stmt = $pdo->prepare("
                    INSERT INTO surat_tugas 
                    (pegawai_id, nomor_surat, perihal, tujuan_dinas, tanggal_berangkat, tanggal_kembali, estimasi_biaya, status_approval, qr_token) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'Menunggu', ?)
                ");
                $stmt->execute([$pegId, $nomorSurat, $perihal, $tujuan, $tglMulai, $tglSelesai, $biaya, $qrToken]);

                catat_audit_log($pdo, 'AJUKAN_SPT', 'Surat Tugas', "Mengajukan SPT: $perihal ($nomorSurat)");
                $message = "Pengajuan Surat Perintah Tugas ($nomorSurat) berhasil dikirim! Menunggu persetujuan pimpinan.";
                $messageType = "success";
            } catch (Exception $e) {
                $message = "Gagal mengajukan SPT: " . $e->getMessage();
                $messageType = "danger";
            }
        } else {
            $message = "Perihal dan kota tujuan dinas wajib diisi!";
            $messageType = "warning";
        }
    } elseif ($_POST['aksi'] === 'approval' && $isManager) {
        $sptId   = (int)$_POST['spt_id'];
        $status  = $_POST['status_approval'];
        $catatan = trim($_POST['catatan_approval'] ?? '');
        if (empty($catatan)) {
            $catatan = ($status === 'Disetujui') ? 'Disetujui oleh ' . ucfirst($userRole) . ' Universitas' : 'Ditolak dengan pertimbangan jadwal akademik';
        }

        try {
            $stmt = $pdo->prepare("UPDATE surat_tugas SET status_approval = ?, catatan_approval = ? WHERE id = ?");
            $stmt->execute([$status, $catatan, $sptId]);

            catat_audit_log($pdo, 'VERIFIKASI_SPT', 'Surat Tugas', "Mengubah status SPT ID $sptId menjadi $status");
            $message = "Status Surat Tugas berhasil diperbarui menjadi: " . $status;
            $messageType = "success";
        } catch (Exception $e) {
            $message = "Gagal memperbarui status: " . $e->getMessage();
            $messageType = "danger";
        }
    }
}

// Ambil data pegawai untuk dropdown jika Admin/Rektor
$daftarPegawaiAll = [];
if ($isManager && $pdo) {
    try {
        $daftarPegawaiAll = $pdo->query("SELECT id, nip, nama_lengkap, jenis_pegawai FROM pegawai ORDER BY nama_lengkap ASC")->fetchAll();
    } catch (Exception $e) {}
}

// Ambil daftar surat tugas
$query = "
    SELECT st.*, p.nama_lengkap, p.nip, p.jenis_pegawai, uk.nama_unit 
    FROM surat_tugas st
    JOIN pegawai p ON st.pegawai_id = p.id
    LEFT JOIN unit_kerja uk ON p.unit_kerja_id = uk.id
";
$params = [];

if (!$isManager) {
    $query .= " WHERE st.pegawai_id = ?";
    $params[] = $pegawaiIdAktif;
}

$query .= " ORDER BY st.id DESC";

$daftarSpt = [];
if ($pdo) {
    try {
        $stmtS = $pdo->prepare($query);
        $stmtS->execute($params);
        $daftarSpt = $stmtS->fetchAll();
    } catch (Exception $e) {
        $daftarSpt = [];
    }
}

$currentUser = get_logged_in_user();
$breadcrumbs = [
    ['label' => $isManager ? 'Layanan' : 'Dashboard', 'url' => $isManager ? '../pegawai/index.php?tab=dashboard' : '../../dashboard.php'],
    ['label' => 'Surat tugas (SPT)']
];
render_admin_shell_start('Surat Perintah Tugas (SPT & SPPD)', $breadcrumbs, 'spt', $currentUser);
?>

    <!-- Top Navigation Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h3 class="fw-bold mb-1 text-ink">Surat perintah tugas (SPT &amp; SPPD)</h3>
            <small style="color: var(--text-muted);">Pengelolaan surat penugasan dinas, seminar Tridharma, dan perjalanan dinas resmi</small>
        </div>
        <div class="d-flex gap-2">
            <a href="../../dashboard.php" class="btn btn-outline-purple btn-sm px-3 py-2 fw-medium">
                <i class="bi bi-house me-1"></i> Dashboard
            </a>
            <button type="button" class="btn btn-purple btn-sm px-3 py-2" data-bs-toggle="modal" data-bs-target="#modalAjukanSpt">
                <i class="bi bi-plus-lg me-1"></i> Ajukan Surat Tugas
            </button>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-purple-<?= $messageType === 'success' ? 'success' : ($messageType === 'warning' ? 'warning' : 'danger') ?> alert-dismissible fade show mb-4" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i> <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Kartu Informasi Ringkasan -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="stat-card d-flex align-items-center gap-3">
                <div class="icon-circle" style="background: #f3e8ff; color: #7e22ce;">
                    <i class="bi bi-file-earmark-text"></i>
                </div>
                <div>
                    <span class="small d-block" style="color: var(--text-muted);">Total Surat Tugas</span>
                    <h4 class="fw-bold mb-0 text-ink"><?= count($daftarSpt) ?> Dokumen</h4>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card d-flex align-items-center gap-3">
                <div class="icon-circle" style="background: #d1fae5; color: #059669;">
                    <i class="bi bi-check-circle"></i>
                </div>
                <div>
                    <span class="small d-block" style="color: var(--text-muted);">Tugas Disetujui</span>
                    <h4 class="fw-bold mb-0 text-emerald">
                        <?= count(array_filter($daftarSpt, fn($x) => $x['status_approval'] === 'Disetujui')) ?> Tugas
                    </h4>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card d-flex align-items-center gap-3">
                <div class="icon-circle" style="background: #fef3c7; color: #b45309;">
                    <i class="bi bi-hourglass-split"></i>
                </div>
                <div>
                    <span class="small d-block" style="color: var(--text-muted);">Menunggu Persetujuan</span>
                    <h4 class="fw-bold mb-0 text-ink">
                        <?= count(array_filter($daftarSpt, fn($x) => $x['status_approval'] === 'Menunggu')) ?> Tugas
                    </h4>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Daftar Surat Tugas -->
    <div class="main-card overflow-hidden mb-4">
        <div class="p-3 px-4 border-bottom border-purple d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0 text-ink"><i class="bi bi-journal-bookmark text-lavender me-2"></i>Daftar Surat Perintah Tugas Terdaftar</h6>
            <span class="pill-cat-fungsional"><?= count($daftarSpt) ?> Data</span>
        </div>

        <div class="table-responsive">
            <table class="table table-purple table-hover align-middle">
                <thead>
                    <tr>
                        <th class="ps-4">No. surat &amp; perihal</th>
                        <th>Pegawai ditugaskan</th>
                        <th>Kota tujuan</th>
                        <th>Jadwal dinas</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($daftarSpt)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5" style="color: var(--text-muted);">
                                <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                                Belum ada permohonan surat tugas dinas yang tercatat.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($daftarSpt as $spt):
                            $pillSpt = ($spt['status_approval'] === 'Disetujui') ? 'pill-cat-staf' : (($spt['status_approval'] === 'Menunggu') ? 'badge badge-terlambat-ringan rounded-pill' : 'pill-cat-struktural');
                        ?>
                            <tr>
                                <td class="ps-4 py-3">
                                    <div class="fw-bold text-ink font-monospace small"><?= htmlspecialchars($spt['nomor_surat']) ?></div>
                                    <div class="small text-truncate" style="max-width: 280px; color: var(--text-muted);"><?= htmlspecialchars($spt['perihal']) ?></div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-ink"><?= htmlspecialchars($spt['nama_lengkap']) ?></div>
                                    <small style="color: var(--text-muted);">NIP: <?= htmlspecialchars($spt['nip']) ?></small>
                                </td>
                                <td>
                                    <span class="pill-cat-fungsional">
                                        <i class="bi bi-geo-alt-fill text-danger me-1"></i><?= htmlspecialchars($spt['tujuan_dinas']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="small text-ink fw-medium"><?= date('d M Y', strtotime($spt['tanggal_berangkat'])) ?></div>
                                    <small style="color: var(--text-muted);">s.d. <?= date('d M Y', strtotime($spt['tanggal_kembali'])) ?></small>
                                </td>
                                <td>
                                    <span class="<?= $pillSpt ?>"><?= $spt['status_approval'] ?></span>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex gap-1">
                                        <?php if ($spt['status_approval'] === 'Disetujui'): ?>
                                            <a href="cetak.php?id=<?= $spt['id'] ?>" target="_blank" class="btn btn-sm btn-outline-purple" title="Cetak Surat Tugas Resmi (PDF)">
                                                <i class="bi bi-printer me-1"></i> Cetak SPT
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($isManager && $spt['status_approval'] === 'Menunggu'): ?>
                                            <button type="button" class="btn btn-sm btn-purple" data-bs-toggle="modal" data-bs-target="#modalApproval<?= $spt['id'] ?>" title="Verifikasi Pimpinan">
                                                <i class="bi bi-check2-circle me-1"></i> Verifikasi
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>

                            <!-- Modal Approval untuk Admin/Rektor -->
                            <?php if ($isManager): ?>
                            <div class="modal fade" id="modalApproval<?= $spt['id'] ?>" tabindex="-1">
                                <div class="modal-dialog modal-dialog-centered">
                                    <form method="POST" class="modal-content">
                                        <input type="hidden" name="aksi" value="approval">
                                        <input type="hidden" name="spt_id" value="<?= $spt['id'] ?>">
                                        <div class="modal-header px-4 py-3">
                                            <h5 class="modal-title fw-bold text-ink"><i class="bi bi-shield-check text-lavender me-2"></i>Persetujuan Surat Tugas</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body p-4">
                                            <p class="small mb-3" style="color: var(--text-muted);">Tinjau permohonan penugasan dinas resmi berikut:</p>
                                            <div class="surface-soft-lavender p-3 rounded-3 mb-3 small">
                                                <div><strong>Pegawai:</strong> <?= htmlspecialchars($spt['nama_lengkap']) ?></div>
                                                <div><strong>Perihal:</strong> <?= htmlspecialchars($spt['perihal']) ?></div>
                                                <div><strong>Tujuan:</strong> <?= htmlspecialchars($spt['tujuan_dinas']) ?></div>
                                                <div><strong>Jadwal:</strong> <?= $spt['tanggal_berangkat'] ?> s.d. <?= $spt['tanggal_kembali'] ?></div>
                                                <div><strong>Estimasi Biaya:</strong> Rp <?= number_format($spt['estimasi_biaya'], 0, ',', '.') ?></div>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label fw-semibold small text-purple-soft">Keputusan Pimpinan</label>
                                                <select name="status_approval" class="form-select">
                                                    <option value="Disetujui">Setujui Permohonan (Terbitkan SPT)</option>
                                                    <option value="Ditolak">Tolak Permohonan</option>
                                                </select>
                                            </div>

                                            <div class="mb-2">
                                                <label class="form-label fw-semibold small text-purple-soft">Catatan Otorisasi</label>
                                                <input type="text" name="catatan_approval" class="form-control" placeholder="Contoh: Disetujui Rektor. Biaya dibebankan pada pos Tridharma.">
                                            </div>
                                        </div>
                                        <div class="modal-footer px-4 py-3">
                                            <button type="button" class="btn btn-outline-purple btn-sm" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-purple btn-sm px-4">Simpan Keputusan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <?php endif; ?>

                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<!-- Modal Ajukan SPT Baru -->
<div class="modal fade" id="modalAjukanSpt" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" class="modal-content">
            <input type="hidden" name="aksi" value="ajukan">
            <div class="modal-header px-4 py-3">
                <h5 class="modal-title fw-bold text-ink"><i class="bi bi-file-earmark-plus text-lavender me-2"></i>Formulir Permohonan Surat Tugas (SPT)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <?php if ($isManager): ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-purple-soft">Pilih Pegawai yang Ditugaskan</label>
                        <select name="pegawai_id" class="form-select">
                            <?php foreach ($daftarPegawaiAll as $pegItem): ?>
                                <option value="<?= $pegItem['id'] ?>" <?= ($pegItem['id'] == $pegawaiIdAktif) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($pegItem['nama_lengkap']) ?> (<?= $pegItem['jenis_pegawai'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="mb-3">
                    <label class="form-label fw-semibold small text-purple-soft">Perihal / Agenda Tugas Dinas <span class="text-danger">*</span></label>
                    <input type="text" name="perihal" class="form-control" placeholder="Contoh: Pemakalah Seminar Internasional IEEE di Surabaya" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small text-purple-soft">Lokasi / Tempat &amp; Kota Tujuan <span class="text-danger">*</span></label>
                    <input type="text" name="tujuan_dinas" class="form-control" placeholder="Contoh: Kampus ITS, Surabaya, Jawa Timur" required>
                </div>

                <div class="row g-3 mb-2">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-purple-soft">Tanggal Berangkat <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_berangkat" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-purple-soft">Tanggal Kembali <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_kembali" class="form-control" value="<?= date('Y-m-d', strtotime('+2 days')) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small text-purple-soft">Estimasi Anggaran (Rp)</label>
                        <input type="text" name="estimasi_biaya" class="form-control" placeholder="Contoh: 2.500.000" value="0">
                    </div>
                </div>
            </div>
            <div class="modal-footer px-4 py-3">
                <button type="button" class="btn btn-outline-purple btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-purple btn-sm px-4"><i class="bi bi-send me-1"></i> Kirim Permohonan SPT</button>
            </div>
        </form>
    </div>
</div>

<?php render_admin_shell_end(); ?>
</body>
</html>
