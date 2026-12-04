<?php
/**
 * PegawaiHandler.php
 * Handler Logika Bisnis Master Data Pegawai & Unit Kerja
 * Sistem Informasi Kepegawaian Kampus (SIMPEG)
 * Pengembang: Amiria Hia (Mia) - Lead Developer & System Analyst
 */

require_once __DIR__ . '/../../config/database.php';

class PegawaiHandler {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Dapatkan Statistik Ringkasan Kepegawaian untuk Dashboard Admin
     */
    public function getDashboardStats(): array {
        $stats = [
            'total_pegawai'    => 0,
            'total_dosen'      => 0,
            'total_staf'       => 0,
            'total_unit'       => 0,
            'total_gaji_pokok' => 0.0,
            'sebaran_unit'     => []
        ];

        if (!$this->pdo) return $stats;

        try {
            // 1. Total Pegawai, Dosen, Staf, & Total Gaji
            $stmt = $this->pdo->query("
                SELECT 
                    COUNT(*) AS total_pegawai,
                    SUM(CASE WHEN jenis_pegawai = 'Dosen' THEN 1 ELSE 0 END) AS total_dosen,
                    SUM(CASE WHEN jenis_pegawai = 'Staf/Tendik' THEN 1 ELSE 0 END) AS total_staf,
                    COALESCE(SUM(gaji_pokok), 0) AS total_gaji_pokok
                FROM pegawai
            ");
            $row = $stmt->fetch();
            if ($row) {
                $stats['total_pegawai']    = (int)$row['total_pegawai'];
                $stats['total_dosen']      = (int)$row['total_dosen'];
                $stats['total_staf']       = (int)$row['total_staf'];
                $stats['total_gaji_pokok'] = (float)$row['total_gaji_pokok'];
            }

            // 2. Total Unit Kerja
            $stmtUnit = $this->pdo->query("SELECT COUNT(*) FROM unit_kerja");
            $stats['total_unit'] = (int)$stmtUnit->fetchColumn();

            // 3. Distribusi Pegawai per Unit Kerja
            $stmtSebaran = $this->pdo->query("
                SELECT 
                    u.id AS unit_id,
                    u.kode_unit,
                    u.nama_unit,
                    u.kategori,
                    COUNT(p.id) AS jumlah_pegawai,
                    SUM(CASE WHEN p.jenis_pegawai = 'Dosen' THEN 1 ELSE 0 END) AS jumlah_dosen,
                    SUM(CASE WHEN p.jenis_pegawai = 'Staf/Tendik' THEN 1 ELSE 0 END) AS jumlah_staf
                FROM unit_kerja u
                LEFT JOIN pegawai p ON p.unit_kerja_id = u.id
                GROUP BY u.id, u.kode_unit, u.nama_unit, u.kategori
                ORDER BY jumlah_pegawai DESC, u.nama_unit ASC
            ");
            $stats['sebaran_unit'] = $stmtSebaran->fetchAll();

        } catch (Exception $e) {
            // Fallback graceful
        }

        return $stats;
    }

    /**
     * Pencarian Pegawai Terpusat (Global Search & Filter Multi-Kriteria)
     */
    public function searchPegawai(string $keyword = '', string $jenis = '', ?int $unitId = null, ?int $jabatanId = null): array {
        if (!$this->pdo) return [];

        $sql = "
            SELECT 
                p.*,
                u.nama_unit, u.kode_unit, u.kategori AS kategori_unit,
                j.nama_jabatan, j.kategori AS kategori_jabatan, j.tunjangan_jabatan,
                usr.username, usr.status_aktif AS user_status_aktif
            FROM pegawai p
            LEFT JOIN unit_kerja u ON p.unit_kerja_id = u.id
            LEFT JOIN jabatan j ON p.jabatan_id = j.id
            LEFT JOIN users usr ON p.user_id = usr.id
            WHERE 1=1
        ";
        $params = [];

        if (!empty($keyword)) {
            $sql .= " AND (p.nama_lengkap LIKE ? OR p.nip LIKE ? OR p.nidn LIKE ? OR u.nama_unit LIKE ? OR j.nama_jabatan LIKE ?)";
            $term = "%{$keyword}%";
            $params = array_merge($params, [$term, $term, $term, $term, $term]);
        }

        if (!empty($jenis)) {
            $sql .= " AND p.jenis_pegawai = ?";
            $params[] = $jenis;
        }

        if ($unitId !== null && $unitId > 0) {
            $sql .= " AND p.unit_kerja_id = ?";
            $params[] = $unitId;
        }

        if ($jabatanId !== null && $jabatanId > 0) {
            $sql .= " AND p.jabatan_id = ?";
            $params[] = $jabatanId;
        }

        $sql .= " ORDER BY p.nama_lengkap ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Dapatkan detail pegawai berdasarkan ID
     */
    public function getPegawaiById(int $id): ?array {
        if (!$this->pdo) return null;

        $stmt = $this->pdo->prepare("
            SELECT 
                p.*,
                u.nama_unit, u.kode_unit, u.kategori AS kategori_unit,
                j.nama_jabatan, j.kategori AS kategori_jabatan, j.tunjangan_jabatan,
                usr.username, usr.status_aktif AS user_status_aktif, usr.role AS user_role
            FROM pegawai p
            LEFT JOIN unit_kerja u ON p.unit_kerja_id = u.id
            LEFT JOIN jabatan j ON p.jabatan_id = j.id
            LEFT JOIN users usr ON p.user_id = usr.id
            WHERE p.id = ?
            LIMIT 1
        ");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Tambah Data Pegawai Baru (Beserta Akun Login di Tabel users)
     */
    public function tambahPegawai(array $data): array {
        if (!$this->pdo) {
            return ['status' => false, 'message' => 'Koneksi database tidak tersedia.'];
        }

        // Validasi input wajib
        $nip           = trim($data['nip'] ?? '');
        $nidn          = !empty($data['nidn']) ? trim($data['nidn']) : null;
        $namaLengkap   = trim($data['nama_lengkap'] ?? '');
        $jenisPegawai  = trim($data['jenis_pegawai'] ?? 'Dosen');
        $unitKerjaId   = (int)($data['unit_kerja_id'] ?? 0);
        $jabatanId     = (int)($data['jabatan_id'] ?? 0);
        $email         = trim($data['email'] ?? '');
        $noHp          = !empty($data['no_hp']) ? trim($data['no_hp']) : null;
        $gajiPokok     = (float)($data['gaji_pokok'] ?? 0);
        $tunjPresensi  = (float)($data['tunjangan_presensi'] ?? 0);
        $foto          = !empty($data['foto']) ? trim($data['foto']) : 'default.png';

        if (empty($nip) || empty($namaLengkap) || empty($email) || $unitKerjaId <= 0 || $jabatanId <= 0) {
            return ['status' => false, 'message' => 'Semua kolom bertanda bintang (*) wajib diisi!'];
        }

        // Cek keunikan NIP
        $stmtCekNip = $this->pdo->prepare("SELECT id FROM pegawai WHERE nip = ?");
        $stmtCekNip->execute([$nip]);
        if ($stmtCekNip->fetch()) {
            return ['status' => false, 'message' => "NIP '{$nip}' sudah terdaftar dalam sistem."];
        }

        try {
            $this->pdo->beginTransaction();

            // 1. Cek atau Buat Akun Pengguna di tabel users
            $userId = null;
            $stmtCekUser = $this->pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmtCekUser->execute([$nip]);
            $existingUser = $stmtCekUser->fetch();

            if ($existingUser) {
                $userId = (int)$existingUser['id'];
            } else {
                // Buat user baru dengan password default 'password123'
                $defaultPassHash = password_hash('password123', PASSWORD_DEFAULT);
                $role = ($jenisPegawai === 'Dosen') ? 'pegawai' : 'pegawai';
                $stmtNewUser = $this->pdo->prepare("
                    INSERT INTO users (username, password, role, status_aktif) 
                    VALUES (?, ?, ?, 1)
                ");
                $stmtNewUser->execute([$nip, $defaultPassHash, $role]);
                $userId = (int)$this->pdo->lastInsertId();
            }

            // 2. Simpan Data Pegawai
            $stmtInsert = $this->pdo->prepare("
                INSERT INTO pegawai (
                    user_id, nip, nidn, nama_lengkap, jenis_pegawai, 
                    unit_kerja_id, jabatan_id, email, no_hp, 
                    gaji_pokok, tunjangan_presensi, foto
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmtInsert->execute([
                $userId, $nip, $nidn, $namaLengkap, $jenisPegawai,
                $unitKerjaId, $jabatanId, $email, $noHp,
                $gajiPokok, $tunjPresensi, $foto
            ]);

            $newPegawaiId = (int)$this->pdo->lastInsertId();

            $this->pdo->commit();
            return [
                'status'  => true,
                'message' => "Data pegawai '{$namaLengkap}' berhasil ditambahkan ke database (Akun login: {$nip}).",
                'id'      => $newPegawaiId
            ];

        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return ['status' => false, 'message' => 'Gagal menyimpan data pegawai: ' . $e->getMessage()];
        }
    }

    /**
     * Edit / Update Data Pegawai
     */
    public function updatePegawai(int $id, array $data): array {
        if (!$this->pdo) {
            return ['status' => false, 'message' => 'Koneksi database tidak tersedia.'];
        }

        $nip          = trim($data['nip'] ?? '');
        $nidn         = !empty($data['nidn']) ? trim($data['nidn']) : null;
        $namaLengkap  = trim($data['nama_lengkap'] ?? '');
        $jenisPegawai = trim($data['jenis_pegawai'] ?? 'Dosen');
        $unitKerjaId  = (int)($data['unit_kerja_id'] ?? 0);
        $jabatanId    = (int)($data['jabatan_id'] ?? 0);
        $email        = trim($data['email'] ?? '');
        $noHp         = !empty($data['no_hp']) ? trim($data['no_hp']) : null;
        $gajiPokok    = (float)($data['gaji_pokok'] ?? 0);
        $tunjPresensi = (float)($data['tunjangan_presensi'] ?? 0);

        if (empty($nip) || empty($namaLengkap) || empty($email) || $unitKerjaId <= 0 || $jabatanId <= 0) {
            return ['status' => false, 'message' => 'Semua kolom bertanda bintang (*) wajib diisi!'];
        }

        // Cek keunikan NIP selain pegawai ini
        $stmtCekNip = $this->pdo->prepare("SELECT id FROM pegawai WHERE nip = ? AND id != ?");
        $stmtCekNip->execute([$nip, $id]);
        if ($stmtCekNip->fetch()) {
            return ['status' => false, 'message' => "NIP '{$nip}' sudah digunakan oleh pegawai lain."];
        }

        try {
            $stmtUpdate = $this->pdo->prepare("
                UPDATE pegawai SET 
                    nip = ?, nidn = ?, nama_lengkap = ?, jenis_pegawai = ?,
                    unit_kerja_id = ?, jabatan_id = ?, email = ?, no_hp = ?,
                    gaji_pokok = ?, tunjangan_presensi = ?
                WHERE id = ?
            ");
            $stmtUpdate->execute([
                $nip, $nidn, $namaLengkap, $jenisPegawai,
                $unitKerjaId, $jabatanId, $email, $noHp,
                $gajiPokok, $tunjPresensi, $id
            ]);

            return ['status' => true, 'message' => "Data pegawai '{$namaLengkap}' berhasil diperbarui!"];
        } catch (Exception $e) {
            return ['status' => false, 'message' => 'Gagal memperbarui data: ' . $e->getMessage()];
        }
    }

    /**
     * Hapus Data Pegawai
     */
    public function hapusPegawai(int $id): array {
        if (!$this->pdo) {
            return ['status' => false, 'message' => 'Koneksi database tidak tersedia.'];
        }

        $pegawai = $this->getPegawaiById($id);
        if (!$pegawai) {
            return ['status' => false, 'message' => 'Data pegawai tidak ditemukan.'];
        }

        try {
            $this->pdo->beginTransaction();

            $userId = (int)$pegawai['user_id'];

            // Hapus pegawai (relasi presensi/izin/sks akan terhapus via ON DELETE CASCADE jika disetel di schema)
            $stmtDelPegawai = $this->pdo->prepare("DELETE FROM pegawai WHERE id = ?");
            $stmtDelPegawai->execute([$id]);

            // Hapus akun user jika merupakan akun khusus pegawai tersebut
            if ($userId > 0) {
                $stmtDelUser = $this->pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'pegawai'");
                $stmtDelUser->execute([$userId]);
            }

            $this->pdo->commit();
            return ['status' => true, 'message' => "Data pegawai '{$pegawai['nama_lengkap']}' berhasil dihapus."];
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return ['status' => false, 'message' => 'Gagal menghapus data pegawai: ' . $e->getMessage()];
        }
    }

    /**
     * Dapatkan Daftar Semua Unit Kerja Beserta Jumlah Pegawai
     */
    public function getAllUnitKerja(): array {
        if (!$this->pdo) return [];
        return $this->pdo->query("
            SELECT u.*, COUNT(p.id) AS jumlah_pegawai
            FROM unit_kerja u
            LEFT JOIN pegawai p ON p.unit_kerja_id = u.id
            GROUP BY u.id, u.kode_unit, u.nama_unit, u.kategori, u.created_at
            ORDER BY u.nama_unit ASC
        ")->fetchAll();
    }

    /**
     * Tambah Unit Kerja Baru
     */
    public function tambahUnitKerja(string $kodeUnit, string $namaUnit, string $kategori): array {
        if (!$this->pdo) return ['status' => false, 'message' => 'Koneksi database tidak tersedia.'];

        $kodeUnit = trim($kodeUnit);
        $namaUnit = trim($namaUnit);
        $kategori = trim($kategori);

        if (empty($kodeUnit) || empty($namaUnit) || empty($kategori)) {
            return ['status' => false, 'message' => 'Kode Unit, Nama Unit, dan Kategori wajib diisi!'];
        }

        try {
            $stmt = $this->pdo->prepare("INSERT INTO unit_kerja (kode_unit, nama_unit, kategori) VALUES (?, ?, ?)");
            $stmt->execute([$kodeUnit, $namaUnit, $kategori]);
            return ['status' => true, 'message' => "Unit Kerja '{$namaUnit}' ({$kodeUnit}) berhasil ditambahkan."];
        } catch (Exception $e) {
            return ['status' => false, 'message' => 'Gagal menambahkan unit kerja: ' . $e->getMessage()];
        }
    }

    /**
     * Edit / Update Unit Kerja
     */
    public function updateUnitKerja(int $id, string $kodeUnit, string $namaUnit, string $kategori): array {
        if (!$this->pdo) return ['status' => false, 'message' => 'Koneksi database tidak tersedia.'];

        $kodeUnit = trim($kodeUnit);
        $namaUnit = trim($namaUnit);
        $kategori = trim($kategori);

        if ($id <= 0 || empty($kodeUnit) || empty($namaUnit) || empty($kategori)) {
            return ['status' => false, 'message' => 'ID, Kode Unit, Nama Unit, dan Kategori wajib diisi!'];
        }

        try {
            $stmt = $this->pdo->prepare("UPDATE unit_kerja SET kode_unit = ?, nama_unit = ?, kategori = ? WHERE id = ?");
            $stmt->execute([$kodeUnit, $namaUnit, $kategori, $id]);
            return ['status' => true, 'message' => "Unit Kerja '{$namaUnit}' ({$kodeUnit}) berhasil diperbarui."];
        } catch (Exception $e) {
            return ['status' => false, 'message' => 'Gagal memperbarui unit kerja: ' . $e->getMessage()];
        }
    }

    /**
     * Dapatkan Daftar Pegawai yang Menempati Jabatan Tertentu
     */
    public function getPegawaiByJabatan(int $jabatanId): array {
        if (!$this->pdo || $jabatanId <= 0) return [];
        $stmt = $this->pdo->prepare("
            SELECT p.id, p.nip, p.nidn, p.nama_lengkap, p.jenis_pegawai, p.email, p.no_hp,
                   p.gaji_pokok, p.tunjangan_presensi, p.unit_kerja_id, p.jabatan_id,
                   uk.nama_unit, uk.kategori AS kategori_unit,
                   j.nama_jabatan, j.kategori AS kategori_jabatan, j.tunjangan_jabatan
            FROM pegawai p
            LEFT JOIN unit_kerja uk ON p.unit_kerja_id = uk.id
            LEFT JOIN jabatan j ON p.jabatan_id = j.id
            WHERE p.jabatan_id = ?
            ORDER BY p.nama_lengkap ASC
        ");
        $stmt->execute([$jabatanId]);
        return $stmt->fetchAll();
    }

    /**
     * Dapatkan Daftar Pegawai yang Terdaftar pada Unit Kerja Tertentu
     */
    public function getPegawaiByUnit(int $unitId): array {
        if (!$this->pdo || $unitId <= 0) return [];
        $stmt = $this->pdo->prepare("
            SELECT p.id, p.nip, p.nidn, p.nama_lengkap, p.jenis_pegawai, p.email, p.no_hp,
                   p.gaji_pokok, p.tunjangan_presensi, p.unit_kerja_id, p.jabatan_id,
                   uk.nama_unit, uk.kategori AS kategori_unit,
                   j.nama_jabatan, j.kategori AS kategori_jabatan, j.tunjangan_jabatan
            FROM pegawai p
            LEFT JOIN unit_kerja uk ON p.unit_kerja_id = uk.id
            LEFT JOIN jabatan j ON p.jabatan_id = j.id
            WHERE p.unit_kerja_id = ?
            ORDER BY p.nama_lengkap ASC
        ");
        $stmt->execute([$unitId]);
        return $stmt->fetchAll();
    }

    /**
     * Hapus Unit Kerja
     */
    public function hapusUnitKerja(int $id): array {
        if (!$this->pdo) return ['status' => false, 'message' => 'Koneksi database tidak tersedia.'];

        // Cek apakah masih ada pegawai di unit ini
        $stmtCek = $this->pdo->prepare("SELECT COUNT(*) FROM pegawai WHERE unit_kerja_id = ?");
        $stmtCek->execute([$id]);
        if ($stmtCek->fetchColumn() > 0) {
            return ['status' => false, 'message' => 'Unit kerja ini tidak dapat dihapus karena masih memiliki data pegawai yang terdaftar!'];
        }

        try {
            $stmt = $this->pdo->prepare("DELETE FROM unit_kerja WHERE id = ?");
            $stmt->execute([$id]);
            return ['status' => true, 'message' => 'Unit kerja berhasil dihapus.'];
        } catch (Exception $e) {
            return ['status' => false, 'message' => 'Gagal menghapus unit kerja: ' . $e->getMessage()];
        }
    }

    /**
     * Dapatkan Daftar Semua Jabatan Beserta Jumlah Pegawai
     */
    public function getAllJabatan(): array {
        if (!$this->pdo) return [];
        return $this->pdo->query("
            SELECT j.*, COUNT(p.id) AS jumlah_pegawai 
            FROM jabatan j 
            LEFT JOIN pegawai p ON p.jabatan_id = j.id 
            GROUP BY j.id, j.nama_jabatan, j.kategori, j.tunjangan_jabatan, j.created_at
            ORDER BY j.nama_jabatan ASC
        ")->fetchAll();
    }

    /**
     * Tambah Jabatan Baru Beserta Besaran Tunjangannya
     */
    public function tambahJabatan(string $namaJabatan, string $kategori, float $tunjanganJabatan): array {
        if (!$this->pdo) return ['status' => false, 'message' => 'Koneksi database tidak tersedia.'];

        $namaJabatan = trim($namaJabatan);
        $kategori    = trim($kategori);

        if (empty($namaJabatan) || empty($kategori)) {
            return ['status' => false, 'message' => 'Nama Jabatan dan Kategori wajib diisi!'];
        }

        if (!in_array($kategori, ['Struktural', 'Fungsional', 'Staf'], true)) {
            return ['status' => false, 'message' => 'Kategori jabatan harus Struktural, Fungsional, atau Staf.'];
        }

        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO jabatan (nama_jabatan, kategori, tunjangan_jabatan) 
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$namaJabatan, $kategori, $tunjanganJabatan]);
            return ['status' => true, 'message' => "Jabatan baru '{$namaJabatan}' dengan tunjangan Rp " . number_format($tunjanganJabatan, 0, ',', '.') . " berhasil ditambahkan."];
        } catch (Exception $e) {
            return ['status' => false, 'message' => 'Gagal menambahkan jabatan: ' . $e->getMessage()];
        }
    }

    /**
     * Edit / Update Jabatan & Besaran Tunjangan
     */
    public function updateJabatan(int $id, string $namaJabatan, string $kategori, float $tunjanganJabatan): array {
        if (!$this->pdo) return ['status' => false, 'message' => 'Koneksi database tidak tersedia.'];

        $namaJabatan = trim($namaJabatan);
        $kategori    = trim($kategori);

        if ($id <= 0 || empty($namaJabatan) || empty($kategori)) {
            return ['status' => false, 'message' => 'ID, Nama Jabatan, dan Kategori wajib diisi!'];
        }

        try {
            $stmt = $this->pdo->prepare("
                UPDATE jabatan SET 
                    nama_jabatan = ?, kategori = ?, tunjangan_jabatan = ? 
                WHERE id = ?
            ");
            $stmt->execute([$namaJabatan, $kategori, $tunjanganJabatan, $id]);
            return ['status' => true, 'message' => "Jabatan '{$namaJabatan}' berhasil diperbarui!"];
        } catch (Exception $e) {
            return ['status' => false, 'message' => 'Gagal memperbarui jabatan: ' . $e->getMessage()];
        }
    }

    /**
     * Hapus Jabatan (Dengan Proteksi Relasi Pegawai)
     */
    public function hapusJabatan(int $id): array {
        if (!$this->pdo) return ['status' => false, 'message' => 'Koneksi database tidak tersedia.'];

        // Cek apakah masih ada pegawai yang menduduki jabatan ini
        $stmtCek = $this->pdo->prepare("SELECT COUNT(*) FROM pegawai WHERE jabatan_id = ?");
        $stmtCek->execute([$id]);
        $jumlahPegawai = (int)$stmtCek->fetchColumn();

        if ($jumlahPegawai > 0) {
            return [
                'status'  => false, 
                'message' => "Jabatan ini tidak dapat dihapus karena masih digunakan oleh {$jumlahPegawai} pegawai aktif!"
            ];
        }

        try {
            $stmt = $this->pdo->prepare("DELETE FROM jabatan WHERE id = ?");
            $stmt->execute([$id]);
            return ['status' => true, 'message' => 'Jabatan berhasil dihapus.'];
        } catch (Exception $e) {
            return ['status' => false, 'message' => 'Gagal menghapus jabatan: ' . $e->getMessage()];
        }
    }

    /**
     * Employee 360° View: Agregasi Profil Lengkap, Presensi, SKS, dan Finansial Gaji
     * Sesuai fokus utama proposal sistem kepegawaian kampus
     */
    public function getPegawai360Detail(int $pegawaiId, ?int $bulan = null, ?int $tahun = null): ?array {
        if (!$this->pdo) return null;

        $bulan = $bulan ?? (int)date('m');
        $tahun = $tahun ?? (int)date('Y');

        // 1. Data Profil & Struktur Organisasi
        $pegawai = $this->getPegawaiById($pegawaiId);
        if (!$pegawai) return null;

        // 2. Data Rekap Presensi Bulan Berjalan (Modul Tasya)
        $statPresensi = [
            'total_hadir'            => 0,
            'total_terlambat'        => 0,
            'total_sangat_baik'      => 0,
            'total_terlambat_ringan' => 0,
            'total_terlambat_berat'  => 0,
            'total_izin'             => 0,
            'total_sakit'            => 0,
            'total_alpa'             => 0,
            'indeks_disiplin'        => 100.0,
            'riwayat'                => []
        ];

        try {
            $stmtP = $this->pdo->prepare("
                SELECT 
                    COUNT(CASE WHEN status_kehadiran IN ('Hadir', 'Terlambat') THEN 1 END) AS total_hadir,
                    COUNT(CASE WHEN status_kehadiran = 'Terlambat' THEN 1 END) AS total_terlambat,
                    COUNT(CASE WHEN status_kehadiran = 'Hadir' AND (kategori_disiplin = 'Sangat Baik' OR jam_masuk <= '08:15:00' OR kategori_disiplin IS NULL) THEN 1 END) AS total_sangat_baik,
                    COUNT(CASE WHEN status_kehadiran = 'Terlambat' AND (kategori_disiplin = 'Terlambat Ringan' OR (jam_masuk > '08:15:00' AND jam_masuk <= '08:30:00')) THEN 1 END) AS total_terlambat_ringan,
                    COUNT(CASE WHEN status_kehadiran = 'Terlambat' AND (kategori_disiplin = 'Terlambat Berat' OR jam_masuk > '08:30:00' OR jam_masuk IS NULL) THEN 1 END) AS total_terlambat_berat,
                    COUNT(CASE WHEN status_kehadiran = 'Izin' THEN 1 END) AS total_izin,
                    COUNT(CASE WHEN status_kehadiran = 'Sakit' THEN 1 END) AS total_sakit,
                    COUNT(CASE WHEN status_kehadiran = 'Alpa' THEN 1 END) AS total_alpa
                FROM presensi
                WHERE pegawai_id = ? AND MONTH(tanggal) = ? AND YEAR(tanggal) = ?
            ");
            $stmtP->execute([$pegawaiId, $bulan, $tahun]);
            $rowP = $stmtP->fetch();
            if ($rowP) {
                $statPresensi['total_hadir'] = (int)$rowP['total_hadir'];
                $statPresensi['total_terlambat'] = (int)$rowP['total_terlambat'];
                $statPresensi['total_sangat_baik'] = (int)$rowP['total_sangat_baik'];
                $statPresensi['total_terlambat_ringan'] = (int)$rowP['total_terlambat_ringan'];
                $statPresensi['total_terlambat_berat'] = (int)$rowP['total_terlambat_berat'];
                $statPresensi['total_izin'] = (int)$rowP['total_izin'];
                $statPresensi['total_sakit'] = (int)$rowP['total_sakit'];
                $statPresensi['total_alpa'] = (int)$rowP['total_alpa'];

                $totalMasuk = $statPresensi['total_hadir'];
                if ($totalMasuk > 0) {
                    $bobot = ($statPresensi['total_sangat_baik'] * 100) + ($statPresensi['total_terlambat_ringan'] * 80) + ($statPresensi['total_terlambat_berat'] * 40);
                    $statPresensi['indeks_disiplin'] = min(100.0, max(0.0, round($bobot / ($totalMasuk * 100) * 100, 1)));
                }
            }

            // Riwayat 5 kehadiran terakhir
            $stmtR = $this->pdo->prepare("
                SELECT tanggal, jam_masuk, jam_keluar, status_kehadiran, kategori_disiplin
                FROM presensi
                WHERE pegawai_id = ?
                ORDER BY tanggal DESC
                LIMIT 5
            ");
            $stmtR->execute([$pegawaiId]);
            $statPresensi['riwayat'] = $stmtR->fetchAll();
        } catch (Exception $e) {}

        // 3. Data Beban Mengajar SKS Dosen (Modul Tasya)
        $dataSks = [
            'total_sks'   => 0,
            'total_honor' => 0.0,
            'daftar_mk'   => []
        ];
        if ($pegawai['jenis_pegawai'] === 'Dosen') {
            try {
                $semester = ($bulan >= 7) ? 'Gasal' : 'Genap';
                $stmtSks = $this->pdo->prepare("
                    SELECT kode_mata_kuliah, nama_mata_kuliah, kelas, jumlah_sks, honor_per_sks,
                           (jumlah_sks * honor_per_sks) AS honor_kelas
                    FROM beban_mengajar_dosen
                    WHERE dosen_id = ? AND (semester = ? OR tahun_akademik LIKE ?)
                    ORDER BY id ASC
                ");
                $stmtSks->execute([$pegawaiId, $semester, "%$tahun%"]);
                $listMk = $stmtSks->fetchAll();

                $totSks = 0;
                $totHonor = 0.0;
                foreach ($listMk as $mk) {
                    $totSks += (int)$mk['jumlah_sks'];
                    $totHonor += (float)$mk['honor_kelas'];
                }
                $dataSks['total_sks'] = $totSks;
                $dataSks['total_honor'] = $totHonor;
                $dataSks['daftar_mk'] = $listMk;
            } catch (Exception $e) {}
        }

        // 4. Komputasi Finansial Remunerasi Bulan Ini (Modul Jenny)
        $gajiPokok = (float)($pegawai['gaji_pokok'] ?? 0);
        $tunjanganJabatan = (float)($pegawai['tunjangan_jabatan'] ?? 0);
        $tarifTunjPresensi = (float)($pegawai['tunjangan_presensi'] ?? 0);
        $tunjanganPresensiDiterima = $statPresensi['total_hadir'] * $tarifTunjPresensi;
        $honorSks = $dataSks['total_honor'];

        $totalGaji = $gajiPokok + $tunjanganJabatan + $tunjanganPresensiDiterima + $honorSks;

        $finansial = [
            'gaji_pokok'          => $gajiPokok,
            'tunjangan_jabatan'   => $tunjanganJabatan,
            'tarif_presensi'      => $tarifTunjPresensi,
            'hari_hadir'          => $statPresensi['total_hadir'],
            'tunjangan_presensi'  => $tunjanganPresensiDiterima,
            'honor_sks'           => $honorSks,
            'total_sks'           => $dataSks['total_sks'],
            'total_pendapatan'    => $totalGaji,
            'bulan_label'         => date('F Y', mktime(0, 0, 0, $bulan, 10, $tahun))
        ];

        return [
            'pegawai'   => $pegawai,
            'presensi'  => $statPresensi,
            'sks'       => $dataSks,
            'finansial' => $finansial
        ];
    }
}
