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

// 1. Tambah Satuan Universitas atau Jurusan
if ($action === 'tambah_single' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $target_tabel = isset($_POST['target_tabel']) ? trim($_POST['target_tabel']) : '';
    $nama         = trim($_POST['nama'] ?? '');

    if (empty($nama) || empty($target_tabel)) {
        $_SESSION['swal_error'] = __('err_fill_all');
        header("Location: ../admin.php?tab=univ_jurusan");
        exit();
    }

    if ($target_tabel === 'universitas') {
        $stmt = $conn->prepare("INSERT INTO universitas (nama_univ) VALUES (?) ON DUPLICATE KEY UPDATE nama_univ=nama_univ");
        $stmt->bind_param("s", $nama);
        if ($stmt->execute()) {
            $_SESSION['swal_success'] = __('succ_univ_added');
        } else {
            $_SESSION['swal_error'] = 'Error: ' . $conn->error;
        }
    } elseif ($target_tabel === 'jurusan') {
        $stmt = $conn->prepare("INSERT INTO jurusan (nama_jurusan) VALUES (?) ON DUPLICATE KEY UPDATE nama_jurusan=nama_jurusan");
        $stmt->bind_param("s", $nama);
        if ($stmt->execute()) {
            $_SESSION['swal_success'] = __('succ_jurusan_added');
        } else {
            $_SESSION['swal_error'] = 'Error: ' . $conn->error;
        }
    }

    header("Location: ../admin.php?tab=univ_jurusan");
    exit();
}

// 2. Tambah Masal (Copy-Paste dari Excel / Teks Baris)
if ($action === 'tambah_masal' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $target_tabel = isset($_POST['target_tabel']) ? trim($_POST['target_tabel']) : '';
    $daftar_nama  = trim($_POST['daftar_nama'] ?? '');

    if (empty($daftar_nama) || empty($target_tabel)) {
        $_SESSION['swal_error'] = __('err_fill_all');
        header("Location: ../admin.php?tab=univ_jurusan");
        exit();
    }

    $baris = explode("\n", str_replace("\r", "", $daftar_nama));
    $inserted = 0;

    if ($target_tabel === 'universitas') {
        $stmt = $conn->prepare("INSERT INTO universitas (nama_univ) VALUES (?) ON DUPLICATE KEY UPDATE nama_univ=nama_univ");
        foreach ($baris as $b) {
            $b = trim(str_replace(['"', "'"], '', $b));
            if (empty($b)) continue;
            // Skip baris header jika ada
            if (in_array(strtolower($b), ['nama', 'universitas', 'nama universitas', 'nama_univ'])) continue;

            $stmt->bind_param("s", $b);
            if ($stmt->execute()) {
                $inserted++;
            }
        }
        $_SESSION['swal_success'] = __('succ_univ_added') . " ($inserted data diproses)";
    } elseif ($target_tabel === 'jurusan') {
        $stmt = $conn->prepare("INSERT INTO jurusan (nama_jurusan) VALUES (?) ON DUPLICATE KEY UPDATE nama_jurusan=nama_jurusan");
        foreach ($baris as $b) {
            $b = trim(str_replace(['"', "'"], '', $b));
            if (empty($b)) continue;
            // Skip baris header jika ada
            if (in_array(strtolower($b), ['nama', 'jurusan', 'nama jurusan', 'program studi', 'nama_jurusan'])) continue;

            $stmt->bind_param("s", $b);
            if ($stmt->execute()) {
                $inserted++;
            }
        }
        $_SESSION['swal_success'] = __('succ_jurusan_added') . " ($inserted data diproses)";
    }

    header("Location: ../admin.php?tab=univ_jurusan");
    exit();
}

