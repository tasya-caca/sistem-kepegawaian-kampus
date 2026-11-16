<?php
/**
 * Konfigurasi Koneksi Database
 * Sistem Informasi Kepegawaian Kampus
 */

$host     = '127.0.0.1';
$username = 'root';
$password = '';
$database = 'kepegawaian';
$port     = 3306;

try {
    $pdo = new PDO("mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    // Tangani jika database belum di-import agar tidak langsung crash
    $pdo = null;
}
