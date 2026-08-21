<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../auth/login.php");
    exit();
}

include '../config/koneksi.php';
include '../config/lang.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tracker_id = isset($_POST['tracker_id']) ? intval($_POST['tracker_id']) : 0;
    $siswa_id   = isset($_POST['siswa_id']) ? intval($_POST['siswa_id']) : 0;
    $kategori   = isset($_POST['kategori']) ? trim($_POST['kategori']) : '';

    if ($tracker_id <= 0 || $siswa_id <= 0 || empty($kategori)) {
        $_SESSION['swal_error'] = __('no_data');
        header("Location: ../admin.php?tab=rekapan");
        exit();
    }

    $univ_id            = !empty($_POST['universitas_id']) ? intval($_POST['universitas_id']) : NULL;
    $nama_kampus_text   = !empty($_POST['nama_kampus_text']) ? trim($_POST['nama_kampus_text']) : NULL;
    $jurusan            = !empty($_POST['jurusan']) ? trim($_POST['jurusan']) : NULL;
    $jenjang            = !empty($_POST['jenjang']) ? trim($_POST['jenjang']) : NULL;
    $jalur_masuk        = !empty($_POST['jalur_masuk']) ? trim($_POST['jalur_masuk']) : NULL;
    $tahun_masuk        = !empty($_POST['tahun_masuk']) ? trim($_POST['tahun_masuk']) : NULL;
    $penerima_beasiswa  = !empty($_POST['penerima_beasiswa']) ? trim($_POST['penerima_beasiswa']) : 'Tidak';
    $nama_beasiswa      = !empty($_POST['nama_beasiswa']) ? trim($_POST['nama_beasiswa']) : NULL;
    $is_bekerja         = !empty($_POST['is_bekerja']) ? trim($_POST['is_bekerja']) : 'Tidak';
    $nama_kantor        = !empty($_POST['nama_kantor']) ? trim($_POST['nama_kantor']) : NULL;
    $bidang_pekerjaan   = !empty($_POST['bidang_pekerjaan']) ? trim($_POST['bidang_pekerjaan']) : NULL;
    $negara             = !empty($_POST['negara']) ? trim($_POST['negara']) : NULL;
    $kota               = !empty($_POST['kota']) ? trim($_POST['kota']) : NULL;
    $kegiatan_harian    = !empty($_POST['kegiatan_harian']) ? trim($_POST['kegiatan_harian']) : NULL;
    $pendidikan_diikuti = !empty($_POST['pendidikan_diikuti']) ? trim($_POST['pendidikan_diikuti']) : NULL;
    $rencana_gapyear    = !empty($_POST['rencana_gapyear']) ? trim($_POST['rencana_gapyear']) : NULL;

    $stmt = $conn->prepare("UPDATE alumni_tracker SET 
        kategori = ?, universitas_id = ?, nama_kampus_text = ?, jurusan = ?, jenjang = ?, 
        jalur_masuk = ?, tahun_masuk = ?, penerima_beasiswa = ?, nama_beasiswa = ?, 
        is_bekerja = ?, nama_kantor = ?, bidang_pekerjaan = ?, negara = ?, kota = ?, 
        kegiatan_harian = ?, pendidikan_diikuti = ?, rencana_gapyear = ? 
        WHERE id = ?");

    // Auto add jurusan baru ke master tabel jurusan jika belum ada
    if (!empty($jurusan)) {
        $checkJ = $conn->prepare("SELECT id FROM jurusan WHERE LOWER(nama_jurusan) = LOWER(?)");
        $checkJ->bind_param("s", $jurusan);
        $checkJ->execute();
        $resJ = $checkJ->get_result();
        if ($resJ && $resJ->num_rows == 0) {
            $insJ = $conn->prepare("INSERT INTO jurusan (nama_jurusan) VALUES (?)");
            $insJ->bind_param("s", $jurusan);
            $insJ->execute();
        }
    }

    $stmt->bind_param("sisssssssssssssssi", 
        $kategori, $univ_id, $nama_kampus_text, $jurusan, $jenjang, 
        $jalur_masuk, $tahun_masuk, $penerima_beasiswa, $nama_beasiswa, 
        $is_bekerja, $nama_kantor, $bidang_pekerjaan, $negara, $kota, 
        $kegiatan_harian, $pendidikan_diikuti, $rencana_gapyear, $tracker_id
    );

    if ($stmt->execute()) {
        $_SESSION['swal_success'] = __('succ_alumni_updated');
    } else {
        $_SESSION['swal_error'] = 'Error: ' . $conn->error;
    }
    header("Location: ../admin.php?tab=rekapan");
    exit();
}
?>
