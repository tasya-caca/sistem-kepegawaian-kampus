<?php
/**
 * view.php – UI untuk Modul Kalkulator Gaji & Slip PDF.
 *
 * Pastikan variabel $pegawaiAktif (seperti di index.php) sudah didefinisikan
 * sebelum meng‑include file ini.
 */
$pegawai = $pegawaiAktif ?? null;
if (!$pegawai) {
    echo '<div class="alert alert-warning">Data pegawai tidak tersedia.</div>';
    return;
}
?>
<div class="card mt-4 shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center bg-primary text-white">
        <h5 class="mb-0"><i class="bi bi-calculator"></i> Kalkulator Gaji</h5>
        <small id="clock" class="clock-display"></small>
    </div>
    <div class="card-body">
        <!-- Form pilih bulan & tahun -->
        <form id="kalkulatorForm" class="row g-3 mb-3">
            <div class="col-md-4">
                <label class="form-label">Bulan</label>
                <select name="bulan" class="form-select" required>
                    <?php
                    for ($m = 1; $m <= 12; $m++) {
                        $sel = ($m == date('n')) ? 'selected' : '';
                        echo "<option value=\"$m\" $sel>" . date('F', mktime(0,0,0,$m,1)) . "</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Tahun</label>
                <select name="tahun" class="form-select" required>
                    <?php
                    $thisYear = date('Y');
                    for ($y = $thisYear - 2; $y <= $thisYear + 1; $y++) {
                        $sel = ($y == $thisYear) ? 'selected' : '';
                        echo "<option value=\"$y\" $sel>$y</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search"></i> Tampilkan</button>
            </div>
        </form>

        <!-- Hasil perhitungan -->
        <div id="kalkResult" class="mt-3"></div>
    </div>
</div>

<script>
// Clock realtime di header kartu
function updateClock() {
    const now = new Date();
    const h = String(now.getHours()).padStart(2, '0');
    const m = String(now.getMinutes()).padStart(2, '0');
    const s = String(now.getSeconds()).padStart(2, '0');
    document.getElementById('clock').textContent = `${h}:${m}:${s}`;
}
setInterval(updateClock, 1000);
updateClock();

// Submit form – fetch ke endpoint gaji.php
document.getElementById('kalkulatorForm').addEventListener('submit', async e => {
    e.preventDefault();
    const f = e.target;
    const pegawaiId = <?= json_encode($pegawai['id']) ?>;
    const bulan = f.bulan.value;
    const tahun = f.tahun.value;

    const resp = await fetch(`modules/kalkulator/gaji.php?pegawai_id=${pegawaiId}&bulan=${bulan}&tahun=${tahun}`);
    const data = await resp.json();
    const container = document.getElementById('kalkResult');
    if (data.error) {
        container.innerHTML = `<div class="alert alert-danger">${data.error}</div>`;
        return;
    }
    const d = data.detail;
    const html = `
        <table class="table table-bordered mt-2">
            <tr><th colspan="2" class="bg-light">Rincian Gaji</th></tr>
            <tr><td>Gaji Pokok</td><td>Rp ${Number(d.gaji_pokok).toLocaleString()}</td></tr>
            <tr><td>Tunjangan Jabatan</td><td>Rp ${Number(d.tunj_jabatan).toLocaleString()}</td></tr>
            <tr><td>Hari Hadir</td><td>${d.hari_hadir} hari</td></tr>
            <tr><td>Tunjangan Presensi (per hari)</td><td>Rp ${Number(d.tunj_presensi).toLocaleString()}</td></tr>
            <tr><td>Total Tunjangan Presensi</td><td>Rp ${Number(d.tunj_presensi_total).toLocaleString()}</td></tr>
            <tr><td>Honor SKS</td><td>Rp ${Number(d.honor_sks).toLocaleString()}</td></tr>
            <tr class="table-success"><th>Total Gaji</th><th>Rp ${Number(d.total_gaji).toLocaleString()}</th></tr>
        </table>
        <a href="${data.slip_url}" target="_blank" class="btn btn-success mt-2">
            <i class="bi bi-file-pdf"></i> Unduh Slip PDF
        </a>`;
    container.innerHTML = html;
});
</script>

