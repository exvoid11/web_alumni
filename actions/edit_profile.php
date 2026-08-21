<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../auth/login.php");
    exit();
}

include '../config/koneksi.php';
include '../config/lang.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentAdminId = $_SESSION['admin_id'] ?? 0;
    $nama_lengkap   = trim($_POST['nama_lengkap'] ?? '');
    $username       = trim($_POST['username'] ?? '');
    $password_lama  = $_POST['password_lama'] ?? '';
    $password_baru  = $_POST['password_baru'] ?? '';
    $konfirmasi_pass= $_POST['konfirmasi_password'] ?? '';

    $redirectUrl = $_POST['redirect_url'] ?? '../admin.php';
    if (empty($redirectUrl) || strpos($redirectUrl, 'actions/') !== false) {
        $redirectUrl = '../admin.php';
    }

    if (empty($nama_lengkap) || empty($username)) {
        $_SESSION['swal_error'] = __('err_fill_all');
        header("Location: $redirectUrl");
        exit();
    }

    // Ambil data admin saat ini dari DB
    $stmt = $conn->prepare("SELECT * FROM admin WHERE id = ?");
    $stmt->bind_param("i", $currentAdminId);
    $stmt->execute();
    $res = $stmt->get_result();
    if (!$res || $res->num_rows === 0) {
        $_SESSION['swal_error'] = __('err_user_not_found');
        header("Location: $redirectUrl");
        exit();
    }
    $user = $res->fetch_assoc();

    // Cek ketersediaan username jika diubah
    if (strtolower($username) !== strtolower($user['username'])) {
        $checkStmt = $conn->prepare("SELECT id FROM admin WHERE username = ? AND id != ?");
        $checkStmt->bind_param("si", $username, $currentAdminId);
        $checkStmt->execute();
        $checkRes = $checkStmt->get_result();
        if ($checkRes && $checkRes->num_rows > 0) {
            $_SESSION['swal_error'] = "Username \"$username\" is already taken.";
            header("Location: $redirectUrl");
            exit();
        }
    }

    $passToSave = $user['password'];

    // Jika ingin mengubah password
    if (!empty($password_baru)) {
        if (empty($password_lama)) {
            $_SESSION['swal_error'] = __('err_fill_all');
            header("Location: $redirectUrl");
            exit();
        }

        // Verifikasi password lama
        if (!password_verify($password_lama, $user['password']) && $password_lama !== $user['password']) {
            $_SESSION['swal_error'] = __('err_wrong_pass');
            header("Location: $redirectUrl");
            exit();
        }

        if (strlen($password_baru) < 4) {
            $_SESSION['swal_error'] = 'Password min 4 chars.';
            header("Location: $redirectUrl");
            exit();
        }

        if ($password_baru !== $konfirmasi_pass) {
            $_SESSION['swal_error'] = __('err_wrong_pass');
            header("Location: $redirectUrl");
            exit();
        }

        $passToSave = password_hash($password_baru, PASSWORD_DEFAULT);
        // Jika mengisi password_lama untuk verifikasi update profil umum
        if (!empty($password_lama)) {
            if (!password_verify($password_lama, $user['password'])) {
                if ($password_lama === $user['password']) {
                    // Upgrade legacy plaintext password ke bcrypt hash
                    $passToSave = password_hash($password_lama, PASSWORD_DEFAULT);
                } else {
                    $_SESSION['swal_error'] = __('err_wrong_pass');
                    header("Location: $redirectUrl");
                    exit();
                }
            }
        }
    }

    // Update database
    $upStmt = $conn->prepare("UPDATE admin SET nama_lengkap = ?, username = ?, password = ? WHERE id = ?");
    $upStmt->bind_param("sssi", $nama_lengkap, $username, $passToSave, $currentAdminId);

    if ($upStmt->execute()) {
        $_SESSION['nama_lengkap']   = $nama_lengkap;
        $_SESSION['admin_username'] = $username;
        $_SESSION['swal_success']   = __('succ_profile_updated');
    } else {
        $_SESSION['swal_error']     = 'Error: ' . $conn->error;
    }

    header("Location: $redirectUrl");
    exit();
}

header("Location: ../admin.php");
exit();
?>
