<?php
session_start();
include '../config/koneksi.php';
include '../config/lang.php';

// Redirect jika sudah login
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: ../admin.php");
    exit();
}

$error = '';

if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (!empty($username) && !empty($password)) {
        $stmt = $conn->prepare("SELECT id, username, password, nama_lengkap, role FROM admin WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res && $res->num_rows > 0) {
            $row = $res->fetch_assoc();
            $isMatch = password_verify($password, $row['password']);
            if (!$isMatch && $password === $row['password']) {
                // Upgrade otomatis password plaintext lama menjadi hash bcrypt yang aman
                $isMatch = true;
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $upStmt = $conn->prepare("UPDATE admin SET password = ? WHERE id = ?");
                $upStmt->bind_param("si", $newHash, $row['id']);
                $upStmt->execute();
            }

            if ($isMatch) {
                session_regenerate_id(true);
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id']        = $row['id'];
                $_SESSION['admin_username']  = $row['username'];
                $_SESSION['nama_lengkap']    = !empty($row['nama_lengkap']) ? $row['nama_lengkap'] : $row['username'];
                $_SESSION['admin_role']      = !empty($row['role']) ? $row['role'] : 'admin';

                $_SESSION['swal_success'] = __('welcome_admin') . ", " . $_SESSION['nama_lengkap'] . "!";
                header("Location: ../admin.php");
                exit();
            } else {
                $error = __('err_wrong_pass');
            }
        } else {
            $error = __('err_user_not_found');
        }
    } else {
        $error = __('err_fill_all');
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $current_lang ?>" data-bs-theme="<?= $current_theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('login_title') ?></title>
    <link rel="icon" href="../assets/img/logo.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Theme & Lang JS Handler -->
    <script src="../assets/js/theme-lang.js"></script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, rgba(11, 19, 36, 0.88) 0%, rgba(17, 24, 66, 0.94) 100%),
                        url('../assets/img/sekolah.jpg') center 20% / cover no-repeat;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.3s ease;
        }

        [data-bs-theme="dark"] body {
            background: linear-gradient(135deg, rgba(2, 6, 23, 0.92) 0%, rgba(11, 19, 36, 0.94) 100%),
                        url('../assets/img/sekolah.jpg') center 20% / cover no-repeat;
        }

        .login-card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            width: 100%;
            max-width: 420px;
            overflow: hidden;
            transition: background 0.3s ease;
        }

        [data-bs-theme="dark"] .login-card {
            background: rgba(30, 41, 59, 0.95);
            color: #f8fafc;
            border: 1px solid #334155;
        }

        .login-header {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            padding: 30px 20px;
            text-align: center;
            color: white;
        }

        .login-header .icon-circle {
            width: 60px;
            height: 60px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            font-size: 28px;
        }

        .form-control:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 0.25rem rgba(37, 99, 235, 0.15);
        }

        .btn-primary-custom {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            border: none;
            padding: 12px;
            font-weight: 600;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(37, 99, 235, 0.3);
        }

        .input-group-text {
            background-color: #f8fafc;
            border-right: none;
        }

        [data-bs-theme="dark"] .input-group-text {
            background-color: #0f172a;
            border-color: #334155;
            color: #94a3b8;
        }

        [data-bs-theme="dark"] .form-control {
            background-color: #0f172a;
            border-color: #334155;
            color: #f8fafc;
        }

        .input-group .form-control {
            border-left: none;
        }
    </style>
</head>
<body>

