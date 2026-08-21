<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../auth/login.php");
    exit();
}

include '../config/koneksi.php';
include '../config/lang.php';

$action   = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';
$userRole = $_SESSION['admin_role'] ?? 'admin';
$isKoordinator = in_array($userRole, ['koordinator', 'superadmin']);

// 1. Tambah 1 Siswa (Single Insert)
if ($action === 'tambah_single' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = trim($_POST['nama'] ?? '');
    $nisn     = trim($_POST['nisn'] ?? '');
    $kelas    = trim($_POST['kelas'] ?? '');
    $angkatan = trim($_POST['angkatan'] ?? '');
    $no_hp    = trim($_POST['no_hp'] ?? '');

    if (empty($nama)) {
        $_SESSION['swal_error'] = __('err_fill_all');
        header("Location: ../admin.php?tab=data_siswa");
        exit();
    }

    if (!empty($nisn)) {
        $checkNisn = $conn->prepare("SELECT id FROM siswa WHERE nisn = ?");
        $checkNisn->bind_param("s", $nisn);
        $checkNisn->execute();
        $res = $checkNisn->get_result();
        if ($res && $res->num_rows > 0) {
            $_SESSION['swal_error'] = "NISN \"$nisn\" already exists.";
            header("Location: ../admin.php?tab=data_siswa");
            exit();
        }
    }

    $stmt = $conn->prepare("INSERT INTO siswa (nama, nisn, kelas, angkatan, no_hp, status_isi) VALUES (?, ?, ?, ?, ?, 'Belum')");
    $stmt->bind_param("sssss", $nama, $nisn, $kelas, $angkatan, $no_hp);

    if ($stmt->execute()) {
        $_SESSION['swal_success'] = __('succ_student_added');
    } else {
        $_SESSION['swal_error'] = "Error: " . $conn->error;
    }
    header("Location: ../admin.php?tab=data_siswa");
    exit();
}

// 2. Tambah Banyak Siswa Masal (Copy-Paste Langsung dari Excel / Text)
if ($action === 'tambah_masal' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $daftar_siswa     = trim($_POST['daftar_siswa'] ?? '');
    $angkatan_default = trim($_POST['angkatan_default'] ?? '');

    if (empty($daftar_siswa)) {
        $_SESSION['swal_error'] = __('err_fill_all');
        header("Location: ../admin.php?tab=data_siswa");
        exit();
    }

    $baris = explode("\n", str_replace("\r", "", $daftar_siswa));
    $berhasil = 0;

    $stmt = $conn->prepare("INSERT INTO siswa (nama, nisn, kelas, angkatan, no_hp, status_isi) VALUES (?, ?, ?, ?, ?, 'Belum')");

    foreach ($baris as $b) {
        $b = trim($b);
        if (empty($b)) continue;

        $cols = [];
        if (strpos($b, "\t") !== false) {
            $cols = explode("\t", $b);
        } elseif (strpos($b, ';') !== false) {
            $cols = explode(';', $b);
        } elseif (strpos($b, '|') !== false) {
            $cols = explode('|', $b);
        } else {
            $cols = explode(',', $b);
        }

        $nama     = isset($cols[0]) ? trim(str_replace('"', '', $cols[0])) : '';
        $nisn     = isset($cols[1]) ? trim(str_replace('"', '', $cols[1])) : '';
        $kelas    = isset($cols[2]) ? trim(str_replace('"', '', $cols[2])) : '';
        
        $angkatan = $angkatan_default;
        $no_hp    = '';

        if (count($cols) >= 5) {
            $angkatan = !empty(trim(str_replace('"', '', $cols[3]))) ? trim(str_replace('"', '', $cols[3])) : $angkatan_default;
            $no_hp    = isset($cols[4]) ? trim(str_replace('"', '', $cols[4])) : '';
        } else {
            $no_hp    = isset($cols[3]) ? trim(str_replace('"', '', $cols[3])) : '';
        }

        if (strtolower($nama) === 'nama' || strtolower($nama) === 'nama siswa') continue;

        if (!empty($nama)) {
            $stmt->bind_param("sssss", $nama, $nisn, $kelas, $angkatan, $no_hp);
            if ($stmt->execute()) {
                $berhasil++;
            }
        }
    }

    $_SESSION['swal_success'] = __('succ_student_imported') . " ($berhasil data ditambahkan)";
    header("Location: ../admin.php?tab=data_siswa");
    exit();
}

// 3. Upload File CSV / Excel (.csv)
if ($action === 'upload_csv' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_FILES['file_csv']) || $_FILES['file_csv']['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['swal_error'] = __('desc_upload_file');
        header("Location: ../admin.php?tab=data_siswa");
        exit();
    }

    $angkatan_default = trim($_POST['angkatan_default'] ?? '');
    $fileTmp  = $_FILES['file_csv']['tmp_name'];
    $handle   = fopen($fileTmp, "r");
    $berhasil = 0;
    $stmt     = $conn->prepare("INSERT INTO siswa (nama, nisn, kelas, angkatan, no_hp, status_isi) VALUES (?, ?, ?, ?, ?, 'Belum')");

    if ($handle !== FALSE) {
        while (($row = fgetcsv($handle, 1000, ";")) !== FALSE || ($row = fgetcsv($handle, 1000, ",")) !== FALSE) {
            if (empty($row) || empty($row[0])) continue;

            $nama     = trim($row[0]);
            $nisn     = isset($row[1]) ? trim($row[1]) : '';
            $kelas    = isset($row[2]) ? trim($row[2]) : '';
            
            $angkatan = $angkatan_default;
            $no_hp    = '';

            if (count($row) >= 5) {
                $angkatan = !empty(trim($row[3])) ? trim($row[3]) : $angkatan_default;
                $no_hp    = isset($row[4]) ? trim($row[4]) : '';
            } else {
                $no_hp    = isset($row[3]) ? trim($row[3]) : '';
            }

            if (strtolower($nama) === 'nama' || strtolower($nama) === 'nama siswa') continue;

            if (!empty($nama)) {
                $stmt->bind_param("sssss", $nama, $nisn, $kelas, $angkatan, $no_hp);
                if ($stmt->execute()) {
                    $berhasil++;
                }
            }
        }
        fclose($handle);
    }

    $_SESSION['swal_success'] = __('succ_student_imported') . " ($berhasil data diimpor)";
    header("Location: ../admin.php?tab=data_siswa");
    exit();
}

// 4. Hapus Data Siswa - HANYA BISA DILAKUKAN OLEH KOORDINATOR
if ($action === 'hapus' && isset($_GET['id'])) {
    if (!$isKoordinator) {
        $_SESSION['swal_error'] = __('limited_access');
        header("Location: ../admin.php?tab=data_siswa");
        exit();
    }

    $id = intval($_GET['id']);
    if ($id > 0) {
        $delTracker = $conn->prepare("DELETE FROM alumni_tracker WHERE siswa_id = ?");
        $delTracker->bind_param("i", $id);
        $delTracker->execute();

        $delSiswa = $conn->prepare("DELETE FROM siswa WHERE id = ?");
        $delSiswa->bind_param("i", $id);
        if ($delSiswa->execute()) {
            $_SESSION['swal_success'] = __('succ_student_deleted');
        } else {
            $_SESSION['swal_error'] = 'Error: ' . $conn->error;
        }
    }
    header("Location: ../admin.php?tab=data_siswa");
    exit();
}

header("Location: ../admin.php");
exit();
?>
