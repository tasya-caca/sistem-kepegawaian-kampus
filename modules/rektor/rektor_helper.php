<?php
/**
 * Helper Analitik & Otorisasi Rektorat (Executive Information System)
 * Sistem Informasi Kepegawaian Kampus
 */

if (!function_exists('ensure_persetujuan_gaji_table')) {
    function ensure_persetujuan_gaji_table(?PDO $pdo): void {
        if (!$pdo) return;
        try {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `persetujuan_gaji` (
                  `id` INT(11) AUTO_INCREMENT PRIMARY KEY,
                  `pegawai_id` INT(11) NOT NULL,
                  `bulan` TINYINT(2) NOT NULL,
                  `tahun` SMALLINT(4) NOT NULL,
                  `gaji_pokok` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                  `tunjangan_jabatan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                  `tunjangan_presensi` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                  `honor_sks` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                  `total_gaji` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                  `status_approval` ENUM('Menunggu', 'Disetujui', 'Revisi') NOT NULL DEFAULT 'Menunggu',
                  `disetujui_oleh` INT(11) NULL,
                  `catatan` TEXT NULL,
                  `approved_at` DATETIME NULL,
                  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                  UNIQUE KEY `unique_approval_periode` (`pegawai_id`, `bulan`, `tahun`)
                ) ENGINE=InnoDB
            ");
        } catch (Exception $e) {
            // Abaikan jika gagal membuat tabel secara otomatis
        }
    }
}

if (!function_exists('get_rektor_nama_bulan')) {
    function get_rektor_nama_bulan(): array {
        return [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
    }
}

if (!function_exists('get_rektor_daftar_payroll')) {
    /**
     * Hitung rincian gaji riil setiap pegawai dan status pengesahan Rektorat pada bulan & tahun tertentu.
     */
    function get_rektor_daftar_payroll(
        ?PDO $pdo,
        int $bulan,
        int $tahun,
        string $semester = 'Gasal',
        string $tahunAkademik = '2026/2027',
        array $filters = []
    ): array {
        if (!$pdo) return [];
        ensure_persetujuan_gaji_table($pdo);

        $presFilterSql = "status_kehadiran IN ('Hadir', 'Terlambat')";
        $params = [];

        if ($bulan > 0) {
            $presFilterSql .= " AND MONTH(tanggal) = ? AND YEAR(tanggal) = ?";
            $params[] = $bulan;
            $params[] = $tahun;
        } else {
            $presFilterSql .= " AND YEAR(tanggal) = ?";
            $params[] = $tahun;
        }

        $sksWhereParts = ["1=1"];
        if ($semester !== '' && $semester !== 'Semua') {
            $sksWhereParts[] = "semester = ?";
            $params[] = $semester;
        }
        if ($tahunAkademik !== '' && $tahunAkademik !== 'Semua') {
            $sksWhereParts[] = "tahun_akademik = ?";
            $params[] = $tahunAkademik;
        }
        $sksWhereSql = implode(' AND ', $sksWhereParts);

        $approvalBulan = $bulan > 0 ? $bulan : (int)date('n');
        $params[] = $approvalBulan;
        $params[] = $tahun;

        $wherePegawai = ["1=1"];
        if (!empty($filters['keyword'])) {
            $kw = '%' . trim($filters['keyword']) . '%';
            $wherePegawai[] = "(p.nama_lengkap LIKE ? OR p.nip LIKE ? OR COALESCE(p.nidn, '') LIKE ? OR u.nama_unit LIKE ?)";
            $params[] = $kw;
            $params[] = $kw;
            $params[] = $kw;
            $params[] = $kw;
        }
        if (!empty($filters['unit_id'])) {
            $wherePegawai[] = "p.unit_kerja_id = ?";
            $params[] = (int)$filters['unit_id'];
        }
        if (!empty($filters['jenis_pegawai'])) {
            $wherePegawai[] = "p.jenis_pegawai = ?";
            $params[] = $filters['jenis_pegawai'];
        }

        $sql = "
            SELECT
                p.id, p.nip, p.nidn, p.nama_lengkap, p.jenis_pegawai, p.email,
                p.unit_kerja_id, p.jabatan_id, p.gaji_pokok, p.tunjangan_presensi AS tarif_presensi,
                u.nama_unit, u.kode_unit, u.kategori AS kategori_unit,
                j.nama_jabatan, j.kategori AS kategori_jabatan, COALESCE(j.tunjangan_jabatan, 0) AS tunjangan_jabatan,
                COALESCE(pr.hari_hadir, 0) AS hari_hadir,
                COALESCE(pr.hari_terlambat, 0) AS hari_terlambat,
                (COALESCE(pr.hari_hadir, 0) * p.tunjangan_presensi) AS total_tunjangan_presensi,
                COALESCE(sks.total_sks, 0) AS total_sks,
                COALESCE(sks.total_honor, 0) AS honor_sks,
                (
                    p.gaji_pokok
                    + COALESCE(j.tunjangan_jabatan, 0)
                    + (COALESCE(pr.hari_hadir, 0) * p.tunjangan_presensi)
                    + COALESCE(sks.total_honor, 0)
                ) AS total_gaji,
                COALESCE(pg.status_approval, 'Menunggu') AS status_approval,
                pg.catatan AS catatan_approval,
                pg.approved_at,
                usr.username AS approver_username
            FROM pegawai p
            LEFT JOIN unit_kerja u ON p.unit_kerja_id = u.id
            LEFT JOIN jabatan j ON p.jabatan_id = j.id
            LEFT JOIN (
                SELECT
                    pegawai_id,
                    COUNT(*) AS hari_hadir,
                    SUM(CASE WHEN status_kehadiran = 'Terlambat' THEN 1 ELSE 0 END) AS hari_terlambat
                FROM presensi
                WHERE {$presFilterSql}
                GROUP BY pegawai_id
            ) pr ON pr.pegawai_id = p.id
            LEFT JOIN (
                SELECT
                    dosen_id,
                    SUM(CASE WHEN periode_mengajar LIKE '%Paruh%' THEN jumlah_sks * 0.5 ELSE jumlah_sks END) AS total_sks,
                    SUM(CASE WHEN periode_mengajar LIKE '%Paruh%' THEN jumlah_sks * honor_per_sks * 0.5 ELSE jumlah_sks * honor_per_sks END) AS total_honor
                FROM beban_mengajar_dosen
                WHERE {$sksWhereSql}
                GROUP BY dosen_id
            ) sks ON sks.dosen_id = p.id
            LEFT JOIN persetujuan_gaji pg ON pg.pegawai_id = p.id AND pg.bulan = ? AND pg.tahun = ?
            LEFT JOIN users usr ON pg.disetujui_oleh = usr.id
            WHERE " . implode(' AND ', $wherePegawai) . "
            ORDER BY u.nama_unit ASC, p.nama_lengkap ASC
        ";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();

            if (!empty($filters['status_approval'])) {
                $targetStatus = $filters['status_approval'];
                $rows = array_values(array_filter($rows, fn($r) => ($r['status_approval'] ?? 'Menunggu') === $targetStatus));
            }
            return $rows;
        } catch (Exception $e) {
            return [];
        }
    }
}

if (!function_exists('simpan_persetujuan_gaji')) {
    function simpan_persetujuan_gaji(
        ?PDO $pdo,
        int $pegawaiId,
        int $bulan,
        int $tahun,
        string $status,
        string $catatan,
        int $approverUserId,
        string $semester = 'Gasal',
        string $tahunAkademik = '2026/2027'
    ): array {
        if (!$pdo) {
            return ['status' => false, 'message' => 'Koneksi database tidak tersedia.'];
        }
        if (!in_array($status, ['Disetujui', 'Revisi', 'Menunggu'], true)) {
            return ['status' => false, 'message' => 'Status persetujuan tidak valid.'];
        }

        ensure_persetujuan_gaji_table($pdo);

        $all = get_rektor_daftar_payroll($pdo, $bulan, $tahun, $semester, $tahunAkademik);
        $target = null;
        foreach ($all as $row) {
            if ((int)$row['id'] === $pegawaiId) {
                $target = $row;
                break;
            }
        }
        if (!$target) {
            return ['status' => false, 'message' => 'Data pegawai tidak ditemukan.'];
        }

        $approvedAt = ($status === 'Disetujui') ? date('Y-m-d H:i:s') : null;
        $catatanClean = trim($catatan);
        if ($catatanClean === '') {
            $catatanClean = $status === 'Disetujui'
                ? 'Disahkan oleh Rektorat Universitas'
                : ($status === 'Revisi' ? 'Perlu peninjauan ulang komponen gaji' : '');
        }

        try {
            $stmt = $pdo->prepare("
                INSERT INTO persetujuan_gaji
                    (pegawai_id, bulan, tahun, gaji_pokok, tunjangan_jabatan, tunjangan_presensi, honor_sks, total_gaji, status_approval, disetujui_oleh, catatan, approved_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    gaji_pokok = VALUES(gaji_pokok),
                    tunjangan_jabatan = VALUES(tunjangan_jabatan),
                    tunjangan_presensi = VALUES(tunjangan_presensi),
                    honor_sks = VALUES(honor_sks),
                    total_gaji = VALUES(total_gaji),
                    status_approval = VALUES(status_approval),
                    disetujui_oleh = VALUES(disetujui_oleh),
                    catatan = VALUES(catatan),
                    approved_at = VALUES(approved_at)
            ");
            $stmt->execute([
                $pegawaiId,
                $bulan,
                $tahun,
                (float)$target['gaji_pokok'],
                (float)$target['tunjangan_jabatan'],
                (float)$target['total_tunjangan_presensi'],
                (float)$target['honor_sks'],
                (float)$target['total_gaji'],
                $status,
                $approverUserId,
                $catatanClean,
                $approvedAt
            ]);

            $namaBulan = get_rektor_nama_bulan()[$bulan] ?? (string)$bulan;
            if (function_exists('catat_audit_log')) {
                catat_audit_log(
                    $pdo,
                    'OTORISASI_SLIP_GAJI',
                    'Rektorat',
                    "Mengubah status slip gaji {$target['nama_lengkap']} periode {$namaBulan} {$tahun} menjadi {$status} (Total Rp " . number_format((float)$target['total_gaji'], 0, ',', '.') . ")"
                );
            }

            return [
                'status'      => true,
                'message'     => "Slip gaji {$target['nama_lengkap']} periode {$namaBulan} {$tahun} berhasil ditandai {$status}.",
                'approved_at' => $approvedAt,
                'catatan'     => $catatanClean
            ];
        } catch (Exception $e) {
            return ['status' => false, 'message' => 'Gagal menyimpan persetujuan: ' . $e->getMessage()];
        }
    }
}

if (!function_exists('sahkan_semua_gaji_bulan')) {
    function sahkan_semua_gaji_bulan(
        ?PDO $pdo,
        int $bulan,
        int $tahun,
        int $approverUserId,
        string $semester = 'Gasal',
        string $tahunAkademik = '2026/2027'
    ): array {
        if (!$pdo) {
            return ['status' => false, 'message' => 'Koneksi database tidak tersedia.'];
        }
        $rows = get_rektor_daftar_payroll($pdo, $bulan, $tahun, $semester, $tahunAkademik);
        $count = 0;
        $totalNominal = 0.0;

        foreach ($rows as $r) {
            if (($r['status_approval'] ?? 'Menunggu') !== 'Disetujui') {
                $res = simpan_persetujuan_gaji($pdo, (int)$r['id'], $bulan, $tahun, 'Disetujui', 'Disahkan massal oleh Rektorat Universitas', $approverUserId, $semester, $tahunAkademik);
                if (!empty($res['status'])) {
                    $count++;
                    $totalNominal += (float)$r['total_gaji'];
                }
            }
        }

        $namaBulan = get_rektor_nama_bulan()[$bulan] ?? (string)$bulan;
        if ($count === 0) {
            return ['status' => true, 'message' => "Seluruh slip gaji periode {$namaBulan} {$tahun} sudah berstatus Disetujui."];
        }

        return [
            'status'  => true,
            'message' => "Berhasil mengesahkan {$count} slip gaji pegawai periode {$namaBulan} {$tahun} (Total tambahan Rp " . number_format($totalNominal, 0, ',', '.') . ")."
        ];
    }
}

if (!function_exists('get_rektor_executive_analytics')) {
    /**
     * Kumpulkan seluruh data analitik makro Executive Dashboard Rektor (100% dari database).
     */
    function get_rektor_executive_analytics(
        ?PDO $pdo,
        int $bulan = 0,
        int $tahun = 2026,
        string $semester = 'Gasal',
        string $tahunAkademik = '2026/2027'
    ): array {
        $result = [
            'kpi' => [
                'total_pegawai'           => 0,
                'total_dosen'             => 0,
                'total_tendik'            => 0,
                'rasio_dosen_pct'         => 0,
                'total_gaji_pokok'        => 0.0,
                'total_tunjangan_jabatan' => 0.0,
                'total_tunjangan_presensi'=> 0.0,
                'total_honor_sks'         => 0.0,
                'total_anggaran_gaji'     => 0.0,
                'rata_rata_gaji'          => 0.0,
                'rata_rata_disiplin'      => 100.0,
                'kategori_disiplin'       => 'Sangat Baik',
                'total_sks_aktif'         => 0.0,
                'total_mk_aktif'          => 0,
                'jumlah_dosen_overload'   => 0,
                'presensi_fallback'       => false,
            ],
            'pending' => [
                'cuti_pending'         => 0,
                'spt_pending'          => 0,
                'gaji_belum_disetujui' => 0,
                'gaji_disetujui'       => 0,
                'gaji_revisi'          => 0,
                'total_pegawai_gaji'   => 0,
                'daftar_cuti_pending'  => [],
                'daftar_spt_pending'   => [],
            ],
            'sebaran_unit'      => [],
            'struktur_jabatan'  => [],
            'rekap_presensi'    => [
                'hadir_tepat' => 0,
                'terlambat'   => 0,
                'izin_sakit'  => 0,
                'alpa'        => 0,
                'total_log'   => 0,
            ],
            'monitoring_sks'    => [],
        ];

        if (!$pdo) return $result;
        ensure_persetujuan_gaji_table($pdo);

        try {
            $approvalBulan = $bulan > 0 ? $bulan : (int)date('n');
            $payrollRows = get_rektor_daftar_payroll($pdo, $bulan, $tahun, $semester, $tahunAkademik);

            // Jika user memilih bulan spesifik yang belum memiliki log presensi, gunakan cek apakah ada log di tahun tsb
            $hasPresensiSelected = false;
            foreach ($payrollRows as $pr) {
                if ((int)$pr['hari_hadir'] > 0) {
                    $hasPresensiSelected = true;
                    break;
                }
            }
            if (!$hasPresensiSelected && $bulan > 0) {
                // Cek apakah ada data presensi sama sekali pada tahun tsb
                $cntYear = (int)$pdo->query("SELECT COUNT(*) FROM presensi WHERE YEAR(tanggal) = " . (int)$tahun)->fetchColumn();
                if ($cntYear > 0) {
                    $result['kpi']['presensi_fallback'] = true;
                }
            }

            $unitMap = [];
            $stmtUnits = $pdo->query("SELECT id, kode_unit, nama_unit, kategori FROM unit_kerja ORDER BY nama_unit ASC");
            foreach ($stmtUnits->fetchAll() as $u) {
                $uid = (int)$u['id'];
                $unitMap[$uid] = [
                    'id'                 => $uid,
                    'kode_unit'          => $u['kode_unit'],
                    'nama_unit'          => $u['nama_unit'],
                    'kategori'           => $u['kategori'],
                    'jumlah_dosen'       => 0,
                    'jumlah_tendik'      => 0,
                    'jumlah_pegawai'     => 0,
                    'estimasi_anggaran'  => 0.0,
                    'porsi_anggaran_pct' => 0.0,
                    'rata_gaji_sdm'      => 0.0,
                ];
            }

            $totPegawai = count($payrollRows);
            $totDosen = 0;
            $totTendik = 0;
            $totGapok = 0.0;
            $totTunjJab = 0.0;
            $totTunjPres = 0.0;
            $totHonorSks = 0.0;
            $totAnggaran = 0.0;
            $gajiDisetujui = 0;
            $gajiRevisi = 0;
            $gajiMenunggu = 0;

            foreach ($payrollRows as $row) {
                $isDosen = ($row['jenis_pegawai'] === 'Dosen');
                if ($isDosen) $totDosen++;
                else $totTendik++;

                $gp = (float)$row['gaji_pokok'];
                $tj = (float)$row['tunjangan_jabatan'];
                $tp = (float)$row['total_tunjangan_presensi'];
                $hs = (float)$row['honor_sks'];
                $tg = (float)$row['total_gaji'];

                $totGapok += $gp;
                $totTunjJab += $tj;
                $totTunjPres += $tp;
                $totHonorSks += $hs;
                $totAnggaran += $tg;

                $stApp = $row['status_approval'] ?? 'Menunggu';
                if ($stApp === 'Disetujui') $gajiDisetujui++;
                elseif ($stApp === 'Revisi') $gajiRevisi++;
                else $gajiMenunggu++;

                $uid = (int)$row['unit_kerja_id'];
                if (isset($unitMap[$uid])) {
                    $unitMap[$uid]['jumlah_pegawai']++;
                    if ($isDosen) $unitMap[$uid]['jumlah_dosen']++;
                    else $unitMap[$uid]['jumlah_tendik']++;
                    $unitMap[$uid]['estimasi_anggaran'] += $tg;
                }
            }

            foreach ($unitMap as &$uItem) {
                $uItem['porsi_anggaran_pct'] = $totAnggaran > 0 ? round(($uItem['estimasi_anggaran'] / $totAnggaran) * 100, 1) : 0.0;
                $uItem['rata_gaji_sdm'] = $uItem['jumlah_pegawai'] > 0 ? ($uItem['estimasi_anggaran'] / $uItem['jumlah_pegawai']) : 0.0;
            }
            unset($uItem);

            usort($unitMap, fn($a, $b) => $b['estimasi_anggaran'] <=> $a['estimasi_anggaran']);

            $result['sebaran_unit'] = $unitMap;
            $result['kpi']['total_pegawai'] = $totPegawai;
            $result['kpi']['total_dosen'] = $totDosen;
            $result['kpi']['total_tendik'] = $totTendik;
            $result['kpi']['rasio_dosen_pct'] = $totPegawai > 0 ? round(($totDosen / $totPegawai) * 100, 1) : 0;
            $result['kpi']['total_gaji_pokok'] = $totGapok;
            $result['kpi']['total_tunjangan_jabatan'] = $totTunjJab;
            $result['kpi']['total_tunjangan_presensi'] = $totTunjPres;
            $result['kpi']['total_honor_sks'] = $totHonorSks;
            $result['kpi']['total_anggaran_gaji'] = $totAnggaran;
            $result['kpi']['rata_rata_gaji'] = $totPegawai > 0 ? ($totAnggaran / $totPegawai) : 0.0;

            $result['pending']['total_pegawai_gaji'] = $totPegawai;
            $result['pending']['gaji_disetujui'] = $gajiDisetujui;
            $result['pending']['gaji_revisi'] = $gajiRevisi;
            $result['pending']['gaji_belum_disetujui'] = $gajiMenunggu + $gajiRevisi;

            // Presensi & Indeks Kedisiplinan Riil
            $presWhere = "YEAR(tanggal) = ?";
            $presParams = [$tahun];
            if ($bulan > 0) {
                $presWhere .= " AND MONTH(tanggal) = ?";
                $presParams[] = $bulan;
            }
            $stmtPres = $pdo->prepare("
                SELECT
                    COUNT(CASE WHEN status_kehadiran = 'Hadir' THEN 1 END) AS hadir_tepat,
                    COUNT(CASE WHEN status_kehadiran = 'Terlambat' THEN 1 END) AS terlambat,
                    COUNT(CASE WHEN status_kehadiran IN ('Izin', 'Sakit') THEN 1 END) AS izin_sakit,
                    COUNT(CASE WHEN status_kehadiran = 'Alpa' THEN 1 END) AS alpa,
                    COUNT(*) AS total_log
                FROM presensi
                WHERE {$presWhere}
            ");
            $stmtPres->execute($presParams);
            $rowPres = $stmtPres->fetch();
            if ($bulan > 0 && (int)($rowPres['total_log'] ?? 0) === 0) {
                // Fallback ke semua log tahun berjalan jika bulan terpilih belum ada transaksi presensi
                $stmtPres = $pdo->prepare("
                    SELECT
                        COUNT(CASE WHEN status_kehadiran = 'Hadir' THEN 1 END) AS hadir_tepat,
                        COUNT(CASE WHEN status_kehadiran = 'Terlambat' THEN 1 END) AS terlambat,
                        COUNT(CASE WHEN status_kehadiran IN ('Izin', 'Sakit') THEN 1 END) AS izin_sakit,
                        COUNT(CASE WHEN status_kehadiran = 'Alpa' THEN 1 END) AS alpa,
                        COUNT(*) AS total_log
                    FROM presensi
                    WHERE YEAR(tanggal) = ?
                ");
                $stmtPres->execute([$tahun]);
                $rowPres = $stmtPres->fetch();
            }

            if ($rowPres && (int)$rowPres['total_log'] > 0) {
                $hadirTepat = (int)$rowPres['hadir_tepat'];
                $terlambat  = (int)$rowPres['terlambat'];
                $izinSakit  = (int)$rowPres['izin_sakit'];
                $alpa       = (int)$rowPres['alpa'];
                $totalLog   = (int)$rowPres['total_log'];

                $result['rekap_presensi'] = [
                    'hadir_tepat' => $hadirTepat,
                    'terlambat'   => $terlambat,
                    'izin_sakit'  => $izinSakit,
                    'alpa'        => $alpa,
                    'total_log'   => $totalLog,
                ];

                // Skor kedisiplinan berbobot (Hadir=100, Izin/Sakit=95, Terlambat=75, Alpa=0)
                $pembilang = ($hadirTepat * 100) + ($izinSakit * 95) + ($terlambat * 75);
                $skor = round($pembilang / $totalLog, 1);
                $result['kpi']['rata_rata_disiplin'] = $skor;
                if ($skor >= 90) $result['kpi']['kategori_disiplin'] = 'Sangat Baik';
                elseif ($skor >= 75) $result['kpi']['kategori_disiplin'] = 'Baik';
                else $result['kpi']['kategori_disiplin'] = 'Perlu Pembinaan';
            }

            // Struktur Kategori Jabatan
            $stmtJab = $pdo->query("
                SELECT
                    j.kategori,
                    COUNT(p.id) AS jumlah_sdm,
                    COALESCE(SUM(j.tunjangan_jabatan), 0) AS total_tunjangan
                FROM jabatan j
                LEFT JOIN pegawai p ON p.jabatan_id = j.id
                GROUP BY j.kategori
                ORDER BY jumlah_sdm DESC
            ");
            $result['struktur_jabatan'] = $stmtJab->fetchAll();

            // Monitoring Beban Mengajar (SKS) Seluruh Dosen (Riil)
            $sksCond = [];
            $sksParams = [];
            if ($semester !== '' && $semester !== 'Semua') {
                $sksCond[] = "b.semester = ?";
                $sksParams[] = $semester;
            }
            if ($tahunAkademik !== '' && $tahunAkademik !== 'Semua') {
                $sksCond[] = "b.tahun_akademik = ?";
                $sksParams[] = $tahunAkademik;
            }
            $sksJoinFilter = !empty($sksCond) ? (' AND ' . implode(' AND ', $sksCond)) : '';

            $stmtMonSks = $pdo->prepare("
                SELECT
                    p.id, p.nip, p.nama_lengkap, u.nama_unit, j.nama_jabatan,
                    COUNT(b.id) AS total_mk,
                    COALESCE(SUM(CASE WHEN b.periode_mengajar LIKE '%Paruh%' THEN b.jumlah_sks * 0.5 ELSE b.jumlah_sks END), 0) AS total_sks,
                    COALESCE(SUM(CASE WHEN b.periode_mengajar LIKE '%Paruh%' THEN b.jumlah_sks * b.honor_per_sks * 0.5 ELSE b.jumlah_sks * b.honor_per_sks END), 0) AS total_honor,
                    SUM(CASE WHEN b.dosen_mitra IS NOT NULL AND b.dosen_mitra <> '' THEN 1 ELSE 0 END) AS team_teaching_count
                FROM pegawai p
                LEFT JOIN unit_kerja u ON p.unit_kerja_id = u.id
                LEFT JOIN jabatan j ON p.jabatan_id = j.id
                LEFT JOIN beban_mengajar_dosen b ON b.dosen_id = p.id {$sksJoinFilter}
                WHERE p.jenis_pegawai = 'Dosen'
                GROUP BY p.id, p.nip, p.nama_lengkap, u.nama_unit, j.nama_jabatan
                ORDER BY total_sks DESC, p.nama_lengkap ASC
            ");
            $stmtMonSks->execute($sksParams);
            $monSks = $stmtMonSks->fetchAll();

            $totSksAll = 0.0;
            $totMkAll = 0;
            $overloadCount = 0;
            foreach ($monSks as &$ms) {
                $ms['total_sks'] = (float)$ms['total_sks'];
                $ms['total_mk'] = (int)$ms['total_mk'];
                $ms['total_honor'] = (float)$ms['total_honor'];
                $ms['is_overload'] = ($ms['total_sks'] > 16);
                if ($ms['is_overload']) $overloadCount++;
                $totSksAll += $ms['total_sks'];
                $totMkAll += $ms['total_mk'];
            }
            unset($ms);

            $result['monitoring_sks'] = $monSks;
            $result['kpi']['total_sks_aktif'] = $totSksAll;
            $result['kpi']['total_mk_aktif'] = $totMkAll;
            $result['kpi']['jumlah_dosen_overload'] = $overloadCount;

            // Pending Approvals: Cuti & SPT
            $result['pending']['cuti_pending'] = (int)$pdo->query("SELECT COUNT(*) FROM pengajuan_izin WHERE status_verifikasi = 'Pending'")->fetchColumn();
            $result['pending']['spt_pending']  = (int)$pdo->query("SELECT COUNT(*) FROM surat_tugas WHERE status_approval = 'Menunggu'")->fetchColumn();

            $result['pending']['daftar_cuti_pending'] = $pdo->query("
                SELECT pi.*, p.nama_lengkap, p.nip, u.nama_unit
                FROM pengajuan_izin pi
                JOIN pegawai p ON pi.pegawai_id = p.id
                LEFT JOIN unit_kerja u ON p.unit_kerja_id = u.id
                WHERE pi.status_verifikasi = 'Pending'
                ORDER BY pi.created_at DESC
                LIMIT 5
            ")->fetchAll();

            $result['pending']['daftar_spt_pending'] = $pdo->query("
                SELECT st.*, p.nama_lengkap, p.nip, u.nama_unit
                FROM surat_tugas st
                JOIN pegawai p ON st.pegawai_id = p.id
                LEFT JOIN unit_kerja u ON p.unit_kerja_id = u.id
                WHERE st.status_approval = 'Menunggu'
                ORDER BY st.created_at DESC
                LIMIT 5
            ")->fetchAll();
        } catch (Exception $e) {
            // Graceful fallback
        }

        return $result;
    }
}
