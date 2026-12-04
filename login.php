<?php
/**
 * Halaman Login Multirole
 * Sistem Informasi Kepegawaian Kampus (SIMPEG)
 * Pengembang: Amiria Hia (Mia) - Lead Developer & System Analyst
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/modules/auth/auth_helper.php';

// Jika pengguna sudah login, langsung arahkan sesuai peran (role)
if (is_logged_in()) {
    redirect_by_role($_SESSION['role']);
}

$error = $_GET['error'] ?? '';
$success = $_GET['msg'] ?? '';

if ($success === 'logout') {
    $success = 'Anda telah berhasil keluar dari sistem. Terima kasih.';
}

// Proses submit form login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Silakan masukkan username/NIP dan kata sandi Anda.';
    } elseif (!$pdo) {
        $error = 'Koneksi database tidak tersedia. Pastikan MySQL di XAMPP telah aktif.';
    } else {
        try {
            // 1. Cari user di tabel users berdasarkan username
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if (!$user) {
                $error = 'Username/NIP tidak ditemukan dalam sistem.';
            } else {
                // 2. Cek status keaktifan akun
                if ((int)$user['status_aktif'] !== 1) {
                    $error = 'Akun Anda berstatus nonaktif atau diblokir. Silakan hubungi Administrator Biro Kepegawaian.';
                } else {
                    // 3. Verifikasi Password (Mendukung password_hash dan MD5 bawaan seeder)
                    $passwordValid = false;
                    if (password_verify($password, $user['password'])) {
                        $passwordValid = true;
                    } elseif (md5($password) === $user['password']) {
                        $passwordValid = true;
                    }

                    if (!$passwordValid) {
                        $error = 'Kata sandi yang Anda masukkan salah. Silakan coba lagi.';
                    } else {
                        // 4. Cari data pegawai terkait di tabel pegawai
                        $stmtPegawai = $pdo->prepare("
                            SELECT p.*, u.nama_unit, j.nama_jabatan 
                            FROM pegawai p
                            LEFT JOIN unit_kerja u ON p.unit_kerja_id = u.id
                            LEFT JOIN jabatan j ON p.jabatan_id = j.id
                            WHERE p.user_id = ?
                            LIMIT 1
                        ");
                        $stmtPegawai->execute([$user['id']]);
                        $pegawai = $stmtPegawai->fetch();

                        // 5. Inisialisasi Sesi (WAJIB sesuai spesifikasi proyek)
                        $_SESSION['logged_in']     = true;
                        $_SESSION['user_id']       = (int)$user['id'];
                        $_SESSION['username']      = $user['username'];
                        $_SESSION['role']          = $user['role']; // 'admin', 'pegawai', 'rektor'
                        
                        // ID Pegawai WAJIB disimpan agar modul presensi & rekap otomatis membacanya
                        $_SESSION['pegawai_id']    = $pegawai ? (int)$pegawai['id'] : null;
                        
                        // Data pelengkap profil pada sesi
                        $_SESSION['nama_lengkap']  = $pegawai ? $pegawai['nama_lengkap'] : ucfirst($user['username']);
                        $_SESSION['nip']           = $pegawai ? $pegawai['nip'] : '-';
                        $_SESSION['nidn']          = $pegawai ? $pegawai['nidn'] : null;
                        $_SESSION['jenis_pegawai'] = $pegawai ? $pegawai['jenis_pegawai'] : '-';
                        $_SESSION['unit_kerja']    = $pegawai ? ($pegawai['nama_unit'] ?? '-') : '-';
                        $_SESSION['jabatan']       = $pegawai ? ($pegawai['nama_jabatan'] ?? '-') : ($user['role'] === 'admin' ? 'Administrator Biro Kepegawaian' : 'Pimpinan Universitas');
                        $_SESSION['foto']          = $pegawai ? ($pegawai['foto'] ?? 'default.png') : 'default.png';

                        // 6. Redirect otomatis sesuai Role
                        redirect_by_role($user['role']);
                    }
                }
            }
        } catch (Exception $e) {
            $error = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Kepegawaian</title>
    <!-- Framework & Fonts Seragam dengan SIMPEG -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-color: #7c3aed;
            --primary-dark: #6d28d9;
            --secondary-color: #475569;
            --bg-body: #faf8ff;
            --surface-card: #ffffff;
            --text-main: #1e1b4b;
            --text-muted: #64748b;
            --border-color: #ebe5f7;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-body);
            background-image:
                radial-gradient(at 85% 10%, rgba(168, 85, 247, 0.14) 0px, transparent 50%),
                radial-gradient(at 15% 90%, rgba(236, 72, 153, 0.10) 0px, transparent 50%);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
        }

        .auth-container {
            width: 100%;
            max-width: 460px;
        }

        .auth-card {
            background: var(--surface-card);
            border: 1px solid var(--border-color);
            border-radius: 18px;
            box-shadow: 0 12px 30px -6px rgba(109, 40, 217, 0.12), 0 4px 12px -4px rgba(109, 40, 217, 0.06);
            overflow: hidden;
        }

        .auth-header {
            background: linear-gradient(135deg, #5b21b6 0%, #7c3aed 55%, #c026d3 100%);
            color: white;
            padding: 2.2rem 2rem 2rem 2rem;
            text-align: center;
            position: relative;
        }

        .auth-header::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, rgba(255,255,255,0) 70%);
            border-radius: 50%;
        }

        .brand-badge {
            width: 52px;
            height: 52px;
            background: rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            color: white;
            margin-bottom: 0.85rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .form-control, .form-select {
            border-radius: 10px;
            border-color: var(--border-color);
            padding: 0.65rem 0.9rem;
            font-size: 0.95rem;
        }

        .form-control:focus {
            border-color: #9333ea;
            box-shadow: 0 0 0 3px rgba(147, 51, 234, 0.14);
        }

        .input-group-text {
            border-radius: 10px;
            border-color: var(--border-color);
            background-color: #faf8ff;
            color: #7c3aed;
        }

        .btn-primary-simpeg {
            background: linear-gradient(135deg, #7c3aed 0%, #9333ea 60%, #c026d3 100%);
            border: none;
            color: white;
            border-radius: 10px;
            padding: 0.75rem 1.25rem;
            font-weight: 600;
            letter-spacing: 0.3px;
            box-shadow: 0 6px 16px -4px rgba(124, 58, 237, 0.42);
            transition: all 0.2s ease;
        }

        .btn-primary-simpeg:hover {
            background: linear-gradient(135deg, #6d28d9 0%, #7e22ce 60%, #a21caf 100%);
            transform: translateY(-1px);
            box-shadow: 0 8px 20px -4px rgba(124, 58, 237, 0.5);
            color: white;
        }

        .demo-pill {
            cursor: pointer;
            font-size: 0.75rem;
            transition: all 0.2s ease;
            text-align: left;
        }

        .demo-pill:hover {
            transform: translateY(-2px);
            background-color: #f3e8ff !important;
            border-color: #d8b4fe !important;
            box-shadow: 0 4px 12px rgba(124, 58, 237, 0.12);
        }
    </style>
</head>
<body>

<div class="auth-container">
    <div class="auth-card">
        <!-- Header Banner -->
        <div class="auth-header">
            <div class="brand-badge">
                <i class="bi bi-mortarboard-fill"></i>
            </div>
            <h4 class="fw-bold mb-1">SISTEM KEPEGAWAIAN</h4>
            <p class="mb-0 small" style="color: rgba(255, 255, 255, 0.85);">Single Gateway Login Multi-role</p>
        </div>

        <!-- Body Form -->
        <div class="p-4 p-md-4">
            <!-- Alert Notifikasi -->
            <?php if ($error): ?>
                <div class="alert alert-danger d-flex align-items-center small py-2 px-3 mb-3 rounded-3" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2 fs-6"></i>
                    <div><?= htmlspecialchars($error) ?></div>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success d-flex align-items-center small py-2 px-3 mb-3 rounded-3" role="alert">
                    <i class="bi bi-check-circle-fill me-2 fs-6"></i>
                    <div><?= htmlspecialchars($success) ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" id="loginForm">
                <div class="mb-3">
                    <label for="username" class="form-label small fw-semibold text-secondary">Username / NIP / NIDN</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control" id="username" name="username" 
                               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" 
                               placeholder="Contoh: admin atau 19920815..." required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="password" class="form-label small fw-semibold text-secondary mb-0">Kata Sandi</label>
                    </div>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan kata sandi" required>
                        <button class="btn btn-outline-secondary border" type="button" id="togglePasswordBtn" title="Lihat/Sembunyikan Sandi">
                            <i class="bi bi-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="d-grid mt-4">
                    <button type="submit" class="btn btn-primary-simpeg shadow-sm">
                        <i class="bi bi-box-arrow-in-right me-2"></i> Masuk ke Sistem
                    </button>
                </div>
            </form>

            <hr class="my-4 text-secondary opacity-25">

            <!-- Akses Cepat Demo Akun Uji Coba -->
            <div>
                <span class="d-block text-muted small fw-semibold mb-2 text-center">
                    <i class="bi bi-shield-lock me-1"></i> Akun Demo Cepat (Klik untuk Mengisi):
                </span>
                <div class="row g-2">
                    <div class="col-12">
                        <button type="button" class="btn w-100 demo-pill p-2" style="background: #faf8ff; border: 1px solid #ebe5f7;" onclick="fillLogin('admin', 'admin123')">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge me-1" style="background: #ede9fe; color: #6d28d9;">Admin Pusat</span>
                                    <span class="fw-semibold" style="color: #1e1b4b;">admin</span>
                                </div>
                                <span class="text-muted small">admin123</span>
                            </div>
                        </button>
                    </div>
                    <div class="col-12">
                        <button type="button" class="btn w-100 demo-pill p-2" style="background: #faf8ff; border: 1px solid #ebe5f7;" onclick="fillLogin('199208152020122001', 'password123')">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge me-1" style="background: #d1fae5; color: #047857;">Pegawai/Dosen</span>
                                    <span class="fw-semibold" style="color: #1e1b4b;">199208152020122001</span>
                                </div>
                                <span class="text-muted small">password123</span>
                            </div>
                        </button>
                    </div>
                    <div class="col-12">
                        <button type="button" class="btn w-100 demo-pill p-2" style="background: #faf8ff; border: 1px solid #ebe5f7;" onclick="fillLogin('rektor', 'rektor123')">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge me-1" style="background: #fce7f3; color: #be185d;">Rektor / Pimpinan</span>
                                    <span class="fw-semibold" style="color: #1e1b4b;">rektor</span>
                                </div>
                                <span class="text-muted small">rektor123</span>
                            </div>
                        </button>
                    </div>
                </div>
            </div>

        </div>

        <div class="py-2 text-center" style="background-color: #faf8ff; border-top: 1px solid #ebe5f7;">
            <small class="text-muted" style="font-size: 0.72rem;">
                Sistem Kepegawaian &copy; <?= date('Y') ?> &bull; Modul Autentikasi
            </small>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Toggle visibilitas kata sandi
    const togglePasswordBtn = document.getElementById('togglePasswordBtn');
    const passwordInput = document.getElementById('password');
    const toggleIcon = document.getElementById('toggleIcon');

    togglePasswordBtn.addEventListener('click', function() {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        toggleIcon.classList.toggle('bi-eye');
        toggleIcon.classList.toggle('bi-eye-slash');
    });

    // Fitur klik demo akun
    function fillLogin(user, pass) {
        document.getElementById('username').value = user;
        document.getElementById('password').value = pass;
    }
</script>

</body>
</html>
