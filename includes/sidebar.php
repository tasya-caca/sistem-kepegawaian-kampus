<?php
/**
 * sidebar.php - Komponen Navigasi Sidebar Modern Berdasarkan Role
 * Desain ala Admin LTE / JagoWebDev (Sidebar Gelap Kiri + Topbar Biru Header)
 */

if (!function_exists('is_logged_in')) {
    require_once __DIR__ . '/../modules/auth/auth_helper.php';
}

$currentUserRole = strtolower($_SESSION['role'] ?? 'pegawai');
$currentUserName = $_SESSION['nama_lengkap'] ?? 'Pengguna';
$currentUserJabatan = $_SESSION['jabatan'] ?? 'Pegawai';
$currentUri = $_SERVER['REQUEST_URI'] ?? '';

// Deteksi Root Base URL
$baseDir = '';
if (strpos($_SERVER['PHP_SELF'], '/modules/') !== false) {
    $baseDir = '../../';
} else {
    $baseDir = './';
}

// Helper untuk menandai menu aktif
function is_menu_active($path) {
    global $currentUri;
    return strpos($currentUri, $path) !== false ? 'active' : '';
}
?>

<!-- STYLE GLOBAL SIDEBAR & TOPBAR ADMIN DASHBOARD -->
<style>
:root {
    --sidebar-width: 260px;
    --sidebar-bg: #1e293b;
    --sidebar-header: #0f172a;
    --sidebar-hover: #334155;
    --sidebar-active: #0284c7;
    --topbar-bg: #0284c7;
    --topbar-height: 58px;
}

body {
    background-color: #f1f5f9;
    margin: 0;
    padding: 0;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
}

/* SIDEBAR KIRI */
#adminSidebar {
    width: var(--sidebar-width);
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    background-color: var(--sidebar-bg);
    color: #f8fafc;
    z-index: 1050;
    transition: all 0.3s ease;
    display: flex;
    flex-direction: column;
    box-shadow: 2px 0 10px rgba(0,0,0,0.15);
}

#adminSidebar.collapsed {
    left: calc(-1 * var(--sidebar-width));
}

.sidebar-brand-box {
    height: var(--topbar-height);
    background-color: var(--sidebar-header);
    display: flex;
    align-items: center;
    padding: 0 1.25rem;
    gap: 0.75rem;
    border-bottom: 1px solid rgba(255,255,255,0.07);
}

.sidebar-brand-box .brand-icon {
    width: 34px;
    height: 34px;
    background: linear-gradient(135deg, #0284c7, #38bdf8);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.15rem;
    font-weight: bold;
}

.sidebar-brand-box .brand-text {
    font-size: 1.05rem;
    font-weight: 700;
    color: #ffffff;
    letter-spacing: 0.5px;
    white-space: nowrap;
}

.sidebar-menu-wrapper {
    flex: 1;
    overflow-y: auto;
    padding: 1rem 0;
}

.sidebar-heading {
    font-size: 0.7rem;
    text-transform: uppercase;
    letter-spacing: 0.08rem;
    font-weight: 700;
    color: #94a3b8;
    padding: 0.75rem 1.25rem 0.35rem 1.25rem;
    margin-top: 0.5rem;
}

.sidebar-nav-item {
    display: flex;
    align-items: center;
    gap: 0.85rem;
    padding: 0.65rem 1.25rem;
    color: #cbd5e1;
    text-decoration: none;
    font-size: 0.875rem;
    font-weight: 500;
    transition: all 0.2s ease;
    border-left: 3px solid transparent;
}

.sidebar-nav-item i {
    font-size: 1.1rem;
    width: 22px;
    text-align: center;
    color: #94a3b8;
    transition: color 0.2s ease;
}

.sidebar-nav-item:hover {
    background-color: var(--sidebar-hover);
    color: #ffffff;
}

.sidebar-nav-item:hover i {
    color: #38bdf8;
}

.sidebar-nav-item.active {
    background-color: var(--sidebar-active);
    color: #ffffff;
    border-left-color: #38bdf8;
    font-weight: 600;
}

.sidebar-nav-item.active i {
    color: #ffffff;
}

/* TOPBAR HEADER */
#adminTopbar {
    height: var(--topbar-height);
    position: fixed;
    top: 0;
    right: 0;
    left: var(--sidebar-width);
    background-color: var(--topbar-bg);
    color: #ffffff;
    z-index: 1040;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 1.5rem;
    transition: left 0.3s ease;
    box-shadow: 0 2px 4px rgba(0,0,0,0.08);
}

#adminTopbar.expanded {
    left: 0;
}

