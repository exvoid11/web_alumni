<?php 
session_start();
include 'config/koneksi.php'; 
include 'config/lang.php';
?>
<!DOCTYPE html>
<html lang="<?= $current_lang ?>" data-bs-theme="<?= $current_theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('form_hero_title') ?> - <?= __('app_title') ?></title>
    <!-- CSS Bootstrap 5 & Bootstrap Icons -->
    <link rel="icon" href="assets/img/logo.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- SweetAlert2 CSS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- jQuery (Wajib untuk Select2) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Theme & Lang JS Handler -->
    <script src="assets/js/theme-lang.js"></script>

    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #2563eb 0%, #1d4ed8 50%, #1e40af 100%);
            --hero-gradient: linear-gradient(135deg, #0f172a 0%, #1e1b4b 50%, #312e81 100%);
            --card-shadow: 0 20px 40px -15px rgba(15, 23, 42, 0.12);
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
            background: #f8fafc;
            color: #1e293b;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        /* Dark Theme Styles */
        [data-bs-theme="dark"] body {
            background-color: #0f172a !important;
            color: #f1f5f9;
        }

        [data-bs-theme="dark"] .form-card {
            background: #1e293b !important;
            color: #f8fafc;
            box-shadow: 0 20px 40px -15px rgba(0, 0, 0, 0.5);
            border: 1px solid #334155;
        }

        [data-bs-theme="dark"] .form-card-header {
            background: #1e293b !important;
            border-bottom: 1px solid #334155;
        }

        [data-bs-theme="dark"] .form-card-header h5 {
            color: #f8fafc !important;
        }

        [data-bs-theme="dark"] .step-section {
            background: #1e293b;
            border-color: #334155;
        }

        [data-bs-theme="dark"] .step-title {
            color: #f8fafc;
        }

        [data-bs-theme="dark"] .category-box {
            background: #0f172a;
            border-color: #334155;
        }

        [data-bs-theme="dark"] .student-info-preview {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            border-color: #3b82f6;
        }

        [data-bs-theme="dark"] .info-pill {
            background: #1e293b;
            border-color: #334155;
        }

        [data-bs-theme="dark"] footer {
            background: #1e293b;
            border-top-color: #334155;
            color: #94a3b8;
        }

        [data-bs-theme="dark"] .form-control,
        [data-bs-theme="dark"] .form-select {
            background-color: #0f172a;
            border-color: #334155;
            color: #f8fafc;
        }

        [data-bs-theme="dark"] .form-control:focus,
        [data-bs-theme="dark"] .form-select:focus {
            background-color: #0f172a;
            color: #f8fafc;
        }

        [data-bs-theme="dark"] .select2-container--default .select2-selection--single {
            background-color: #0f172a !important;
            border-color: #334155 !important;
        }

        [data-bs-theme="dark"] .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: #f8fafc !important;
        }

        [data-bs-theme="dark"] .select2-dropdown {
            background-color: #1e293b !important;
            border-color: #334155 !important;
            color: #f8fafc !important;
        }

        [data-bs-theme="dark"] .select2-results__option--highlighted[aria-selected] {
            background-color: #2563eb !important;
        }

        .hero-section {
            background: linear-gradient(135deg, rgba(11, 19, 36, 0.86) 0%, rgba(17, 24, 66, 0.88) 50%, rgba(23, 44, 102, 0.85) 100%),
                        url('assets/img/sekolah.jpg') center 9% / cover no-repeat;
            padding: 30px 0 90px;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: -50px;
            right: -50px;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(59, 130, 246, 0.25) 0%, rgba(0, 0, 0, 0) 70%);
            border-radius: 50%;
        }

        .hero-badge {
            background: rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #93c5fd;
            font-size: 0.85rem;
            font-weight: 600;
            padding: 6px 16px;
            border-radius: 50px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 16px;
        }

        .form-container-wrapper {
            margin-top: -65px;
            margin-bottom: 60px;
            position: relative;
            z-index: 10;
        }

        .form-card {
            border: none;
            border-radius: 24px;
            box-shadow: var(--card-shadow);
            background: #ffffff;
            overflow: hidden;
            transition: background 0.3s ease;
        }

        .form-card-header {
            background: #ffffff;
            padding: 30px 35px 20px;
            border-bottom: 1px solid #f1f5f9;
        }

        .form-card-body {
            padding: 35px;
        }

        .step-badge {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: #eff6ff;
            color: #2563eb;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
        }

        .step-title {
            font-size: 1.05rem;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
        }

        .step-section {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 24px;
            margin-bottom: 24px;
            transition: all 0.3s ease;
        }

        .category-box {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 16px;
            padding: 20px;
            margin-top: 20px;
            display: none;
            animation: fadeIn 0.3s ease-in-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .student-info-preview {
            background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%);
            border: 1px dashed #bfdbfe;
            border-radius: 14px;
            padding: 16px 20px;
            margin-top: 16px;
            display: none;
        }

        .info-pill {
            background: white;
            padding: 10px 16px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
        }

        .verify-badge-warning {
            background-color: #fef9c3 !important;
            color: #854d0e !important;
            border: 1px solid #fde047 !important;
        }
        .verify-badge-success {
            background-color: #dcfce7 !important;
            color: #15803d !important;
            border: 1px solid #86efac !important;
        }
        .verify-badge-danger {
            background-color: #fee2e2 !important;
            color: #b91c1c !important;
            border: 1px solid #fca5a5 !important;
        }
        [data-bs-theme="dark"] .verify-badge-warning {
            background-color: rgba(234, 179, 8, 0.2) !important;
            color: #fef08a !important;
            border-color: rgba(234, 179, 8, 0.4) !important;
        }
        [data-bs-theme="dark"] .verify-badge-success {
            background-color: rgba(34, 197, 94, 0.2) !important;
            color: #86efac !important;
            border-color: rgba(34, 197, 94, 0.4) !important;
        }
        [data-bs-theme="dark"] .verify-badge-danger {
            background-color: rgba(239, 68, 68, 0.2) !important;
            color: #fca5a5 !important;
            border-color: rgba(239, 68, 68, 0.4) !important;
        }

        .select2-container {
            width: 100% !important;
        }

        .select2-container--default .select2-selection--single {
            height: 50px !important;
            padding: 10px 16px !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 12px !important;
            background-color: #f8fafc !important;
            font-size: 0.95rem !important;
            display: flex !important;
            align-items: center !important;
            width: 100% !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: #1e293b !important;
            line-height: normal !important;
            padding-left: 0 !important;
            font-weight: 500 !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 48px !important;
            right: 12px !important;
        }

        .select2-container--default.select2-container--open .select2-selection--single,
        .select2-container--default .select2-selection--single:focus {
            border-color: #2563eb !important;
            background-color: #ffffff !important;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.15) !important;
        }

        .btn-submit-custom {
            background: var(--primary-gradient);
            border: none;
            color: white;
            padding: 16px 32px;
            border-radius: 14px;
            font-weight: 700;
            font-size: 1.05rem;
            box-shadow: 0 10px 20px rgba(37, 99, 235, 0.3);
            transition: all 0.3s ease;
        }

        .btn-submit-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 28px rgba(37, 99, 235, 0.4);
            color: white;
        }

        footer {
            margin-top: auto;
            padding: 24px 0;
            background: #ffffff;
            border-top: 1px solid #e2e8f0;
            text-align: center;
            color: #64748b;
        }

        .loading-spinner {
            display: none;
            width: 1rem;
            height: 1rem;
        }

        /* Comprehensive Mobile Responsiveness & UX Enhancements */
        @media (max-width: 768px) {
            .select2-container--default .select2-selection--single {
                height: 48px !important;
                font-size: 0.92rem !important;
            }
            .select2-container--default .select2-selection--single .select2-selection__arrow {
                height: 46px !important;
            }
            .form-control, .form-select {
                font-size: 0.92rem !important;
                min-height: 44px;
            }
            .info-pill {
                padding: 10px 14px;
            }
            .student-info-preview {
                padding: 14px;
            }
            #boxVerifyNisn .input-group {
                flex-direction: column;
                gap: 8px;
            }
            #boxVerifyNisn .input-group .form-control {
                border-radius: 10px !important;
                width: 100% !important;
                text-align: center;
                font-size: 1.15rem;
                letter-spacing: 3px;
                min-height: 46px;
            }
            #boxVerifyNisn .input-group .btn {
                border-radius: 10px !important;
                width: 100% !important;
                padding: 12px;
                min-height: 46px;
            }
        }

        @media (max-width: 576px) {
            .hero-section {
                padding: 15px 12px 65px;
            }
            .hero-section h1 {
                font-size: 1.55rem !important;
                line-height: 1.3;
            }
            .hero-badge {
                font-size: 0.75rem;
                padding: 4px 12px;
            }
            .form-container-wrapper {
                margin-top: -45px;
                margin-bottom: 25px;
                padding-left: 6px;
                padding-right: 6px;
            }
            .form-card {
                border-radius: 18px;
            }
            .form-card-header {
                padding: 18px 16px 12px;
            }
            .form-card-header h5 {
                font-size: 1.1rem !important;
            }
            .form-card-body {
                padding: 14px;
            }
            .step-section {
                padding: 14px;
                border-radius: 14px;
                margin-bottom: 14px;
            }
            .step-title {
                font-size: 0.95rem !important;
            }
            .category-box {
                padding: 12px;
                border-radius: 12px;
            }
            .btn-submit-custom {
                width: 100%;
                padding: 14px 16px;
                font-size: 0.98rem;
                border-radius: 12px;
            }
            .select2-dropdown {
                font-size: 0.88rem !important;
            }
        }

        [data-bs-theme="dark"] #boxVerifyNisn .input-group .form-control {
            background-color: #0f172a !important;
            color: #f8fafc !important;
            border-color: #334155 !important;
        }
        
        .header-controls .dropdown-menu {
            z-index: 1060 !important;
        }

        @media (max-width: 576px) {
            .header-controls {
                justify-content: center !important;
            }
        }
    </style>
