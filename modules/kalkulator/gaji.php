<?php
/**
 * gaji.php – endpoint API untuk menghitung gaji & menghasilkan slip PDF.
 *
 * URL contoh: /modules/kalkulator/gaji.php?pegawai_id=1&bulan=11&tahun=2026
 */
require_once __DIR__ . '/salary_helper.php';
require_once __DIR__ . '/../auth/auth_helper.php';

header('Content-Type: application/json');

$pegawaiId = isset($_GET['pegawai_id']) ? (int)$_GET['pegawai_id'] : 0;
$bulan     = isset($_GET['bulan']) ? (int)$_GET['bulan'] : date('n');
$tahun     = isset($_GET['tahun']) ? (int)$_GET['tahun'] : date('Y');

if ($pegawaiId <= 0) {
    echo json_encode(['error' => 'parameter pegawai_id tidak valid']);
    exit;
}

$hasil = hitungGaji($pegawaiId, $bulan, $tahun);
if (isset($hasil['detail']['error'])) {
    echo json_encode(['error' => $hasil['detail']['error']]);
    exit;
}

$pdfPath = buatSlipPdf($hasil['detail']);
$baseUrl = function_exists('get_base_url') ? get_base_url() : '';

$response = [
    'status'   => 'ok',
    'detail'   => $hasil['detail'],
    'slip_url' => $baseUrl . '/slip/' . basename($pdfPath),
];

echo json_encode($response);
?>
