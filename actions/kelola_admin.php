<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../auth/login.php");
    exit();
}

include '../config/koneksi.php';
include '../config/lang.php';

// Pastikan hanya Koordinator yang dapat mengelola akun
$userRole = $_SESSION['admin_role'] ?? 'admin';
$isKoordinator = in_array($userRole, ['koordinator', 'superadmin']);
if (!$isKoordinator) {
    $_SESSION['swal_error'] = 'Access Denied!';
    header("Location: ../admin.php");
    exit();
}

$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';

// 1. Tambah Akun Baru
if ($action === 'tambah' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username     = trim($_POST['username']);
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $password     = trim($_POST['password']);
    $role         = trim($_POST['role']);

    if (empty($username) || empty($password) || empty($nama_lengkap)) {
        $_SESSION['swal_error'] = __('err_fill_all');
        header("Location: ../admin.php?tab=kelola_admin");
        exit();
    }

    if ($role === 'superadmin' || $role === 'koordinator') {
        $role = 'koordinator';
    } else {
        $role = 'admin';
    }

    // Cek apakah username sudah dipakai
    $checkUser = $conn->prepare("SELECT id FROM admin WHERE username = ?");
    $checkUser->bind_param("s", $username);
    $checkUser->execute();
    $resUser = $checkUser->get_result();

    if ($resUser && $resUser->num_rows > 0) {
        $_SESSION['swal_error'] = "Username \"$username\" is already taken.";
        header("Location: ../admin.php?tab=kelola_admin");
        exit();
    }

    $passHash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO admin (username, password, nama_lengkap, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $username, $passHash, $nama_lengkap, $role);

    if ($stmt->execute()) {
        $_SESSION['swal_success'] = __('succ_admin_added');
    } else {
        $_SESSION['swal_error'] = "Error: " . $conn->error;
    }
    header("Location: ../admin.php?tab=kelola_admin");
    exit();
}

// 2. Hapus Akun
if ($action === 'hapus' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $currentAdminId = $_SESSION['admin_id'] ?? 0;

    if ($id === $currentAdminId) {
        $_SESSION['swal_error'] = 'Tidak dapat menghapus akun yang sedang aktif digunakan!';
        header("Location: ../admin.php?tab=kelola_admin");
        exit();
    }

    // Cek keberadaan dan role akun yang akan dihapus
    $checkAcc = $conn->prepare("SELECT role FROM admin WHERE id = ?");
    $checkAcc->bind_param("i", $id);
    $checkAcc->execute();
    $accRes = $checkAcc->get_result();

    if ($accRes && $accRes->num_rows > 0) {
        $accData = $accRes->fetch_assoc();
        
        // Mencegah menghapus satu-satunya Koordinator tersisa
        if (in_array($accData['role'], ['koordinator', 'superadmin'])) {
            $countKoord = $conn->query("SELECT COUNT(*) as total FROM admin WHERE role IN ('koordinator', 'superadmin')");
            $totalKoord = $countKoord ? ($countKoord->fetch_assoc()['total'] ?? 0) : 0;
            if ($totalKoord <= 1) {
                $_SESSION['swal_error'] = 'Tidak dapat menghapus satu-satunya akun Koordinator yang tersisa!';
                header("Location: ../admin.php?tab=kelola_admin");
                exit();
            }
        }

        $delStmt = $conn->prepare("DELETE FROM admin WHERE id = ?");
        $delStmt->bind_param("i", $id);
        if ($delStmt->execute()) {
            $_SESSION['swal_success'] = __('succ_admin_deleted');
        } else {
            $_SESSION['swal_error'] = 'Gagal menghapus akun: ' . $conn->error;
        }
    } else {
        $_SESSION['swal_error'] = __('err_user_not_found');
    }

    header("Location: ../admin.php?tab=kelola_admin");
    exit();
}

header("Location: ../admin.php");
exit();
?>
