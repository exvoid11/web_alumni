<?php
session_start();
include '../config/koneksi.php';
include '../config/lang.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $siswa_id    = isset($_POST['siswa_id']) ? intval($_POST['siswa_id']) : 0;
    $nisn_4digit = isset($_POST['nisn_4digit']) ? trim($_POST['nisn_4digit']) : '';
    $kategori    = isset($_POST['kategori']) ? trim($_POST['kategori']) : '';

    if ($siswa_id <= 0 || empty($kategori)) {
        $_SESSION['swal_error'] = __('err_fill_all');
        header("Location: ../index.php");
        exit();
    }

    // Server-side NISN / HP verification check
    $stmt_check = $conn->prepare("SELECT nisn, no_hp, angkatan FROM siswa WHERE id = ?");
    $stmt_check->bind_param("i", $siswa_id);
    $stmt_check->execute();
    $res_check = $stmt_check->get_result();

    if ($res_check && $res_check->num_rows > 0) {
        $data_check = $res_check->fetch_assoc();
        $raw_nisn   = trim($data_check['nisn'] ?? '');
        $raw_hp     = preg_replace('/[^0-9]/', '', $data_check['no_hp'] ?? '');
        $last4_db   = (strlen($raw_nisn) >= 4) ? substr($raw_nisn, -4) : $raw_nisn;
        $last4_hp   = (strlen($raw_hp) >= 4) ? substr($raw_hp, -4) : $raw_hp;

        // Verifikasi NISN utama, atau fallback verifikasi nomor HP jika NISN kosong di DB
        if (!empty($raw_nisn)) {
            if ($last4_db !== $nisn_4digit) {
                $_SESSION['swal_error'] = __('err_verify_failed');
                header("Location: ../index.php");
                exit();
            }
        } elseif (!empty($raw_hp)) {
            if ($last4_hp !== $nisn_4digit && $nisn_4digit !== '0000') {
                $_SESSION['swal_error'] = __('err_verify_failed');
                header("Location: ../index.php");
                exit();
            }
        }

        // Tentukan tahun lulus dinamis berdasarkan angkatan siswa (fallback: tahun saat ini)
        if (!empty($data_check['angkatan']) && is_numeric($data_check['angkatan'])) {
            $tahun_lulus = strval($data_check['angkatan']);
        } else {
            $tahun_lulus = date("Y");
        }
    } else {
        $_SESSION['swal_error'] = __('no_siswa_data');
        header("Location: ../index.php");
        exit();
    }

    $univ_id            = NULL;
    $jurusan            = NULL;
    $jenjang            = NULL;
    $jalur_masuk        = NULL;
    $tahun_masuk        = NULL;
    $penerima_beasiswa  = 'Tidak';
    $nama_beasiswa      = NULL;
    $is_bekerja         = 'Tidak';
    $nama_kantor        = NULL;
    $bidang_pekerjaan   = NULL;
    $negara             = NULL;
    $kota               = NULL;
    $kegiatan_harian    = NULL;
    $pendidikan_diikuti = NULL;
    $rencana_gapyear    = NULL;
    $nama_kampus_text   = NULL;

    if ($kategori === 'Sudah diterima kampus di dalam negeri') {
        // Cek Universitas (Dropdown vs Manual)
        if (!empty($_POST['universitas_id']) && $_POST['universitas_id'] === 'lainnya') {
            $manual_univ = !empty($_POST['universitas_manual_dn']) ? trim($_POST['universitas_manual_dn']) : '';
            if (!empty($manual_univ)) {
                $checkU = $conn->prepare("SELECT id, nama_univ FROM universitas WHERE LOWER(nama_univ) = LOWER(?)");
                $checkU->bind_param("s", $manual_univ);
                $checkU->execute();
                $resU = $checkU->get_result();
                if ($resU && $resU->num_rows > 0) {
                    $rowU = $resU->fetch_assoc();
                    $univ_id = $rowU['id'];
                    $nama_kampus_text = $rowU['nama_univ'];
                } else {
                    $insU = $conn->prepare("INSERT INTO universitas (nama_univ) VALUES (?)");
                    $insU->bind_param("s", $manual_univ);
                    if ($insU->execute()) {
                        $univ_id = $insU->insert_id;
                    }
                    $nama_kampus_text = $manual_univ;
                }
            }
        } else {
            $univ_id = !empty($_POST['universitas_id']) ? intval($_POST['universitas_id']) : NULL;
        }

        // Cek Jurusan (Dropdown vs Manual)
        if (!empty($_POST['jurusan']) && $_POST['jurusan'] === 'lainnya') {
            $manual_jur = !empty($_POST['jurusan_manual_dn']) ? trim($_POST['jurusan_manual_dn']) : '';
            if (!empty($manual_jur)) {
                $jurusan = $manual_jur;
                $checkJ = $conn->prepare("SELECT id FROM jurusan WHERE LOWER(nama_jurusan) = LOWER(?)");
                $checkJ->bind_param("s", $manual_jur);
                $checkJ->execute();
                $resJ = $checkJ->get_result();
                if ($resJ && $resJ->num_rows == 0) {
                    $insJ = $conn->prepare("INSERT INTO jurusan (nama_jurusan) VALUES (?)");
                    $insJ->bind_param("s", $manual_jur);
                    $insJ->execute();
                }
            }
        } else {
            $jurusan = !empty($_POST['jurusan']) ? trim($_POST['jurusan']) : NULL;
        }

        $jenjang           = !empty($_POST['jenjang_dn']) ? trim($_POST['jenjang_dn']) : NULL;
        $jalur_masuk       = !empty($_POST['jalur_masuk_dn']) ? trim($_POST['jalur_masuk_dn']) : NULL;
        $tahun_masuk       = !empty($_POST['tahun_masuk_dn']) ? trim($_POST['tahun_masuk_dn']) : NULL;
        $penerima_beasiswa = !empty($_POST['penerima_beasiswa_dn']) ? trim($_POST['penerima_beasiswa_dn']) : 'Tidak';
        if ($penerima_beasiswa === 'Ya') {
            $nama_beasiswa = !empty($_POST['nama_beasiswa_dn']) ? trim($_POST['nama_beasiswa_dn']) : NULL;
        }
        $is_bekerja        = !empty($_POST['is_bekerja_dn']) ? trim($_POST['is_bekerja_dn']) : 'Tidak';
        if ($is_bekerja === 'Ya') {
            $nama_kantor      = !empty($_POST['nama_kantor_dn']) ? trim($_POST['nama_kantor_dn']) : NULL;
            $bidang_pekerjaan = !empty($_POST['bidang_pekerjaan_dn']) ? trim($_POST['bidang_pekerjaan_dn']) : NULL;
        }
    } 
    elseif ($kategori === 'Sudah diterima kampus di luar negeri') {
        $nama_kampus_text  = !empty($_POST['nama_kampus_ln']) ? trim($_POST['nama_kampus_ln']) : NULL;
        $negara            = !empty($_POST['negara_ln']) ? trim($_POST['negara_ln']) : NULL;
        $kota              = !empty($_POST['kota_ln']) ? trim($_POST['kota_ln']) : NULL;
        $jurusan           = !empty($_POST['jurusan_ln']) ? trim($_POST['jurusan_ln']) : NULL;
        $jenjang           = !empty($_POST['jenjang_ln']) ? trim($_POST['jenjang_ln']) : NULL;
        $tahun_masuk       = !empty($_POST['tahun_masuk_ln']) ? trim($_POST['tahun_masuk_ln']) : NULL;
        $penerima_beasiswa = !empty($_POST['penerima_beasiswa_ln']) ? trim($_POST['penerima_beasiswa_ln']) : 'Tidak';
        if ($penerima_beasiswa === 'Ya') {
            $nama_beasiswa = !empty($_POST['nama_beasiswa_ln']) ? trim($_POST['nama_beasiswa_ln']) : NULL;
        }
    } 
    elseif ($kategori === 'Sedang proses seleksi di kampus dalam negeri') {
        // Cek Universitas Seleksi (Dropdown vs Manual)
        if (!empty($_POST['universitas_id_sel_dn']) && $_POST['universitas_id_sel_dn'] === 'lainnya') {
            $manual_univ = !empty($_POST['universitas_manual_sel_dn']) ? trim($_POST['universitas_manual_sel_dn']) : '';
            if (!empty($manual_univ)) {
                $checkU = $conn->prepare("SELECT id, nama_univ FROM universitas WHERE LOWER(nama_univ) = LOWER(?)");
                $checkU->bind_param("s", $manual_univ);
                $checkU->execute();
                $resU = $checkU->get_result();
                if ($resU && $resU->num_rows > 0) {
                    $rowU = $resU->fetch_assoc();
                    $univ_id = $rowU['id'];
                    $nama_kampus_text = $rowU['nama_univ'];
                } else {
                    $insU = $conn->prepare("INSERT INTO universitas (nama_univ) VALUES (?)");
                    $insU->bind_param("s", $manual_univ);
                    if ($insU->execute()) {
                        $univ_id = $insU->insert_id;
                    }
                    $nama_kampus_text = $manual_univ;
                }
            }
        } else {
            $univ_id = !empty($_POST['universitas_id_sel_dn']) ? intval($_POST['universitas_id_sel_dn']) : NULL;
        }

        // Cek Jurusan Seleksi (Dropdown vs Manual)
        if (!empty($_POST['jurusan_sel_dn']) && $_POST['jurusan_sel_dn'] === 'lainnya') {
            $manual_jur = !empty($_POST['jurusan_manual_sel_dn']) ? trim($_POST['jurusan_manual_sel_dn']) : '';
            if (!empty($manual_jur)) {
                $jurusan = $manual_jur;
                $checkJ = $conn->prepare("SELECT id FROM jurusan WHERE LOWER(nama_jurusan) = LOWER(?)");
                $checkJ->bind_param("s", $manual_jur);
                $checkJ->execute();
                $resJ = $checkJ->get_result();
                if ($resJ && $resJ->num_rows == 0) {
                    $insJ = $conn->prepare("INSERT INTO jurusan (nama_jurusan) VALUES (?)");
                    $insJ->bind_param("s", $manual_jur);
                    $insJ->execute();
                }
            }
        } else {
            $jurusan = !empty($_POST['jurusan_sel_dn']) ? trim($_POST['jurusan_sel_dn']) : NULL;
        }

        $jenjang         = !empty($_POST['jenjang_sel_dn']) ? trim($_POST['jenjang_sel_dn']) : NULL;
        $jalur_masuk     = !empty($_POST['jalur_masuk_sel_dn']) ? trim($_POST['jalur_masuk_sel_dn']) : NULL;
        $kegiatan_harian = !empty($_POST['kegiatan_harian_sel_dn']) ? trim($_POST['kegiatan_harian_sel_dn']) : NULL;
    } 
    elseif ($kategori === 'Sedang proses seleksi di kampus luar negeri') {
        $nama_kampus_text = !empty($_POST['nama_kampus_sel_ln']) ? trim($_POST['nama_kampus_sel_ln']) : NULL;
        $negara           = !empty($_POST['negara_sel_ln']) ? trim($_POST['negara_sel_ln']) : NULL;
        $kota             = !empty($_POST['kota_sel_ln']) ? trim($_POST['kota_sel_ln']) : NULL;
        $jurusan          = !empty($_POST['jurusan_sel_ln']) ? trim($_POST['jurusan_sel_ln']) : NULL;
        $jenjang          = !empty($_POST['jenjang_sel_ln']) ? trim($_POST['jenjang_sel_ln']) : NULL;
        $kegiatan_harian  = !empty($_POST['kegiatan_harian_sel_ln']) ? trim($_POST['kegiatan_harian_sel_ln']) : NULL;
    } 
    elseif ($kategori === 'Bekerja') {
        $is_bekerja       = 'Ya';
        $nama_kantor      = !empty($_POST['nama_kantor_kerja']) ? trim($_POST['nama_kantor_kerja']) : NULL;
        $tahun_masuk      = !empty($_POST['tahun_masuk_kerja']) ? trim($_POST['tahun_masuk_kerja']) : NULL;
        $bidang_pekerjaan = !empty($_POST['bidang_pekerjaan_kerja']) ? trim($_POST['bidang_pekerjaan_kerja']) : NULL;
    } 
    elseif ($kategori === 'Belajar di Pondok') {
        $nama_kantor        = !empty($_POST['nama_pondok']) ? trim($_POST['nama_pondok']) : NULL;
        $tahun_masuk        = !empty($_POST['tahun_masuk_pondok']) ? trim($_POST['tahun_masuk_pondok']) : NULL;
        $pendidikan_diikuti = !empty($_POST['pendidikan_diikuti_pondok']) ? trim($_POST['pendidikan_diikuti_pondok']) : NULL;
    } 
    elseif ($kategori === 'Gapyear') {
        $kegiatan_harian = !empty($_POST['kegiatan_harian_gapyear']) ? trim($_POST['kegiatan_harian_gapyear']) : NULL;
        $rencana_gapyear = !empty($_POST['rencana_gapyear']) ? trim($_POST['rencana_gapyear']) : NULL;
    }

    $stmt = $conn->prepare("INSERT INTO alumni_tracker 
        (siswa_id, universitas_id, jurusan, tahun_lulus, kategori, jenjang, jalur_masuk, tahun_masuk, penerima_beasiswa, nama_beasiswa, is_bekerja, nama_kantor, bidang_pekerjaan, negara, kota, kegiatan_harian, pendidikan_diikuti, rencana_gapyear, nama_kampus_text) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $stmt->bind_param("iisssssssssssssssss", 
        $siswa_id, $univ_id, $jurusan, $tahun_lulus, $kategori, $jenjang, $jalur_masuk, $tahun_masuk, 
        $penerima_beasiswa, $nama_beasiswa, $is_bekerja, $nama_kantor, $bidang_pekerjaan, $negara, $kota, 
        $kegiatan_harian, $pendidikan_diikuti, $rencana_gapyear, $nama_kampus_text
    );

    // Update status dan sinkronkan angkatan di tabel siswa menggunakan Prepared Statement
    $stmt_up_siswa = $conn->prepare("UPDATE siswa SET status_isi = 'Sudah', angkatan = COALESCE(NULLIF(angkatan, ''), ?) WHERE id = ?");
    $stmt_up_siswa->bind_param("si", $tahun_lulus, $siswa_id);

    // Update No HP jika diisi/diubah alumni saat mengisi tracer
    if (!empty($_POST['no_hp'])) {
        $no_hp_input = trim($_POST['no_hp']);
        $stmt_hp = $conn->prepare("UPDATE siswa SET no_hp = ? WHERE id = ?");
        $stmt_hp->bind_param("si", $no_hp_input, $siswa_id);
        $stmt_hp->execute();
    }

    if ($stmt->execute() && $stmt_up_siswa->execute()) {
        $_SESSION['swal_success'] = __('succ_form_submitted');
        header("Location: ../index.php");
    } else {
        $_SESSION['swal_error'] = 'Error: ' . $conn->error;
        header("Location: ../index.php");
    }
    exit();
}
?>
