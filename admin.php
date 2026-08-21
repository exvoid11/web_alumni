<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: auth/login.php");
    exit();
}

include 'config/koneksi.php';
include 'config/lang.php';

$activeTab = isset($_GET['tab']) ? $_GET['tab'] : 'dashboard';

// Role & Username Sesi
$userRole       = $_SESSION['admin_role'] ?? 'admin';
$isKoordinator  = in_array($userRole, ['koordinator', 'superadmin']);
$userNama       = $_SESSION['nama_lengkap'] ?? ($_SESSION['admin_username'] ?? 'Admin');
$currentAdminId = $_SESSION['admin_id'] ?? 0;

// Fetch data admin terkini untuk modal edit profil
$stmtCurrentAdmin = $conn->prepare("SELECT * FROM admin WHERE id = ?");
$stmtCurrentAdmin->bind_param("i", $currentAdminId);
$stmtCurrentAdmin->execute();
$currentAdminData = $stmtCurrentAdmin->get_result()->fetch_assoc() ?? [];

// Proteksi Tab Kelola Admin hanya untuk Koordinator
if ($activeTab === 'kelola_admin' && !$isKoordinator) {
    header("Location: admin.php?tab=dashboard");
    exit();
}

// Hitung Statistik Utama
$stat_total_siswa = $conn->query("SELECT COUNT(*) as total FROM siswa")->fetch_assoc()['total'] ?? 0;
$stat_sudah_isi   = $conn->query("SELECT COUNT(*) as total FROM siswa WHERE status_isi = 'Sudah'")->fetch_assoc()['total'] ?? 0;
$stat_belum_isi   = $conn->query("SELECT COUNT(*) as total FROM siswa WHERE status_isi = 'Belum'")->fetch_assoc()['total'] ?? 0;
$stat_total_univ  = $conn->query("SELECT COUNT(*) as total FROM universitas")->fetch_assoc()['total'] ?? 0;
$stat_total_jur   = $conn->query("SELECT COUNT(*) as total FROM jurusan")->fetch_assoc()['total'] ?? 0;

$persen_sudah = $stat_total_siswa > 0 ? round(($stat_sudah_isi / $stat_total_siswa) * 100, 1) : 0;

// Hitung Breakdown per Kategori
$kat_counts = [
    'Kampus DN'  => $conn->query("SELECT COUNT(*) as total FROM alumni_tracker WHERE kategori = 'Sudah diterima kampus di dalam negeri'")->fetch_assoc()['total'] ?? 0,
    'Kampus LN'  => $conn->query("SELECT COUNT(*) as total FROM alumni_tracker WHERE kategori = 'Sudah diterima kampus di luar negeri'")->fetch_assoc()['total'] ?? 0,
    'Seleksi DN' => $conn->query("SELECT COUNT(*) as total FROM alumni_tracker WHERE kategori = 'Sedang proses seleksi di kampus dalam negeri'")->fetch_assoc()['total'] ?? 0,
    'Seleksi LN' => $conn->query("SELECT COUNT(*) as total FROM alumni_tracker WHERE kategori = 'Sedang proses seleksi di kampus luar negeri'")->fetch_assoc()['total'] ?? 0,
    'Bekerja'    => $conn->query("SELECT COUNT(*) as total FROM alumni_tracker WHERE kategori = 'Bekerja'")->fetch_assoc()['total'] ?? 0,
    'Pondok'     => $conn->query("SELECT COUNT(*) as total FROM alumni_tracker WHERE kategori = 'Belajar di Pondok'")->fetch_assoc()['total'] ?? 0,
    'Gapyear'    => $conn->query("SELECT COUNT(*) as total FROM alumni_tracker WHERE kategori = 'Gapyear'")->fetch_assoc()['total'] ?? 0,
];