</head>
<body>

<!-- Hero Header Section -->
<header class="hero-section">
    <!-- Header Language & Theme Controls -->
    <div class="container d-flex flex-wrap justify-content-center justify-content-sm-end align-items-center gap-2 mb-3 header-controls position-relative z-3">
        <!-- Language Selector -->
        <div class="dropdown">
            <button class="btn btn-sm btn-outline-light dropdown-toggle d-flex align-items-center gap-1 rounded-pill px-3" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-translate"></i>
                <span><?= strtoupper($current_lang) ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                <li><a class="dropdown-item d-flex align-items-center justify-content-between <?= $current_lang === 'id' ? 'active' : '' ?>" href="javascript:void(0);" data-set-lang="id"><span>Bahasa Indonesia (ID)</span> <?= $current_lang === 'id' ? '<i class="bi bi-check-lg ms-2"></i>' : '' ?></a></li>
                <li><a class="dropdown-item d-flex align-items-center justify-content-between <?= $current_lang === 'en' ? 'active' : '' ?>" href="javascript:void(0);" data-set-lang="en"><span>English (EN)</span> <?= $current_lang === 'en' ? '<i class="bi bi-check-lg ms-2"></i>' : '' ?></a></li>
            </ul>
        </div>
        <!-- Theme Toggle -->
        <button class="btn btn-sm btn-outline-light rounded-pill px-3 d-flex align-items-center gap-1 theme-toggle-btn" id="theme-toggle-btn" type="button" title="Toggle Light / Dark Mode">
            <i class="bi <?= $current_theme === 'dark' ? 'bi-moon-stars-fill text-warning' : 'bi-sun-fill text-warning' ?> theme-icon" id="theme-icon"></i>
            <span id="theme-text" class="theme-text d-none d-sm-inline" data-light-label="<?= __('theme_light') ?>" data-dark-label="<?= __('theme_dark') ?>"><?= $current_theme === 'dark' ? __('theme_dark') : __('theme_light') ?></span>
        </button>
    </div>

    <div class="container text-center">
        <div class="hero-badge mx-auto d-inline-flex align-items-center gap-2">
            <img src="assets/img/logo.png" alt="Logo SMA Negeri 1 Slawi" style="height: 22px; width: 22px; object-fit: contain;">
            <span><?= __('form_badge') ?></span>
        </div>
        <h1 class="fw-bold display-5 mb-2"><?= __('form_hero_title') ?></h1>
        <p class="text-white-50 max-w-xl mx-auto fs-6">
            <?= __('form_hero_sub') ?>
        </p>
    </div>
