<?php
/**
 * Portal Utama (Landing Gateway)
 * Sistem Informasi Kepegawaian Kampus (SIMPEG)
 * Universitas Katolik Soegijapranata
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/modules/auth/auth_helper.php';

// Jika sudah login, langsung arahkan ke dashboard masing-masing
if (is_logged_in()) {
    $role = strtolower($_SESSION['role'] ?? 'pegawai');
    $root = get_base_url();
    if ($role === 'rektor') {
        header("Location: {$root}/modules/rektor/index.php");
    } elseif ($role === 'admin') {
        header("Location: {$root}/modules/users/index.php");
    } else {
        header("Location: {$root}/dashboard.php");
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Kepegawaian — Universitas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #faf8ff;
            background-image:
                radial-gradient(at 85% 10%, rgba(168, 85, 247, 0.14) 0px, transparent 50%),
                radial-gradient(at 15% 90%, rgba(236, 72, 153, 0.10) 0px, transparent 50%);
            color: #1e1b4b;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow-x: hidden;
        }

        /* Dekorasi Lingkaran Halus */
        body::before {
            content: '';
            position: absolute;
            top: -20%;
            right: -10%;
            width: 550px;
            height: 550px;
            background: radial-gradient(circle, rgba(168, 85, 247, 0.14) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        body::after {
            content: '';
            position: absolute;
            bottom: -20%;
            left: -10%;
            width: 450px;
            height: 450px;
            background: radial-gradient(circle, rgba(236, 72, 153, 0.10) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        .portal-container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 3rem 1rem;
            position: relative;
            z-index: 1;
        }

        .portal-card {
            max-width: 680px;
            width: 100%;
            text-align: center;
        }

        .campus-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.45rem 1.15rem;
            border-radius: 50px;
            background: #ffffff;
            border: 1px solid #ebe5f7;
            font-size: 0.8rem;
            font-weight: 600;
            letter-spacing: 0.6px;
            color: #6d28d9;
            box-shadow: 0 2px 10px rgba(109, 40, 217, 0.06);
            margin-bottom: 1.5rem;
        }

        .portal-icon {
            width: 76px;
            height: 76px;
            background: linear-gradient(135deg, #7c3aed 0%, #9333ea 60%, #c026d3 100%);
            border: 1px solid rgba(255, 255, 255, 0.4);
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 2.2rem;
            color: white;
            margin-bottom: 1.5rem;
            box-shadow: 0 12px 26px -6px rgba(124, 58, 237, 0.42);
        }

        .portal-title {
            font-size: 2.5rem;
            font-weight: 800;
            line-height: 1.2;
            letter-spacing: -0.5px;
            color: #1e1b4b;
            margin-bottom: 1rem;
        }

        .portal-title .highlight {
            background: linear-gradient(135deg, #7c3aed, #c026d3);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .portal-desc {
            font-size: 1.05rem;
            color: #64748b;
            line-height: 1.7;
            margin-bottom: 2.25rem;
            max-width: 580px;
            margin-left: auto;
            margin-right: auto;
        }

        .btn-enter {
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            background: linear-gradient(135deg, #7c3aed 0%, #9333ea 60%, #c026d3 100%);
            color: white;
            padding: 0.95rem 2.5rem;
            font-size: 1.05rem;
            font-weight: 600;
            border-radius: 12px;
            text-decoration: none;
            box-shadow: 0 10px 25px -4px rgba(124, 58, 237, 0.42);
            transition: all 0.25s ease;
            border: none;
        }

        .btn-enter:hover {
            background: linear-gradient(135deg, #6d28d9 0%, #7e22ce 60%, #a21caf 100%);
            transform: translateY(-2px);
            box-shadow: 0 14px 28px -4px rgba(124, 58, 237, 0.52);
            color: white;
        }

        .portal-footer {
            text-align: center;
            padding: 1.5rem 1rem;
            font-size: 0.8rem;
            color: #64748b;
            background: rgba(255, 255, 255, 0.72);
            border-top: 1px solid #ebe5f7;
            position: relative;
            z-index: 1;
        }

        @media (max-width: 576px) {
            .portal-title { font-size: 1.85rem; }
            .portal-desc { font-size: 0.95rem; }
            .btn-enter { width: 100%; justify-content: center; }
        }
    </style>
</head>
<body>

    <!-- Konten Utama Portal (Center Gateway) -->
    <main class="portal-container">
        <div class="portal-card">
            
            <div class="campus-badge">
                <i class="bi bi-shield-check"></i>
                UNIVERSITAS
            </div>

            <div>
                <div class="portal-icon">
                    <i class="bi bi-buildings"></i>
                </div>
            </div>

            <h1 class="portal-title">
                <span class="highlight">Sistem Kepegawaian</span>
            </h1>

            <p class="portal-desc">
                Portal layanan kepegawaian terpadu untuk Dosen dan Tenaga Kependidikan di lingkungan Universitas.
            </p>

            <div>
                <a href="login.php" class="btn-enter">
                    <i class="bi bi-box-arrow-in-right fs-5"></i>
                    <span>Masuk ke Sistem</span>
                </a>
            </div>

        </div>
    </main>

    <!-- Footer Bersih -->
    <footer class="portal-footer">
        <div>&copy; <?= date('Y') ?> Sistem Kepegawaian &bull; Universitas</div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