// 3. Upload File CSV / TXT / Excel
if (($action === 'upload_csv' || $action === 'import_univ' || $action === 'import_jur') && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $target_tabel = isset($_POST['target_tabel']) ? trim($_POST['target_tabel']) : ($action === 'import_jur' ? 'jurusan' : 'universitas');
    $fileInfo = $_FILES['file_csv'] ?? ($_FILES['file_excel'] ?? null);

    if (!$fileInfo || $fileInfo['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['swal_error'] = __('desc_upload_file');
        header("Location: ../admin.php?tab=univ_jurusan");
        exit();
    }

    $fileTmpPath   = $fileInfo['tmp_name'];
    $fileName      = $fileInfo['name'];
    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    if (in_array($fileExtension, ['csv', 'txt'])) {
        $handle = fopen($fileTmpPath, 'r');
        $inserted = 0;
        $row = 0;

        if ($target_tabel === 'universitas') {
            $stmt = $conn->prepare("INSERT INTO universitas (nama_univ) VALUES (?) ON DUPLICATE KEY UPDATE nama_univ=nama_univ");
            while (($data = fgetcsv($handle, 1000, ";")) !== FALSE || ($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                if (empty($data) || empty($data[0])) continue;
                $row++;
                $val = trim($data[0]);
                if ($row == 1 && in_array(strtolower($val), ['nama_univ', 'universitas', 'nama universitas'])) {
                    continue;
                }
                if (!empty($val)) {
                    $stmt->bind_param("s", $val);
                    if ($stmt->execute()) {
                        $inserted++;
                    }
                }
            }
            fclose($handle);
            $_SESSION['swal_success'] = __('succ_univ_added') . " ($inserted data diimpor)";
        } elseif ($target_tabel === 'jurusan') {
            $stmt = $conn->prepare("INSERT INTO jurusan (nama_jurusan) VALUES (?) ON DUPLICATE KEY UPDATE nama_jurusan=nama_jurusan");
            while (($data = fgetcsv($handle, 1000, ";")) !== FALSE || ($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                if (empty($data) || empty($data[0])) continue;
                $row++;
                $val = trim($data[0]);
                if ($row == 1 && in_array(strtolower($val), ['nama_jurusan', 'jurusan', 'nama jurusan', 'program studi'])) {
                    continue;
                }
                if (!empty($val)) {
                    $stmt->bind_param("s", $val);
                    if ($stmt->execute()) {
                        $inserted++;
                    }
                }
            }
            fclose($handle);
            $_SESSION['swal_success'] = __('succ_jurusan_added') . " ($inserted data diimpor)";
        }
    } else {
        $_SESSION['swal_error'] = __('desc_upload_file');
    }

    header("Location: ../admin.php?tab=univ_jurusan");
    exit();
}

// 4. Hapus Universitas (Prepared Statement)
if ($action === 'hapus_univ' && isset($_GET['id'])) {
    if (!$isKoordinator) {
        $_SESSION['swal_error'] = __('limited_access');
        header("Location: ../admin.php?tab=univ_jurusan");
        exit();
    }

    $id = intval($_GET['id']);
    if ($id > 0) {
        $delStmt = $conn->prepare("DELETE FROM universitas WHERE id = ?");
        $delStmt->bind_param("i", $id);
        if ($delStmt->execute()) {
            $_SESSION['swal_success'] = __('succ_univ_deleted');
        } else {
            $_SESSION['swal_error'] = 'Error: ' . $conn->error;
        }
    }
    header("Location: ../admin.php?tab=univ_jurusan");
    exit();
}

// 5. Hapus Jurusan (Prepared Statement)
if ($action === 'hapus_jur' && isset($_GET['id'])) {
    if (!$isKoordinator) {
        $_SESSION['swal_error'] = __('limited_access');
        header("Location: ../admin.php?tab=univ_jurusan");
        exit();
    }

    $id = intval($_GET['id']);
    if ($id > 0) {
        $delStmt = $conn->prepare("DELETE FROM jurusan WHERE id = ?");
        $delStmt->bind_param("i", $id);
        if ($delStmt->execute()) {
            $_SESSION['swal_success'] = __('succ_jurusan_deleted');
        } else {
            $_SESSION['swal_error'] = 'Error: ' . $conn->error;
        }
    }
    header("Location: ../admin.php?tab=univ_jurusan");
    exit();
}

header("Location: ../admin.php?tab=univ_jurusan");
exit();
?>