.topbar-toggle-btn {
    background: transparent;
    border: none;
    color: #ffffff;
    font-size: 1.35rem;
    cursor: pointer;
    padding: 0.25rem 0.5rem;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.topbar-toggle-btn:hover {
    background-color: rgba(255,255,255,0.15);
}

.topbar-user-badge {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: white;
    cursor: pointer;
}

/* MAIN CONTENT WRAPPER */
.admin-main-content {
    margin-left: var(--sidebar-width);
    padding-top: calc(var(--topbar-height) + 1.25rem);
    padding-bottom: 2rem;
    padding-left: 1.5rem;
    padding-right: 1.5rem;
    min-height: 100vh;
    transition: margin-left 0.3s ease;
}

.admin-main-content.expanded {
    margin-left: 0;
}

@media (max-width: 991.98px) {
    #adminSidebar {
        left: calc(-1 * var(--sidebar-width));
    }
    #adminSidebar.show-mobile {
        left: 0;
    }
    #adminTopbar {
        left: 0;
    }
    .admin-main-content {
        margin-left: 0;
    }
}

@media print {
    #adminSidebar, #adminTopbar {
        display: none !important;
    }
    .admin-main-content {
        margin-left: 0 !important;
        padding: 0 !important;
    }
}
</style>

<!-- SIDEBAR ELEMEN -->
<aside id="adminSidebar">
    <!-- Brand Box -->
    <div class="sidebar-brand-box">
        <div class="brand-icon">
            <i class="bi bi-buildings"></i>
        </div>
        <div class="brand-text">SIMPEG KAMPUS</div>
    </div>

    <!-- Navigasi Menu Sesuai Role -->
    <div class="sidebar-menu-wrapper">
        
        <?php if ($currentUserRole === 'rektor'): ?>
            <!-- ================= MENU REKTOR ================= -->
            <div class="sidebar-heading">PIMPINAN & ANALITIK</div>
            <a href="<?= $baseDir ?>modules/rektor/index.php" class="sidebar-nav-item <?= is_menu_active('modules/rektor/index.php') ?>">
                <i class="bi bi-speedometer2"></i>
                <span>Executive Dashboard</span>
            </a>
            <a href="<?= $baseDir ?>modules/rektor/pegawai.php" class="sidebar-nav-item <?= is_menu_active('modules/rektor/pegawai.php') ?>">
                <i class="bi bi-people-fill"></i>
                <span>Direktori Tenaga Kerja</span>
            </a>
            <a href="<?= $baseDir ?>modules/izin/index.php" class="sidebar-nav-item <?= is_menu_active('modules/izin') ?>">
                <i class="bi bi-patch-check"></i>
                <span>Verifikasi Cuti & Izin</span>
            </a>

            <div class="sidebar-heading">OPERASIONAL KAMPUS</div>
            <a href="<?= $baseDir ?>modules/pegawai/index.php" class="sidebar-nav-item <?= is_menu_active('modules/pegawai') ?>">
                <i class="bi bi-person-lines-fill"></i>
                <span>Master Data Pegawai</span>
            </a>
            <a href="<?= $baseDir ?>modules/kalkulator/index.php" class="sidebar-nav-item <?= is_menu_active('modules/kalkulator') ?>">
                <i class="bi bi-calculator"></i>
                <span>Penggajian & Slip</span>
            </a>
            <a href="<?= $baseDir ?>modules/pengumuman/index.php" class="sidebar-nav-item <?= is_menu_active('modules/pengumuman') ?>">
                <i class="bi bi-megaphone"></i>
                <span>Pengumuman Kampus</span>
            </a>

        <?php elseif ($currentUserRole === 'admin'): ?>
            <!-- ================= MENU ADMINISTRATOR ================= -->
            <div class="sidebar-heading">ADMINISTRATOR</div>
            <a href="<?= $baseDir ?>modules/users/index.php" class="sidebar-nav-item <?= is_menu_active('modules/users') ?>">
                <i class="bi bi-people"></i>
                <span>Manajemen Akun User</span>
            </a>
            <a href="<?= $baseDir ?>modules/pegawai/index.php" class="sidebar-nav-item <?= is_menu_active('modules/pegawai') ?>">
                <i class="bi bi-person-vcard"></i>
                <span>Master Data Pegawai</span>
            </a>
            <a href="<?= $baseDir ?>modules/izin/index.php" class="sidebar-nav-item <?= is_menu_active('modules/izin') ?>">
                <i class="bi bi-clipboard-check"></i>
                <span>Verifikasi Cuti & Izin</span>
            </a>

            <div class="sidebar-heading">FINANSIAL & AKADEMIK</div>
            <a href="<?= $baseDir ?>modules/kalkulator/index.php" class="sidebar-nav-item <?= is_menu_active('modules/kalkulator') ?>">
                <i class="bi bi-calculator"></i>
                <span>Kalkulator & Slip Gaji</span>
            </a>
            <a href="<?= $baseDir ?>modules/sks/index.php" class="sidebar-nav-item <?= is_menu_active('modules/sks') ?>">
                <i class="bi bi-mortarboard"></i>
                <span>Beban SKS Dosen</span>
            </a>
            <a href="<?= $baseDir ?>modules/presensi/index.php" class="sidebar-nav-item <?= is_menu_active('modules/presensi') ?>">
                <i class="bi bi-clock-history"></i>
                <span>Rekapitulasi Presensi</span>
            </a>
            <a href="<?= $baseDir ?>modules/rektor/index.php" class="sidebar-nav-item <?= is_menu_active('modules/rektor') ?>">
                <i class="bi bi-graph-up-arrow"></i>
                <span>Executive Dashboard</span>
            </a>

        <?php else: ?>
            <!-- ================= MENU PEGAWAI / DOSEN ================= -->
            <div class="sidebar-heading">PORTAL MANDIRI</div>
            <a href="<?= $baseDir ?>dashboard.php" class="sidebar-nav-item <?= (strpos($currentUri, 'dashboard.php') !== false) ? 'active' : '' ?>">
                <i class="bi bi-grid-1x2-fill"></i>
                <span>Dashboard Pegawai</span>
            </a>
            <a href="<?= $baseDir ?>modules/presensi/index.php" class="sidebar-nav-item <?= is_menu_active('modules/presensi') ?>">
                <i class="bi bi-fingerprint"></i>
                <span>Presensi Kehadiran</span>
            </a>
            <a href="<?= $baseDir ?>modules/izin/index.php" class="sidebar-nav-item <?= is_menu_active('modules/izin') ?>">
                <i class="bi bi-file-earmark-medical"></i>
                <span>Pengajuan Cuti & Izin</span>
            </a>
            <a href="<?= $baseDir ?>modules/sks/index.php" class="sidebar-nav-item <?= is_menu_active('modules/sks') ?>">
                <i class="bi bi-mortarboard"></i>
                <span>Beban Mengajar SKS</span>
            </a>
            <a href="<?= $baseDir ?>modules/kalkulator/index.php" class="sidebar-nav-item <?= is_menu_active('modules/kalkulator') ?>">
                <i class="bi bi-cash-stack"></i>
                <span>Slip Gaji Saya</span>
            </a>
        <?php endif; ?>

        <div class="sidebar-heading">AKUN & SISTEM</div>
        <a href="<?= $baseDir ?>logout.php" class="sidebar-nav-item text-danger">
            <i class="bi bi-box-arrow-left text-danger"></i>
            <span>Keluar Sistem</span>
        </a>

    </div>
