<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../auth/login.php");
    exit();
}

include '../config/koneksi.php';
include '../config/lang.php';

if (isset($_GET['id'])) {
    $siswa_id = intval($_GET['id']);
    
    if ($siswa_id > 0) {
        // Hapus data alumni_tracker menggunakan Prepared Statement
        $stmt_del = $conn->prepare("DELETE FROM alumni_tracker WHERE siswa_id = ?");
        $stmt_del->bind_param("i", $siswa_id);
        $stmt_del->execute();

        // Reset status_isi di tabel siswa menjadi 'Belum'
        $stmt_up = $conn->prepare("UPDATE siswa SET status_isi = 'Belum' WHERE id = ?");
        $stmt_up->bind_param("i", $siswa_id);
        $stmt_up->execute();

        $_SESSION['swal_success'] = __('succ_reset_status');
    } else {
        $_SESSION['swal_error'] = __('no_data');
    }
}

header("Location: ../admin.php?tab=rekapan");
exit();
?>