// Data Per Kelas untuk Chart Bar (Sudah vs Belum)
$kelas_chart_data = [];
$q_kelas_stat = $conn->query("SELECT kelas, 
    SUM(CASE WHEN status_isi = 'Sudah' THEN 1 ELSE 0 END) as sudah,
    SUM(CASE WHEN status_isi = 'Belum' THEN 1 ELSE 0 END) as belum
    FROM siswa WHERE kelas IS NOT NULL AND kelas != '' GROUP BY kelas ORDER BY kelas ASC");
if ($q_kelas_stat) {
    while ($r = $q_kelas_stat->fetch_assoc()) {
        $kelas_chart_data[] = $r;
    }
}

// Daftar Unik Kelas untuk Filter Dropdown
$daftar_kelas = [];
$q_kelas_list = $conn->query("SELECT DISTINCT kelas FROM siswa WHERE kelas IS NOT NULL AND kelas != '' ORDER BY kelas ASC");
if ($q_kelas_list) {
    while ($k = $q_kelas_list->fetch_assoc()) {
        $daftar_kelas[] = $k['kelas'];
    }
}

// Daftar Unik Angkatan untuk Filter Dropdown (dari siswa dan alumni_tracker)
$daftar_angkatan = [];
$q_angkatan_list = $conn->query("SELECT DISTINCT angkatan FROM (
    SELECT angkatan FROM siswa WHERE angkatan IS NOT NULL AND angkatan != ''
    UNION 
    SELECT CAST(tahun_lulus AS VARCHAR(10)) as angkatan FROM alumni_tracker WHERE tahun_lulus IS NOT NULL
) as combined_angkatan ORDER BY angkatan DESC");
if ($q_angkatan_list) {
    while ($a = $q_angkatan_list->fetch_assoc()) {
        if (!empty($a['angkatan'])) {
            $daftar_angkatan[] = $a['angkatan'];
        }
    }
}

// Daftar Unik Tahun Lulus untuk Filter Dropdown
$daftar_tahun = [];
$q_tahun_list = $conn->query("SELECT DISTINCT tahun_lulus FROM alumni_tracker WHERE tahun_lulus IS NOT NULL ORDER BY tahun_lulus DESC");
if ($q_tahun_list) {
    while ($t = $q_tahun_list->fetch_assoc()) {
        $daftar_tahun[] = $t['tahun_lulus'];
    }
}

// Ambil Setting WA
$setting_wa = $conn->query("SELECT * FROM setting_wa WHERE id = 1")->fetch_assoc();
$api_token_val = $setting_wa['api_token'] ?? '';
$api_url_val   = $setting_wa['api_url'] ?? 'https://api.fonnte.com/send';
$template_val  = $setting_wa['template_pesan'] ?? 'Halo {nama}, kami dari almamater mengingatkan untuk segera mengisi Form Pendataan Alumni melalui link berikut: {link_form}. Terima kasih!';
?>
<!DOCTYPE html>
<html lang="<?= $current_lang ?>" data-bs-theme="<?= $current_theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('dashboard_title') ?></title>
    <!-- Bootstrap 5 & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Theme & Lang JS Handler -->
    <script src="assets/js/theme-lang.js"></script>

    <link rel="icon" href="assets/img/logo.png" type="image/png">
    <style>
        :root {
            --sidebar-width: 285px;
            --primary-color: #2563eb;
            --sidebar-bg: #0f172a;
            --sidebar-hover: #1e293b;
        }

        html, body {
            overflow-x: hidden;
            width: 100%;
            max-width: 100%;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
            color: #334155;
            min-height: 100vh;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        /* Comprehensive Dark Theme overrides for Admin Dashboard */
        [data-bs-theme="dark"] body {
            background-color: #0f172a !important;
            color: #f1f5f9;
        }

        [data-bs-theme="dark"] .top-navbar,
        [data-bs-theme="dark"] .stat-card,
        [data-bs-theme="dark"] .table-custom-card,
        [data-bs-theme="dark"] .card,
        [data-bs-theme="dark"] .bg-white,
        [data-bs-theme="dark"] .bg-light,
        [data-bs-theme="dark"] .modal-content,
        [data-bs-theme="dark"] .modal-header,
        [data-bs-theme="dark"] .modal-footer,
        [data-bs-theme="dark"] .p-3.border,
        [data-bs-theme="dark"] .row.bg-light {
            background-color: #1e293b !important;
            background: #1e293b !important;
            color: #f8fafc !important;
            border-color: #334155 !important;
        }

        [data-bs-theme="dark"] .text-dark,
        [data-bs-theme="dark"] h1, 
        [data-bs-theme="dark"] h2, 
        [data-bs-theme="dark"] h3, 
        [data-bs-theme="dark"] h4, 
        [data-bs-theme="dark"] h5, 
        [data-bs-theme="dark"] h6 {
            color: #f8fafc !important;
        }

        [data-bs-theme="dark"] .text-muted {
            color: #94a3b8 !important;
        }

        /* FORCE ALL TABLES AND TABLE HEADERS TO BE DARK */
        [data-bs-theme="dark"] .table,
        [data-bs-theme="dark"] table {
            color: #cbd5e1 !important;
            border-color: #334155 !important;
            --bs-table-bg: transparent !important;
            --bs-table-color: #cbd5e1 !important;
        }

        [data-bs-theme="dark"] .table > :not(caption) > * > * {
            background-color: #1e293b !important;
            color: #cbd5e1 !important;
            border-color: #334155 !important;
        }

        [data-bs-theme="dark"] .table th,
        [data-bs-theme="dark"] .table thead th,
        [data-bs-theme="dark"] table th,
        [data-bs-theme="dark"] table thead th,
        [data-bs-theme="dark"] .table-custom th {
            background-color: #0f172a !important;
            color: #f8fafc !important;
            border-color: #334155 !important;
        }

        [data-bs-theme="dark"] .table td,
        [data-bs-theme="dark"] table td,
        [data-bs-theme="dark"] .table-custom td {
            background-color: #1e293b !important;
            color: #cbd5e1 !important;
            border-color: #334155 !important;
        }

        [data-bs-theme="dark"] .table-striped > tbody > tr:nth-of-type(odd) > * {
            background-color: #162032 !important;
            color: #f8fafc !important;
        }

        [data-bs-theme="dark"] .table-hover > tbody > tr:hover > * {
            background-color: #273549 !important;
            color: #ffffff !important;
        }

        [data-bs-theme="dark"] .form-control,
        [data-bs-theme="dark"] .form-select,
        [data-bs-theme="dark"] .input-group-text {
            background-color: #0f172a !important;
            border-color: #334155 !important;
            color: #f8fafc !important;
        }

        [data-bs-theme="dark"] .badge.bg-light {
            background-color: #0f172a !important;
            color: #cbd5e1 !important;
            border-color: #334155 !important;
        }

        [data-bs-theme="dark"] .dropdown-menu {
            background-color: #1e293b !important;
            border-color: #334155 !important;
        }

        [data-bs-theme="dark"] .dropdown-item {
            color: #cbd5e1 !important;
        }

        [data-bs-theme="dark"] .dropdown-item:hover,
        [data-bs-theme="dark"] .dropdown-item.active {
            background-color: #2563eb !important;
            color: #ffffff !important;
        }

        /* Dark Theme Button Contrast Overrides */
        [data-bs-theme="dark"] .btn-outline-dark {
            color: #f8fafc !important;
            border-color: #64748b !important;
            background-color: rgba(255, 255, 255, 0.05) !important;
        }

        [data-bs-theme="dark"] .btn-outline-dark:hover {
            background-color: #334155 !important;
            color: #ffffff !important;
            border-color: #94a3b8 !important;
        }

        [data-bs-theme="dark"] .btn-dark {
            background-color: #334155 !important;
            border-color: #475569 !important;
            color: #f8fafc !important;
        }

        [data-bs-theme="dark"] .btn-dark:hover {
            background-color: #475569 !important;
            color: #ffffff !important;
            border-color: #64748b !important;
        }

        [data-bs-theme="dark"] .btn-outline-secondary {
            color: #cbd5e1 !important;
            border-color: #475569 !important;
        }

        [data-bs-theme="dark"] .btn-outline-secondary:hover {
            background-color: #334155 !important;
            color: #ffffff !important;
        }

        .sidebar {
            width: var(--sidebar-width);
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            background-color: var(--sidebar-bg);
            color: #94a3b8;
            z-index: 1045;
            display: flex;
            flex-direction: column;
        }

        .sidebar-brand {
            padding: 22px 18px;
            font-size: 1.15rem;
            font-weight: 700;
            color: #ffffff;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .sidebar-brand .brand-icon {
            width: 44px;
            height: 44px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 4px;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .sidebar-brand .brand-icon img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .sidebar-menu {
            padding: 20px 12px;
            flex-grow: 1;
        }

        .nav-label {
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            padding: 0 12px 8px;
            margin-top: 12px;
        }

        .sidebar-menu .nav-link {
            color: #94a3b8;
            padding: 12px 16px;
            border-radius: 12px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 4px;
            white-space: nowrap;
        }

        .sidebar-menu .nav-link:hover {
            color: #f8fafc;
            background-color: var(--sidebar-hover);
        }

        .sidebar-menu .nav-link.active {
            color: #ffffff;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.35);
        }

        .sidebar-footer {
            padding: 16px 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            background-color: rgba(0, 0, 0, 0.15);
        }

        .main-content {
            margin-left: var(--sidebar-width);
            padding: 30px;
        }

        .top-navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background: white;
            padding: 16px 24px;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .top-navbar-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .stat-card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            background: white;
        }

        .table-custom-card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            background: white;
            overflow: hidden;
        }

        /* Refined Table Layout & Density */
        .table-custom th {
            background-color: #f8fafc;
            color: #475569;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.72rem;
            letter-spacing: 0.03em;
            padding: 10px 14px;
            white-space: nowrap;
            vertical-align: middle;
            border-bottom: 1px solid #e2e8f0;
        }

        .table-custom td {
            padding: 9px 14px;
            vertical-align: middle;
            font-size: 0.84rem;
            border-bottom: 1px solid #f1f5f9;
        }

        .table-custom tbody tr {
            transition: background-color 0.15s ease;
        }

        .table-custom tbody tr:hover {
            background-color: #f8fafc !important;
        }

        [data-bs-theme="dark"] .table-custom tbody tr:hover {
            background-color: rgba(255, 255, 255, 0.03) !important;
        }

        .badge-cat {
            font-size: 0.75rem;
            padding: 4px 10px;
            border-radius: 6px;
            font-weight: 600;
        }

        .var-chip {
            cursor: pointer;
            user-select: none;
            transition: all 0.2s ease;
        }

        .var-chip:hover {
            transform: scale(1.05);
        }

        /* Modern Sortable Headers */
        .sortable-head {
            cursor: pointer;
            user-select: none;
            transition: all 0.2s ease;
        }

        .sortable-head:hover {
            background-color: #f1f5f9 !important;
            color: var(--primary-color) !important;
        }

        .sortable-head.active-sort {
            background-color: rgba(37, 99, 235, 0.05) !important;
            color: var(--primary-color) !important;
            font-weight: 700 !important;
        }

        [data-bs-theme="dark"] .sortable-head:hover {
            background-color: rgba(255, 255, 255, 0.04) !important;
            color: #60a5fa !important;
        }

        [data-bs-theme="dark"] .sortable-head.active-sort {
            background-color: rgba(96, 165, 250, 0.08) !important;
            color: #60a5fa !important;
        }

        .sortable-head .sort-icon {
            font-size: 0.72rem;
            transition: transform 0.2s ease, opacity 0.2s ease;
        }

        /* Modern Action Buttons */
        .btn-wa-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            padding: 5px 11px;
            font-size: 0.75rem;
            font-weight: 600;
            border-radius: 7px;
            white-space: nowrap;
            text-decoration: none;
            line-height: 1.25;
            transition: all 0.15s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid transparent;
        }

        .btn-wa-gateway {
            background: linear-gradient(135deg, #10b981, #059669);
            color: #ffffff !important;
            box-shadow: 0 1px 3px rgba(16, 185, 129, 0.2);
        }

        .btn-wa-gateway:hover {
            background: linear-gradient(135deg, #059669, #047857);
            transform: translateY(-1px);
            box-shadow: 0 3px 8px rgba(16, 185, 129, 0.35);
        }

        .btn-wa-direct {
            background-color: #ffffff;
            color: #059669 !important;
            border-color: #a7f3d0;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
        }

        .btn-wa-direct:hover {
            background-color: #ecfdf5;
            border-color: #34d399;
            color: #047857 !important;
            transform: translateY(-1px);
            box-shadow: 0 2px 6px rgba(16, 185, 129, 0.18);
        }

        [data-bs-theme="dark"] .btn-wa-direct {
            background-color: rgba(16, 185, 129, 0.1);
            color: #6ee7b7 !important;
            border-color: rgba(16, 185, 129, 0.25);
        }

        [data-bs-theme="dark"] .btn-wa-direct:hover {
            background-color: rgba(16, 185, 129, 0.2);
            color: #a7f3d0 !important;
            border-color: #10b981;
        }

        /* Compact & Sleek Badges */
        .badge-soft-kelas {
            background-color: #eff6ff;
            color: #2563eb;
            border: 1px solid #bfdbfe;
            font-size: 0.74rem;
            font-weight: 600;
            padding: 2.5px 8px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .badge-soft-kelas:hover {
            background-color: #dbeafe;
            color: #1d4ed8;
            border-color: #93c5fd;
            transform: translateY(-1px);
        }

        .badge-soft-angkatan {
            background-color: #f8fafc;
            color: #475569;
            border: 1px solid #e2e8f0;
            font-size: 0.74rem;
            font-weight: 600;
            padding: 2.5px 8px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .badge-soft-angkatan:hover {
            background-color: #f1f5f9;
            color: #0f172a;
            border-color: #cbd5e1;
            transform: translateY(-1px);
        }

        [data-bs-theme="dark"] .badge-soft-kelas {
            background-color: rgba(37, 99, 235, 0.12);
            color: #93c5fd;
            border-color: rgba(37, 99, 235, 0.3);
        }

        [data-bs-theme="dark"] .badge-soft-kelas:hover {
            background-color: rgba(37, 99, 235, 0.22);
            color: #bfdbfe;
        }

        [data-bs-theme="dark"] .badge-soft-angkatan {
            background-color: rgba(255, 255, 255, 0.04);
            color: #cbd5e1;
            border-color: rgba(255, 255, 255, 0.1);
        }

        [data-bs-theme="dark"] .badge-soft-angkatan:hover {
            background-color: rgba(255, 255, 255, 0.08);
            color: #f1f5f9;
        }

        /* Filter Control Toolbar */
        .filter-toolbar-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 8px 12px;
        }

        [data-bs-theme="dark"] .filter-toolbar-box {
            background-color: #162032;
            border-color: #334155;
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(2px);
            z-index: 1040;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .sidebar-overlay.show {
            display: block;
            opacity: 1;
        }

        /* Fix sticky table headers bleeding through sidebar drawer */
        thead.sticky-top,
        .sticky-top {
            z-index: 10 !important;
        }

        @media (max-width: 991.98px) {
            .sidebar {
                margin-left: calc(-1 * var(--sidebar-width));
                transition: margin-left 0.3s ease;
                box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
            }
            .sidebar.show {
                margin-left: 0;
            }
            .main-content {
                margin-left: 0;
                padding: 16px 12px;
            }
            .top-navbar {
                flex-direction: column;
                align-items: stretch !important;
                gap: 12px;
                padding: 14px 16px;
            }
            .top-navbar-actions {
                display: flex;
                flex-wrap: wrap;
                gap: 8px;
                justify-content: flex-end;
            }
            .stat-card {
                margin-bottom: 12px;
            }
            .table-custom-card {
                padding: 16px !important;
            }
            .table-custom th, .table-custom td {
                padding: 10px 12px;
                font-size: 0.875rem;
            }
            .badge-cat, .badge {
                white-space: nowrap;
            }
            .cell-kelas {
                white-space: nowrap;
            }
        }

        @media (max-width: 576px) {
            .top-navbar-actions {
                justify-content: flex-start;
                gap: 6px;
                width: 100%;
            }
            .top-navbar-actions > .btn,
            .top-navbar-actions > .dropdown {
                flex: 1 1 auto;
            }
            .top-navbar-actions > .dropdown > .btn {
                width: 100%;
                justify-content: center;
            }
            .fs-5-mobile {
                font-size: 1.15rem !important;
            }
        }

        /* Guidebook & Print Styles */
        .guide-nav-tabs-wrapper {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
        }
        .guide-nav-pill {
            height: 38px;
            padding: 0 14px;
            font-size: 0.8125rem;
            font-weight: 600;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            border-radius: 50rem !important;
            border: 1px solid rgba(37, 99, 235, 0.18);
            background-color: #f8fafc;
            color: #334155;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
            flex-shrink: 0;
            line-height: 1;
        }
        [data-bs-theme="dark"] .guide-nav-pill {
            background-color: #1e293b;
            color: #cbd5e1;
            border-color: #334155;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
        }
        .guide-nav-pill:hover {
            background-color: #f1f5f9;
            color: #1d4ed8;
            border-color: rgba(37, 99, 235, 0.35);
            transform: translateY(-1px);
        }
        [data-bs-theme="dark"] .guide-nav-pill:hover {
            background-color: #334155;
            color: #93c5fd;
        }
        .guide-nav-pill.active {
            background: linear-gradient(135deg, #2563eb, #1d4ed8) !important;
            color: #ffffff !important;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.35) !important;
            border-color: transparent !important;
            transform: translateY(-1px);
        }
        .guide-nav-pill.active i {
            color: #ffffff !important;
        }
        .guide-card-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            flex-shrink: 0;
        }
        .guide-step-num {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #2563eb;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.9rem;
            flex-shrink: 0;
        }

        @media print {
            .sidebar, .top-navbar, .sidebar-overlay, .no-print, .dropdown, .theme-toggle-btn, .btn, footer, .sidebar-footer {
                display: none !important;
            }
            .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }
            body {
                background-color: #ffffff !important;
                color: #000000 !important;
            }
            .table-custom-card, .card {
                box-shadow: none !important;
                border: 1px solid #ccc !important;
                break-inside: avoid;
            }
            .tab-pane {
                display: block !important;
                opacity: 1 !important;
                margin-bottom: 30px;
            }
            .guide-print-header {
                display: block !important;
                border-bottom: 2px solid #2563eb;
                padding-bottom: 12px;
                margin-bottom: 24px;
            }
        }
        .guide-print-header {
            display: none;
        }
    </style>
</head>
<body>

<!-- Backdrop Overlay untuk Mobile Sidebar -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon">
            <img src="assets/img/logo.png" alt="Logo SMA Negeri 1 Slawi">
        </div>
        <div>
            <div class="lh-1 fw-bold text-white fs-6 text-nowrap">SMA Negeri 1 Slawi</div>
            <small class="text-white-50 fs-7 font-monospace">Tracer Study</small>
        </div>
    </div>

    <div class="sidebar-menu">
        <div class="nav-label"><?= __('menu_main') ?></div>
        <a href="admin.php?tab=dashboard" class="nav-link <?= $activeTab === 'dashboard' ? 'active' : '' ?>">
            <i class="bi bi-grid-1x2-fill"></i><span><?= __('tab_dashboard') ?></span>
        </a>
        <a href="admin.php?tab=rekapan" class="nav-link <?= $activeTab === 'rekapan' ? 'active' : '' ?>">
            <i class="bi bi-table"></i><span><?= __('tab_rekapan') ?></span>
        </a>
        <a href="admin.php?tab=data_siswa" class="nav-link <?= $activeTab === 'data_siswa' ? 'active' : '' ?>">
            <i class="bi bi-person-lines-fill"></i><span><?= __('tab_data_siswa') ?></span>
        </a>
        <a href="admin.php?tab=univ_jurusan" class="nav-link <?= $activeTab === 'univ_jurusan' ? 'active' : '' ?>">
            <i class="bi bi-building-add"></i><span><?= __('tab_univ_jurusan') ?></span>
        </a>
        <a href="admin.php?tab=wa_followup" class="nav-link <?= $activeTab === 'wa_followup' ? 'active' : '' ?>">
            <i class="bi bi-whatsapp"></i><span><?= __('tab_wa_followup') ?></span>
        </a>
        <a href="admin.php?tab=panduan" class="nav-link <?= $activeTab === 'panduan' ? 'active' : '' ?>">
            <i class="bi bi-journal-bookmark-fill"></i><span><?= __('tab_panduan') ?></span>
        </a>

        <?php if ($isKoordinator): ?>
            <div class="nav-label"><?= __('nav_access') ?></div>
            <a href="admin.php?tab=kelola_admin" class="nav-link <?= $activeTab === 'kelola_admin' ? 'active' : '' ?>">
                <i class="bi bi-people-fill"></i><span><?= __('tab_kelola_admin') ?></span>
            </a>
            <a href="actions/backup_db.php" class="nav-link text-warning">
                <i class="bi bi-database-fill-down"></i><span><?= __('tab_backup') ?></span>
            </a>
        <?php endif; ?>
    </div>

    <div class="sidebar-footer">
        <div class="mb-2 pb-2 border-bottom border-secondary border-opacity-25 d-flex align-items-center justify-content-between gap-2 d-lg-none">
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-light dropdown-toggle d-flex align-items-center gap-1 rounded-pill px-2 py-1" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.75rem;">
                    <i class="bi bi-translate"></i>
                    <span><?= strtoupper($current_lang) ?></span>
                </button>
                <ul class="dropdown-menu shadow border-0" style="z-index: 1060;">
                    <li><a class="dropdown-item d-flex align-items-center justify-content-between <?= $current_lang === 'id' ? 'active' : '' ?>" href="javascript:void(0);" data-set-lang="id"><span>Bahasa Indonesia (ID)</span> <?= $current_lang === 'id' ? '<i class="bi bi-check-lg ms-2"></i>' : '' ?></a></li>
                    <li><a class="dropdown-item d-flex align-items-center justify-content-between <?= $current_lang === 'en' ? 'active' : '' ?>" href="javascript:void(0);" data-set-lang="en"><span>English (EN)</span> <?= $current_lang === 'en' ? '<i class="bi bi-check-lg ms-2"></i>' : '' ?></a></li>
                </ul>
            </div>
            <button class="btn btn-sm btn-outline-light rounded-pill px-2 py-1 d-flex align-items-center gap-1 theme-toggle-btn" type="button" title="Toggle Light / Dark Mode" style="font-size: 0.75rem;">
                <i class="bi <?= $current_theme === 'dark' ? 'bi-moon-stars-fill text-warning' : 'bi-sun-fill text-warning' ?> theme-icon"></i>
                <span class="theme-text" data-light-label="<?= __('theme_light') ?>" data-dark-label="<?= __('theme_dark') ?>"><?= $current_theme === 'dark' ? __('theme_dark') : __('theme_light') ?></span>
            </button>
        </div>
        <div class="d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2 overflow-hidden me-2" data-bs-toggle="modal" data-bs-target="#modalEditProfile" title="Klik untuk edit profil" style="cursor: pointer;">
                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:36px; height:36px;">
                    <i class="bi bi-person-fill"></i>
                </div>
                <div class="lh-sm text-truncate">
                    <div class="fw-bold text-white small text-truncate"><?= htmlspecialchars($userNama); ?></div>
                    <small class="text-white-50 text-truncate d-block" style="font-size: 11px;">
                        <?= $isKoordinator ? __('role_koordinator') : __('role_admin'); ?>
                    </small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                <button type="button" class="btn btn-outline-light btn-sm rounded-circle p-2" title="Edit Profil Saya" data-bs-toggle="modal" data-bs-target="#modalEditProfile">
                    <i class="bi bi-gear-fill"></i>
                </button>
                <button type="button" class="btn btn-outline-light btn-sm rounded-circle p-2" title="Logout" onclick="confirmLogout()">
                    <i class="bi bi-box-arrow-right"></i>
                </button>
            </div>
        </div>
    </div>
</aside>

<main class="main-content">

    <div class="top-navbar">
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-light d-lg-none shadow-sm border" type="button" onclick="toggleSidebar()">
                <i class="bi bi-list fs-5"></i>
            </button>
            <div>
                <h4 class="fw-bold mb-0 fs-5-mobile">
                    <?php
                    if ($activeTab === 'rekapan') echo __('title_rekapan');
                    elseif ($activeTab === 'data_siswa') echo __('title_data_siswa');
                    elseif ($activeTab === 'univ_jurusan') echo __('title_univ_jurusan');
                    elseif ($activeTab === 'wa_followup') echo __('title_wa_followup');
                    elseif ($activeTab === 'panduan') echo __('title_panduan');
                    elseif ($activeTab === 'kelola_admin') echo __('title_kelola_admin');
                    else echo __('title_dashboard');
                    ?>
                </h4>
                <small class="text-muted d-none d-sm-block"><?= __('admin_sub_title') ?></small>
            </div>
        </div>
        <div class="top-navbar-actions">
            <!-- Shortcut Button to Guidebook -->
            <a href="admin.php?tab=panduan" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold shadow-sm d-none d-md-flex align-items-center gap-1 <?= $activeTab === 'panduan' ? 'active text-white' : '' ?>" title="Buka Buku Panduan & SOP Teknis">
                <i class="bi bi-book-half"></i>
                <span><?= __('tab_panduan') ?></span>
            </a>

            <!-- Language Selector Dropdown -->
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-secondary dropdown-toggle d-flex align-items-center gap-1 rounded-pill px-3 fw-semibold shadow-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-translate"></i>
                    <span><?= strtoupper($current_lang) ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="z-index: 1060;">
                    <li><a class="dropdown-item d-flex align-items-center justify-content-between <?= $current_lang === 'id' ? 'active' : '' ?>" href="javascript:void(0);" data-set-lang="id"><span>Bahasa Indonesia (ID)</span> <?= $current_lang === 'id' ? '<i class="bi bi-check-lg ms-2"></i>' : '' ?></a></li>
                    <li><a class="dropdown-item d-flex align-items-center justify-content-between <?= $current_lang === 'en' ? 'active' : '' ?>" href="javascript:void(0);" data-set-lang="en"><span>English (EN)</span> <?= $current_lang === 'en' ? '<i class="bi bi-check-lg ms-2"></i>' : '' ?></a></li>
                </ul>
            </div>
            <!-- Theme Toggle Button -->
            <button class="btn btn-sm btn-outline-secondary rounded-pill px-3 d-flex align-items-center gap-1 fw-semibold shadow-sm theme-toggle-btn" id="theme-toggle-btn" type="button" title="Toggle Light / Dark Mode">
                <i class="bi <?= $current_theme === 'dark' ? 'bi-moon-stars-fill text-warning' : 'bi-sun-fill text-warning' ?> theme-icon" id="theme-icon"></i>
                <span id="theme-text" class="theme-text d-none d-sm-inline" data-light-label="<?= __('theme_light') ?>" data-dark-label="<?= __('theme_dark') ?>"><?= $current_theme === 'dark' ? __('theme_dark') : __('theme_light') ?></span>
            </button>
            <?php if ($isKoordinator): ?>
                <a href="actions/backup_db.php" class="btn btn-outline-dark rounded-pill px-3 btn-sm fw-semibold" title="Download Cadangan Database">
                    <i class="bi bi-download me-1"></i> <span class="d-none d-sm-inline"><?= __('backup_sql') ?></span><span class="d-inline d-sm-none">Backup</span>
                </a>
            <?php endif; ?>
            <a href="index.php" target="_blank" class="btn btn-outline-primary rounded-pill px-3 btn-sm fw-semibold">
                <i class="bi bi-box-arrow-up-right me-1"></i> <span class="d-none d-sm-inline"><?= __('open_form') ?></span><span class="d-inline d-sm-none">Form</span>
            </a>
            <button type="button" class="btn btn-danger rounded-pill px-3 btn-sm fw-semibold" onclick="confirmLogout()">
                <i class="bi bi-power me-1"></i> <?= __('logout') ?>
            </button>
        </div>
    </div>

    <!-- TAB 1: DASHBOARD -->
    <?php if ($activeTab === 'dashboard'): ?>
        <div class="row g-3 mb-4">
            <div class="col-md-6 col-lg-3">
                <div class="card stat-card p-3">
                    <span class="text-muted small fw-semibold"><?= __('stat_total_alumni') ?></span>
                    <h3 class="fw-bold mb-0 text-dark"><?= number_format($stat_total_siswa); ?></h3>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card stat-card p-3">
                    <span class="text-muted small fw-semibold"><?= __('stat_sudah_isi') ?></span>
                    <h3 class="fw-bold mb-0 text-success"><?= number_format($stat_sudah_isi); ?></h3>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card stat-card p-3">
                    <span class="text-muted small fw-semibold"><?= __('stat_belum_isi') ?></span>
                    <h3 class="fw-bold mb-0 text-danger"><?= number_format($stat_belum_isi); ?></h3>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card stat-card p-3">
                    <span class="text-muted small fw-semibold"><?= __('stat_persentase') ?></span>
                    <h3 class="fw-bold mb-0 text-primary"><?= $persen_sudah ?>%</h3>
                </div>
            </div>
        </div>

        <!-- GRAFIK INTERAKTIF CHART.JS -->
        <div class="row g-4 mb-4">
            <div class="col-lg-5">
                <div class="card table-custom-card p-4 h-100">
                    <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-pie-chart-fill text-primary me-2"></i> <?= __('chart_kategori_title') ?></h6>
                    <div style="height: 320px; position: relative;">
                        <canvas id="chartDonutKat"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card table-custom-card p-4 h-100">
                    <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-bar-chart-line-fill text-success me-2"></i> <?= __('chart_kelas_title') ?></h6>
                    <div style="height: 320px; position: relative;">
                        <canvas id="chartBarKelas"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="card table-custom-card mb-4 p-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-grid-fill text-primary me-2"></i> <?= __('rincian_kategori_title') ?></h5>
            <div class="row g-3">
                <div class="col-md-4"><div class="p-3 border rounded-3 bg-light"><small class="text-muted d-block fw-semibold">🏫 <?= __('kat_dn_short') ?></small><h4 class="fw-bold mb-0 text-primary"><?= number_format($kat_counts['Kampus DN']); ?></h4></div></div>
                <div class="col-md-4"><div class="p-3 border rounded-3 bg-light"><small class="text-muted d-block fw-semibold">✈️ <?= __('kat_ln_short') ?></small><h4 class="fw-bold mb-0 text-info"><?= number_format($kat_counts['Kampus LN']); ?></h4></div></div>
                <div class="col-md-4"><div class="p-3 border rounded-3 bg-light"><small class="text-muted d-block fw-semibold">⏳ <?= __('kat_sel_dn_short') ?></small><h4 class="fw-bold mb-0 text-warning"><?= number_format($kat_counts['Seleksi DN']); ?></h4></div></div>
                <div class="col-md-4"><div class="p-3 border rounded-3 bg-light"><small class="text-muted d-block fw-semibold">🌐 <?= __('kat_sel_ln_short') ?></small><h4 class="fw-bold mb-0" style="color: #6366f1;"><?= number_format($kat_counts['Seleksi LN']); ?></h4></div></div>
                <div class="col-md-4"><div class="p-3 border rounded-3 bg-light"><small class="text-muted d-block fw-semibold">💼 <?= __('kat_bekerja_short') ?></small><h4 class="fw-bold mb-0 text-secondary"><?= number_format($kat_counts['Bekerja']); ?></h4></div></div>
                <div class="col-md-4"><div class="p-3 border rounded-3 bg-light"><small class="text-muted d-block fw-semibold">🕌 <?= __('kat_pondok_short') ?></small><h4 class="fw-bold mb-0 text-success"><?= number_format($kat_counts['Pondok']); ?></h4></div></div>
                <div class="col-md-4"><div class="p-3 border rounded-3 bg-light"><small class="text-muted d-block fw-semibold">⏸️ <?= __('kat_gapyear_short') ?></small><h4 class="fw-bold mb-0 text-dark"><?= number_format($kat_counts['Gapyear']); ?></h4></div></div>
            </div>
        </div>
    <?php endif; ?>

    <!-- TAB 2: REKAPAN & EKSPOR -->
    <?php if ($activeTab === 'rekapan'): ?>
        <div class="card table-custom-card p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <div>
                    <h5 class="fw-bold mb-1"><?= __('title_rekapan_sub') ?></h5>
                    <span class="text-muted small"><?= __('desc_rekapan_sub') ?></span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="actions/export.php" class="btn btn-success btn-sm px-3 rounded-pill fw-semibold">
                        <i class="bi bi-file-earmark-excel me-1"></i> <?= __('export_excel') ?>
                    </a>
                </div>
            </div>

            <!-- FILTER LANJUTAN DROPDOWN -->
            <div class="filter-toolbar-box mb-3">
                <div class="row g-2 align-items-center">
                    <div class="col-md-6 col-lg-2">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-mortarboard"></i></span>
                            <select id="filterKelas" class="form-select form-select-sm border-start-0 ps-0" onchange="applyRekapanFilter()">
                                <option value=""><?= __('all_class') ?></option>
                                <?php foreach ($daftar_kelas as $k): ?>
                                    <option value="<?= htmlspecialchars($k); ?>"><?= htmlspecialchars($k); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-tag"></i></span>
                            <select id="filterKategori" class="form-select form-select-sm border-start-0 ps-0" onchange="applyRekapanFilter()">
                                <option value=""><?= __('all_status') ?></option>
                                <option value="Kampus di dalam negeri">🏫 <?= __('kat_dn_short') ?></option>
                                <option value="Kampus di luar negeri">✈️ <?= __('kat_ln_short') ?></option>
                                <option value="Seleksi">⏳ <?= __('kat_sel_dn_short') ?></option>
                                <option value="Bekerja">💼 <?= __('kat_bekerja_short') ?></option>
                                <option value="Pondok">🕌 <?= __('kat_pondok_short') ?></option>
                                <option value="Gapyear">⏸️ <?= __('kat_gapyear_short') ?></option>
                                <option value="Belum Mengisi">❌ <?= __('stat_belum_isi') ?></option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-2">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-calendar-event"></i></span>
                            <select id="filterTahun" class="form-select form-select-sm border-start-0 ps-0" onchange="applyRekapanFilter()">
                                <option value=""><?= __('all_years') ?></option>
                                <?php foreach ($daftar_angkatan as $t): ?>
                                    <option value="<?= htmlspecialchars($t); ?>"><?= htmlspecialchars($t); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-sort-down"></i></span>
                            <select id="sortBy" class="form-select form-select-sm border-start-0 ps-0" onchange="applyRekapanFilter()">
                                <option value="no-asc">🔢 No (1 ➔ 9)</option>
                                <option value="no-desc">🔢 No (9 ➔ 1)</option>
                                <option value="nama-asc" selected>🔤 <?= __('sort_name_asc') ?></option>
                                <option value="nama-desc">🔤 <?= __('sort_name_desc') ?></option>
                                <option value="nisn-asc">💳 NISN (1 ➔ 9)</option>
                                <option value="nisn-desc">💳 NISN (9 ➔ 1)</option>
                                <option value="kelas-asc">🏫 <?= __('table_kelas') ?> (A ➔ Z)</option>
                                <option value="kelas-desc">🏫 <?= __('table_kelas') ?> (Z ➔ A)</option>
                                <option value="tahun-desc">📅 <?= __('table_tahun') ?> (<?= __('sort_waktu_desc') ?>)</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-12 col-lg-2">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-search"></i></span>
                            <input type="text" id="searchInput" class="form-control form-control-sm border-start-0 ps-0" placeholder="<?= __('search') ?>" onkeyup="applyRekapanFilter()">
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-custom align-middle mb-0" id="alumniTable">
                    <thead>
                        <tr>
                            <th class="text-center sortable-head" style="width: 45px;" data-sort-key="no" title="No">
                                No <i class="bi bi-arrow-down-up opacity-50 sort-icon"></i>
                            </th>
                            <th class="sortable-head active-sort" data-sort-key="nama">
                                <?= __('table_nama') ?> <i class="bi bi-sort-alpha-down sort-icon"></i>
                            </th>
                            <th class="sortable-head" style="width: 105px;" data-sort-key="nisn">
                                <?= __('table_nisn') ?> <i class="bi bi-arrow-down-up opacity-50 sort-icon"></i>
                            </th>
                            <th class="text-center sortable-head" style="width: 85px;" data-sort-key="kelas">
                                <?= __('table_kelas') ?> <i class="bi bi-arrow-down-up opacity-50 sort-icon"></i>
                            </th>
                            <th class="text-center sortable-head" style="width: 85px;" data-sort-key="tahun">
                                <?= __('table_tahun') ?> <i class="bi bi-arrow-down-up opacity-50 sort-icon"></i>
                            </th>
                            <th class="text-center sortable-head" style="width: 140px;" data-sort-key="kat">
                                <?= __('table_kategori') ?> <i class="bi bi-arrow-down-up opacity-50 sort-icon"></i>
                            </th>
                            <th class="sortable-head" style="min-width: 140px;" data-sort-key="lokasi">
                                <?= __('table_lokasi') ?> <i class="bi bi-arrow-down-up opacity-50 sort-icon"></i>
                            </th>
                            <th class="sortable-head" style="min-width: 140px;" data-sort-key="prodi">
                                <?= __('table_prodi') ?> <i class="bi bi-arrow-down-up opacity-50 sort-icon"></i>
                            </th>
                            <th class="text-center" style="width: 80px;"><?= __('action') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        $query = "SELECT s.nama, s.nisn, s.kelas, s.angkatan, s.status_isi, a.*, u.nama_univ 
                                  FROM siswa s 
                                  LEFT JOIN alumni_tracker a ON s.id = a.siswa_id 
                                  LEFT JOIN universitas u ON a.universitas_id = u.id
                                  ORDER BY s.nama ASC";
                        $result = $conn->query($query);
                        $modals_html = '';

                        if ($result && $result->num_rows > 0) {
                            while($row = $result->fetch_assoc()) {
                                $kat = $row['kategori'] ?? 'Belum Mengisi';
                                $badgeClass = 'bg-secondary bg-opacity-10 text-secondary';
                                
                                if ($kat === 'Sudah diterima kampus di dalam negeri') $badgeClass = 'bg-primary bg-opacity-10 text-primary';
                                elseif ($kat === 'Sudah diterima kampus di luar negeri') $badgeClass = 'bg-info bg-opacity-10 text-info';
                                elseif ($kat === 'Sedang proses seleksi di kampus dalam negeri') $badgeClass = 'bg-warning bg-opacity-10 text-warning';
                                elseif ($kat === 'Sedang proses seleksi di kampus luar negeri') $badgeClass = 'bg-primary bg-opacity-10 text-indigo';
                                elseif ($kat === 'Bekerja') $badgeClass = 'bg-dark bg-opacity-10 text-dark';
                                elseif ($kat === 'Belajar di Pondok') $badgeClass = 'bg-success bg-opacity-10 text-success';
                                elseif ($kat === 'Gapyear') $badgeClass = 'bg-danger bg-opacity-10 text-danger';

                                $lokasi = $row['nama_univ'] ?: ($row['nama_kampus_text'] ?: ($row['nama_kantor'] ?: '-'));
                                $prodi  = $row['jurusan'] ?: ($row['bidang_pekerjaan'] ?: ($row['pendidikan_diikuti'] ?: '-'));
                                $tahunLulusVal = $row['tahun_lulus'] ?: ($row['angkatan'] ?: '');

                                $rowNo = $no++;
                                echo "<tr data-no='".$rowNo."' data-nama='".htmlspecialchars($row['nama'] ?? '', ENT_QUOTES)."' data-nisn='".htmlspecialchars($row['nisn'] ?? '', ENT_QUOTES)."' data-kelas='".htmlspecialchars($row['kelas'] ?: '', ENT_QUOTES)."' data-tahun='".htmlspecialchars($tahunLulusVal ?: '', ENT_QUOTES)."' data-kat='".htmlspecialchars($kat ?: '', ENT_QUOTES)."' data-lokasi='".htmlspecialchars($lokasi ?: '', ENT_QUOTES)."' data-prodi='".htmlspecialchars($prodi ?: '', ENT_QUOTES)."'>";
                                echo "<td class='text-center fw-semibold text-muted cell-no'>".$rowNo."</td>";
                                echo "<td><span class='fw-bold text-dark d-block'>".htmlspecialchars($row['nama'] ?? '')."</span></td>";
                                echo "<td><span class='font-monospace text-secondary small'>".htmlspecialchars($row['nisn'] ?: '-')."</span></td>";
                                echo "<td class='text-center'><span class='badge-soft-kelas cell-kelas'>".htmlspecialchars($row['kelas'] ?: '-')."</span></td>";
                                echo "<td class='text-center'><span class='badge-soft-angkatan cell-tahun'>".htmlspecialchars($tahunLulusVal ?: '-')."</span></td>";
                                echo "<td class='text-center'><span class='badge badge-cat ".$badgeClass." cell-kat'>".htmlspecialchars(translate_kat($kat))."</span></td>";
                                echo "<td><span class='small text-dark'>".htmlspecialchars($lokasi ?: '-')."</span></td>";
                                echo "<td><span class='small text-muted'>".htmlspecialchars($prodi ?: '-')."</span></td>";
                                echo "<td class='text-center'>";
                                if ($row['status_isi'] === 'Sudah') {
                                    echo "<div class='d-inline-flex align-items-center gap-1'>";
                                    echo "<button class='btn btn-outline-primary btn-sm rounded-2 px-2 py-1' title='".__('table_detail')."' data-bs-toggle='modal' data-bs-target='#modalDetail".$row['id']."'><i class='bi bi-pencil-square'></i></button>";
                                    
                                    $resetUrl = "actions/reset_siswa.php?id=".$row['siswa_id'];
                                    $namaSiswaEsc = addslashes(htmlspecialchars($row['nama']));
                                    echo "<button class='btn btn-outline-warning btn-sm rounded-2 px-2 py-1' title='".__('reset_status')."' onclick='confirmReset(\"$resetUrl\", \"$namaSiswaEsc\")'><i class='bi bi-arrow-counterclockwise'></i></button>";
                                    echo "</div>";
                                } else {
                                    echo "<span class='text-muted small'>-</span>";
                                }
                                echo "</td>";
                                echo "</tr>";

                                if ($row['status_isi'] === 'Sudah') {
                                    ob_start();
                                    ?>
                                    <!-- MODAL DETAIL & EDIT RESPONSE ALUMNI -->
                                    <div class="modal fade" id="modalDetail<?= $row['id']; ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered modal-lg">
                                            <div class="modal-content rounded-4 border-0 shadow">
                                                <div class="modal-header bg-light">
                                                    <h5 class="modal-header-title fw-bold mb-0"><?= __('modal_edit_alumni_title') ?> <?= htmlspecialchars($row['nama']); ?></h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <form action="actions/edit_alumni.php" method="POST">
                                                    <input type="hidden" name="tracker_id" value="<?= $row['id']; ?>">
                                                    <input type="hidden" name="siswa_id" value="<?= $row['siswa_id']; ?>">
                                                    
                                                    <div class="modal-body p-4">
                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold small text-uppercase"><?= __('label_kategori_status') ?></label>
                                                            <select name="kategori" class="form-select fw-bold">
                                                                <option value="Sudah diterima kampus di dalam negeri" <?= $row['kategori'] === 'Sudah diterima kampus di dalam negeri' ? 'selected' : ''; ?>><?= __('kat_dn') ?></option>
                                                                <option value="Sudah diterima kampus di luar negeri" <?= $row['kategori'] === 'Sudah diterima kampus di luar negeri' ? 'selected' : ''; ?>><?= __('kat_ln') ?></option>
                                                                <option value="Sedang proses seleksi di kampus dalam negeri" <?= $row['kategori'] === 'Sedang proses seleksi di kampus dalam negeri' ? 'selected' : ''; ?>><?= __('kat_sel_dn') ?></option>
                                                                <option value="Sedang proses seleksi di kampus luar negeri" <?= $row['kategori'] === 'Sedang proses seleksi di kampus luar negeri' ? 'selected' : ''; ?>><?= __('kat_sel_ln') ?></option>
                                                                <option value="Bekerja" <?= $row['kategori'] === 'Bekerja' ? 'selected' : ''; ?>><?= __('kat_bekerja') ?></option>
                                                                <option value="Belajar di Pondok" <?= $row['kategori'] === 'Belajar di Pondok' ? 'selected' : ''; ?>><?= __('kat_pondok') ?></option>
                                                                <option value="Gapyear" <?= $row['kategori'] === 'Gapyear' ? 'selected' : ''; ?>><?= __('kat_gapyear') ?></option>
                                                            </select>
                                                        </div>

                                                        <div class="row g-3 border-top pt-3">
                                                            <div class="col-md-4"><small class="text-muted d-block"><?= __('table_nisn') ?></small><strong><?= htmlspecialchars($row['nisn']); ?></strong></div>
                                                            <div class="col-md-4"><small class="text-muted d-block"><?= __('table_kelas') ?></small><strong><?= htmlspecialchars($row['kelas'] ?: '-'); ?></strong></div>
                                                            <div class="col-md-4"><small class="text-muted d-block"><?= __('table_tahun') ?></small><strong><?= htmlspecialchars($row['tahun_lulus']); ?></strong></div>

                                                            <div class="col-md-6">
                                                                <label class="form-label fw-semibold small"><?= __('label_univ_dn') ?></label>
                                                                <select name="universitas_id" class="form-select">
                                                                    <option value=""><?= __('select_univ') ?></option>
                                                                    <?php
                                                                    $q_u_select = $conn->query("SELECT * FROM universitas ORDER BY nama_univ ASC");
                                                                    while($u_item = $q_u_select->fetch_assoc()) {
                                                                        $sel = ($row['universitas_id'] == $u_item['id']) ? 'selected' : '';
                                                                        echo "<option value='".$u_item['id']."' $sel>".htmlspecialchars($u_item['nama_univ'])."</option>";
                                                                    }
                                                                    ?>
                                                                </select>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <label class="form-label fw-semibold small"><?= __('label_kampus_ln_text') ?></label>
                                                                <input type="text" name="nama_kampus_text" class="form-control" value="<?= htmlspecialchars($row['nama_kampus_text'] ?? ''); ?>">
                                                            </div>

                                                            <div class="col-md-6">
                                                                <label class="form-label fw-semibold small"><?= __('label_jurusan_name') ?></label>
                                                                <input type="text" name="jurusan" class="form-control" value="<?= htmlspecialchars($row['jurusan'] ?? ''); ?>">
                                                            </div>

                                                            <div class="col-md-3">
                                                                <label class="form-label fw-semibold small"><?= __('jenjang_label') ?></label>
                                                                <input type="text" name="jenjang" class="form-control" value="<?= htmlspecialchars($row['jenjang'] ?? ''); ?>">
                                                            </div>
                                                            <div class="col-md-3">
                                                                <label class="form-label fw-semibold small"><?= __('jalur_label') ?></label>
                                                                <input type="text" name="jalur_masuk" class="form-control" value="<?= htmlspecialchars($row['jalur_masuk'] ?? ''); ?>">
                                                            </div>

                                                            <div class="col-md-6">
                                                                <label class="form-label fw-semibold small"><?= __('label_nama_kantor') ?></label>
                                                                <input type="text" name="nama_kantor" class="form-control" value="<?= htmlspecialchars($row['nama_kantor'] ?? ''); ?>">
                                                            </div>
                                                            <div class="col-md-6">
                                                                <label class="form-label fw-semibold small"><?= __('label_bidang_pekerjaan') ?></label>
                                                                <input type="text" name="bidang_pekerjaan" class="form-control" value="<?= htmlspecialchars($row['bidang_pekerjaan'] ?? ''); ?>">
                                                            </div>

                                                            <div class="col-md-6">
                                                                <label class="form-label fw-semibold small"><?= __('input_country') ?></label>
                                                                <input type="text" name="negara" class="form-control" value="<?= htmlspecialchars($row['negara'] ?? ''); ?>">
                                                            </div>
                                                            <div class="col-md-6">
                                                                <label class="form-label fw-semibold small"><?= __('label_kota') ?></label>
                                                                <input type="text" name="kota" class="form-control" value="<?= htmlspecialchars($row['kota'] ?? ''); ?>">
                                                            </div>

                                                            <div class="col-md-12">
                                                                <label class="form-label fw-semibold small"><?= __('label_kegiatan_harian') ?></label>
                                                                <textarea name="kegiatan_harian" class="form-control" rows="2"><?= htmlspecialchars($row['kegiatan_harian'] ?? ''); ?></textarea>
                                                            </div>
                                                            <div class="col-md-12">
                                                                <label class="form-label fw-semibold small"><?= __('label_rencana_gapyear') ?></label>
                                                                <textarea name="rencana_gapyear" class="form-control" rows="2"><?= htmlspecialchars($row['rencana_gapyear'] ?? ''); ?></textarea>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer bg-light">
                                                        <button type="button" class="btn btn-secondary rounded-pill px-3" data-bs-dismiss="modal"><?= __('close') ?></button>
                                                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold"><i class="bi bi-save me-1"></i> <?= __('save') ?></button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    <?php
                                    $modals_html .= ob_get_clean();
                                }
                            }
                        }
                        ?>
                    </tbody>
                </table>
                <?= $modals_html; ?>
            </div>
            <!-- Pagination Controls for Rekapan Table -->
            <div id="alumniTablePag" class="d-flex flex-wrap justify-content-between align-items-center mt-3 gap-2"></div>
        </div>
    <?php endif; ?>

    <!-- TAB 3: MASTER DATA SISWA -->
    <?php if ($activeTab === 'data_siswa'): ?>
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card table-custom-card p-4 h-100">
                    <h5 class="fw-bold mb-2"><i class="bi bi-person-plus-fill text-primary me-2"></i><?= __('title_tambah_siswa') ?></h5>
                    <p class="text-muted small mb-3"><?= __('sub_pilih_cara') ?></p>
                    
                    <ul class="nav nav-pills mb-3 border-bottom pb-2">
                        <li class="nav-item">
                            <button class="nav-link active fw-semibold" data-bs-toggle="pill" data-bs-target="#pills-single"><?= __('tab_single') ?></button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link fw-semibold" data-bs-toggle="pill" data-bs-target="#pills-excel"><?= __('tab_excel') ?></button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link fw-semibold" data-bs-toggle="pill" data-bs-target="#pills-upload"><?= __('tab_upload') ?></button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- OPSI 1: FORM INPUT SINGLE SISWA (URUTAN 1) -->
                        <div class="tab-pane fade show active" id="pills-single">
                            <form action="actions/kelola_siswa.php" method="POST">
                                <input type="hidden" name="action" value="tambah_single">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small"><?= __('label_nama_lengkap') ?></label>
                                    <input type="text" name="nama" class="form-control" placeholder="<?= __('placeholder_nama') ?>" required>
                                </div>
                                <div class="row g-2 mb-3">
                                    <div class="col-4">
                                        <label class="form-label fw-semibold small"><?= __('table_nisn') ?></label>
                                        <input type="text" name="nisn" class="form-control" placeholder="0011223344">
                                    </div>
                                    <div class="col-4">
                                        <label class="form-label fw-semibold small"><?= __('table_kelas') ?></label>
                                        <input type="text" name="kelas" class="form-control" placeholder="XII.1">
                                    </div>
                                    <div class="col-4">
                                        <label class="form-label fw-semibold small"><?= __('label_angkatan') ?></label>
                                        <input type="text" name="angkatan" class="form-control" placeholder="<?= __('placeholder_angkatan') ?>">
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-semibold small"><?= __('table_nohp') ?></label>
                                    <input type="text" name="no_hp" class="form-control" placeholder="081234567890">
                                </div>
                                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold rounded-3">
                                    <i class="bi bi-plus-circle me-1"></i> <?= __('btn_simpan_siswa') ?>
                                </button>
                            </form>
                        </div>

                        <!-- OPSI 2: COPY PASTE DARI EXCEL (URUTAN 2) -->
                        <div class="tab-pane fade" id="pills-excel">
                            <div class="alert alert-info py-2 px-3 small border-0 mb-3" style="background-color: #eff6ff; color: #1e40af;">
                                <i class="bi bi-lightbulb-fill me-1 text-primary"></i> <strong><?= __('easy_excel_title') ?></strong><br>
                                <?= __('easy_excel_step1') ?><br>
                                <?= __('easy_excel_step2') ?><br>
                                <?= __('easy_excel_step3') ?><br>
                                <?= __('easy_excel_step4') ?>
                            </div>
                            <form action="actions/kelola_siswa.php" method="POST">
                                <input type="hidden" name="action" value="tambah_masal">
                                <div class="mb-2">
                                    <label class="form-label fw-semibold small"><?= __('label_angkatan_default') ?></label>
                                    <input type="text" name="angkatan_default" class="form-control form-control-sm" placeholder="<?= __('placeholder_angkatan') ?>">
                                    <div class="text-muted" style="font-size: 11px;"><?= __('hint_angkatan_masal') ?></div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small"><?= __('label_paste_excel') ?></label>
                                    <textarea name="daftar_siswa" class="form-control" rows="6" placeholder="Contoh jika di-paste dari Excel:&#10;Budi Santoso	00112233	XII.1	2025	081234567890&#10;Siti Aminah	00112234	XII.2	2025	081298765432" required></textarea>
                                </div>
                                <button type="submit" class="btn btn-success w-100 py-2 fw-semibold rounded-3">
                                    <i class="bi bi-clipboard-check me-1"></i> <?= __('btn_simpan_excel') ?>
                                </button>
                            </form>
                        </div>

                        <!-- OPSI 3: UPLOAD FILE EXCEL / CSV (URUTAN 3) -->
                        <div class="tab-pane fade" id="pills-upload">
                            <div class="alert alert-secondary py-2 px-3 small border-0 mb-3">
                                <i class="bi bi-folder-fill me-1"></i> <?= __('desc_upload_file') ?>
                            </div>
                            <form action="actions/kelola_siswa.php" method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="action" value="upload_csv">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small"><?= __('label_angkatan_default') ?></label>
                                    <input type="text" name="angkatan_default" class="form-control form-control-sm" placeholder="<?= __('placeholder_angkatan') ?>">
                                    <div class="text-muted" style="font-size: 11px;"><?= __('hint_angkatan_masal') ?></div>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-semibold small"><?= __('label_pilih_file') ?></label>
                                    <input type="file" name="file_csv" class="form-control" accept=".csv, .txt" required>
                                </div>
                                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold rounded-3">
                                    <i class="bi bi-upload me-1"></i> <?= __('btn_upload_csv') ?>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabel Daftar Master Siswa -->
            <div class="col-lg-7">
                <div class="card table-custom-card p-4 h-100">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-3 border-bottom">
                        <h5 class="fw-bold mb-0 d-flex align-items-center gap-2">
                            <span class="p-1.5 px-2 rounded-3 bg-primary bg-opacity-10 text-primary"><i class="bi bi-people-fill"></i></span>
                            <?= __('title_daftar_siswa') ?> 
                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle ms-1"><?= $stat_total_siswa ?></span>
                        </h5>
                    </div>

                    <!-- Toolbar Filter Master Siswa -->
                    <div class="filter-toolbar-box mb-3">
                        <div class="row g-2 align-items-center">
                            <div class="col-12 col-md-4">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-search"></i></span>
                                    <input type="text" id="searchSiswaInput" class="form-control form-control-sm border-start-0 ps-0" placeholder="<?= __('search_siswa_placeholder') ?>" onkeyup="applyMasterSiswaFilter()">
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-mortarboard"></i></span>
                                    <select id="filterMasterKelas" class="form-select form-select-sm border-start-0 ps-0" onchange="applyMasterSiswaFilter()">
                                        <option value=""><?= __('all_class') ?></option>
                                        <?php foreach ($daftar_kelas as $k): ?>
                                            <option value="<?= htmlspecialchars($k); ?>"><?= htmlspecialchars($k); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-calendar-event"></i></span>
                                    <select id="filterMasterAngkatan" class="form-select form-select-sm border-start-0 ps-0" onchange="applyMasterSiswaFilter()">
                                        <option value=""><?= __('all_angkatan') ?></option>
                                        <?php foreach ($daftar_angkatan as $ang): ?>
                                            <option value="<?= htmlspecialchars($ang); ?>"><?= htmlspecialchars($ang); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-12 col-md-2">
                                <select id="filterMasterStatus" class="form-select form-select-sm" onchange="applyMasterSiswaFilter()">
                                    <option value=""><?= __('all_status') ?></option>
                                    <option value="Sudah"><?= __('status_sudah') ?></option>
                                    <option value="Belum"><?= __('status_belum') ?></option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive" style="max-height: 480px;">
                        <table class="table table-custom align-middle mb-0" id="masterSiswaTable">
                            <thead>
                                <tr>
                                    <th class="text-center sortable-head" style="width: 45px;" data-sort-key="no">No <i class="bi bi-arrow-down-up opacity-50 sort-icon"></i></th>
                                    <th class="sortable-head active-sort" data-sort-key="nama"><?= __('table_nama') ?> <i class="bi bi-sort-alpha-down sort-icon"></i></th>
                                    <th class="sortable-head" style="width: 105px;" data-sort-key="nisn"><?= __('table_nisn') ?> <i class="bi bi-arrow-down-up opacity-50 sort-icon"></i></th>
                                    <th class="text-center sortable-head" style="width: 85px;" data-sort-key="kelas"><?= __('table_kelas') ?> <i class="bi bi-arrow-down-up opacity-50 sort-icon"></i></th>
                                    <th class="text-center sortable-head" style="width: 85px;" data-sort-key="angkatan"><?= __('table_angkatan') ?> <i class="bi bi-arrow-down-up opacity-50 sort-icon"></i></th>
                                    <th class="sortable-head" style="width: 120px;" data-sort-key="hp"><?= __('table_nohp') ?> <i class="bi bi-arrow-down-up opacity-50 sort-icon"></i></th>
                                    <th class="text-center sortable-head" style="width: 95px;" data-sort-key="status"><?= __('table_status') ?> <i class="bi bi-arrow-down-up opacity-50 sort-icon"></i></th>
                                    <th class="text-center" style="width: 55px;"><?= __('action') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $q_siswa_all = $conn->query("SELECT * FROM siswa ORDER BY nama ASC");
                                if ($q_siswa_all && $q_siswa_all->num_rows > 0) {
                                    $s_no = 1;
                                    while ($sw = $q_siswa_all->fetch_assoc()) {
                                        $statusBadge = ($sw['status_isi'] === 'Sudah') 
                                            ? '<span class="badge bg-success bg-opacity-10 text-success border border-success-subtle px-2 py-0.5 rounded-2 small fw-semibold">'.__('status_sudah').'</span>' 
                                            : '<span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle px-2 py-0.5 rounded-2 small fw-semibold">'.__('status_belum').'</span>';

                                        $s_row_no = $s_no++;
                                        echo "<tr data-no='".$s_row_no."' data-nama='".htmlspecialchars($sw['nama'], ENT_QUOTES)."' data-nisn='".htmlspecialchars($sw['nisn'] ?: '', ENT_QUOTES)."' data-kelas='".htmlspecialchars($sw['kelas'] ?: '', ENT_QUOTES)."' data-angkatan='".htmlspecialchars($sw['angkatan'] ?: '', ENT_QUOTES)."' data-hp='".htmlspecialchars($sw['no_hp'] ?: '', ENT_QUOTES)."' data-status='".htmlspecialchars($sw['status_isi'] ?: '', ENT_QUOTES)."'>";
                                        echo "<td class='text-muted small text-center cell-no'>".$s_row_no."</td>";
                                        echo "<td><span class='fw-bold text-dark d-block'>".htmlspecialchars($sw['nama'])."</span></td>";
                                        echo "<td><span class='font-monospace text-secondary small'>".htmlspecialchars($sw['nisn'] ?: '-')."</span></td>";
                                        echo "<td class='text-center'><span class='badge-soft-kelas'>".htmlspecialchars($sw['kelas'] ?: '-')."</span></td>";
                                        echo "<td class='text-center'><span class='badge-soft-angkatan'>".htmlspecialchars($sw['angkatan'] ?: '-')."</span></td>";
                                        echo "<td><span class='font-monospace text-dark small fw-semibold'>".htmlspecialchars($sw['no_hp'] ?: '-')."</span></td>";
                                        echo "<td class='text-center'>".$statusBadge."</td>";
                                        echo "<td class='text-center'>";
                                        if ($isKoordinator) {
                                            $hapusUrl = "actions/kelola_siswa.php?action=hapus&id=".$sw['id'];
                                            $namaEsc  = addslashes(htmlspecialchars($sw['nama']));
                                            echo "<button class='btn btn-outline-danger btn-sm rounded-2 px-2 py-1' title='Hapus Siswa' onclick='confirmDelete(\"$hapusUrl\", \"Siswa $namaEsc\")'><i class='bi bi-trash3-fill'></i></button>";
                                        } else {
                                            echo "<span class='text-muted small' title='Hanya Koordinator yang dapat menghapus'>-</span>";
                                        }
                                        echo "</td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='8' class='text-center py-4 text-muted'>Belum ada data siswa. Silakan tambahkan data di sebelah kiri.</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                    <!-- Pagination Controls for Master Siswa Table -->
                    <div id="masterSiswaTablePag" class="d-flex flex-wrap justify-content-between align-items-center mt-3 gap-2"></div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- TAB 4: UNIVERSITAS & JURUSAN -->
    <?php if ($activeTab === 'univ_jurusan'): ?>
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card table-custom-card p-4 h-100">
                    <h5 class="fw-bold mb-2"><i class="bi bi-building-add text-primary me-2"></i><?= __('title_tambah_univ_jurusan') ?></h5>
                    <p class="text-muted small mb-3"><?= __('sub_pilih_cara') ?></p>
                    
                    <ul class="nav nav-pills mb-3 border-bottom pb-2">
                        <li class="nav-item">
                            <button class="nav-link active fw-semibold" data-bs-toggle="pill" data-bs-target="#pills-univ-single"><?= __('tab_single') ?></button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link fw-semibold" data-bs-toggle="pill" data-bs-target="#pills-univ-excel"><?= __('tab_excel') ?></button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link fw-semibold" data-bs-toggle="pill" data-bs-target="#pills-univ-upload"><?= __('tab_upload') ?></button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- OPSI 1: TAMBAH SATUAN (URUTAN 1) -->
                        <div class="tab-pane fade show active" id="pills-univ-single">
                            <form action="actions/tambah_masal.php" method="POST">
                                <input type="hidden" name="action" value="tambah_single">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small"><?= __('filter_kategori') ?></label>
                                    <select name="target_tabel" class="form-select" required>
                                        <option value="universitas">🏫 <?= __('title_daftar_univ') ?></option>
                                        <option value="jurusan">📚 <?= __('title_daftar_jurusan') ?></option>
                                    </select>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-semibold small"><?= __('label_nama_univ') ?> / <?= __('label_nama_jurusan') ?></label>
                                    <input type="text" name="nama" class="form-control" placeholder="<?= __('placeholder_univ') ?>" required>
                                </div>
                                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold rounded-3">
                                    <i class="bi bi-plus-circle me-1"></i> <?= __('btn_simpan_univ') ?>
                                </button>
                            </form>
                        </div>

                        <!-- OPSI 2: COPY PASTE DARI EXCEL / TEKS BARIS (URUTAN 2) -->
                        <div class="tab-pane fade" id="pills-univ-excel">
                            <form action="actions/tambah_masal.php" method="POST">
                                <input type="hidden" name="action" value="tambah_masal">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small"><?= __('filter_kategori') ?></label>
                                    <select name="target_tabel" class="form-select" required>
                                        <option value="universitas">🏫 <?= __('title_daftar_univ') ?></option>
                                        <option value="jurusan">📚 <?= __('title_daftar_jurusan') ?></option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small"><?= __('label_paste_excel') ?></label>
                                    <textarea name="daftar_nama" class="form-control" rows="7" placeholder="Contoh:&#10;Universitas Gadjah Mada&#10;Universitas Diponegoro" required></textarea>
                                </div>
                                <button type="submit" class="btn btn-success w-100 py-2 fw-semibold rounded-3">
                                    <i class="bi bi-clipboard-check me-1"></i> <?= __('btn_simpan_excel') ?>
                                </button>
                            </form>
                        </div>

                        <!-- OPSI 3: UPLOAD FILE CSV / EXCEL (URUTAN 3) -->
                        <div class="tab-pane fade" id="pills-univ-upload">
                            <form action="actions/tambah_masal.php" method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="action" value="upload_csv">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small"><?= __('filter_kategori') ?></label>
                                    <select name="target_tabel" class="form-select" required>
                                        <option value="universitas">🏫 <?= __('title_daftar_univ') ?></option>
                                        <option value="jurusan">📚 <?= __('title_daftar_jurusan') ?></option>
                                    </select>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-semibold small"><?= __('label_pilih_file') ?></label>
                                    <input type="file" name="file_csv" class="form-control" accept=".csv, .txt" required>
                                </div>
                                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold rounded-3">
                                    <i class="bi bi-upload me-1"></i> <?= __('btn_upload_csv') ?>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabel Daftar Master Data -->
            <div class="col-lg-7">
                <div class="card table-custom-card p-4 h-100">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h5 class="fw-bold mb-0"><?= __('title_univ_jurusan') ?></h5>
                        <input type="text" id="searchUnivJurInput" class="form-control form-control-sm" placeholder="<?= __('search') ?>" style="width: 220px;">
                    </div>

                    <ul class="nav nav-pills mb-3 border-bottom pb-2">
                        <li class="nav-item"><button class="nav-link active fw-semibold" data-bs-toggle="pill" data-bs-target="#pills-univ">🏫 <?= __('title_daftar_univ') ?> (<?= $stat_total_univ ?>)</button></li>
                        <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="pill" data-bs-target="#pills-jur">📚 <?= __('title_daftar_jurusan') ?> (<?= $stat_total_jur ?>)</button></li>
                    </ul>

                    <div class="tab-content">
                        <!-- TABEL UNIVERSITAS -->
                        <div class="tab-pane fade show active" id="pills-univ">
                            <div class="table-responsive" style="max-height: 420px;">
                                <table class="table table-custom align-middle mb-0" id="univTable">
                                    <thead>
                                        <tr>
                                            <th class="text-center" style="width: 45px;">No</th>
                                            <th><?= __('label_nama_univ') ?></th>
                                            <th class="text-center" style="width: 60px;"><?= __('action') ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $q_univ_list = $conn->query("SELECT * FROM universitas ORDER BY nama_univ ASC");
                                        if ($q_univ_list && $q_univ_list->num_rows > 0) {
                                            $u_no = 1;
                                            while($u = $q_univ_list->fetch_assoc()) {
                                                echo "<tr>";
                                                echo "<td class='text-center text-muted small cell-no'>".$u_no++."</td>";
                                                echo "<td><span class='fw-bold text-dark d-block'>".htmlspecialchars($u['nama_univ'])."</span></td>";
                                                echo "<td class='text-center'>";
                                                if ($isKoordinator) {
                                                    $hapusUnivUrl = "actions/tambah_masal.php?action=hapus_univ&id=".$u['id'];
                                                    $univEsc      = addslashes(htmlspecialchars($u['nama_univ']));
                                                    echo "<button class='btn btn-outline-danger btn-sm rounded-2 px-2 py-1' title='".addslashes(__('delete'))." Universitas' onclick='confirmDelete(\"$hapusUnivUrl\", \"Universitas $univEsc\")'><i class='bi bi-trash3-fill'></i></button>";
                                                } else {
                                                    echo "<span class='text-muted small'>-</span>";
                                                }
                                                echo "</td>";
                                                echo "</tr>";
                                            }
                                        } else {
                                            echo "<tr><td colspan='3' class='text-center py-3 text-muted'>".__('no_univ_data')."</td></tr>";
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- TABEL JURUSAN -->
                        <div class="tab-pane fade" id="pills-jur">
                            <div class="table-responsive" style="max-height: 420px;">
                                <table class="table table-custom align-middle mb-0" id="jurTable">
                                    <thead>
                                        <tr>
                                            <th class="text-center" style="width: 45px;">No</th>
                                            <th><?= __('label_nama_jurusan') ?></th>
                                            <th class="text-center" style="width: 60px;"><?= __('action') ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $q_jur_list = $conn->query("SELECT * FROM jurusan ORDER BY nama_jurusan ASC");
                                        if ($q_jur_list && $q_jur_list->num_rows > 0) {
                                            $j_no = 1;
                                            while($j = $q_jur_list->fetch_assoc()) {
                                                echo "<tr>";
                                                echo "<td class='text-center text-muted small cell-no'>".$j_no++."</td>";
                                                echo "<td><span class='fw-bold text-dark d-block'>".htmlspecialchars($j['nama_jurusan'])."</span></td>";
                                                echo "<td class='text-center'>";
                                                if ($isKoordinator) {
                                                    $hapusJurUrl = "actions/tambah_masal.php?action=hapus_jur&id=".$j['id'];
                                                    $jurEsc      = addslashes(htmlspecialchars($j['nama_jurusan']));
                                                    echo "<button class='btn btn-outline-danger btn-sm rounded-2 px-2 py-1' title='".addslashes(__('delete'))." Program Studi' onclick='confirmDelete(\"$hapusJurUrl\", \"Program Studi $jurEsc\")'><i class='bi bi-trash3-fill'></i></button>";
                                                } else {
                                                    echo "<span class='text-muted small'>-</span>";
                                                }
                                                echo "</td>";
                                                echo "</tr>";
                                            }
                                        } else {
                                            echo "<tr><td colspan='3' class='text-center py-3 text-muted'>".__('no_jurusan_data')."</td></tr>";
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- TAB 5: FOLLOW UP WHATSAPP & API GATEWAY -->
    <?php if ($activeTab === 'wa_followup'): ?>
        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="card table-custom-card p-4 h-100">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <i class="bi bi-gear-fill text-primary fs-4"></i>
                        <h5 class="fw-bold mb-0"><?= __('title_fonnte_setting') ?></h5>
                    </div>
                    <form id="formWaConfig">
                        <input type="hidden" name="action" value="save_setting">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small"><?= __('label_fonnte_token') ?></label>
                            <div class="input-group">
                                <input type="password" name="api_token" id="api_token_input" class="form-control" placeholder="Token API WA" value="<?= htmlspecialchars($api_token_val); ?>" <?= !$isKoordinator ? 'disabled' : ''; ?>>
                                <button class="btn btn-outline-secondary" type="button" onclick="toggleTokenVisibility()"><i class="bi bi-eye" id="iconEye"></i></button>
                            </div>
                            <?php if (!$isKoordinator): ?>
                                <small class="text-warning fw-semibold mt-1 d-block"><i class="bi bi-lock-fill"></i> <?= __('fonnte_koordinator_only') ?></small>
                            <?php else: ?>
                                <small class="text-muted" style="font-size: 11px;"><i class="bi bi-info-circle"></i> <?= __('fonnte_supports_info') ?></small>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small"><?= __('label_endpoint_url') ?></label>
                            <input type="url" name="api_url" class="form-control" value="<?= htmlspecialchars($api_url_val); ?>" placeholder="https://api.fonnte.com/send" <?= !$isKoordinator ? 'disabled' : ''; ?>>
                        </div>
                        <?php if ($isKoordinator): ?>
                            <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold rounded-3"><i class="bi bi-check-circle me-1"></i> <?= __('save_wa_config') ?></button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card table-custom-card p-4 h-100">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-chat-left-quote-fill text-success fs-4"></i>
                            <h5 class="fw-bold mb-0"><?= __('title_template_wa') ?></h5>
                        </div>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted fw-semibold"><?= __('click_var_insert') ?></small>
                        <div class="d-flex flex-wrap gap-1 mt-1 mb-2">
                            <span class="badge bg-secondary bg-opacity-10 text-secondary border var-chip" onclick="insertVar('{nama}')">{nama}</span>
                            <span class="badge bg-secondary bg-opacity-10 text-secondary border var-chip" onclick="insertVar('{nisn}')">{nisn}</span>
                            <span class="badge bg-secondary bg-opacity-10 text-secondary border var-chip" onclick="insertVar('{kelas}')">{kelas}</span>
                            <span class="badge bg-secondary bg-opacity-10 text-secondary border var-chip" onclick="insertVar('{angkatan}')">{angkatan}</span>
                            <span class="badge bg-secondary bg-opacity-10 text-secondary border var-chip" onclick="insertVar('{link_form}')">{link_form}</span>
                        </div>
                    </div>
                    <textarea id="template_pesan_input" class="form-control mb-3" rows="4"><?= htmlspecialchars($template_val); ?></textarea>
                    <button type="button" onclick="saveTemplateOnly()" class="btn btn-success btn-sm px-4 fw-semibold rounded-3"><i class="bi bi-save me-1"></i> <?= __('btn_simpan_template') ?></button>
                </div>
            </div>
        </div>

        <div class="card table-custom-card p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 pb-3 border-bottom">
                <div>
                    <h5 class="fw-bold mb-1 d-flex align-items-center gap-2">
                        <span class="p-1.5 px-2 rounded-3 bg-success bg-opacity-10 text-success"><i class="bi bi-whatsapp"></i></span>
                        <?= __('title_daftar_beluis') ?> 
                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle ms-1" id="waTotalCount"><?= $stat_belum_isi ?></span>
                    </h5>
                    <span class="text-muted small"><?= __('desc_wa_reminder_list') ?></span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" id="btnBroadcastDynamic" class="btn btn-success btn-sm px-3 py-2 rounded-3 fw-bold shadow-sm d-inline-flex align-items-center gap-2" onclick="broadcastSemuaWa()">
                        <i class="bi bi-send-check-fill"></i> <span id="broadcastBtnText"><?= __('btn_broadcast_all') ?> (<?= $stat_belum_isi ?>)</span>
                    </button>
                </div>
            </div>

            <!-- Toolbar Filter Follow-up WA -->
            <div class="filter-toolbar-box mb-3">
                <div class="row g-2 align-items-center">
                    <div class="col-12 col-md-3">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-search"></i></span>
                            <input type="text" id="searchWaInput" class="form-control form-control-sm border-start-0 ps-0" placeholder="<?= __('search_wa_placeholder') ?>" onkeyup="applyWaFollowupFilter()">
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-mortarboard"></i></span>
                            <select id="filterWaKelas" class="form-select form-select-sm border-start-0 ps-0" onchange="applyWaFollowupFilter()">
                                <option value=""><?= __('all_class') ?></option>
                                <?php foreach ($daftar_kelas as $k): ?>
                                    <option value="<?= htmlspecialchars($k); ?>"><?= htmlspecialchars($k); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-calendar-event"></i></span>
                            <select id="filterWaAngkatan" class="form-select form-select-sm border-start-0 ps-0" onchange="applyWaFollowupFilter()">
                                <option value=""><?= __('all_angkatan') ?></option>
                                <?php foreach ($daftar_angkatan as $ang): ?>
                                    <option value="<?= htmlspecialchars($ang); ?>"><?= htmlspecialchars($ang); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-telephone"></i></span>
                            <select id="filterWaStatus" class="form-select form-select-sm border-start-0 ps-0" onchange="applyWaFollowupFilter()">
                                <option value=""><?= __('all_followup') ?></option>
                                <option value="belum"><?= __('followup_never') ?></option>
                                <option value="sudah"><?= __('followup_already') ?></option>
                            </select>
                        </div>
                    </div>
                    <div class="col-6 col-md-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm w-100 fw-semibold d-inline-flex align-items-center justify-content-center gap-1" onclick="resetWaFilter()">
                            <i class="bi bi-arrow-counterclockwise"></i> <?= __('btn_reset_filter') ?>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Counter Info Bar -->
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 px-1">
                <div id="waFilterSummary" class="small text-muted d-flex align-items-center gap-2">
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle px-2.5 py-1 rounded-pill">
                        <i class="bi bi-funnel me-1"></i> Menampilkan <strong id="waVisibleCount"><?= $stat_belum_isi ?></strong> dari <strong><?= $stat_belum_isi ?></strong> siswa belum mengisi form
                    </span>
                </div>
            </div>

            <div id="broadcastContainer" style="display:none;" class="mb-4 p-3 border rounded-3 bg-light">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong class="small text-primary"><i class="bi bi-arrow-repeat spin"></i> <?= __('broadcast_processing') ?></strong>
                    <span id="broadcastPercent" class="badge bg-primary">0%</span>
                </div>
                <div class="progress mb-2" style="height: 10px;">
                    <div id="broadcastProgressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: 0%;"></div>
                </div>
                <div id="broadcastLog" class="font-monospace small bg-white p-2 rounded border" style="max-height: 120px; overflow-y: auto; font-size: 11px;"></div>
            </div>

            <div class="table-responsive">
                <table class="table table-custom align-middle mb-0" id="waFollowupTable">
                    <thead>
                        <tr>
                            <th class="text-center sortable-head" style="width: 50px;" data-sort-key="no">No <i class="bi bi-arrow-down-up opacity-50 sort-icon"></i></th>
                            <th class="sortable-head active-sort" data-sort-key="nama"><?= __('table_nama') ?> <i class="bi bi-sort-alpha-down sort-icon"></i></th>
                            <th class="sortable-head" style="width: 120px;" data-sort-key="nisn"><?= __('table_nisn') ?> <i class="bi bi-arrow-down-up opacity-50 sort-icon"></i></th>
                            <th class="text-center sortable-head" style="width: 100px;" data-sort-key="kelas"><?= __('table_kelas') ?> <i class="bi bi-arrow-down-up opacity-50 sort-icon"></i></th>
                            <th class="text-center sortable-head" style="width: 100px;" data-sort-key="angkatan"><?= __('table_angkatan') ?> <i class="bi bi-arrow-down-up opacity-50 sort-icon"></i></th>
                            <th class="sortable-head" style="width: 140px;" data-sort-key="nohp"><?= __('table_nohp') ?> <i class="bi bi-arrow-down-up opacity-50 sort-icon"></i></th>
                            <th class="text-center sortable-head" style="width: 160px;" data-sort-key="followup"><?= __('table_followup') ?> <i class="bi bi-arrow-down-up opacity-50 sort-icon"></i></th>
                            <th class="text-center" style="width: 1%; white-space: nowrap;"><?= __('action') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $q_belum = $conn->query("SELECT * FROM siswa WHERE status_isi = 'Belum' ORDER BY nama ASC");
                        if ($q_belum && $q_belum->num_rows > 0) {
                            $b_no = 1;
                            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
                            $linkForm = $protocol . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/index.php";

                            while ($s = $q_belum->fetch_assoc()) {
                                $hpRaw = $s['no_hp'] ?? '';
                                $hpFormatted = preg_replace('/[^0-9]/', '', $hpRaw);
                                if (!empty($hpFormatted)) {
                                    if (substr($hpFormatted, 0, 2) !== '62') {
                                        if (substr($hpFormatted, 0, 1) === '0') {
                                            $hpFormatted = '62' . substr($hpFormatted, 1);
                                        } elseif (substr($hpFormatted, 0, 1) === '8') {
                                            $hpFormatted = '62' . $hpFormatted;
                                        }
                                    }
                                }

                                $pesanDirect = str_replace(['{nama}', '{nisn}', '{kelas}', '{angkatan}', '{link_form}'], [$s['nama'] ?? '', $s['nisn'] ?? '', $s['kelas'] ?? '', $s['angkatan'] ?? '', $linkForm], $template_val);
                                $waDirectUrl = "https://wa.me/" . $hpFormatted . "?text=" . urlencode($pesanDirect);

                                $hasFollowup = !empty($s['terakhir_followup']);
                                $lastFollowup = $hasFollowup
                                    ? '<span class="badge bg-light text-dark border px-2 py-1 rounded-2 small fw-semibold"><i class="bi bi-clock-history me-1 text-primary"></i>' . date('d M Y, H:i', strtotime($s['terakhir_followup'])) . '</span>'
                                    : '<span class="badge bg-secondary bg-opacity-10 text-muted border border-secondary-subtle px-2 py-1 rounded-2 small fw-normal"><i class="bi bi-dash-circle me-1 opacity-75"></i>'.__('never').'</span>';

                                $followupKey = $hasFollowup ? 'sudah' : 'belum';
                                $b_row_no = $b_no++;

                                echo "<tr data-no='".$b_row_no."' data-nama='".htmlspecialchars($s['nama'], ENT_QUOTES)."' data-nisn='".htmlspecialchars($s['nisn'] ?: '', ENT_QUOTES)."' data-kelas='".htmlspecialchars($s['kelas'] ?: '', ENT_QUOTES)."' data-angkatan='".htmlspecialchars($s['angkatan'] ?: '', ENT_QUOTES)."' data-nohp='".htmlspecialchars($s['no_hp'] ?: '', ENT_QUOTES)."' data-followup='".$followupKey."'>";
                                echo "<td class='text-center fw-semibold text-muted cell-no'>".$b_row_no."</td>";
                                echo "<td><span class='fw-bold text-dark d-block'>".htmlspecialchars($s['nama'])."</span></td>";
                                echo "<td><span class='font-monospace text-secondary small'>".htmlspecialchars($s['nisn'] ?: '-')."</span></td>";
                                echo "<td class='text-center'><a href='javascript:void(0)' class='badge-soft-kelas' onclick='quickFilterWaKelas(\"".htmlspecialchars(addslashes($s['kelas'] ?: ''), ENT_QUOTES)."\")' title='Filter kelas ini'>".htmlspecialchars($s['kelas'] ?: '-')."</a></td>";
                                echo "<td class='text-center'><a href='javascript:void(0)' class='badge-soft-angkatan' onclick='quickFilterWaAngkatan(\"".htmlspecialchars(addslashes($s['angkatan'] ?: ''), ENT_QUOTES)."\")' title='Filter angkatan ini'>".htmlspecialchars($s['angkatan'] ?: '-')."</a></td>";
                                echo "<td><span class='font-monospace text-dark small fw-semibold'>".htmlspecialchars($s['no_hp'] ?: '-')."</span></td>";
                                echo "<td class='text-center'>".$lastFollowup."</td>";
                                echo "<td class='text-center' style='white-space: nowrap;'>";
                                echo "<div class='d-inline-flex align-items-center gap-1.5'>";
                                echo "<button type='button' class='btn-wa-action btn-wa-gateway' onclick='kirimWaSingle(".$s['id'].", \"".addslashes(htmlspecialchars($s['nama']))."\")'><i class='bi bi-send-fill'></i> ".__('btn_wa_gateway')."</button>";
                                echo "<a href='".$waDirectUrl."' target='_blank' onclick='logDirectWa(".$s['id'].")' class='btn-wa-action btn-wa-direct'><i class='bi bi-whatsapp'></i> ".__('btn_wa_direct')."</a>";
                                echo "</div>";
                                echo "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='8' class='text-center py-4 text-success fw-bold'>".__('all_students_submitted')."</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
            <!-- Pagination Controls for WA Followup Table -->
            <div id="waFollowupTablePag" class="d-flex flex-wrap justify-content-between align-items-center mt-3 gap-2"></div>
        </div>
    <?php endif; ?>

    <!-- TAB 6: KELOLA AKUN ADMIN & KOORDINATOR (KOORDINATOR ONLY) -->
    <?php if ($activeTab === 'kelola_admin' && $isKoordinator): ?>
        <div class="row g-4 mb-4">
            <div class="col-lg-5">
                <div class="card table-custom-card p-4 h-100">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <i class="bi bi-person-plus-fill text-primary fs-4"></i>
                        <div>
                            <h5 class="fw-bold mb-0"><?= __('title_tambah_admin') ?></h5>
                        </div>
                    </div>

                    <form action="actions/kelola_admin.php" method="POST">
                        <input type="hidden" name="action" value="tambah">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small"><?= __('label_nama_lengkap') ?></label>
                            <input type="text" name="nama_lengkap" class="form-control" placeholder="<?= __('placeholder_nama') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small"><?= __('label_username') ?></label>
                            <input type="text" name="username" class="form-control" placeholder="ahmad_admin" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small"><?= __('label_password') ?></label>
                            <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold small"><?= __('label_role') ?></label>
                            <select name="role" class="form-select" required>
                                <option value="admin"><?= __('role_admin_option') ?></option>
                                <option value="koordinator"><?= __('role_koordinator_option') ?></option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold rounded-3">
                            <i class="bi bi-plus-circle me-1"></i> <?= __('btn_simpan_admin') ?>
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card table-custom-card p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0"><i class="bi bi-people-fill me-2 text-primary"></i><?= __('title_daftar_admin') ?></h5>
                        <a href="actions/backup_db.php" class="btn btn-dark btn-sm rounded-pill px-3 fw-semibold">
                            <i class="bi bi-database-fill-down me-1"></i> <?= __('backup_sql') ?>
                        </a>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-custom align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 45px;"><?= __('table_no') ?></th>
                                    <th><?= __('table_nama') ?> & <?= __('label_username') ?></th>
                                    <th class="text-center" style="width: 140px;"><?= __('label_role') ?></th>
                                    <th class="text-center" style="width: 70px;"><?= __('action') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $q_admins = $conn->query("SELECT * FROM admin ORDER BY role ASC, id ASC");
                                if ($q_admins && $q_admins->num_rows > 0) {
                                    $a_no = 1;
                                    while ($adm = $q_admins->fetch_assoc()) {
                                        $r = $adm['role'] ?? 'admin';
                                        $roleBadge = in_array($r, ['koordinator', 'superadmin']) 
                                            ? '<span class="badge bg-warning bg-opacity-10 text-warning-emphasis border border-warning-subtle px-2 py-0.5 rounded-2 small fw-semibold">'.__('role_koordinator').'</span>' 
                                            : '<span class="badge bg-info bg-opacity-10 text-info border border-info-subtle px-2 py-0.5 rounded-2 small fw-semibold">'.__('role_admin').'</span>';

                                        echo "<tr>";
                                        echo "<td class='text-muted small text-center cell-no'>".$a_no++."</td>";
                                        echo "<td>";
                                        echo "<strong class='d-block text-dark'>".htmlspecialchars($adm['nama_lengkap'] ?: $adm['username'])."</strong>";
                                        echo "<small class='text-muted font-monospace'>@".htmlspecialchars($adm['username'])."</small>";
                                        echo "</td>";
                                        echo "<td class='text-center'>".$roleBadge."</td>";
                                        echo "<td class='text-center'>";
                                        if ($adm['id'] != $currentAdminId) {
                                            $hapusAdminUrl = "actions/kelola_admin.php?action=hapus&id=".$adm['id'];
                                            $admNameEsc     = addslashes(htmlspecialchars($adm['username']));
                                            echo "<button class='btn btn-outline-danger btn-sm rounded-2 px-2 py-1' title='".__('delete')."' onclick='confirmDelete(\"$hapusAdminUrl\", \"Akun @$admNameEsc\")'><i class='bi bi-trash3-fill'></i></button>";
                                        } else {
                                            echo "<span class='badge bg-light text-muted border px-2 py-0.5 rounded-2 small'>".__('your_account')."</span>";
                                        }
                                        echo "</td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='4' class='text-center py-3 text-muted'>".__('no_admin_data')."</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- TAB 7: BUKU PANDUAN & STANDAR OPERASIONAL PROSEDUR (SOP) -->
    <?php if ($activeTab === 'panduan'): ?>
        <div class="guide-print-header">
            <h3 class="fw-bold mb-1 text-primary">SMA NEGERI 1 SLAWI - TRACER STUDY ALUMNI</h3>
            <h5 class="fw-semibold text-dark mb-1">Buku Panduan Teknis & Standar Operasional Prosedur (SOP) Admin & Koordinator</h5>
            <small class="text-muted">Dokumen Resmi Pedoman Pengoperasian Sistem Portal Alumni &copy; <?= date('Y'); ?></small>
        </div>

        <!-- HERO BANNER PANDUAN -->
        <div class="card border-0 rounded-4 shadow-sm mb-4 overflow-hidden position-relative" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 50%, #2563eb 100%); color: white;">
            <div class="card-body p-4 p-md-5 position-relative" style="z-index: 2;">
                <div class="row align-items-center g-4">
                    <div class="col-lg-8">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                            <span class="badge px-3 py-2 rounded-pill small fw-semibold d-inline-flex align-items-center gap-1" style="background: rgba(34, 197, 94, 0.2); color: #86efac; border: 1px solid rgba(34, 197, 94, 0.4);">
                                <i class="bi bi-globe"></i> <?= __('guide_hero_badge_online') ?>
                            </span>
                            <span class="badge px-3 py-2 rounded-pill small fw-semibold d-inline-flex align-items-center gap-1" style="background: rgba(255, 255, 255, 0.18); color: #ffffff; border: 1px solid rgba(255, 255, 255, 0.35);">
                                <i class="bi bi-cloud-check-fill text-warning"></i> <?= __('guide_hero_badge_hostinger') ?>
                            </span>
                        </div>
                        <h2 class="fw-bold mb-2 text-white">📖 <?= __('guide_hero_title') ?></h2>
                        <p class="text-white text-opacity-90 mb-4 lead fs-6">
                            <?= __('guide_hero_desc') ?>
                        </p>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" onclick="window.print()" class="btn btn-light rounded-pill px-4 py-2 fw-bold text-primary shadow-sm">
                                <i class="bi bi-printer-fill me-2"></i> <?= __('btn_print_pdf') ?>
                            </button>
                            <button type="button" class="btn btn-warning rounded-pill px-4 py-2 fw-bold text-dark shadow-sm" onclick="switchGuideTab('tab-deploy-btn', 'pills-guide-deploy')">
                                <i class="bi bi-rocket-takeoff-fill me-2"></i> <?= __('btn_guide_deploy') ?>
                            </button>
                            <button type="button" class="btn btn-outline-light rounded-pill px-4 py-2 fw-semibold" onclick="switchGuideTab('tab-sop-btn', 'pills-guide-sop')">
                                <i class="bi bi-calendar-check me-2"></i> <?= __('btn_guide_sop') ?>
                            </button>
                        </div>
                    </div>
                    <div class="col-lg-4 text-center d-none d-lg-block">
                        <div class="p-4 rounded-4 shadow-sm backdrop-blur" style="background: rgba(255, 255, 255, 0.12); border: 1px solid rgba(255, 255, 255, 0.25);">
                            <i class="bi bi-cloud-arrow-up-fill text-warning" style="font-size: 4.5rem;"></i>
                            <div class="fw-bold text-white mt-2">Hostinger Cloud Deployment</div>
                            <small class="text-white text-opacity-75">SMA Negeri 1 Slawi &bull; Akses Jarak Jauh 24/7</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- SEARCH BOX & QUICK JUMP -->
        <div class="card table-custom-card p-3 mb-4 no-print">
            <div class="row g-2 align-items-center">
                <div class="col-md-7">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" id="guideSearchInput" class="form-control border-0 bg-light shadow-none" placeholder="<?= __('guide_search_placeholder') ?>">
                    </div>
                </div>
                <div class="col-md-5 text-md-end text-muted small">
                    <i class="bi bi-info-circle me-1 text-primary"></i> <?= __('guide_nav_hint') ?>
                </div>
            </div>
        </div>

        <!-- NAV PILLS KATEGORI BAB PANDUAN -->
        <ul class="nav nav-pills gap-2 mb-4 no-print guide-nav-tabs-wrapper" id="guideTabs" role="tablist">
            <li class="nav-item">
                <button class="nav-link guide-nav-pill active" id="tab-role-btn" data-bs-toggle="pill" data-bs-target="#pills-guide-role" type="button">
                    <i class="bi bi-shield-lock-fill text-primary"></i><span><?= __('guide_tab_role') ?></span>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link guide-nav-pill" id="tab-deploy-btn" data-bs-toggle="pill" data-bs-target="#pills-guide-deploy" type="button">
                    <i class="bi bi-rocket-takeoff-fill text-warning"></i><span><?= __('guide_tab_deploy') ?></span>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link guide-nav-pill" id="tab-siswa-btn" data-bs-toggle="pill" data-bs-target="#pills-guide-siswa" type="button">
                    <i class="bi bi-person-lines-fill text-info"></i><span><?= __('guide_tab_siswa') ?></span>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link guide-nav-pill" id="tab-tracer-btn" data-bs-toggle="pill" data-bs-target="#pills-guide-tracer" type="button">
                    <i class="bi bi-ui-checks text-success"></i><span><?= __('guide_tab_tracer') ?></span>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link guide-nav-pill" id="tab-rekapan-btn" data-bs-toggle="pill" data-bs-target="#pills-guide-rekapan" type="button">
                    <i class="bi bi-table text-warning"></i><span><?= __('guide_tab_rekapan') ?></span>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link guide-nav-pill" id="tab-univ-btn" data-bs-toggle="pill" data-bs-target="#pills-guide-univ" type="button">
                    <i class="bi bi-building-add text-primary"></i><span><?= __('guide_tab_univ') ?></span>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link guide-nav-pill" id="tab-wa-btn" data-bs-toggle="pill" data-bs-target="#pills-guide-wa" type="button">
                    <i class="bi bi-whatsapp text-success"></i><span><?= __('guide_tab_wa') ?></span>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link guide-nav-pill" id="tab-admin-btn" data-bs-toggle="pill" data-bs-target="#pills-guide-admin" type="button">
                    <i class="bi bi-people-fill text-danger"></i><span><?= __('guide_tab_admin') ?></span>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link guide-nav-pill" id="tab-backup-btn" data-bs-toggle="pill" data-bs-target="#pills-guide-backup" type="button">
                    <i class="bi bi-database-fill-down text-secondary"></i><span><?= __('guide_tab_backup') ?></span>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link guide-nav-pill" id="tab-sop-btn" data-bs-toggle="pill" data-bs-target="#pills-guide-sop" type="button">
                    <i class="bi bi-calendar-check-fill text-primary"></i><span><?= __('guide_tab_sop') ?></span>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link guide-nav-pill" id="tab-faq-btn" data-bs-toggle="pill" data-bs-target="#pills-guide-faq" type="button">
                    <i class="bi bi-question-circle-fill text-danger"></i><span><?= __('guide_tab_faq') ?></span>
                </button>
            </li>
        </ul>

        <!-- TAB CONTENT CONTAINER -->
        <div class="tab-content" id="guideTabContent">
            <?php
            if ($current_lang === 'en') {
                include __DIR__ . '/includes/guide_content_en.php';
            } else {
                include __DIR__ . '/includes/guide_content_id.php';
            }
            ?>
        </div>
    <?php endif; ?>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        if (sidebar) sidebar.classList.toggle('show');
        if (overlay) overlay.classList.toggle('show');
    }

    function togglePassVis(inputId, iconId) {
        const input = document.getElementById(inputId);
        const icon = document.getElementById(iconId);
        if (input && icon) {
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        }
    }

    // Fungsi Pindah Tab Panduan dari Hero Banner
    function switchGuideTab(tabBtnId, sectionId) {
        const tabBtn = document.getElementById(tabBtnId);
        if (tabBtn) {
            // Gunakan Bootstrap 5 Tab API atau fallback click
            try {
                const tabInstance = bootstrap.Tab.getOrCreateInstance(tabBtn);
                if (tabInstance) {
                    tabInstance.show();
                } else {
                    tabBtn.click();
                }
            } catch (e) {
                tabBtn.click();
            }
        }

        // Scroll halus ke materi yang dibuka
        setTimeout(function() {
            const target = document.getElementById(sectionId) || document.getElementById('guideTabs');
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }, 100);
    }

    // Live Search Filter di Buku Panduan
    document.addEventListener('DOMContentLoaded', function() {
        const guideSearchInput = document.getElementById('guideSearchInput');
        if (guideSearchInput) {
            guideSearchInput.addEventListener('keyup', function() {
                const term = this.value.toLowerCase().trim();
                const blocks = document.querySelectorAll('.guide-section-block');
                
                if (!term) {
                    blocks.forEach(b => {
                        b.style.display = '';
                    });
                    const activeTab = document.querySelector('#guideTabs .nav-link.active');
                    if (activeTab) {
                        const targetId = activeTab.getAttribute('data-bs-target');
                        const targetBlock = document.querySelector(targetId);
                        if (targetBlock) {
                            blocks.forEach(b => b.classList.remove('show', 'active'));
                            targetBlock.classList.add('show', 'active');
                        }
                    }
                    return;
                }

                blocks.forEach(block => {
                    const text = block.textContent.toLowerCase();
                    if (text.includes(term)) {
                        block.classList.add('show', 'active');
                        block.style.display = 'block';
                    } else {
                        block.classList.remove('show', 'active');
                        block.style.display = 'none';
                    }
                });
            });
        }
    });

    // JS Localization Object
    const i18n = {
        showing: <?= json_encode(__('pagination_showing')) ?>,
        of: <?= json_encode(__('pagination_of')) ?>,
        records: <?= json_encode(__('pagination_records')) ?>,
        perPage: <?= json_encode(__('pagination_per_page')) ?>,
        all: <?= json_encode(__('all')) ?>,
        confirmResetTitle: <?= json_encode(__('confirm_reset_title')) ?>,
        confirmResetText: <?= json_encode(__('confirm_reset_text')) ?>,
        confirmResetBtn: <?= json_encode(__('confirm_reset_btn')) ?>,
        confirmDeleteTitle: <?= json_encode(__('confirm_delete_title')) ?>,
        confirmDeleteText: <?= json_encode(__('confirm_delete_text')) ?>,
        confirmDeleteBtn: <?= json_encode(__('confirm_delete_btn')) ?>,
        confirmLogoutTitle: <?= json_encode(__('confirm_logout_title')) ?>,
        confirmLogoutText: <?= json_encode(__('confirm_logout_text')) ?>,
        confirmLogoutBtn: <?= json_encode(__('confirm_logout_btn')) ?>,
        confirmWaTitle: <?= json_encode(__('confirm_wa_title')) ?>,
        confirmWaText: <?= json_encode(__('confirm_wa_text')) ?>,
        confirmWaBtn: <?= json_encode(__('confirm_wa_btn')) ?>,
        confirmBroadcastTitle: <?= json_encode(__('confirm_broadcast_title')) ?>,
        confirmBroadcastText: <?= json_encode(__('confirm_broadcast_text')) ?>,
        confirmBroadcastBtn: <?= json_encode(__('confirm_broadcast_btn')) ?>,
        cancelBtn: <?= json_encode(__('cancel')) ?>,
        swalSavedTitle: <?= json_encode(__('swal_saved_title')) ?>,
        swalSentTitle: <?= json_encode(__('swal_sent_title')) ?>,
        swalFailedTitle: <?= json_encode(__('swal_failed_title')) ?>,
        swalEmptyTitle: <?= json_encode(__('swal_empty_title')) ?>,
        broadcastEmptyText: <?= json_encode(__('broadcast_empty_text')) ?>,
        broadcastProcessing: <?= json_encode(__('broadcast_processing')) ?>,
        broadcastDoneLog: <?= json_encode(__('broadcast_done_log')) ?>,
        broadcastDoneText: <?= json_encode(__('broadcast_done_text')) ?>,
        swalSuccessTitle: <?= json_encode(__('swal_success_title')) ?>,
        swalErrorTitle: <?= json_encode(__('swal_error_title')) ?>
    };

    // PAGINASI CLIENT-SIDE INTERAKTIF
    const paginationState = {};

    function initTablePagination(tableId, containerId, defaultRowsPerPage = 10) {
        paginationState[tableId] = {
            currentPage: 1,
            rowsPerPage: defaultRowsPerPage,
            containerId: containerId
        };
        renderTablePagination(tableId);
    }

    function renderTablePagination(tableId) {
        const state = paginationState[tableId];
        if (!state) return;

        const table = document.getElementById(tableId);
        const container = document.getElementById(state.containerId);
        if (!table || !container) return;

        const allRows = Array.from(table.querySelectorAll('tbody tr'));
        const visibleRows = allRows.filter(row => !row.classList.contains('filtered-out'));

        const totalRows = visibleRows.length;
        let rpp = state.rowsPerPage === 'all' ? totalRows : parseInt(state.rowsPerPage, 10);
        if (isNaN(rpp) || rpp <= 0) rpp = totalRows;

        const totalPages = Math.ceil(totalRows / rpp) || 1;
        if (state.currentPage > totalPages) state.currentPage = totalPages;
        if (state.currentPage < 1) state.currentPage = 1;

        const startIdx = (state.currentPage - 1) * rpp;
        const endIdx = startIdx + rpp;

        allRows.forEach(row => {
            row.style.display = 'none';
        });

        visibleRows.forEach((row, idx) => {
            if (idx >= startIdx && idx < endIdx) {
                row.style.display = '';
                const noCell = row.querySelector('.cell-no');
                if (noCell) {
                    noCell.textContent = idx + 1;
                }
            }
        });

        let startDisplay = totalRows > 0 ? startIdx + 1 : 0;
        let endDisplay = Math.min(endIdx, totalRows);

        let html = `<div class="text-muted small">
            ${i18n.showing} <strong>${startDisplay}</strong> - <strong>${endDisplay}</strong> ${i18n.of} <strong>${totalRows}</strong> ${i18n.records}
        </div>`;

        html += `<div class="d-flex align-items-center gap-2">`;
        html += `<div class="d-flex align-items-center gap-1 me-1">
            <small class="text-muted">${i18n.perPage}</small>
            <select class="form-select form-select-sm py-0 px-2" style="width: auto; height:28px;" onchange="changeRowsPerPage('${tableId}', this.value)">
                <option value="10" ${state.rowsPerPage == 10 ? 'selected' : ''}>10</option>
                <option value="25" ${state.rowsPerPage == 25 ? 'selected' : ''}>25</option>
                <option value="50" ${state.rowsPerPage == 50 ? 'selected' : ''}>50</option>
                <option value="100" ${state.rowsPerPage == 100 ? 'selected' : ''}>100</option>
                <option value="all" ${state.rowsPerPage == 'all' ? 'selected' : ''}>${i18n.all}</option>
            </select>
        </div>`;

        html += `<ul class="pagination pagination-sm mb-0">`;
        let prevDisabled = state.currentPage === 1 ? 'disabled' : '';
        html += `<li class="page-item ${prevDisabled}">
            <button type="button" class="page-link" onclick="goToTablePage('${tableId}', ${state.currentPage - 1})"><i class="bi bi-chevron-left"></i></button>
        </li>`;

        for (let i = 1; i <= totalPages; i++) {
            if (totalPages > 7) {
                if (i !== 1 && i !== totalPages && Math.abs(i - state.currentPage) > 1) {
                    if (i === 2 || i === totalPages - 1) {
                        html += `<li class="page-item disabled"><span class="page-link py-0 px-1">..</span></li>`;
                    }
                    continue;
                }
            }
            let active = i === state.currentPage ? 'active' : '';
            html += `<li class="page-item ${active}">
                <button type="button" class="page-link" onclick="goToTablePage('${tableId}', ${i})">${i}</button>
            </li>`;
        }

        let nextDisabled = state.currentPage === totalPages || totalPages === 0 ? 'disabled' : '';
        html += `<li class="page-item ${nextDisabled}">
            <button type="button" class="page-link" onclick="goToTablePage('${tableId}', ${state.currentPage + 1})"><i class="bi bi-chevron-right"></i></button>
        </li>`;

        html += `</ul></div>`;

        container.innerHTML = html;
    }

    function goToTablePage(tableId, page) {
        if (paginationState[tableId]) {
            paginationState[tableId].currentPage = page;
            renderTablePagination(tableId);
        }
    }

    function changeRowsPerPage(tableId, val) {
        if (paginationState[tableId]) {
            paginationState[tableId].rowsPerPage = val;
            paginationState[tableId].currentPage = 1;
            renderTablePagination(tableId);
        }
    }

    // Table Sorting State
    const tableSortState = {
        alumniTable: { key: 'nama', dir: 'asc' },
        masterSiswaTable: { key: 'nama', dir: 'asc' },
        waFollowupTable: { key: 'nama', dir: 'asc' }
    };

    function handleHeaderClick(tableId, sortKey) {
        let currentState = tableSortState[tableId] || { key: 'nama', dir: 'asc' };
        if (currentState.key === sortKey) {
            currentState.dir = currentState.dir === 'asc' ? 'desc' : 'asc';
        } else {
            currentState.key = sortKey;
            currentState.dir = (sortKey === 'tahun' || sortKey === 'angkatan' || sortKey === 'no') ? 'asc' : 'asc';
        }
        tableSortState[tableId] = currentState;

        if (tableId === 'alumniTable') {
            const sortBySelect = document.getElementById('sortBy');
            if (sortBySelect) {
                const combinedVal = currentState.key + '-' + currentState.dir;
                let found = false;
                for (let opt of sortBySelect.options) {
                    if (opt.value === combinedVal) {
                        sortBySelect.value = combinedVal;
                        found = true;
                        break;
                    }
                }
                if (!found) {
                    sortBySelect.value = currentState.key + '-asc';
                }
            }
            applyRekapanFilter();
        } else if (tableId === 'masterSiswaTable') {
            applyMasterSiswaFilter();
        } else if (tableId === 'waFollowupTable') {
            applyWaFollowupFilter();
        }
    }

    function updateHeaderIcons(tableId, currentKey, currentDir) {
        const table = document.getElementById(tableId);
        if (!table) return;

        const headers = table.querySelectorAll('th.sortable-head');
        headers.forEach(th => {
            const key = th.getAttribute('data-sort-key');
            const icon = th.querySelector('.sort-icon');

            th.classList.remove('active-sort');
            if (icon) {
                icon.className = 'bi bi-arrow-down-up ms-1 text-muted opacity-50 sort-icon';
            }

            if (key === currentKey) {
                th.classList.add('active-sort');
                if (icon) {
                    if (key === 'no' || key === 'tahun' || key === 'angkatan') {
                        icon.className = currentDir === 'asc' 
                            ? 'bi bi-sort-numeric-down ms-1 text-primary fw-bold sort-icon' 
                            : 'bi bi-sort-numeric-up-alt ms-1 text-primary fw-bold sort-icon';
                    } else {
                        icon.className = currentDir === 'asc' 
                            ? 'bi bi-sort-alpha-down ms-1 text-primary fw-bold sort-icon' 
                            : 'bi bi-sort-alpha-up-alt ms-1 text-primary fw-bold sort-icon';
                    }
                }
            }
        });
    }

    function sortTableRows(tableId, sortKey, sortDir) {
        const table = document.getElementById(tableId);
        if (!table) return;
        const tbody = table.querySelector('tbody');
        if (!tbody) return;

        const rows = Array.from(tbody.querySelectorAll('tr'));
        if (rows.length === 0) return;

        rows.sort((a, b) => {
            let valA = a.dataset[sortKey] || '';
            let valB = b.dataset[sortKey] || '';

            if (sortKey === 'no' || sortKey === 'tahun' || sortKey === 'angkatan') {
                let numA = parseFloat(valA) || 0;
                let numB = parseFloat(valB) || 0;
                return sortDir === 'asc' ? numA - numB : numB - numA;
            }

            if (sortKey === 'nisn' || sortKey === 'hp' || sortKey === 'nohp') {
                return sortDir === 'asc' 
                    ? valA.localeCompare(valB, undefined, { numeric: true, sensitivity: 'base' })
                    : valB.localeCompare(valA, undefined, { numeric: true, sensitivity: 'base' });
            }

            let cmp = valA.localeCompare(valB, 'id', { sensitivity: 'base', numeric: true });
            return sortDir === 'asc' ? cmp : -cmp;
        });

        rows.forEach(row => tbody.appendChild(row));
    }

    // Live Filter Lanjutan & Sorting (Kelas, Kategori, Tahun Lulus, SortBy, Search Text)
    function applyRekapanFilter() {
        const sortByVal = document.getElementById('sortBy') ? document.getElementById('sortBy').value : 'nama-asc';
        const parts = sortByVal.split('-');
        const sortKey = parts[0] || 'nama';
        const sortDir = parts[1] || 'asc';

        tableSortState['alumniTable'] = { key: sortKey, dir: sortDir };

        sortTableRows('alumniTable', sortKey, sortDir);
        updateHeaderIcons('alumniTable', sortKey, sortDir);

        const kelasVal = document.getElementById('filterKelas') ? document.getElementById('filterKelas').value.toLowerCase() : '';
        const katVal = document.getElementById('filterKategori') ? document.getElementById('filterKategori').value.toLowerCase() : '';
        const tahunVal = document.getElementById('filterTahun') ? document.getElementById('filterTahun').value.toLowerCase() : '';
        const searchVal = document.getElementById('searchInput') ? document.getElementById('searchInput').value.toLowerCase() : '';

        const rows = document.querySelectorAll('#alumniTable tbody tr');
        rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            const kelasCell = row.dataset.kelas ? row.dataset.kelas.toLowerCase() : (row.querySelector('.cell-kelas') ? row.querySelector('.cell-kelas').innerText.toLowerCase() : '');
            const katCell = row.dataset.kat ? row.dataset.kat.toLowerCase() : (row.querySelector('.cell-kat') ? row.querySelector('.cell-kat').innerText.toLowerCase() : '');
            const tahunCell = row.dataset.tahun ? row.dataset.tahun.toLowerCase() : (row.querySelector('.cell-tahun') ? row.querySelector('.cell-tahun').innerText.toLowerCase() : '');

            const matchSearch = text.includes(searchVal);
            const matchKelas = emptyOrMatches(kelasVal, kelasCell);
            const matchKat = emptyOrMatches(katVal, katCell);
            const matchTahun = emptyOrMatches(tahunVal, tahunCell);

            if (matchSearch && matchKelas && matchKat && matchTahun) {
                row.classList.remove('filtered-out');
            } else {
                row.classList.add('filtered-out');
            }
        });

        if (paginationState['alumniTable']) {
            paginationState['alumniTable'].currentPage = 1;
            renderTablePagination('alumniTable');
        }
    }

    // Filter & Sort Master Data Siswa
    function applyMasterSiswaFilter() {
        const sortState = tableSortState['masterSiswaTable'] || { key: 'nama', dir: 'asc' };
        sortTableRows('masterSiswaTable', sortState.key, sortState.dir);
        updateHeaderIcons('masterSiswaTable', sortState.key, sortState.dir);

        const searchVal = document.getElementById('searchSiswaInput') ? document.getElementById('searchSiswaInput').value.toLowerCase().trim() : '';
        const kelasVal = document.getElementById('filterMasterKelas') ? document.getElementById('filterMasterKelas').value.toLowerCase().trim() : '';
        const angkatanVal = document.getElementById('filterMasterAngkatan') ? document.getElementById('filterMasterAngkatan').value.toLowerCase().trim() : '';
        const statusVal = document.getElementById('filterMasterStatus') ? document.getElementById('filterMasterStatus').value.toLowerCase().trim() : '';

        const rows = document.querySelectorAll('#masterSiswaTable tbody tr');
        rows.forEach(row => {
            if (row.cells.length <= 1) return;
            const text = row.innerText.toLowerCase();
            const kelasCell = (row.dataset.kelas || '').toLowerCase();
            const angkatanCell = (row.dataset.angkatan || '').toLowerCase();
            const statusCell = (row.dataset.status || '').toLowerCase();

            const matchSearch = text.includes(searchVal);
            const matchKelas = emptyOrMatches(kelasVal, kelasCell);
            const matchAngkatan = emptyOrMatches(angkatanVal, angkatanCell);
            const matchStatus = emptyOrMatches(statusVal, statusCell);

            if (matchSearch && matchKelas && matchAngkatan && matchStatus) {
                row.classList.remove('filtered-out');
            } else {
                row.classList.add('filtered-out');
            }
        });

        if (paginationState['masterSiswaTable']) {
            paginationState['masterSiswaTable'].currentPage = 1;
            renderTablePagination('masterSiswaTable');
        }
    }

    // Filter & Sort Follow-up WhatsApp
    function applyWaFollowupFilter() {
        const sortState = tableSortState['waFollowupTable'] || { key: 'nama', dir: 'asc' };
        sortTableRows('waFollowupTable', sortState.key, sortState.dir);
        updateHeaderIcons('waFollowupTable', sortState.key, sortState.dir);

        const searchVal = document.getElementById('searchWaInput') ? document.getElementById('searchWaInput').value.toLowerCase().trim() : '';
        const kelasVal = document.getElementById('filterWaKelas') ? document.getElementById('filterWaKelas').value.toLowerCase().trim() : '';
        const angkatanVal = document.getElementById('filterWaAngkatan') ? document.getElementById('filterWaAngkatan').value.toLowerCase().trim() : '';
        const statusVal = document.getElementById('filterWaStatus') ? document.getElementById('filterWaStatus').value.toLowerCase().trim() : '';

        const rows = document.querySelectorAll('#waFollowupTable tbody tr');
        let visibleCount = 0;
        let validRowsCount = 0;

        rows.forEach(row => {
            if (row.cells.length <= 1) return;
            validRowsCount++;

            const text = row.innerText.toLowerCase();
            const kelasCell = (row.dataset.kelas || '').toLowerCase();
            const angkatanCell = (row.dataset.angkatan || '').toLowerCase();
            const followupCell = (row.dataset.followup || '').toLowerCase();

            const matchSearch = text.includes(searchVal);
            const matchKelas = emptyOrMatches(kelasVal, kelasCell);
            const matchAngkatan = emptyOrMatches(angkatanVal, angkatanCell);
            const matchFollowup = emptyOrMatches(statusVal, followupCell);

            if (matchSearch && matchKelas && matchAngkatan && matchFollowup) {
                row.classList.remove('filtered-out');
                visibleCount++;
            } else {
                row.classList.add('filtered-out');
            }
        });

        // Update Live Counter & Broadcast Button Text
        const visibleEl = document.getElementById('waVisibleCount');
        if (visibleEl) visibleEl.textContent = visibleCount;

        const btnTextEl = document.getElementById('broadcastBtnText');
        if (btnTextEl) {
            const rawKelas = document.getElementById('filterWaKelas') ? document.getElementById('filterWaKelas').value : '';
            const rawAngkatan = document.getElementById('filterWaAngkatan') ? document.getElementById('filterWaAngkatan').value : '';
            
            if (rawKelas && !rawAngkatan && !searchVal && !statusVal) {
                btnTextEl.textContent = `Kirim WA Broadcast ke Kelas ${rawKelas} (${visibleCount} Siswa)`;
            } else if (rawAngkatan && !rawKelas && !searchVal && !statusVal) {
                btnTextEl.textContent = `Kirim WA Broadcast ke Angkatan ${rawAngkatan} (${visibleCount} Siswa)`;
            } else if (searchVal || rawKelas || rawAngkatan || statusVal) {
                btnTextEl.textContent = `Kirim WA Broadcast ke Hasil Filter (${visibleCount} Siswa)`;
            } else {
                btnTextEl.textContent = `<?= __('btn_broadcast_all') ?> (${validRowsCount})`;
            }
        }

        if (paginationState['waFollowupTable']) {
            paginationState['waFollowupTable'].currentPage = 1;
            renderTablePagination('waFollowupTable');
        }
    }

    function resetWaFilter() {
        if (document.getElementById('searchWaInput')) document.getElementById('searchWaInput').value = '';
        if (document.getElementById('filterWaKelas')) document.getElementById('filterWaKelas').value = '';
        if (document.getElementById('filterWaAngkatan')) document.getElementById('filterWaAngkatan').value = '';
        if (document.getElementById('filterWaStatus')) document.getElementById('filterWaStatus').value = '';
        applyWaFollowupFilter();
    }

    function quickFilterWaKelas(kelas) {
        const sel = document.getElementById('filterWaKelas');
        if (sel) {
            sel.value = kelas;
            applyWaFollowupFilter();
        }
    }

    function quickFilterWaAngkatan(angkatan) {
        const sel = document.getElementById('filterWaAngkatan');
        if (sel) {
            sel.value = angkatan;
            applyWaFollowupFilter();
        }
    }

    function emptyOrMatches(filter, value) {
        if (!filter) return true;
        return value.includes(filter);
    }

    // Inisialisasi Paginasi & Sort Header saat Halaman Dimuat
    document.addEventListener("DOMContentLoaded", function() {
        const alumniTable = document.getElementById('alumniTable');
        if (alumniTable) {
            const headers = alumniTable.querySelectorAll('th.sortable-head');
            headers.forEach(th => {
                th.addEventListener('click', function() {
                    const key = this.getAttribute('data-sort-key');
                    if (key) handleHeaderClick('alumniTable', key);
                });
            });
        }

        const masterSiswaTable = document.getElementById('masterSiswaTable');
        if (masterSiswaTable) {
            const headers = masterSiswaTable.querySelectorAll('th.sortable-head');
            headers.forEach(th => {
                th.addEventListener('click', function() {
                    const key = this.getAttribute('data-sort-key');
                    if (key) handleHeaderClick('masterSiswaTable', key);
                });
            });
        }

        const waFollowupTable = document.getElementById('waFollowupTable');
        if (waFollowupTable) {
            const headers = waFollowupTable.querySelectorAll('th.sortable-head');
            headers.forEach(th => {
                th.addEventListener('click', function() {
                    const key = this.getAttribute('data-sort-key');
                    if (key) handleHeaderClick('waFollowupTable', key);
                });
            });
        }

        if (document.getElementById('alumniTable') && document.getElementById('alumniTablePag')) {
            initTablePagination('alumniTable', 'alumniTablePag', 10);
            applyRekapanFilter();
        }
        if (document.getElementById('masterSiswaTable') && document.getElementById('masterSiswaTablePag')) {
            initTablePagination('masterSiswaTable', 'masterSiswaTablePag', 10);
            applyMasterSiswaFilter();
        }
        if (document.getElementById('waFollowupTable') && document.getElementById('waFollowupTablePag')) {
            initTablePagination('waFollowupTable', 'waFollowupTablePag', 10);
            applyWaFollowupFilter();
        }
    });

    if (document.getElementById('filterKelas')) document.getElementById('filterKelas').addEventListener('change', applyRekapanFilter);
    if (document.getElementById('filterKategori')) document.getElementById('filterKategori').addEventListener('change', applyRekapanFilter);
    if (document.getElementById('filterTahun')) document.getElementById('filterTahun').addEventListener('change', applyRekapanFilter);
    if (document.getElementById('sortBy')) document.getElementById('sortBy').addEventListener('change', applyRekapanFilter);
    if (document.getElementById('searchInput')) document.getElementById('searchInput').addEventListener('keyup', applyRekapanFilter);

    // Live Filter Listeners Master Siswa
    if (document.getElementById('searchSiswaInput')) document.getElementById('searchSiswaInput').addEventListener('keyup', applyMasterSiswaFilter);
    if (document.getElementById('filterMasterKelas')) document.getElementById('filterMasterKelas').addEventListener('change', applyMasterSiswaFilter);
    if (document.getElementById('filterMasterAngkatan')) document.getElementById('filterMasterAngkatan').addEventListener('change', applyMasterSiswaFilter);
    if (document.getElementById('filterMasterStatus')) document.getElementById('filterMasterStatus').addEventListener('change', applyMasterSiswaFilter);

    // Live Filter Listeners WA Followup
    if (document.getElementById('searchWaInput')) document.getElementById('searchWaInput').addEventListener('keyup', applyWaFollowupFilter);
    if (document.getElementById('filterWaKelas')) document.getElementById('filterWaKelas').addEventListener('change', applyWaFollowupFilter);
    if (document.getElementById('filterWaAngkatan')) document.getElementById('filterWaAngkatan').addEventListener('change', applyWaFollowupFilter);
    if (document.getElementById('filterWaStatus')) document.getElementById('filterWaStatus').addEventListener('change', applyWaFollowupFilter);

    // Live Search Master Universitas & Jurusan
    const searchUnivJurInput = document.getElementById('searchUnivJurInput');
    if (searchUnivJurInput) {
        searchUnivJurInput.addEventListener('keyup', function() {
            const query = this.value.toLowerCase();
            const univRows = document.querySelectorAll('#univTable tbody tr');
            const jurRows = document.querySelectorAll('#jurTable tbody tr');
            
            univRows.forEach(row => { row.style.display = row.innerText.toLowerCase().includes(query) ? '' : 'none'; });
            jurRows.forEach(row => { row.style.display = row.innerText.toLowerCase().includes(query) ? '' : 'none'; });
        });
    }

    // SweetAlert2 Reset Confirmation
    function confirmReset(url, namaSiswa) {
        Swal.fire({
            title: i18n.confirmResetTitle,
            text: i18n.confirmResetText.replace('{nama}', namaSiswa),
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#f59e0b',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="bi bi-arrow-counterclockwise me-1"></i> ' + i18n.confirmResetBtn,
            cancelButtonText: i18n.cancelBtn,
            customClass: { popup: 'rounded-4 shadow' }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = url;
            }
        });
    }

    // SweetAlert2 Delete Confirmation
    function confirmDelete(url, itemName) {
        Swal.fire({
            title: i18n.confirmDeleteTitle,
            text: i18n.confirmDeleteText.replace('{nama}', itemName),
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="bi bi-trash-fill me-1"></i> ' + i18n.confirmDeleteBtn,
            cancelButtonText: i18n.cancelBtn,
            customClass: { popup: 'rounded-4 shadow' }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = url;
            }
        });
    }

    // SweetAlert2 Logout Confirmation
    function confirmLogout() {
        Swal.fire({
            title: i18n.confirmLogoutTitle,
            text: i18n.confirmLogoutText,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="bi bi-box-arrow-right me-1"></i> ' + i18n.confirmLogoutBtn,
            cancelButtonText: i18n.cancelBtn,
            customClass: { popup: 'rounded-4 shadow' }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'auth/logout.php';
            }
        });
    }

    function toggleTokenVisibility() {
        const inp = document.getElementById('api_token_input');
        const icon = document.getElementById('iconEye');
        if (inp.type === 'password') {
            inp.type = 'text';
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');
        } else {
            inp.type = 'password';
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');
        }
    }

    function insertVar(varText) {
        const textarea = document.getElementById('template_pesan_input');
        textarea.value += varText;
    }

    const formWaConfig = document.getElementById('formWaConfig');
    if (formWaConfig) {
        formWaConfig.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('template_pesan', document.getElementById('template_pesan_input').value);

            fetch('api/send_wa.php', { method: 'POST', body: formData })
            .then(r => r.json())
            .then(data => {
                Swal.fire({
                    icon: data.status === 'success' ? 'success' : 'error',
                    title: data.status === 'success' ? i18n.swalSavedTitle : i18n.swalFailedTitle,
                    text: data.message,
                    confirmButtonColor: '#2563eb',
                    customClass: { popup: 'rounded-4 shadow' }
                });
            });
        });
    }

    function saveTemplateOnly() {
        if (formWaConfig) formWaConfig.dispatchEvent(new Event('submit'));
    }

    function logDirectWa(siswaId) {
        const fd = new FormData();
        fd.append('action', 'log_direct');
        fd.append('siswa_id', siswaId);
        fetch('api/send_wa.php', { method: 'POST', body: fd });
    }

    function kirimWaSingle(siswaId, namaSiswa) {
        Swal.fire({
            title: i18n.confirmWaTitle,
            text: i18n.confirmWaText.replace('{nama}', namaSiswa),
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="bi bi-send-fill me-1"></i> ' + i18n.confirmWaBtn,
            cancelButtonText: i18n.cancelBtn,
            customClass: { popup: 'rounded-4 shadow' }
        }).then((result) => {
            if (result.isConfirmed) {
                const formData = new FormData();
                formData.append('action', 'send_single');
                formData.append('siswa_id', siswaId);
                formData.append('custom_pesan', document.getElementById('template_pesan_input').value);

                fetch('api/send_wa.php', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    Swal.fire({
                        icon: data.status === 'success' ? 'success' : 'error',
                        title: data.status === 'success' ? i18n.swalSentTitle : i18n.swalFailedTitle,
                        text: data.message,
                        confirmButtonColor: '#2563eb',
                        customClass: { popup: 'rounded-4 shadow' }
                    });
                });
            }
        });
    }

    async function broadcastSemuaWa() {
        const table = document.getElementById('waFollowupTable');
        if (!table) return;

        // Ambil hanya baris yang memenuhi filter aktif (tidak terfilter)
        const targetRows = Array.from(table.querySelectorAll('tbody tr:not(.filtered-out)'));
        const validBtns = targetRows.map(r => r.querySelector('button[onclick^="kirimWaSingle"]')).filter(b => b !== null);

        if (validBtns.length === 0) {
            Swal.fire({ icon: 'info', title: i18n.swalEmptyTitle, text: i18n.broadcastEmptyText, confirmButtonColor: '#2563eb' });
            return;
        }

        const rawKelas = document.getElementById('filterWaKelas') ? document.getElementById('filterWaKelas').value.trim() : '';
        const rawAngkatan = document.getElementById('filterWaAngkatan') ? document.getElementById('filterWaAngkatan').value.trim() : '';
        const rawSearch = document.getElementById('searchWaInput') ? document.getElementById('searchWaInput').value.trim() : '';

        let targetScopeDesc = '';
        if (rawKelas && rawAngkatan) {
            targetScopeDesc = ` (Target: Kelas ${rawKelas}, Angkatan ${rawAngkatan})`;
        } else if (rawKelas) {
            targetScopeDesc = ` (Target: Kelas ${rawKelas})`;
        } else if (rawAngkatan) {
            targetScopeDesc = ` (Target: Angkatan ${rawAngkatan})`;
        } else if (rawSearch) {
            targetScopeDesc = ` (Target: Hasil Pencarian "${rawSearch}")`;
        }

        Swal.fire({
            title: i18n.confirmBroadcastTitle,
            text: i18n.confirmBroadcastText.replace('{count}', validBtns.length) + targetScopeDesc,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#64748b',
            confirmButtonText: i18n.confirmBroadcastBtn,
            cancelButtonText: i18n.cancelBtn,
            customClass: { popup: 'rounded-4 shadow' }
        }).then(async (result) => {
            if (result.isConfirmed) {
                const container = document.getElementById('broadcastContainer');
                const progressBar = document.getElementById('broadcastProgressBar');
                const percentText = document.getElementById('broadcastPercent');
                const logBox = document.getElementById('broadcastLog');

                container.style.display = 'block';
                logBox.innerHTML = i18n.broadcastProcessing + (targetScopeDesc ? ` <strong>${targetScopeDesc}</strong>` : '') + '<br>';
                
                let total = validBtns.length;
                let successCount = 0;

                for (let i = 0; i < validBtns.length; i++) {
                    const btn = validBtns[i];
                    const onclickAttr = btn.getAttribute('onclick');
                    const match = onclickAttr.match(/kirimWaSingle\((\d+),\s*"([^"]+)"\)/);
                    if (!match) continue;

                    const siswaId = match[1];
                    const namaSiswa = match[2];

                    const formData = new FormData();
                    formData.append('action', 'send_single');
                    formData.append('siswa_id', siswaId);
                    formData.append('custom_pesan', document.getElementById('template_pesan_input').value);

                    try {
                        let res = await fetch('api/send_wa.php', { method: 'POST', body: formData });
                        let data = await res.json();
                        
                        if (data.status === 'success') {
                            successCount++;
                            logBox.innerHTML += `<span class="text-success">[${i+1}/${total}] ✅ ${data.message}</span><br>`;
                        } else {
                            logBox.innerHTML += `<span class="text-danger">[${i+1}/${total}] ❌ ${namaSiswa}: ${data.message}</span><br>`;
                        }
                    } catch (err) {
                        logBox.innerHTML += `<span class="text-danger">[${i+1}/${total}] ❌ ${namaSiswa}: Error server (${err})</span><br>`;
                    }

                    let currentPercent = Math.round(((i + 1) / total) * 100);
                    progressBar.style.width = currentPercent + '%';
                    percentText.innerText = currentPercent + '%';
                    logBox.scrollTop = logBox.scrollHeight;

                    await new Promise(r => setTimeout(r, 1000));
                }

                logBox.innerHTML += `<br><strong class="text-primary">${i18n.broadcastDoneLog.replace('{success}', successCount).replace('{total}', total)}</strong><br>`;

                Swal.fire({
                    icon: 'success',
                    title: i18n.swalSentTitle,
                    text: i18n.broadcastDoneText.replace('{success}', successCount).replace('{total}', total),
                    confirmButtonColor: '#2563eb'
                });
            }
        });
    }

    // CHART.JS DASHBOARD INITIALIZATION
    <?php if ($activeTab === 'dashboard'): ?>
    document.addEventListener("DOMContentLoaded", function() {
        const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        const textColor = isDark ? '#cbd5e1' : '#475569';
        const gridColor = isDark ? '#334155' : '#e2e8f0';

        // 1. Chart Donut Kategori Status
        const ctxDonut = document.getElementById('chartDonutKat');
        if (ctxDonut) {
            new Chart(ctxDonut, {
                type: 'doughnut',
                data: {
                    labels: [
                        '<?= __('kat_dn_short') ?>',
                        '<?= __('kat_ln_short') ?>',
                        '<?= __('kat_sel_dn_short') ?>',
                        '<?= __('kat_sel_ln_short') ?>',
                        '<?= __('kat_bekerja_short') ?>',
                        '<?= __('kat_pondok_short') ?>',
                        '<?= __('kat_gapyear_short') ?>'
                    ],
                    datasets: [{
                        data: [
                            <?= $kat_counts['Kampus DN']; ?>,
                            <?= $kat_counts['Kampus LN']; ?>,
                            <?= $kat_counts['Seleksi DN']; ?>,
                            <?= $kat_counts['Seleksi LN']; ?>,
                            <?= $kat_counts['Bekerja']; ?>,
                            <?= $kat_counts['Pondok']; ?>,
                            <?= $kat_counts['Gapyear']; ?>
                        ],
                        backgroundColor: ['#2563eb', '#06b6d4', '#f59e0b', '#6366f1', '#64748b', '#10b981', '#ef4444'],
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { 
                            position: 'bottom', 
                            labels: { 
                                boxWidth: 12, 
                                font: { family: 'Plus Jakarta Sans', size: 11 },
                                color: textColor
                            } 
                        }
                    }
                }
            });
        }

        // 2. Chart Bar Per Kelas
        const ctxBar = document.getElementById('chartBarKelas');
        if (ctxBar) {
            const labelsBar = [<?= implode(',', array_map(function($item) { return "'" . addslashes($item['kelas']) . "'"; }, $kelas_chart_data)); ?>];
            const dataSudah = [<?= implode(',', array_map(function($item) { return $item['sudah']; }, $kelas_chart_data)); ?>];
            const dataBelum = [<?= implode(',', array_map(function($item) { return $item['belum']; }, $kelas_chart_data)); ?>];

            new Chart(ctxBar, {
                type: 'bar',
                data: {
                    labels: labelsBar,
                    datasets: [
                        { label: '<?= __('stat_sudah_isi') ?>', data: dataSudah, backgroundColor: '#10b981', borderRadius: 6 },
                        { label: '<?= __('stat_belum_isi') ?>', data: dataBelum, backgroundColor: '#ef4444', borderRadius: 6 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { 
                            position: 'bottom', 
                            labels: { 
                                boxWidth: 12, 
                                font: { family: 'Plus Jakarta Sans', size: 11 },
                                color: textColor 
                            } 
                        }
                    },
                    scales: {
                        x: { 
                            grid: { display: false },
                            ticks: { color: textColor }
                        },
                        y: { 
                            beginAtZero: true, 
                            ticks: { precision: 0, color: textColor },
                            grid: { color: gridColor }
                        }
                    }
                }
            });
        }
    });
    <?php endif; ?>
</script>

<!-- MODAL EDIT PROFIL USER -->
<div class="modal fade" id="modalEditProfile" tabindex="-1" aria-labelledby="modalEditProfileLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom px-4 py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:38px; height:38px;">
                        <i class="bi bi-person-gear fs-5"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="modalEditProfileLabel"><?= __('modal_edit_profile_title') ?></h5>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="actions/edit_profile.php" method="POST">
                <input type="hidden" name="redirect_url" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']); ?>">
                <div class="modal-body p-4">
                    <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-3 mb-4">
                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px; height:48px; font-size:20px;">
                            <i class="bi bi-person-fill"></i>
                        </div>
                        <div class="lh-sm">
                            <div class="fw-bold text-dark fs-6"><?= htmlspecialchars($currentAdminData['nama_lengkap'] ?? $userNama); ?></div>
                            <small class="text-muted">@<?= htmlspecialchars($currentAdminData['username'] ?? $_SESSION['admin_username'] ?? ''); ?></small>
                            <div class="mt-1">
                                <?= $isKoordinator 
                                    ? '<span class="badge bg-warning bg-opacity-20 text-dark border border-warning-subtle px-2 py-1 rounded-pill" style="font-size:11px;">'.__('role_koordinator').'</span>' 
                                    : '<span class="badge bg-info bg-opacity-10 text-info border border-info-subtle px-2 py-1 rounded-pill" style="font-size:11px;">'.__('role_admin').'</span>'; ?>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small"><?= __('label_nama_lengkap') ?> <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                                <input type="text" name="nama_lengkap" class="form-control" value="<?= htmlspecialchars($currentAdminData['nama_lengkap'] ?? ''); ?>" required placeholder="<?= __('label_nama_lengkap') ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small"><?= __('label_username') ?> <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-at"></i></span>
                                <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($currentAdminData['username'] ?? ''); ?>" required placeholder="<?= __('label_username') ?>">
                            </div>
                        </div>
                    </div>

                    <hr class="my-4 text-secondary opacity-25">

                    <h6 class="fw-bold text-primary mb-3"><i class="bi bi-shield-lock me-1"></i> <?= __('change_password_title') ?></h6>

                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label fw-semibold small"><?= __('label_pass_lama') ?></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-key"></i></span>
                                <input type="password" name="password_lama" id="modalPassLamaInput" class="form-control" placeholder="••••••••">
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePassVis('modalPassLamaInput', 'modalEyeLama')">
                                    <i class="bi bi-eye" id="modalEyeLama"></i>
                                </button>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small"><?= __('label_pass_baru') ?></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                                <input type="password" name="password_baru" id="modalPassBaruInput" class="form-control" placeholder="••••••••">
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePassVis('modalPassBaruInput', 'modalEyeBaru')">
                                    <i class="bi bi-eye" id="modalEyeBaru"></i>
                                </button>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small"><?= __('label_konfirmasi_pass') ?></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-lock-fill"></i></span>
                                <input type="password" name="konfirmasi_password" id="modalPassKonfInput" class="form-control" placeholder="••••••••">
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePassVis('modalPassKonfInput', 'modalEyeKonf')">
                                    <i class="bi bi-eye" id="modalEyeKonf"></i>
                                </button>
                            </div>
                        </div>

                        <div class="col-md-12">
                            <small class="text-muted"><i class="bi bi-info-circle me-1"></i> <?= __('pass_change_help') ?></small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light px-4 rounded-3" data-bs-dismiss="modal"><?= __('cancel') ?></button>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold rounded-3">
                        <i class="bi bi-floppy-fill me-1"></i> <?= __('save') ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- SweetAlert2 Flash Notification Listener -->
<?php if (isset($_SESSION['swal_success'])): ?>
<script>
    Swal.fire({
        icon: 'success',
        title: '<?= addslashes(__('swal_success_title')); ?>',
        text: '<?= addslashes($_SESSION['swal_success']); ?>',
        confirmButtonColor: '#2563eb',
        customClass: { popup: 'rounded-4 shadow' }
    });
</script>
<?php unset($_SESSION['swal_success']); endif; ?>

<?php if (isset($_SESSION['swal_error'])): ?>
<script>
    Swal.fire({
        icon: 'error',
        title: '<?= addslashes(__('swal_error_title')); ?>',
        text: '<?= addslashes($_SESSION['swal_error']); ?>',
        confirmButtonColor: '#2563eb',
        customClass: { popup: 'rounded-4 shadow' }
    });
</script>
<?php unset($_SESSION['swal_error']); endif; ?>

</body>
</html>