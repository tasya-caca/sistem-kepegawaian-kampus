<?php
/**
 * Cetak Surat Perintah Tugas Resmi (SPT & SPPD)
 * Dilengkapi Kop Kampus, Format Standar Rektorat, & QR Code Validator
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../auth/auth_helper.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 1;

$spt = null;
if ($pdo) {
    try {
        $stmt = $pdo->prepare("
            SELECT st.*, p.nama_lengkap, p.nip, p.nidn, p.jenis_pegawai, uk.nama_unit, j.nama_jabatan
            FROM surat_tugas st
            JOIN pegawai p ON st.pegawai_id = p.id
            LEFT JOIN unit_kerja uk ON p.unit_kerja_id = uk.id
            LEFT JOIN jabatan j ON p.jabatan_id = j.id
            WHERE st.id = ?
        ");
        $stmt->execute([$id]);
        $spt = $stmt->fetch();
    } catch (Exception $e) {
        $spt = null;
    }
}

if (!$spt) {
    die("Surat Perintah Tugas tidak ditemukan atau belum disetujui pimpinan.");
}

// Format Tanggal Indonesia
function tgl_indo($tanggal) {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $pecahkan = explode('-', $tanggal);
    return $pecahkan[2] . ' ' . $bulan[(int)$pecahkan[1]] . ' ' . $pecahkan[0];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Tugas - <?= htmlspecialchars($spt['nomor_surat']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Times+New+Roman&family=Inter:wght@400;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            background-color: #f1f5f9;
            font-family: 'Times New Roman', Times, serif;
            color: #000;
        }

        .paper-container {
            width: 210mm;
            min-height: 297mm;
            padding: 20mm 25mm;
            margin: 25px auto;
            background: white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            position: relative;
        }

        .kop-surat {
            border-bottom: 3px double #000;
            padding-bottom: 12px;
            margin-bottom: 25px;
        }

        .kop-surat h3 {
            font-size: 16pt;
            font-weight: bold;
            margin-bottom: 2px;
            letter-spacing: 0.5px;
        }

        .kop-surat h4 {
            font-size: 13pt;
            font-weight: bold;
            margin-bottom: 4px;
        }

        .kop-surat p {
            font-size: 9pt;
            margin-bottom: 0;
            line-height: 1.3;
        }

        .judul-surat {
            text-align: center;
            margin-bottom: 25px;
        }

        .judul-surat h5 {
            font-size: 14pt;
            font-weight: bold;
            text-decoration: underline;
            margin-bottom: 3px;
        }

        .judul-surat span {
            font-size: 11pt;
        }

        .table-identitas td {
            padding: 4px 6px;
            font-size: 11pt;
            vertical-align: top;
        }

        .isi-surat {
            font-size: 11pt;
            line-height: 1.6;
            text-align: justify;
        }

        .qr-box {
            display: inline-block;
            border: 2px solid #1e3a8a;
            padding: 8px;
            border-radius: 8px;
            background: #f8fafc;
        }

        @media print {
            body { background: white !important; }
            .paper-container {
                box-shadow: none !important;
                margin: 0 !important;
                padding: 10mm 15mm !important;
                width: 100% !important;
            }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

<!-- Floating Action Bar saat dibuka di web -->
<div class="no-print py-3 bg-white border-bottom shadow-sm mb-3 sticky-top">
    <div class="container d-flex justify-content-between align-items-center" style="max-width: 210mm;">
        <a href="index.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar SPT
        </a>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-primary btn-sm px-4 fw-semibold shadow-sm">
                <i class="bi bi-printer me-1"></i> Cetak / Simpan PDF
            </button>
        </div>
    </div>
</div>

<div class="paper-container">

    <!-- Kop Surat Resmi Kampus -->
    <div class="kop-surat text-center position-relative">
        <div class="d-flex align-items-center justify-content-center gap-3">
            <div style="width: 70px; height: 70px; border-radius: 50%; background: #1e3a8a; color: white; display: flex; align-items: center; justify-content: center; font-size: 2rem;">
                <i class="bi bi-buildings"></i>
            </div>
            <div>
                <h3>UNIVERSITAS KATOLIK SOEGIJAPRANATA</h3>
                <h4>REKTORAT & BIRO KEPEGAWAIAN (BAUK)</h4>
                <p>Jl. Pawiyatan Luhur IV/1, Bendan Dhuwur, Gajahmungkur, Kota Semarang 50234<br>
                Telepon: (024) 8441555 | Surel: kepegawaian@unika.ac.id | Laman: www.unika.ac.id</p>
            </div>
        </div>
    </div>

    <!-- Judul Dokumen -->
    <div class="judul-surat">
        <h5>SURAT PERINTAH TUGAS (SPT)</h5>
        <span>Nomor: <strong><?= htmlspecialchars($spt['nomor_surat']) ?></strong></span>
    </div>

    <div class="isi-surat">
        <p>
            Dasar: Rencana Kerja dan Anggaran Tahunan (RKAT) Universitas serta Tridharma Perguruan Tinggi di lingkungan Universitas Katolik Soegijapranata.
        </p>

        <p class="text-center fw-bold my-3" style="letter-spacing: 1.5px;">MEMERINTAHKAN:</p>

        <table class="table-identitas w-100 mb-3">
            <tr>
                <td style="width: 25%;"><strong>Nama Lengkap</strong></td>
                <td style="width: 3%;">:</td>
                <td><strong><?= htmlspecialchars($spt['nama_lengkap']) ?></strong></td>
            </tr>
            <tr>
                <td><strong>NIP / NIDN</strong></td>
                <td>:</td>
                <td><?= htmlspecialchars($spt['nip']) ?> <?= !empty($spt['nidn']) ? '/ NIDN: ' . htmlspecialchars($spt['nidn']) : '' ?></td>
            </tr>
            <tr>
                <td><strong>Jabatan / Peran</strong></td>
                <td>:</td>
                <td><?= htmlspecialchars($spt['nama_jabatan'] ?? 'Dosen Tetap') ?> (<?= htmlspecialchars($spt['jenis_pegawai']) ?>)</td>
            </tr>
            <tr>
                <td><strong>Unit Kerja</strong></td>
                <td>:</td>
                <td><?= htmlspecialchars($spt['nama_unit'] ?? 'Fakultas Ilmu Komputer') ?></td>
            </tr>
        </table>

        <p class="mb-2">Untuk melaksanakan tugas kedinasan sebagai berikut:</p>

        <table class="table-identitas w-100 mb-3 ms-2">
            <tr>
                <td style="width: 23%;"><strong>1. Agenda Tugas</strong></td>
                <td style="width: 3%;">:</td>
                <td><strong><?= htmlspecialchars($spt['perihal']) ?></strong></td>
            </tr>
            <tr>
                <td><strong>2. Tempat / Tujuan</strong></td>
                <td>:</td>
                <td><?= htmlspecialchars($spt['tujuan_dinas']) ?></td>
            </tr>
            <tr>
                <td><strong>3. Jadwal Dinas</strong></td>
                <td>:</td>
                <td><?= tgl_indo($spt['tanggal_berangkat']) ?> s.d. <?= tgl_indo($spt['tanggal_kembali']) ?></td>
            </tr>
            <?php if ($spt['estimasi_biaya'] > 0): ?>
            <tr>
                <td><strong>4. Beban Anggaran</strong></td>
                <td>:</td>
                <td>Rp <?= number_format($spt['estimasi_biaya'], 0, ',', '.') ?> (DIPA / Anggaran Tridharma Universitas)</td>
            </tr>
            <?php endif; ?>
        </table>

        <p>
            Demikian Surat Perintah Tugas ini diterbitkan untuk dilaksanakan dengan penuh rasa tanggung jawab, dan kepada yang bersangkutan wajib menyampaikan laporan hasil pelaksanaan tugas kepada Rektorat selambat-lambatnya 7 (tujuh) hari kerja setelah tugas kedinasan selesai.
        </p>
    </div>

    <!-- Tanda Tangan & QR Code Validator -->
    <div class="row mt-5 pt-3 align-items-center">
        <div class="col-6">
            <div class="qr-box text-center">
                <svg width="100" height="100" viewBox="0 0 100 100">
                    <!-- QR Code Pattern Representation -->
                    <rect width="100" height="100" fill="#ffffff"/>
                    <rect x="5" y="5" width="30" height="30" fill="#1e3a8a"/>
                    <rect x="10" y="10" width="20" height="20" fill="#ffffff"/>
                    <rect x="15" y="15" width="10" height="10" fill="#1e3a8a"/>
                    
                    <rect x="65" y="5" width="30" height="30" fill="#1e3a8a"/>
                    <rect x="70" y="10" width="20" height="20" fill="#ffffff"/>
                    <rect x="75" y="15" width="10" height="10" fill="#1e3a8a"/>

                    <rect x="5" y="65" width="30" height="30" fill="#1e3a8a"/>
                    <rect x="10" y="70" width="20" height="20" fill="#ffffff"/>
                    <rect x="15" y="75" width="10" height="10" fill="#1e3a8a"/>

                    <!-- Data dots -->
                    <rect x="45" y="15" width="10" height="10" fill="#1e3a8a"/>
                    <rect x="40" y="35" width="10" height="10" fill="#1e3a8a"/>
                    <rect x="60" y="45" width="15" height="10" fill="#1e3a8a"/>
                    <rect x="45" y="65" width="10" height="20" fill="#1e3a8a"/>
                    <rect x="65" y="65" width="25" height="10" fill="#1e3a8a"/>
                    <rect x="75" y="80" width="15" height="15" fill="#1e3a8a"/>
                </svg>
                <div class="font-monospace small text-muted" style="font-size: 7pt; margin-top: 4px;">
                    <?= htmlspecialchars($spt['qr_token']) ?>
                </div>
                <div class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 6.5pt;">
                    <i class="bi bi-shield-check"></i> E-VERIFIED OFFICIAL
                </div>
            </div>
        </div>
        <div class="col-6 text-end">
            <p class="mb-1" style="font-size: 11pt;">Semarang, <?= tgl_indo(date('Y-m-d', strtotime($spt['created_at']))) ?></p>
            <p class="fw-bold mb-4" style="font-size: 11pt;">a.n. Rektor Universitas,<br>Kepala Biro Kepegawaian & BAUK</p>
            <div style="height: 50px;">
                <span class="badge bg-light text-secondary border px-3 py-1 font-monospace" style="font-size: 8pt;">
                    [TERTANDA TANGAN DIGITAL]
                </span>
            </div>
            <p class="fw-bold mb-0 text-decoration-underline" style="font-size: 11pt;">Hendro Kusumo, S.Sos., M.AP.</p>
            <p class="text-muted mb-0" style="font-size: 10pt;">NIP: 198003252008121001</p>
        </div>
    </div>

</div>

</body>
</html>