<!-- Header Language & Theme Controls Top Fixed Bar -->
<div class="position-fixed top-0 end-0 p-3 d-flex align-items-center gap-2" style="z-index: 1060;">
    <!-- Language Selector Dropdown -->
    <div class="dropdown">
        <button class="btn btn-sm btn-outline-light dropdown-toggle d-flex align-items-center gap-1 rounded-pill px-3 shadow-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="bi bi-translate"></i>
            <span><?= strtoupper($current_lang) ?></span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="z-index: 1060;">
            <li><a class="dropdown-item d-flex align-items-center justify-content-between <?= $current_lang === 'id' ? 'active' : '' ?>" href="javascript:void(0);" data-set-lang="id"><span>Bahasa Indonesia (ID)</span> <?= $current_lang === 'id' ? '<i class="bi bi-check-lg ms-2"></i>' : '' ?></a></li>
            <li><a class="dropdown-item d-flex align-items-center justify-content-between <?= $current_lang === 'en' ? 'active' : '' ?>" href="javascript:void(0);" data-set-lang="en"><span>English (EN)</span> <?= $current_lang === 'en' ? '<i class="bi bi-check-lg ms-2"></i>' : '' ?></a></li>
        </ul>
    </div>
    <!-- Theme Toggle -->
    <button class="btn btn-sm btn-outline-light rounded-pill px-3 d-flex align-items-center gap-1 shadow-sm theme-toggle-btn" id="theme-toggle-btn" type="button" title="Toggle Light / Dark Mode">
        <i class="bi <?= $current_theme === 'dark' ? 'bi-moon-stars-fill text-warning' : 'bi-sun-fill text-warning' ?> theme-icon" id="theme-icon"></i>
        <span id="theme-text" class="theme-text d-none d-sm-inline" data-light-label="<?= __('theme_light') ?>" data-dark-label="<?= __('theme_dark') ?>"><?= $current_theme === 'dark' ? __('theme_dark') : __('theme_light') ?></span>
    </button>
</div>

<div class="container p-3">
    <div class="login-card mx-auto">
        <div class="login-header">
            <div class="icon-circle bg-white p-2 shadow-sm mb-2" style="width: 68px; height: 68px;">
                <img src="../assets/img/logo.png" alt="Logo SMA Negeri 1 Slawi" style="width: 100%; height: 100%; object-fit: contain;">
            </div>
            <h4 class="fw-bold mb-1"><?= __('login_header') ?></h4>
            <p class="mb-0 text-white-50 fs-7">SMA Negeri 1 Slawi</p>
        </div>
        <div class="card-body p-4">

            <form action="login.php" method="POST">
                <div class="mb-3">
                    <label class="form-label fw-semibold text-secondary"><?= __('username_label') ?></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person text-muted"></i></span>
                        <input type="text" name="username" class="form-control" placeholder="<?= __('username_label') ?>" value="" required autofocus>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold text-secondary"><?= __('password_label') ?></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-key text-muted"></i></span>
                        <input type="password" name="password" id="password" class="form-control" placeholder="<?= __('password_label') ?>" value="" required>
                        <button class="btn btn-outline-secondary" type="button" onclick="togglePassword()">
                            <i class="bi bi-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="d-grid mb-3">
                    <button type="submit" name="login" class="btn btn-primary btn-primary-custom text-white fs-6">
                        <i class="bi bi-box-arrow-in-right me-2"></i> <?= __('login_button') ?>
                    </button>
                </div>
            </form>

            <div class="text-center mt-3">
                <a href="../index.php" class="text-decoration-none small text-secondary">
                    <i class="bi bi-arrow-left me-1"></i> <?= __('back_to_form') ?>
                </a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function togglePassword() {
        const passInput = document.getElementById('password');
        const icon = document.getElementById('toggleIcon');
        if (passInput.type === 'password') {
            passInput.type = 'text';
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');
        } else {
            passInput.type = 'password';
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');
        }
    }
</script>

<?php if (!empty($error)): ?>
<script>
    Swal.fire({
        icon: 'error',
        title: '<?= addslashes(__('login_failed_title')); ?>',
        text: '<?= addslashes($error); ?>',
        confirmButtonColor: '#2563eb',
        customClass: { popup: 'rounded-4 shadow' }
    });
</script>
<?php endif; ?>

</body>
</html>
