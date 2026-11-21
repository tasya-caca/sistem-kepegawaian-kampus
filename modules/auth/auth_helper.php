<?php
/**
 * Modul Autentikasi & Session Helper
 * Sistem Informasi Kepegawaian Kampus (SIMPEG)
 * Pengembang: Amiria Hia (Mia) - Lead Developer & System Analyst
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Cek apakah pengguna sudah login
 */
function is_logged_in(): bool {
    return !empty($_SESSION['logged_in']) && !empty($_SESSION['user_id']);
}

/**
 * Dapatkan data pengguna yang sedang login dari session
 */
function get_logged_in_user(): ?array {
    if (!is_logged_in()) {
        return null;
    }
    return [
        'user_id'       => $_SESSION['user_id'] ?? null,
        'username'      => $_SESSION['username'] ?? '',
        'role'          => $_SESSION['role'] ?? 'pegawai',
        'pegawai_id'    => $_SESSION['pegawai_id'] ?? null,
        'nama_lengkap'  => $_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'Pengguna'),
        'nip'           => $_SESSION['nip'] ?? '-',
        'nidn'          => $_SESSION['nidn'] ?? null,
        'jenis_pegawai' => $_SESSION['jenis_pegawai'] ?? '-',
        'unit_kerja'    => $_SESSION['unit_kerja'] ?? '-',
        'jabatan'       => $_SESSION['jabatan'] ?? '-',
        'foto'          => $_SESSION['foto'] ?? 'default.png',
    ];
}

/**
 * Proteksi halaman: WAJIB Login
 */
function require_login(?string $redirectUrl = null): void {
    if (!is_logged_in()) {
        $rootPath = get_base_url();
        $target = $redirectUrl ?? ($rootPath . '/login.php');
        header("Location: {$target}?error=" . urlencode("Silakan masuk terlebih dahulu untuk mengakses halaman tersebut."));
        exit;
    }
}

/**
 * Proteksi halaman berdasarkan Role tertentu
 * Contoh: require_role(['admin']);
 */
function require_role(array $allowedRoles, ?string $redirectUrl = null): void {
    require_login($redirectUrl);
    $currentRole = strtolower($_SESSION['role'] ?? '');

    $normalizedRoles = array_map('strtolower', $allowedRoles);
    if (!in_array($currentRole, $normalizedRoles, true)) {
        $rootPath = get_base_url();
        $target = $redirectUrl ?? ($rootPath . '/dashboard.php');
        header("Location: {$target}?error=" . urlencode("Akses ditolak! Anda tidak memiliki izin untuk membuka halaman tersebut."));
        exit;
    }
}

/**
 * Mengarahkan user ke halaman yang tepat sesuai peran (Role)
 */
function redirect_by_role(string $role): void {
    $role = strtolower(trim($role));
    $root = get_base_url();

    switch ($role) {
        case 'admin':
            header("Location: {$root}/modules/users/index.php");
            exit;
        case 'rektor':
            header("Location: {$root}/modules/rektor/index.php");
            exit;
        case 'pegawai':
        default:
            header("Location: {$root}/dashboard.php");
            exit;
    }
}

/**
 * Deteksi Base URL aplikasi secara dinamis
 */
function get_base_url(): string {
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    
    // 1. Jika URL berada di dalam subfolder modul (misal /tugas manpro/modules/...)
    $posModules = strpos($scriptDir, '/modules');
    if ($posModules !== false) {
        return substr($scriptDir, 0, $posModules);
    }
    
    // 2. Jika URL berada langsung di root (misal /tugas manpro/login.php atau /login.php)
    if ($scriptDir === '/' || $scriptDir === '.' || $scriptDir === '') {
        return '';
    }
    
    return rtrim($scriptDir, '/');
}