</header>

<!-- Main Form Section -->
<div class="container form-container-wrapper">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="form-card">
                
                <div class="form-card-header text-center">
                    <h5 class="fw-bold mb-1"><?= __('form_header_title') ?></h5>
                    <p class="text-muted small mb-0"><?= __('form_header_sub') ?></p>
                </div>

                <div class="form-card-body">
                    <form action="actions/submit.php" method="POST" id="tracerForm">
                        
                        <!-- LANGKAH 1: IDENTITAS SISWA -->
                        <div class="step-section">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="step-badge">1</div>
                                <div>
                                    <h6 class="step-title"><?= __('step1_title') ?></h6>
                                    <small class="text-muted"><?= __('step1_sub') ?></small>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold text-secondary small text-uppercase"><?= __('table_nama') ?></label>
                                <select name="siswa_id" id="siswa_id" class="form-select pilih-pencarian" required>
                                    <option value=""><?= __('select_name_placeholder') ?></option>
                                    <?php
                                    $q_siswa = $conn->query("SELECT id, nama FROM siswa WHERE status_isi = 'Belum' ORDER BY nama ASC");
                                    while($row = $q_siswa->fetch_assoc()) {
                                        echo "<option value='".$row['id']."'>".htmlspecialchars($row['nama'])."</option>";
                                    }
                                    ?>
                                </select>
                            </div>

                             <!-- Preview NISN, Kelas & No HP dengan Masking & Verification (Opsi 1 & 2) -->
                             <div class="student-info-preview" id="siswaInfoCard">
                                 <div class="d-flex align-items-center justify-content-between mb-2">
                                     <span class="badge verify-badge-warning px-3 py-1 rounded-pill small fw-semibold" id="statusVerifyBadge">
                                         <i class="bi bi-shield-lock me-1"></i> <?= __('verify_nisn_label') ?>
                                     </span>
                                     <div class="spinner-border text-primary loading-spinner" id="loadingSpinner" role="status">
                                         <span class="visually-hidden">Loading...</span>
                                     </div>
                                 </div>
                                 <div class="row g-3 mb-3">
                                     <div class="col-md-4">
                                         <div class="info-pill">
                                             <small class="text-muted d-block fw-semibold" style="font-size: 11px;"><?= __('nisn_label') ?></small>
                                             <input type="text" id="nisn" class="form-control-plaintext fw-bold p-0 font-monospace" readonly value="-">
                                         </div>
                                     </div>
                                     <div class="col-md-4">
                                         <div class="info-pill">
                                             <small class="text-muted d-block fw-semibold" style="font-size: 11px;"><?= __('kelas_label') ?></small>
                                             <input type="text" id="kelas" class="form-control-plaintext fw-bold text-primary p-0" readonly value="-">
                                         </div>
                                     </div>
                                     <div class="col-md-4">
                                         <div class="info-pill">
                                             <small class="text-muted d-block fw-semibold" style="font-size: 11px;">
                                                 <?= __('nohp_label') ?> <span class="badge bg-primary bg-opacity-10 text-primary ms-1" style="font-size:9px;"><?= __('can_change') ?></span>
                                             </small>
                                             <input type="text" name="no_hp" id="no_hp" class="form-control form-control-sm fw-bold font-monospace mt-1 border-primary-subtle" placeholder="<?= __('nohp_placeholder') ?>" value="" disabled>
                                         </div>
                                     </div>
                                 </div>

                                 <!-- BOX INPUT VERIFIKASI 4 DIGIT NISN -->
                                 <div class="p-3 bg-white bg-opacity-50 rounded-3 border border-primary-subtle shadow-sm" id="boxVerifyNisn">
                                     <label class="form-label fw-bold text-primary small mb-1 d-flex align-items-center gap-1" id="labelVerifyHeader">
                                         <i class="bi bi-key-fill"></i> <span id="labelVerifyText"><?= __('verify_nisn_label') ?></span>
                                     </label>
                                     <div class="input-group">
                                         <input type="text" id="nisn_4digit" name="nisn_4digit" class="form-control font-monospace fw-bold" maxlength="4" placeholder="<?= __('verify_nisn_placeholder') ?>" autocomplete="off">
                                         <button class="btn btn-primary fw-semibold px-3" type="button" id="btnVerifyNisn">
                                             <i class="bi bi-shield-check me-1"></i> <?= __('btn_verify') ?>
                                         </button>
                                     </div>
                                     <div id="verifyMessage" class="mt-2" style="display: none;"></div>
                                 </div>
                             </div>
                         </div>

                         <!-- PEMBERITAHUAN TERKUNCI -->
                         <div id="lockedNotice" class="alert alert-info border-0 shadow-sm rounded-4 d-flex align-items-center gap-3 p-3 my-3">
                             <div class="fs-4 text-primary"><i class="bi bi-shield-lock-fill"></i></div>
                             <div class="small fw-semibold"><?= __('step2_locked_notice') ?></div>
                         </div>

                         <!-- LANGKAH 2: PILIHAN KATEGORI UTAMA (TERKUNCI SAMPAI TERVERIFIKASI) -->
                         <div class="step-section" id="stepSection2" style="display: none;">
                             <div class="d-flex align-items-center gap-3 mb-3">
                                 <div class="step-badge">2</div>
                                 <div>
                                     <h6 class="step-title"><?= __('step2_title') ?></h6>
                                     <small class="text-muted"><?= __('step2_sub') ?></small>
                                 </div>
                             </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold text-secondary small text-uppercase"><?= __('filter_kategori') ?></label>
                                <select name="kategori" id="kategoriSelect" class="form-select form-select-lg rounded-3 fw-semibold" style="border-color: #cbd5e1;" required>
                                    <option value=""><?= __('select_kat_placeholder') ?></option>
                                    <option value="Sudah diterima kampus di dalam negeri"><?= __('kat_dn') ?></option>
                                    <option value="Sudah diterima kampus di luar negeri"><?= __('kat_ln') ?></option>
                                    <option value="Sedang proses seleksi di kampus dalam negeri"><?= __('kat_sel_dn') ?></option>
                                    <option value="Sedang proses seleksi di kampus luar negeri"><?= __('kat_sel_ln') ?></option>
                                    <option value="Bekerja"><?= __('kat_bekerja') ?></option>
                                    <option value="Belajar di Pondok"><?= __('kat_pondok') ?></option>
                                    <option value="Gapyear"><?= __('kat_gapyear') ?></option>
                                </select>
                            </div>

                            <!-- BOX INPUT PENDUKUNG KATEGORI 1: Kampus Dalam Negeri -->
                            <div class="category-box" id="box_kampus_dn">
                                <h6 class="fw-bold text-primary mb-3"><i class="bi bi-building me-1"></i> <?= __('det_dn_title') ?></h6>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small"><?= __('label_univ_name') ?></label>
                                        <select name="universitas_id" id="univ_dn_select" class="form-select pilih-pencarian-box">
                                            <option value=""><?= __('select_univ') ?></option>
                                            <option value="lainnya"><?= __('option_other_univ') ?></option>
                                            <?php
                                            $q_univ = $conn->query("SELECT * FROM universitas ORDER BY nama_univ ASC");
                                            while($r = $q_univ->fetch_assoc()) {
                                                echo "<option value='".$r['id']."'>".htmlspecialchars($r['nama_univ'])."</option>";
                                            }
                                            ?>
                                        </select>
                                        <!-- Dynamic Input Manual Universitas -->
                                        <div id="div_univ_dn_manual" class="mt-2 p-2 rounded-3 border border-primary-subtle bg-primary bg-opacity-10 shadow-sm" style="display:none;">
                                            <label class="form-label fw-semibold small text-primary mb-1">
                                                <i class="bi bi-pencil-square me-1"></i><?= __('label_input_univ_manual') ?>
                                            </label>
                                            <input type="text" name="universitas_manual_dn" id="universitas_manual_dn" class="form-control form-control-sm" placeholder="<?= __('ph_univ_manual') ?>">
                                            <small class="text-muted d-block mt-1" style="font-size: 11px;"><i class="bi bi-info-circle me-1"></i><?= __('hint_univ_manual') ?></small>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small"><?= __('label_jurusan_name') ?></label>
                                        <select name="jurusan" id="jur_dn_select" class="form-select pilih-pencarian-box">
                                            <option value=""><?= __('select_jurusan') ?></option>
                                            <option value="lainnya"><?= __('option_other_jurusan') ?></option>
                                            <?php
                                            $q_jur = $conn->query("SELECT * FROM jurusan ORDER BY nama_jurusan ASC");
                                            while($r = $q_jur->fetch_assoc()) {
                                                echo "<option value='".htmlspecialchars($r['nama_jurusan'])."'>".htmlspecialchars($r['nama_jurusan'])."</option>";
                                            }
                                            ?>
                                        </select>
                                        <!-- Dynamic Input Manual Jurusan -->
                                        <div id="div_jur_dn_manual" class="mt-2 p-2 rounded-3 border border-primary-subtle bg-primary bg-opacity-10 shadow-sm" style="display:none;">
                                            <label class="form-label fw-semibold small text-primary mb-1">
                                                <i class="bi bi-pencil-square me-1"></i><?= __('label_input_jurusan_manual') ?>
                                            </label>
                                            <input type="text" name="jurusan_manual_dn" id="jurusan_manual_dn" class="form-control form-control-sm" placeholder="<?= __('ph_jurusan_manual') ?>">
                                            <small class="text-muted d-block mt-1" style="font-size: 11px;"><i class="bi bi-info-circle me-1"></i><?= __('hint_jurusan_manual') ?></small>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold small"><?= __('jenjang_label') ?></label>
                                        <select name="jenjang_dn" class="form-select">
                                            <option value="S1">S1</option>
                                            <option value="D4">D4</option>
                                            <option value="D3">D3</option>
                                            <option value="D2">D2</option>
                                            <option value="D1">D1</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold small"><?= __('jalur_label') ?></label>
                                        <select name="jalur_masuk_dn" class="form-select">
                                            <option value="SNBP">SNBP</option>
                                            <option value="SNBT-UTBK">SNBT-UTBK</option>
                                            <option value="MANDIRI">MANDIRI</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold small"><?= __('label_tahun_masuk') ?></label>
                                        <input type="number" name="tahun_masuk_dn" class="form-control" value="<?= date('Y'); ?>">
                                    </div>

                                    <!-- Penerima Beasiswa -->
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small"><?= __('label_beasiswa') ?></label>
                                        <select name="penerima_beasiswa_dn" id="beasiswa_dn_select" class="form-select">
                                            <option value="Tidak"><?= __('no') ?></option>
                                            <option value="Ya"><?= __('yes') ?></option>
                                        </select>
                                    </div>
                                    <div class="col-md-6" id="div_beasiswa_dn" style="display:none;">
                                        <label class="form-label fw-semibold small"><?= __('label_nama_beasiswa') ?></label>
                                        <input type="text" name="nama_beasiswa_dn" class="form-control" placeholder="<?= __('ph_beasiswa') ?>">
                                    </div>

                                    <!-- Bekerja -->
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small"><?= __('label_bekerja_sambil_kuliah') ?></label>
                                        <select name="is_bekerja_dn" id="bekerja_dn_select" class="form-select">
                                            <option value="Tidak"><?= __('no') ?></option>
                                            <option value="Ya"><?= __('yes') ?></option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 d-none-bekerja-dn row g-2" id="div_bekerja_dn" style="display:none;">
                                        <div class="col-6">
                                            <label class="form-label fw-semibold small"><?= __('label_nama_kantor') ?></label>
                                            <input type="text" name="nama_kantor_dn" class="form-control" placeholder="<?= __('ph_nama_kantor') ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label fw-semibold small"><?= __('label_bidang_pekerjaan') ?></label>
                                            <input type="text" name="bidang_pekerjaan_dn" class="form-control" placeholder="<?= __('ph_bidang_pekerjaan') ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- BOX INPUT PENDUKUNG KATEGORI 2: Kampus Luar Negeri -->
                            <div class="category-box" id="box_kampus_ln">
                                <h6 class="fw-bold text-primary mb-3"><i class="bi bi-airplane me-1"></i> <?= __('det_ln_title') ?></h6>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small"><?= __('input_univ_ln') ?></label>
                                        <input type="text" name="nama_kampus_ln" class="form-control" placeholder="<?= __('ph_univ_ln') ?>">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold small"><?= __('input_country') ?></label>
                                        <input type="text" name="negara_ln" class="form-control" placeholder="<?= __('ph_negara') ?>">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold small"><?= __('label_kota') ?></label>
                                        <input type="text" name="kota_ln" class="form-control" placeholder="<?= __('ph_kota') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small"><?= __('label_jurusan_name') ?></label>
                                        <input type="text" name="jurusan_ln" class="form-control" placeholder="<?= __('ph_jurusan_ln') ?>">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold small"><?= __('jenjang_label') ?></label>
                                        <select name="jenjang_ln" class="form-select">
                                            <option value="S1">S1 / Bachelor</option>
                                            <option value="D4">D4</option>
                                            <option value="D3">D3</option>
                                            <option value="D2">D2</option>
                                            <option value="D1">D1</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold small"><?= __('label_tahun_masuk') ?></label>
                                        <input type="number" name="tahun_masuk_ln" class="form-control" value="<?= date('Y'); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small"><?= __('label_beasiswa') ?></label>
                                        <select name="penerima_beasiswa_ln" id="beasiswa_ln_select" class="form-select">
                                            <option value="Tidak"><?= __('no') ?></option>
                                            <option value="Ya"><?= __('yes') ?></option>
                                        </select>
                                    </div>
                                    <div class="col-md-6" id="div_beasiswa_ln" style="display:none;">
                                        <label class="form-label fw-semibold small"><?= __('label_nama_beasiswa') ?></label>
                                        <input type="text" name="nama_beasiswa_ln" class="form-control" placeholder="<?= __('ph_beasiswa_ln') ?>">
                                    </div>
                                </div>
                            </div>

                            <!-- BOX INPUT PENDUKUNG KATEGORI 3: Seleksi Kampus Dalam Negeri -->
                            <div class="category-box" id="box_seleksi_dn">
                                <h6 class="fw-bold text-primary mb-3"><i class="bi bi-hourglass-split me-1"></i> <?= __('det_sel_dn_title') ?></h6>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small"><?= __('label_target_univ') ?></label>
                                        <select name="universitas_id_sel_dn" id="univ_sel_dn_select" class="form-select pilih-pencarian-box">
                                            <option value=""><?= __('select_univ') ?></option>
                                            <option value="lainnya"><?= __('option_other_univ') ?></option>
                                            <?php
                                            $q_univ = $conn->query("SELECT * FROM universitas ORDER BY nama_univ ASC");
                                            while($r = $q_univ->fetch_assoc()) {
                                                echo "<option value='".$r['id']."'>".htmlspecialchars($r['nama_univ'])."</option>";
                                            }
                                            ?>
                                        </select>
                                        <!-- Dynamic Input Manual Universitas Seleksi -->
                                        <div id="div_univ_sel_dn_manual" class="mt-2 p-2 rounded-3 border border-primary-subtle bg-primary bg-opacity-10 shadow-sm" style="display:none;">
                                            <label class="form-label fw-semibold small text-primary mb-1">
                                                <i class="bi bi-pencil-square me-1"></i><?= __('label_input_univ_manual') ?>
                                            </label>
                                            <input type="text" name="universitas_manual_sel_dn" id="universitas_manual_sel_dn" class="form-control form-control-sm" placeholder="<?= __('ph_univ_manual') ?>">
                                            <small class="text-muted d-block mt-1" style="font-size: 11px;"><i class="bi bi-info-circle me-1"></i><?= __('hint_univ_manual') ?></small>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small"><?= __('label_target_jurusan') ?></label>
                                        <select name="jurusan_sel_dn" id="jur_sel_dn_select" class="form-select pilih-pencarian-box">
                                            <option value=""><?= __('select_jurusan') ?></option>
                                            <option value="lainnya"><?= __('option_other_jurusan') ?></option>
                                            <?php
                                            $q_jur = $conn->query("SELECT * FROM jurusan ORDER BY nama_jurusan ASC");
                                            while($r = $q_jur->fetch_assoc()) {
                                                echo "<option value='".htmlspecialchars($r['nama_jurusan'])."'>".htmlspecialchars($r['nama_jurusan'])."</option>";
                                            }
                                            ?>
                                        </select>
                                        <!-- Dynamic Input Manual Jurusan Seleksi -->
                                        <div id="div_jur_sel_dn_manual" class="mt-2 p-2 rounded-3 border border-primary-subtle bg-primary bg-opacity-10 shadow-sm" style="display:none;">
                                            <label class="form-label fw-semibold small text-primary mb-1">
                                                <i class="bi bi-pencil-square me-1"></i><?= __('label_input_jurusan_manual') ?>
                                            </label>
                                            <input type="text" name="jurusan_manual_sel_dn" id="jurusan_manual_sel_dn" class="form-control form-control-sm" placeholder="<?= __('ph_jurusan_manual') ?>">
                                            <small class="text-muted d-block mt-1" style="font-size: 11px;"><i class="bi bi-info-circle me-1"></i><?= __('hint_jurusan_manual') ?></small>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small"><?= __('jenjang_label') ?></label>
                                        <select name="jenjang_sel_dn" class="form-select">
                                            <option value="S1">S1</option>
                                            <option value="D4">D4</option>
                                            <option value="D3">D3</option>
                                            <option value="D2">D2</option>
                                            <option value="D1">D1</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small"><?= __('jalur_label') ?></label>
                                        <select name="jalur_masuk_sel_dn" class="form-select">
                                            <option value="SNBP">SNBP</option>
                                            <option value="SNBT-UTBK">SNBT-UTBK</option>
                                            <option value="MANDIRI">MANDIRI</option>
                                        </select>
                                    </div>
                                    <div class="col-md-12">
                                        <label class="form-label fw-semibold small"><?= __('label_kegiatan_seleksi') ?></label>
                                        <textarea name="kegiatan_harian_sel_dn" class="form-control" rows="3" placeholder="<?= __('ph_kegiatan_seleksi_dn') ?>"></textarea>
                                    </div>
                                </div>
                            </div>

                            <!-- BOX INPUT PENDUKUNG KATEGORI 4: Seleksi Kampus Luar Negeri -->
                            <div class="category-box" id="box_seleksi_ln">
                                <h6 class="fw-bold text-primary mb-3"><i class="bi bi-globe me-1"></i> <?= __('det_sel_ln_title') ?></h6>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small"><?= __('label_target_campus_ln') ?></label>
                                        <input type="text" name="nama_kampus_sel_ln" class="form-control" placeholder="<?= __('ph_target_campus_ln') ?>">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold small"><?= __('input_country') ?></label>
                                        <input type="text" name="negara_sel_ln" class="form-control" placeholder="<?= __('ph_negara') ?>">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold small"><?= __('label_kota') ?></label>
                                        <input type="text" name="kota_sel_ln" class="form-control" placeholder="<?= __('ph_kota') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small"><?= __('label_jurusan_name') ?></label>
                                        <input type="text" name="jurusan_sel_ln" class="form-control" placeholder="<?= __('ph_jurusan_ln') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small"><?= __('jenjang_label') ?></label>
                                        <select name="jenjang_sel_ln" class="form-select">
                                            <option value="S1">S1 / Bachelor</option>
                                            <option value="D4">D4</option>
                                            <option value="D3">D3</option>
                                            <option value="D2">D2</option>
                                            <option value="D1">D1</option>
                                        </select>
                                    </div>
                                    <div class="col-md-12">
                                        <label class="form-label fw-semibold small"><?= __('label_kegiatan_seleksi') ?></label>
                                        <textarea name="kegiatan_harian_sel_ln" class="form-control" rows="3" placeholder="<?= __('ph_kegiatan_seleksi_ln') ?>"></textarea>
                                    </div>
                                </div>
                            </div>

                            <!-- BOX INPUT PENDUKUNG KATEGORI 5: Bekerja -->
                            <div class="category-box" id="box_bekerja">
                                <h6 class="fw-bold text-primary mb-3"><i class="bi bi-briefcase me-1"></i> <?= __('det_kerja_title') ?></h6>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small"><?= __('nama_perusahaan') ?></label>
                                        <input type="text" name="nama_kantor_kerja" class="form-control" placeholder="<?= __('ph_nama_kantor') ?>">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold small"><?= __('label_tahun_kerja') ?></label>
                                        <input type="number" name="tahun_masuk_kerja" class="form-control" value="<?= date('Y'); ?>">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold small"><?= __('posisi_pekerjaan') ?></label>
                                        <input type="text" name="bidang_pekerjaan_kerja" class="form-control" placeholder="<?= __('ph_bidang_pekerjaan') ?>">
                                    </div>
                                </div>
                            </div>

                            <!-- BOX INPUT PENDUKUNG KATEGORI 6: Belajar di Pondok -->
                            <div class="category-box" id="box_pondok">
                                <h6 class="fw-bold text-primary mb-3"><i class="bi bi-moon-stars me-1"></i> <?= __('det_pondok_title') ?></h6>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small"><?= __('nama_pondok') ?></label>
                                        <input type="text" name="nama_pondok" class="form-control" placeholder="<?= __('ph_nama_pondok') ?>">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold small"><?= __('label_tahun_masuk') ?></label>
                                        <input type="number" name="tahun_masuk_pondok" class="form-control" value="<?= date('Y'); ?>">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold small"><?= __('label_pendidikan_pondok') ?></label>
                                        <input type="text" name="pendidikan_diikuti_pondok" class="form-control" placeholder="<?= __('ph_pendidikan_pondok') ?>">
                                    </div>
                                </div>
                            </div>

                            <!-- BOX INPUT PENDUKUNG KATEGORI 7: Gapyear -->
                            <div class="category-box" id="box_gapyear">
                                <h6 class="fw-bold text-primary mb-3"><i class="bi bi-pause-circle me-1"></i> <?= __('det_gapyear_title') ?></h6>
                                <div class="row g-3">
                                    <div class="col-md-12">
                                        <label class="form-label fw-semibold small"><?= __('label_kegiatan_harian') ?></label>
                                        <textarea name="kegiatan_harian_gapyear" class="form-control" rows="3" placeholder="<?= __('ph_kegiatan_harian_gapyear') ?>"></textarea>
                                    </div>
                                    <div class="col-md-12">
                                        <label class="form-label fw-semibold small"><?= __('label_rencana_gapyear') ?></label>
                                        <textarea name="rencana_gapyear" class="form-control" rows="3" placeholder="<?= __('ph_rencana_gapyear') ?>"></textarea>
                                    </div>
                                </div>
                            </div>

                        </div>

                        <!-- TOMBOL SUBMIT -->
                        <div class="d-grid mt-4">
                            <button type="submit" class="btn btn-submit-custom d-flex align-items-center justify-content-center gap-2">
                                <i class="bi bi-send-fill fs-5"></i>
                                <span><?= __('submit_btn') ?></span>
                            </button>
                        </div>

                    </form>
                </div>
            </div>

            <div class="text-center mt-4">
                <small class="text-muted"><?= __('admin_login_prompt') ?> <a href="auth/login.php" class="text-decoration-none fw-bold text-primary"><?= __('login_header') ?> <i class="bi bi-arrow-right"></i></a></small>
            </div>
        </div>
    </div>
