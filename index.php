<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Informasi Kepegawaian Kampus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { background: #f0f2f5; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .hero { background: linear-gradient(135deg, #0d6efd 0%, #0a4da8 100%); color: white; border-radius: 1rem; }
    </style>
</head>
<body>
<div class="container py-5">
    <div class="hero p-5 text-center mb-5 shadow">
        <h1 class="display-6 fw-bold mb-2">Sistem Informasi Kepegawaian Kampus</h1>
        <p class="lead mb-0">Platform Terintegrasi Presensi, Penggajian & Manajemen SDM Universitas</p>
        <span class="badge bg-light text-primary mt-3 px-3 py-2 fs-6">Universitas Katolik Soegijapranata</span>
    </div>

    <div class="row g-4 mb-5">
        <!-- Modul Tasya -->
        <div class="col-md-4">
            <div class="card h-100 shadow-sm border-0 border-top border-4 border-primary">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <span class="badge bg-primary me-2">Backend & Database</span>
                        <small class="text-muted">Tasya (24.N1.0019)</small>
                    </div>
                    <h5 class="card-title fw-bold">Modul Presensi & Beban SKS</h5>
                    <p class="card-text text-muted small">
                        Pencatatan absensi real-time, form cuti/izin berdokumen, dan input beban mengajar SKS dosen.
                    </p>
                    <div class="d-grid gap-2">
                        <a href="modules/presensi/index.php" class="btn btn-primary btn-sm"><i class="bi bi-clock-history me-1"></i> Buka Presensi Harian</a>
                        <a href="modules/izin/index.php" class="btn btn-outline-primary btn-sm"><i class="bi bi-file-earmark-medical me-1"></i> Buka Form Izin & Cuti</a>
                        <a href="modules/sks/index.php" class="btn btn-outline-primary btn-sm"><i class="bi bi-mortarboard me-1"></i> Buka Beban SKS Dosen</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modul Mia -->
        <div class="col-md-4">
            <div class="card h-100 shadow-sm border-0 border-top border-4 border-secondary opacity-75">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <span class="badge bg-secondary me-2">Lead & Analyst</span>
                        <small class="text-muted">Mia (24.N1.0042)</small>
                    </div>
                    <h5 class="card-title fw-bold">Modul Autentikasi & Master Pegawai</h5>
                    <p class="card-text text-muted small">
                        Login multi-role (Admin, Pegawai, Rektor), CRUD Master Pegawai & Unit Kerja.
                    </p>
                    <button class="btn btn-outline-secondary btn-sm w-100" disabled>Dalam Pengerjaan oleh Mia</button>
                </div>
            </div>
        </div>

        <!-- Modul Jenny -->
        <div class="col-md-4">
            <div class="card h-100 shadow-sm border-0 border-top border-4 border-secondary opacity-75">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <span class="badge bg-secondary me-2">Frontend & Analytics</span>
                        <small class="text-muted">Jenny (24.N1.0044)</small>
                    </div>
                    <h5 class="card-title fw-bold">Kalkulator Gaji & Dashboard</h5>
                    <p class="card-text text-muted small">
                        Perhitungan gaji generik, pencetakan slip gaji PDF, dan analitik eksekutif rektor.
                    </p>
                    <button class="btn btn-outline-secondary btn-sm w-100" disabled>Dalam Pengerjaan oleh Jenny</button>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