</aside>

<!-- TOPBAR HEADER BIRU ELEGAN -->
<header id="adminTopbar">
    <!-- Tombol Toggle Sidebar -->
    <div class="d-flex align-items-center gap-3">
        <button type="button" class="topbar-toggle-btn" id="sidebarToggleBtn" title="Buka/Tutup Menu">
            <i class="bi bi-list"></i>
        </button>
        <span class="d-none d-sm-inline fw-semibold text-white fs-6">
            Sistem Informasi Kepegawaian Kampus
        </span>
    </div>

    <!-- Profil Pengguna Kanan -->
    <div class="d-flex align-items-center gap-3">
        <div class="d-none d-md-block text-end lh-sm">
            <div class="fw-bold small text-white"><?= htmlspecialchars($currentUserName) ?></div>
            <small style="color: rgba(255,255,255,0.85); font-size: 0.72rem;">
                <?= ucfirst($currentUserRole) ?> &bull; <?= htmlspecialchars($currentUserJabatan) ?>
            </small>
        </div>

        <div class="dropdown">
            <button class="btn btn-outline-light rounded-circle p-1 border shadow-sm" type="button" data-bs-toggle="dropdown" style="width: 36px; height: 36px; display: flex; align-items: center; justify-content: center;">
                <i class="bi bi-person-fill fs-5"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2 p-2" style="min-width: 220px;">
                <li class="px-3 py-2 bg-light rounded-2 mb-2">
                    <div class="fw-bold text-dark small"><?= htmlspecialchars($currentUserName) ?></div>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle mt-1" style="font-size: 0.7rem;">
                        <?= ucfirst($currentUserRole) ?>
                    </span>
                </li>
                <li><a class="dropdown-item py-2 rounded-2 text-danger fw-semibold" href="<?= $baseDir ?>logout.php"><i class="bi bi-box-arrow-right me-2"></i> Keluar</a></li>
            </ul>
        </div>
    </div>
</header>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('adminSidebar');
    const topbar = document.getElementById('adminTopbar');
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    const mainContent = document.querySelector('.admin-main-content');

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function() {
            if (window.innerWidth <= 991.98) {
                sidebar.classList.toggle('show-mobile');
            } else {
                sidebar.classList.toggle('collapsed');
                if (topbar) topbar.classList.toggle('expanded');
                if (mainContent) mainContent.classList.toggle('expanded');
            }
        });
    }
});
</script>