</div>

<footer>
    <div class="container">
        <p class="mb-0">&copy; <?= date('Y'); ?> <?= __('footer_text') ?></p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    $(document).ready(function() {
        var isVerified = false;

        $('.pilih-pencarian, .pilih-pencarian-box').select2({
            width: '100%',
            language: { noResults: function() { return <?= json_encode(__('no_data')) ?>; } }
        });

        $('#siswa_id').on('change', function() {
            var siswaId = $(this).val();
            var infoCard = $('#siswaInfoCard');
            var spinner = $('#loadingSpinner');
            
            isVerified = false;
            $('#stepSection2').slideUp(200);
            $('#lockedNotice').slideDown(200);
            $('#nisn_4digit').val('');
            $('#verifyMessage').hide();
            $('#no_hp').prop('disabled', true).val('');
            $('#nisn').val('-');
            $('#kelas').val('-');
            $('#statusVerifyBadge').removeClass('verify-badge-success verify-badge-danger').addClass('verify-badge-warning').html('<i class="bi bi-shield-lock me-1"></i> <?= addslashes(__('verify_nisn_label')) ?>');
            
            if (siswaId) {
                infoCard.slideDown(200);
                spinner.show();
                
                fetch('api/get_siswa.php?id=' + siswaId)
                .then(response => response.json())
                .then(data => {
                    spinner.hide();
                    $('#nisn').val(data.nisn_masked || '******');
                    $('#kelas').val(data.kelas || '-');
                    $('#no_hp').val(data.hp_masked || '08**********');

                    if (!data.has_nisn) {
                        if (data.has_hp) {
                            $('#labelVerifyText').text('Verifikasi Identitas (4 Digit Terakhir No. HP)');
                            $('#nisn_4digit').attr('placeholder', 'Ketik 4 digit terakhir No. HP terdaftar');
                        } else {
                            $('#labelVerifyText').text('Verifikasi Identitas (Buka Formulir)');
                            $('#nisn_4digit').val('0000').attr('placeholder', 'Ketik 0000');
                        }
                    } else {
                        $('#labelVerifyText').text(<?= json_encode(__('verify_nisn_label')) ?>);
                        $('#nisn_4digit').attr('placeholder', <?= json_encode(__('verify_nisn_placeholder')) ?>);
                    }
                })
                .catch(err => {
                    spinner.hide();
                    console.error("Error fetching siswa:", err);
                });
            } else {
                infoCard.slideUp(200);
            }
        });

        function performVerification() {
            var siswaId = $('#siswa_id').val();
            var digits = $('#nisn_4digit').val().trim();
            var msgBox = $('#verifyMessage');
            
            if (!siswaId) {
                Swal.fire({ icon: 'warning', text: <?= json_encode(__('swal_select_name_warning')) ?>, confirmButtonColor: '#2563eb' });
                return;
            }
            
            if (digits.length !== 4) {
                msgBox.removeClass().addClass('alert alert-danger py-2 mb-0 small fw-semibold').html('<i class="bi bi-exclamation-triangle-fill me-1"></i> ' + <?= json_encode(__('swal_4digits_warning')) ?>).slideDown(150);
                return;
            }
            
            msgBox.removeClass().addClass('alert alert-info py-2 mb-0 small fw-semibold').html('<i class="spinner-border spinner-border-sm me-1"></i> ' + <?= json_encode(__('verifying_text')) ?>).slideDown(150);
            
            $.ajax({
                url: 'api/verify_siswa.php',
                type: 'POST',
                data: { id: siswaId, nisn_4digit: digits },
                dataType: 'json',
                success: function(res) {
                    if (res.success) {
                        isVerified = true;
                        $('#nisn').val(res.nisn);
                        $('#no_hp').prop('disabled', false).val(res.no_hp || '');
                        $('#kelas').val(res.kelas);
                        
                        $('#statusVerifyBadge').removeClass('verify-badge-warning verify-badge-danger').addClass('verify-badge-success').html('<i class="bi bi-check-circle-fill me-1"></i> <?= addslashes(__('verify_success')) ?>');
                        msgBox.removeClass().addClass('alert alert-success py-2 mb-0 small fw-semibold').html('<i class="bi bi-check-circle-fill me-1"></i> ' + res.message).slideDown(150);
                        
                        $('#lockedNotice').slideUp(200);
                        $('#stepSection2').slideDown(300);
                    } else {
                        isVerified = false;
                        $('#stepSection2').slideUp(200);
                        $('#lockedNotice').slideDown(200);
                        $('#statusVerifyBadge').removeClass('verify-badge-warning verify-badge-success').addClass('verify-badge-danger').html('<i class="bi bi-x-circle-fill me-1"></i> <?= addslashes(__('verify_failed')) ?>');
                        msgBox.removeClass().addClass('alert alert-danger py-2 mb-0 small fw-semibold').html('<i class="bi bi-x-circle-fill me-1"></i> ' + res.message).slideDown(150);
                    }
                },
                error: function() {
                    msgBox.removeClass().addClass('alert alert-danger py-2 mb-0 small fw-semibold').html('<i class="bi bi-exclamation-triangle-fill me-1"></i> ' + <?= json_encode(__('server_conn_error')) ?>).slideDown(150);
                }
            });
        }

        $('#btnVerifyNisn').on('click', function() {
            performVerification();
        });

        $('#nisn_4digit').on('keyup', function(e) {
            if ($(this).val().trim().length === 4) {
                performVerification();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                performVerification();
            }
        });

        $('#tracerForm').on('submit', function(e) {
            if (!isVerified) {
                e.preventDefault();
                Swal.fire({
                    icon: 'warning',
                    title: <?= json_encode(__('swal_verify_warning_title')) ?>,
                    text: <?= json_encode(__('swal_verify_warning_text')) ?>,
                    confirmButtonColor: '#2563eb'
                });
                return false;
            }

            var kat = $('#kategoriSelect').val();
            if (kat === 'Sudah diterima kampus di dalam negeri') {
                if ($('#univ_dn_select').val() === 'lainnya' && !$('#universitas_manual_dn').val().trim()) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'warning',
                        title: <?= json_encode(__('swal_verify_warning_title')) ?>,
                        text: <?= json_encode(__('swal_manual_univ_empty')) ?>,
                        confirmButtonColor: '#2563eb'
                    });
                    $('#universitas_manual_dn').focus();
                    return false;
                }
                if ($('#jur_dn_select').val() === 'lainnya' && !$('#jurusan_manual_dn').val().trim()) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'warning',
                        title: <?= json_encode(__('swal_verify_warning_title')) ?>,
                        text: <?= json_encode(__('swal_manual_jurusan_empty')) ?>,
                        confirmButtonColor: '#2563eb'
                    });
                    $('#jurusan_manual_dn').focus();
                    return false;
                }
            } else if (kat === 'Sedang proses seleksi di kampus dalam negeri') {
                if ($('#univ_sel_dn_select').val() === 'lainnya' && !$('#universitas_manual_sel_dn').val().trim()) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'warning',
                        title: <?= json_encode(__('swal_verify_warning_title')) ?>,
                        text: <?= json_encode(__('swal_manual_univ_empty')) ?>,
                        confirmButtonColor: '#2563eb'
                    });
                    $('#universitas_manual_sel_dn').focus();
                    return false;
                }
                if ($('#jur_sel_dn_select').val() === 'lainnya' && !$('#jurusan_manual_sel_dn').val().trim()) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'warning',
                        title: <?= json_encode(__('swal_verify_warning_title')) ?>,
                        text: <?= json_encode(__('swal_manual_jurusan_empty')) ?>,
                        confirmButtonColor: '#2563eb'
                    });
                    $('#jurusan_manual_sel_dn').focus();
                    return false;
                }
            }
        });

        $('#kategoriSelect').on('change', function() {
            var val = $(this).val();
            $('.category-box').hide();
            
            if (val === 'Sudah diterima kampus di dalam negeri') {
                $('#box_kampus_dn').slideDown(250);
            } else if (val === 'Sudah diterima kampus di luar negeri') {
                $('#box_kampus_ln').slideDown(250);
            } else if (val === 'Sedang proses seleksi di kampus dalam negeri') {
                $('#box_seleksi_dn').slideDown(250);
            } else if (val === 'Sedang proses seleksi di kampus luar negeri') {
                $('#box_seleksi_ln').slideDown(250);
            } else if (val === 'Bekerja') {
                $('#box_bekerja').slideDown(250);
            } else if (val === 'Belajar di Pondok') {
                $('#box_pondok').slideDown(250);
            } else if (val === 'Gapyear') {
                $('#box_gapyear').slideDown(250);
            }
        });

        // Event handler toggle manual input Universitas & Jurusan DN
        $('#univ_dn_select').on('change', function() {
            if ($(this).val() === 'lainnya') {
                $('#div_univ_dn_manual').slideDown(200);
                $('#universitas_manual_dn').prop('required', true).focus();
            } else {
                $('#div_univ_dn_manual').slideUp(200);
                $('#universitas_manual_dn').prop('required', false).val('');
            }
        });

        $('#jur_dn_select').on('change', function() {
            if ($(this).val() === 'lainnya') {
                $('#div_jur_dn_manual').slideDown(200);
                $('#jurusan_manual_dn').prop('required', true).focus();
            } else {
                $('#div_jur_dn_manual').slideUp(200);
                $('#jurusan_manual_dn').prop('required', false).val('');
            }
        });

        // Event handler toggle manual input Universitas & Jurusan Seleksi DN
        $('#univ_sel_dn_select').on('change', function() {
            if ($(this).val() === 'lainnya') {
                $('#div_univ_sel_dn_manual').slideDown(200);
                $('#universitas_manual_sel_dn').prop('required', true).focus();
            } else {
                $('#div_univ_sel_dn_manual').slideUp(200);
                $('#universitas_manual_sel_dn').prop('required', false).val('');
            }
        });

        $('#jur_sel_dn_select').on('change', function() {
            if ($(this).val() === 'lainnya') {
                $('#div_jur_sel_dn_manual').slideDown(200);
                $('#jurusan_manual_sel_dn').prop('required', true).focus();
            } else {
                $('#div_jur_sel_dn_manual').slideUp(200);
                $('#jurusan_manual_sel_dn').prop('required', false).val('');
            }
        });

        $('#beasiswa_dn_select').on('change', function() {
            if ($(this).val() === 'Ya') $('#div_beasiswa_dn').slideDown(200);
            else $('#div_beasiswa_dn').slideUp(200);
        });

        $('#bekerja_dn_select').on('change', function() {
            if ($(this).val() === 'Ya') $('#div_bekerja_dn').slideDown(200);
            else $('#div_bekerja_dn').slideUp(200);
        });

        $('#beasiswa_ln_select').on('change', function() {
            if ($(this).val() === 'Ya') $('#div_beasiswa_ln').slideDown(200);
            else $('#div_beasiswa_ln').slideUp(200);
        });
    });
</script>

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