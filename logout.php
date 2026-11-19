<?php
/**
 * Logout Handler
 * Sistem Informasi Kepegawaian Kampus (SIMPEG)
 * Pengembang: Amiria Hia (Mia) - Lead Developer & System Analyst
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kosongkan seluruh variabel sesi
$_SESSION = [];

// Hapus cookie sesi jika ada
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Hancurkan sesi server
session_destroy();

// Redirect ke halaman login dengan parameter notifikasi
header("Location: login.php?msg=logout");
exit;
