<?php
/**
 * Shared Light-White + Royal Purple Theme & Role-Aware Sidebar Layout Helper
 * Mendukung Role: Admin Pusat, Pimpinan/Rektor, dan Pegawai/Dosen
 * Sistem Informasi Kepegawaian Kampus
 * Pengembang: Amiria Hia (Mia) - Lead Developer & System Analyst
 */

if (!function_exists('render_admin_shell_start')) {
    function render_admin_shell_start(
        string $pageTitle,
        array $breadcrumbs,
        string $activeMenu,
        ?array $currentUser = null,
        string $searchKeyword = '',
        string $extraHeadHtml = ''
    ): void {
        $root = function_exists('get_base_url') ? get_base_url() : '';

        // Normalisasi user aktif (aman untuk mode logged-in maupun standalone preview)
        $isLoggedIn = !empty($_SESSION['logged_in']) && !empty($_SESSION['user_id']);
        $role = strtolower($currentUser['role'] ?? ($_SESSION['role'] ?? 'pegawai'));
        $isAdmin = ($role === 'admin');
        $isRektor = ($role === 'rektor');

        $defaultNama = $isAdmin ? 'Administrator Pusat' : ($isRektor ? 'Pimpinan Universitas' : 'Pegawai Universitas');
        $namaUser = $currentUser['nama_lengkap'] ?? ($_SESSION['nama_lengkap'] ?? $defaultNama);
        $roleLabel = $isAdmin ? 'Admin Pusat' : ($isRektor ? 'Rektor / Pimpinan' : 'Dosen / Pegawai');

        $brandSub = $isAdmin ? 'Biro Kepegawaian & BAUK' : ($isRektor ? 'Executive Portal' : 'Portal Civitas Akademika');

        // Buat inisial 2 huruf dari nama user
        $cleanName = preg_replace('/^(Prof\.|Dr\.|Ir\.|H\.|Hj\.)\s*/i', '', trim($namaUser));
        $words = preg_split('/\s+/', $cleanName);
        $initials = '';
        foreach ($words as $w) {
            if (!empty($w)) {
                $initials .= strtoupper(substr($w, 0, 1));
                if (strlen($initials) >= 2) break;
            }
        }
        if (empty($initials)) {
            $initials = $isAdmin ? 'AD' : ($isRektor ? 'RK' : 'PG');
        }

        // Konfigurasi Global Search sesuai Role
        if ($isAdmin) {
            $searchAction = $root . '/modules/pegawai/index.php';
            $searchInputName = 'keyword';
            $searchHiddenTab = 'search';
            $searchPlaceholder = 'Cari pegawai di seluruh unit...';
        } elseif ($isRektor) {
            $searchAction = $root . '/modules/rektor/pegawai.php';
            $searchInputName = 'q';
            $searchHiddenTab = '';
            $searchPlaceholder = 'Cari direktori dosen & pegawai...';
        } else {
            $searchAction = $root . '/modules/pengumuman/index.php';
            $searchInputName = 'q';
            $searchHiddenTab = '';
            $searchPlaceholder = 'Cari pengumuman & edaran kampus...';
        }
        ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> — Sistem Informasi Kepegawaian</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <?= $extraHeadHtml ?>
    <style>
        :root {
            --bg-canvas: #faf8ff;
            --bg-sidebar: #ffffff;
            --bg-topbar: rgba(255, 255, 255, 0.92);
            --bg-card: #ffffff;
            --bg-card-soft: #faf8ff;
            --bg-input: #ffffff;
            --border-subtle: #ebe5f7;
            --border-strong: #d8b4fe;
            --purple-primary: #7c3aed;
            --purple-bright: #9333ea;
            --purple-lavender: #7e22ce;
            --purple-soft: #5b21b6;
            --orchid-pink: #c026d3;
            --text-main: #1e1b4b;
            --text-muted: #64748b;
            --text-dim: #94a3b8;
            --sidebar-width: 258px;
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-canvas);
            background-image:
                radial-gradient(circle at 90% 0%, rgba(168, 85, 247, 0.08) 0%, transparent 40%),
                radial-gradient(circle at 10% 95%, rgba(217, 70, 239, 0.05) 0%, transparent 35%);
            color: var(--text-main);
            min-height: 100vh;
            margin: 0;
            overflow-x: hidden;
        }

        /* Scrollbar */
        ::-webkit-scrollbar { width: 7px; height: 7px; }
        ::-webkit-scrollbar-track { background: #f3effb; }
        ::-webkit-scrollbar-thumb { background: #d8b4fe; border-radius: 99px; }
        ::-webkit-scrollbar-thumb:hover { background: #a855f7; }

        /* Shell Layout */
        .admin-shell {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Putih Bersih + Aksen Ungu */
        .admin-sidebar {
            width: var(--sidebar-width);
            background: var(--bg-sidebar);
            border-right: 1px solid var(--border-subtle);
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            z-index: 1040;
            transition: transform 0.25s ease;
            box-shadow: 4px 0 24px rgba(109, 40, 217, 0.04);
        }

        .sidebar-brand {
            padding: 1.25rem 1.25rem 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
            border-bottom: 1px solid var(--border-subtle);
        }

        .brand-icon-purple {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            background: linear-gradient(135deg, #7c3aed 0%, #9333ea 55%, #d946ef 100%);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            box-shadow: 0 6px 16px rgba(147, 51, 234, 0.28);
            flex-shrink: 0;
        }

        .sidebar-scroll {
            flex: 1;
            overflow-y: auto;
            padding: 1rem 0.75rem;
        }

        .sidebar-group-title {
            font-size: 0.69rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--text-dim);
            padding: 0.9rem 0.75rem 0.35rem;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            padding: 0.6rem 0.85rem;
            margin-bottom: 3px;
            border-radius: 10px;
            color: #475569;
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
            transition: all 0.18s ease;
            border: 1px solid transparent;
        }

        .sidebar-link i {
            font-size: 1rem;
            width: 18px;
            text-align: center;
            color: #7c3aed;
            opacity: 0.75;
        }

        .sidebar-link:hover {
            color: #5b21b6;
            background: #faf5ff;
        }

        .sidebar-link:hover i {
            opacity: 1;
        }

        .sidebar-link.active {
            color: #6b21a8;
            background: linear-gradient(90deg, #f3e8ff 0%, #faf5ff 100%);
            border: 1px solid #e9d5ff;
            font-weight: 600;
            box-shadow: inset 3px 0 0 #9333ea;
        }

        .sidebar-link.active i {
            color: #7e22ce;
            opacity: 1;
        }

        .sidebar-footer {
            padding: 0.85rem 0.9rem;
            border-top: 1px solid var(--border-subtle);
            background: #fcfaff;
        }

        .avatar-circle-purple {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, #7c3aed, #c026d3);
            color: #ffffff;
            font-weight: 700;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 3px 10px rgba(147, 51, 234, 0.25);
        }

        /* Main Area */
        .admin-main {
            flex: 1;
            margin-left: var(--sidebar-width);
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .admin-topbar {
            height: 64px;
            background: var(--bg-topbar);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border-subtle);
            padding: 0 1.75rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            position: sticky;
            top: 0;
            z-index: 1020;
        }

        .topbar-breadcrumb {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.84rem;
            color: var(--text-muted);
        }

        .topbar-breadcrumb .crumb-current {
            color: var(--text-main);
            font-weight: 600;
        }

        .global-search-box {
            position: relative;
            width: 320px;
            max-width: 100%;
        }

        .global-search-box input {
            width: 100%;
            background: #f8f6fe;
            border: 1px solid var(--border-subtle);
            border-radius: 10px;
            padding: 0.48rem 3.4rem 0.48rem 2.3rem;
            font-size: 0.83rem;
            color: var(--text-main);
            transition: all 0.2s ease;
        }

        .global-search-box input::placeholder { color: var(--text-dim); }
        .global-search-box input:focus {
            outline: none;
            background: #ffffff;
            border-color: var(--purple-bright);
            box-shadow: 0 0 0 3px rgba(147, 51, 234, 0.14);
        }

        .global-search-box .search-icon {
            position: absolute;
            left: 0.8rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9333ea;
            opacity: 0.7;
            font-size: 0.85rem;
        }

        .global-search-box .kbd-hint {
            position: absolute;
            right: 0.55rem;
            top: 50%;
            transform: translateY(-50%);
            background: #ffffff;
            border: 1px solid var(--border-subtle);
            color: var(--text-muted);
            font-size: 0.68rem;
            padding: 0.12rem 0.42rem;
            border-radius: 6px;
            font-family: inherit;
            pointer-events: none;
        }

        .admin-content {
            padding: 1.75rem 2rem 2.5rem;
            max-width: 1320px;
            width: 100%;
        }

        /* Surfaces & Cards Putih */
        .card-purple, .main-card, .chart-card, .employee-card, .notice-card {
            background: var(--bg-card);
            border: 1px solid var(--border-subtle);
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(109, 40, 217, 0.05);
        }

        .stat-card-purple, .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border-subtle);
            border-radius: 14px;
            padding: 1.2rem;
            box-shadow: 0 2px 12px rgba(109, 40, 217, 0.04);
            transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .stat-card-purple:hover, .stat-card:hover, .employee-card:hover, .notice-card:hover {
            transform: translateY(-2px);
            border-color: var(--border-strong);
            box-shadow: 0 10px 24px rgba(124, 58, 237, 0.10);
        }

        .employee-card {
            padding: 1.5rem;
            transition: all 0.25s ease;
            cursor: pointer;
            position: relative;
            height: 100%;
        }

        .hero-banner-purple, .profile-banner, .executive-banner, .profile-hero {
            background: linear-gradient(135deg, #5b21b6 0%, #7c3aed 50%, #c026d3 100%);
            border-radius: 18px;
            color: #ffffff;
            padding: 1.85rem 2rem;
            box-shadow: 0 12px 28px -6px rgba(124, 58, 237, 0.28);
            position: relative;
            overflow: hidden;
        }

        .icon-circle-purple, .icon-circle, .icon-box {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            flex-shrink: 0;
        }

        .clock-box, .clock-display {
            font-size: 2rem;
            font-weight: 700;
            letter-spacing: 1.5px;
            color: #7c3aed;
        }

        /* Buttons */
        .btn-purple {
            background: linear-gradient(135deg, #7c3aed 0%, #9333ea 60%, #c026d3 100%);
            border: none;
            color: #ffffff;
            font-weight: 600;
            border-radius: 10px;
            box-shadow: 0 4px 14px rgba(147, 51, 234, 0.26);
            transition: all 0.2s ease;
        }

        .btn-purple:hover, .btn-purple:focus {
            background: linear-gradient(135deg, #6d28d9 0%, #7e22ce 60%, #a21caf 100%);
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(147, 51, 234, 0.36);
        }

        .btn-outline-purple {
            background: #ffffff;
            border: 1px solid #ddd6fe;
            color: #6d28d9;
            font-weight: 500;
            border-radius: 10px;
            transition: all 0.18s ease;
        }

        .btn-outline-purple:hover {
            background: #f5f3ff;
            border-color: #a855f7;
            color: #5b21b6;
        }

        /* Inputs & Selects Putih Bersih */
        .form-control, .form-select, .input-group-text {
            background-color: var(--bg-input);
            border: 1px solid #e2d9f3;
            color: var(--text-main);
            border-radius: 10px;
        }

        .form-control::placeholder { color: var(--text-dim); }

        .form-control:focus, .form-select:focus {
            background-color: #ffffff;
            border-color: var(--purple-bright);
            color: var(--text-main);
            box-shadow: 0 0 0 3px rgba(147, 51, 234, 0.14);
        }

        .input-group-text {
            background-color: #faf8ff;
            color: #6d28d9;
        }

        /* Table Putih Bersih + Aksen Ungu */
        .table-purple {
            --bs-table-bg: transparent;
            --bs-table-color: var(--text-main);
            --bs-table-border-color: var(--border-subtle);
            --bs-table-hover-bg: #faf5ff;
            --bs-table-hover-color: #1e1b4b;
            margin-bottom: 0;
        }

        .table-purple thead th {
            font-size: 0.78rem;
            font-weight: 600;
            color: #64748b;
            border-bottom: 1px solid var(--border-subtle);
            padding: 0.85rem 1rem;
            background: #faf8ff;
            letter-spacing: 0.02em;
        }

        .table-purple tbody td {
            padding: 0.95rem 1rem;
            vertical-align: middle;
            font-size: 0.9rem;
            border-bottom: 1px solid #f1ecf9;
        }

        /* Category & Role Badges */
        .pill-cat-fungsional {
            background: #ede9fe;
            color: #6d28d9;
            border: 1px solid #ddd6fe;
            padding: 0.28rem 0.78rem;
            border-radius: 999px;
            font-size: 0.76rem;
            font-weight: 600;
            display: inline-block;
        }

        .pill-cat-struktural {
            background: #fce7f3;
            color: #be185d;
            border: 1px solid #fbcfe8;
            padding: 0.28rem 0.78rem;
            border-radius: 999px;
            font-size: 0.76rem;
            font-weight: 600;
            display: inline-block;
        }

        .pill-cat-staf {
            background: #d1fae5;
            color: #047857;
            border: 1px solid #a7f3d0;
            padding: 0.28rem 0.78rem;
            border-radius: 999px;
            font-size: 0.76rem;
            font-weight: 600;
            display: inline-block;
        }

        .pill-pegawai-count {
            background: #f3e8ff;
            color: #7e22ce;
            border: 1px solid #d8b4fe;
            padding: 0.28rem 0.85rem;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.18s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            text-decoration: none;
        }

        .pill-pegawai-count:hover {
            background: linear-gradient(135deg, #7c3aed, #a855f7);
            color: #ffffff;
            border-color: #7c3aed;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(147, 51, 234, 0.25);
        }

        .pill-pegawai-zero {
            color: #94a3b8;
            font-size: 0.83rem;
            font-weight: 500;
            background: transparent;
            border: 1px solid transparent;
            padding: 0.25rem 0.7rem;
            border-radius: 999px;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .pill-pegawai-zero:hover {
            background: #f5f3ff;
            color: #6d28d9;
        }

        .btn-icon-ghost {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid transparent;
            background: transparent;
            color: #64748b;
            transition: all 0.16s ease;
            text-decoration: none;
            cursor: pointer;
        }

        .btn-icon-ghost:hover {
            background: #f3e8ff;
            color: #6b21a8;
            border-color: #e9d5ff;
        }

        .btn-icon-ghost.danger:hover {
            background: #ffe4e6;
            color: #be123c;
            border-color: #fecdd3;
        }

        /* Modal & Dropdown Putih */
        .modal-content {
            background-color: #ffffff;
            border: 1px solid var(--border-subtle);
            border-radius: 16px;
            color: var(--text-main);
            box-shadow: 0 24px 60px rgba(46, 16, 101, 0.18);
        }

        .modal-header {
            border-bottom: 1px solid var(--border-subtle);
            background: #faf8ff;
            border-top-left-radius: 16px;
            border-top-right-radius: 16px;
        }

        .modal-footer {
            border-top: 1px solid var(--border-subtle);
            background: #faf8ff;
            border-bottom-left-radius: 16px;
            border-bottom-right-radius: 16px;
        }

        .dropdown-menu {
            background-color: #ffffff;
            border: 1px solid var(--border-subtle);
            border-radius: 12px;
            box-shadow: 0 12px 32px rgba(46, 16, 101, 0.12);
        }

        .dropdown-item {
            color: var(--text-main);
            border-radius: 8px;
            font-size: 0.85rem;
        }

        .dropdown-item:hover, .dropdown-item:focus {
            background-color: #f5f3ff;
            color: #6d28d9;
        }

        .dropdown-divider {
            border-top-color: var(--border-subtle);
        }

        /* Employee List Card inside Jabatan/Unit Popup */
        .pegawai-popup-item {
            display: flex;
            align-items: center;
            gap: 0.9rem;
            padding: 0.85rem 1rem;
            border-radius: 12px;
            background: #faf8ff;
            border: 1px solid #ede9fe;
            transition: all 0.18s ease;
        }

        .pegawai-popup-item:hover {
            background: #f3e8ff;
            border-color: #d8b4fe;
        }

        .pegawai-popup-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #7c3aed, #c026d3);
            color: #ffffff;
            font-weight: 700;
            font-size: 0.82rem;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 3px 10px rgba(147, 51, 234, 0.25);
        }

        /* Grid Card Pegawai */
        .grid-card-pegawai-purple {
            background: #ffffff;
            border: 1px solid var(--border-subtle);
            border-radius: 14px;
            position: relative;
            overflow: hidden;
            transition: all 0.2s ease;
        }

        .grid-card-pegawai-purple::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 4px;
            background: linear-gradient(90deg, #7c3aed, #a855f7, #e879f9);
        }

        .grid-card-pegawai-purple:hover {
            transform: translateY(-3px);
            border-color: var(--border-strong);
            box-shadow: 0 12px 26px rgba(124, 58, 237, 0.12);
        }

        /* Alerts */
        .alert-purple-success {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            border-radius: 12px;
        }

        .alert-purple-danger {
            background: #fff1f2;
            border: 1px solid #fecdd3;
            color: #9f1239;
            border-radius: 12px;
        }

        .alert-purple-warning {
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
            border-radius: 12px;
        }

        .summary-total-card {
            background: linear-gradient(135deg, #faf5ff 0%, #f3e8ff 100%);
            border: 1px solid #d8b4fe;
            border-radius: 14px;
            padding: 1.5rem 2rem;
        }

        .notice-card.urgent { border-left: 4px solid #e11d48; }
        .notice-card.important { border-left: 4px solid #d97706; }
        .notice-card.normal { border-left: 4px solid #7c3aed; }

        .badge-sangat-baik { background-color: #d1fae5; color: #047857; border: 1px solid #a7f3d0; }
        .badge-terlambat-ringan { background-color: #fef3c7; color: #b45309; border: 1px solid #fde68a; }
        .badge-terlambat-berat { background-color: #ffe4e6; color: #be123c; border: 1px solid #fecdd3; }

        .nav-tabs-purple .nav-link {
            color: #64748b;
            font-weight: 500;
            border: none;
            border-bottom: 2px solid transparent;
            padding: 0.75rem 1.25rem;
        }
        .nav-tabs-purple .nav-link.active {
            color: #7c3aed;
            font-weight: 600;
            background: transparent;
            border-bottom: 2px solid #7c3aed;
        }

        .text-ink { color: var(--text-main) !important; }
        .text-purple-soft { color: #5b21b6 !important; }
        .text-purple-muted { color: var(--text-muted) !important; }
        .text-lavender { color: #7c3aed !important; }
        .text-emerald { color: #059669 !important; }
        .border-purple { border-color: var(--border-subtle) !important; }
        .surface-soft-lavender { background: #faf8ff; border: 1px solid #ede9fe; }

        /* Mobile Drawer */
        .sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(30, 27, 75, 0.35);
            z-index: 1035;
        }

        @media (max-width: 991.98px) {
            .admin-sidebar { transform: translateX(-100%); }
            .admin-sidebar.show { transform: translateX(0); }
            .sidebar-backdrop.show { display: block; }
            .admin-main { margin-left: 0; }
            .admin-content { padding: 1.25rem 1rem 2rem; }
            .global-search-box { width: 210px; }
        }

        .print-header { display: none; }

        @media print {
            .admin-sidebar, .admin-topbar, .no-print, .btn, form, .modal {
                display: none !important;
            }
            .admin-main { margin-left: 0 !important; }
            body {
                background: #ffffff !important;
                color: #000000 !important;
            }
            .card-purple, .main-card, .chart-card, .profile-hero {
                background: #ffffff !important;
                border: none !important;
                box-shadow: none !important;
                color: #000000 !important;
            }
            .table-purple, .table-purple th, .table-purple td {
                color: #000000 !important;
                border-color: #cbd5e1 !important;
                background: #ffffff !important;
            }
            .print-header {
                display: block !important;
                text-align: center;
                border-bottom: 2px solid #000;
                margin-bottom: 1.5rem;
                padding-bottom: 0.75rem;
            }
        }
    </style>
</head>
<body>

<div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleAdminSidebar()"></div>

<div class="admin-shell">
    <!-- SIDEBAR KIRI PUTIH + AKSEN UNGU (DINAMIS SESUAI ROLE) -->
    <aside class="admin-sidebar" id="adminSidebar">
        <a href="<?= $root ?>/<?= $isAdmin ? 'modules/pegawai/index.php?tab=dashboard' : ($isRektor ? 'modules/rektor/index.php' : 'dashboard.php') ?>" class="sidebar-brand">
            <div class="brand-icon-purple">
                <i class="bi bi-mortarboard-fill"></i>
            </div>
            <div class="overflow-hidden">
                <div class="fw-bold text-ink lh-1" style="font-size: 0.92rem; letter-spacing: 0.01em;">Sistem Kepegawaian</div>
                <small class="d-block text-truncate mt-1" style="font-size: 0.72rem; color: var(--text-muted);"><?= htmlspecialchars($brandSub) ?></small>
            </div>
        </a>

        <div class="sidebar-scroll">
            <?php if ($isAdmin): ?>
                <!-- MENU ROLE ADMIN -->
                <a href="<?= $root ?>/modules/pegawai/index.php?tab=dashboard" class="sidebar-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
                    <i class="bi bi-house-door"></i><span>Dashboard</span>
                </a>

                <div class="sidebar-group-title">Data induk</div>
                <a href="<?= $root ?>/modules/pegawai/index.php?tab=search" class="sidebar-link <?= $activeMenu === 'search' ? 'active' : '' ?>">
                    <i class="bi bi-people"></i><span>Data pegawai</span>
                </a>
                <a href="<?= $root ?>/modules/pegawai/index.php?tab=unit" class="sidebar-link <?= $activeMenu === 'unit' ? 'active' : '' ?>">
                    <i class="bi bi-building"></i><span>Unit kerja</span>
                </a>
                <a href="<?= $root ?>/modules/pegawai/index.php?tab=jabatan" class="sidebar-link <?= $activeMenu === 'jabatan' ? 'active' : '' ?>">
                    <i class="bi bi-award"></i><span>Jabatan &amp; tunjangan</span>
                </a>

                <div class="sidebar-group-title">Layanan</div>
                <a href="<?= $root ?>/modules/izin/index.php" class="sidebar-link <?= $activeMenu === 'izin' ? 'active' : '' ?>">
                    <i class="bi bi-calendar-check"></i><span>Verifikasi cuti</span>
                </a>
                <a href="<?= $root ?>/modules/spt/index.php" class="sidebar-link <?= $activeMenu === 'spt' ? 'active' : '' ?>">
                    <i class="bi bi-briefcase"></i><span>Surat tugas (SPT)</span>
                </a>
                <a href="<?= $root ?>/modules/pengumuman/index.php" class="sidebar-link <?= $activeMenu === 'pengumuman' ? 'active' : '' ?>">
                    <i class="bi bi-megaphone"></i><span>Pengumuman kampus</span>
                </a>
                <a href="<?= $root ?>/dashboard.php" class="sidebar-link <?= $activeMenu === 'portal' ? 'active' : '' ?>">
                    <i class="bi bi-laptop"></i><span>Portal pegawai</span>
                </a>
                <a href="<?= $root ?>/modules/rektor/index.php" class="sidebar-link <?= $activeMenu === 'rektor' ? 'active' : '' ?>">
                    <i class="bi bi-bar-chart-line"></i><span>Dashboard pimpinan</span>
                </a>
                <a href="<?= $root ?>/modules/rektor/persetujuan.php" class="sidebar-link <?= $activeMenu === 'rektor_persetujuan' ? 'active' : '' ?>">
                    <i class="bi bi-patch-check"></i><span>Otorisasi &amp; pengesahan</span>
                </a>

                <div class="sidebar-group-title">Administrasi</div>
                <a href="<?= $root ?>/modules/users/index.php" class="sidebar-link <?= $activeMenu === 'users' ? 'active' : '' ?>">
                    <i class="bi bi-key"></i><span>User &amp; hak akses</span>
                </a>
                <a href="<?= $root ?>/modules/audit/index.php" class="sidebar-link <?= $activeMenu === 'audit' ? 'active' : '' ?>">
                    <i class="bi bi-shield-check"></i><span>Audit trail</span>
                </a>

            <?php elseif ($isRektor): ?>
                <!-- MENU ROLE REKTOR / PIMPINAN -->
                <a href="<?= $root ?>/modules/rektor/index.php" class="sidebar-link <?= $activeMenu === 'rektor' ? 'active' : '' ?>">
                    <i class="bi bi-bar-chart-line"></i><span>Dashboard pimpinan</span>
                </a>

                <div class="sidebar-group-title">Monitoring SDM</div>
                <a href="<?= $root ?>/modules/rektor/pegawai.php" class="sidebar-link <?= $activeMenu === 'rektor_pegawai' ? 'active' : '' ?>">
                    <i class="bi bi-person-badge"></i><span>Direktori &amp; kinerja</span>
                </a>
                <a href="<?= $root ?>/modules/pegawai/index.php?tab=search" class="sidebar-link <?= $activeMenu === 'search' ? 'active' : '' ?>">
                    <i class="bi bi-people"></i><span>Data pegawai</span>
                </a>
                <a href="<?= $root ?>/modules/pegawai/index.php?tab=unit" class="sidebar-link <?= $activeMenu === 'unit' ? 'active' : '' ?>">
                    <i class="bi bi-building"></i><span>Unit kerja</span>
                </a>
                <a href="<?= $root ?>/modules/pegawai/index.php?tab=jabatan" class="sidebar-link <?= $activeMenu === 'jabatan' ? 'active' : '' ?>">
                    <i class="bi bi-award"></i><span>Jabatan &amp; tunjangan</span>
                </a>

                <div class="sidebar-group-title">Otorisasi pimpinan</div>
                <a href="<?= $root ?>/modules/rektor/persetujuan.php" class="sidebar-link <?= $activeMenu === 'rektor_persetujuan' ? 'active' : '' ?>">
                    <i class="bi bi-patch-check"></i><span>Pusat pengesahan</span>
                </a>
                <a href="<?= $root ?>/modules/izin/index.php" class="sidebar-link <?= $activeMenu === 'izin' ? 'active' : '' ?>">
                    <i class="bi bi-calendar-check"></i><span>Verifikasi cuti</span>
                </a>
                <a href="<?= $root ?>/modules/spt/index.php" class="sidebar-link <?= $activeMenu === 'spt' ? 'active' : '' ?>">
                    <i class="bi bi-briefcase"></i><span>Surat tugas (SPT)</span>
                </a>
                <a href="<?= $root ?>/modules/kalkulator/index.php" class="sidebar-link <?= $activeMenu === 'kalkulator' ? 'active' : '' ?>">
                    <i class="bi bi-calculator"></i><span>Kalkulator &amp; slip gaji</span>
                </a>
                <a href="<?= $root ?>/modules/pengumuman/index.php" class="sidebar-link <?= $activeMenu === 'pengumuman' ? 'active' : '' ?>">
                    <i class="bi bi-megaphone"></i><span>Pengumuman kampus</span>
                </a>
                <a href="<?= $root ?>/dashboard.php" class="sidebar-link <?= $activeMenu === 'portal' ? 'active' : '' ?>">
                    <i class="bi bi-laptop"></i><span>Portal pribadi</span>
                </a>

                <div class="sidebar-group-title">Administrasi</div>
                <a href="<?= $root ?>/modules/audit/index.php" class="sidebar-link <?= $activeMenu === 'audit' ? 'active' : '' ?>">
                    <i class="bi bi-shield-check"></i><span>Audit trail</span>
                </a>

            <?php else: ?>
                <!-- MENU ROLE PEGAWAI / DOSEN -->
                <a href="<?= $root ?>/dashboard.php" class="sidebar-link <?= $activeMenu === 'portal' ? 'active' : '' ?>">
                    <i class="bi bi-house-door"></i><span>Dashboard saya</span>
                </a>

                <div class="sidebar-group-title">Layanan pegawai</div>
                <a href="<?= $root ?>/modules/presensi/index.php" class="sidebar-link <?= $activeMenu === 'presensi' ? 'active' : '' ?>">
                    <i class="bi bi-clock-history"></i><span>Presensi harian</span>
                </a>
                <a href="<?= $root ?>/modules/izin/index.php" class="sidebar-link <?= $activeMenu === 'izin' ? 'active' : '' ?>">
                    <i class="bi bi-file-earmark-medical"></i><span>Cuti &amp; izin</span>
                </a>
                <a href="<?= $root ?>/modules/sks/index.php" class="sidebar-link <?= $activeMenu === 'sks' ? 'active' : '' ?>">
                    <i class="bi bi-mortarboard"></i><span>Beban SKS dosen</span>
                </a>
                <a href="<?= $root ?>/modules/kalkulator/index.php" class="sidebar-link <?= $activeMenu === 'kalkulator' ? 'active' : '' ?>">
                    <i class="bi bi-calculator"></i><span>Kalkulator &amp; gaji</span>
                </a>
                <a href="<?= $root ?>/modules/spt/index.php" class="sidebar-link <?= $activeMenu === 'spt' ? 'active' : '' ?>">
                    <i class="bi bi-briefcase"></i><span>Surat tugas (SPT)</span>
                </a>
                <a href="<?= $root ?>/modules/pengumuman/index.php" class="sidebar-link <?= $activeMenu === 'pengumuman' ? 'active' : '' ?>">
                    <i class="bi bi-megaphone"></i><span>Pengumuman kampus</span>
                </a>
            <?php endif; ?>
        </div>

        <div class="sidebar-footer">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 overflow-hidden">
                    <div class="avatar-circle-purple"><?= htmlspecialchars($initials) ?></div>
                    <div class="overflow-hidden">
                        <div class="fw-semibold text-ink text-truncate" style="font-size: 0.83rem;"><?= htmlspecialchars($namaUser) ?></div>
                        <div class="text-truncate" style="font-size: 0.72rem; color: var(--text-muted);"><?= htmlspecialchars($roleLabel) ?></div>
                    </div>
                </div>
                <div class="dropup">
                    <button class="btn-icon-ghost" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Menu Akun">
                        <i class="bi bi-three-dots"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end p-2" style="min-width: 210px;">
                        <li><a class="dropdown-item py-2" href="<?= $root ?>/dashboard.php"><i class="bi bi-house-door me-2 text-lavender"></i> Dashboard Pegawai</a></li>
                        <?php if ($isLoggedIn): ?>
                            <li><a class="dropdown-item py-2" href="<?= $root ?>/dashboard.php?open_password=1"><i class="bi bi-key me-2 text-lavender"></i> Ganti Kata Sandi</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item py-2 text-danger" href="<?= $root ?>/logout.php"><i class="bi bi-box-arrow-right me-2"></i> Keluar (Logout)</a></li>
                        <?php else: ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item py-2 text-lavender fw-semibold" href="<?= $root ?>/login.php"><i class="bi bi-box-arrow-in-right me-2"></i> Masuk / Login</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT AREA -->
    <div class="admin-main">
        <!-- TOPBAR -->
        <header class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-outline-purple btn-sm d-lg-none px-2 py-1" type="button" onclick="toggleAdminSidebar()" title="Menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <nav class="topbar-breadcrumb" aria-label="breadcrumb">
                    <?php foreach ($breadcrumbs as $idx => $crumb): ?>
                        <?php if ($idx > 0): ?>
                            <i class="bi bi-chevron-right" style="font-size: 0.7rem; opacity: 0.6;"></i>
                        <?php endif; ?>
                        <?php if ($idx === count($breadcrumbs) - 1): ?>
                            <span class="crumb-current"><?= htmlspecialchars($crumb['label']) ?></span>
                        <?php else: ?>
                            <a href="<?= htmlspecialchars($crumb['url'] ?? '#') ?>" class="text-decoration-none" style="color: var(--text-muted);">
                                <?= htmlspecialchars($crumb['label']) ?>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </nav>
            </div>

            <form method="GET" action="<?= htmlspecialchars($searchAction) ?>" class="global-search-box no-print">
                <?php if (!empty($searchHiddenTab)): ?>
                    <input type="hidden" name="tab" value="<?= htmlspecialchars($searchHiddenTab) ?>">
                <?php endif; ?>
                <i class="bi bi-search search-icon"></i>
                <input type="text" name="<?= htmlspecialchars($searchInputName) ?>" id="globalTopSearchInput"
                       placeholder="<?= htmlspecialchars($searchPlaceholder) ?>"
                       value="<?= htmlspecialchars($searchKeyword) ?>">
                <span class="kbd-hint">Ctrl K</span>
            </form>
        </header>

        <main class="admin-content">
        <?php
    }
}

if (!function_exists('render_admin_shell_end')) {
    function render_admin_shell_end(): void {
        ?>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function toggleAdminSidebar() {
        document.getElementById('adminSidebar').classList.toggle('show');
        document.getElementById('sidebarBackdrop').classList.toggle('show');
    }

    document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            const input = document.getElementById('globalTopSearchInput');
            if (input) {
                input.focus();
                input.select();
            }
        }
    });
</script>
        <?php
    }
}
