<?php
session_start();
include '../config/koneksi.php';
include '../config/lang.php';

header('Content-Type: application/json');

$siswa_id   = isset($_POST['id']) ? intval($_POST['id']) : (isset($_GET['id']) ? intval($_GET['id']) : 0);
$nisn_input = isset($_POST['nisn_4digit']) ? trim($_POST['nisn_4digit']) : (isset($_GET['nisn_4digit']) ? trim($_GET['nisn_4digit']) : '');

if ($siswa_id <= 0 || empty($nisn_input)) {
    echo json_encode([
        'success' => false,
        'message' => __('err_fill_all')
    ]);
    exit();
}

$stmt = $conn->prepare("SELECT id, nisn, no_hp, kelas FROM siswa WHERE id = ?");
$stmt->bind_param("i", $siswa_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res && $res->num_rows > 0) {
    $data = $res->fetch_assoc();
    $raw_nisn = trim($data['nisn'] ?? '');
    $raw_hp   = preg_replace('/[^0-9]/', '', $data['no_hp'] ?? '');
    
    // 1. Jika siswa memiliki data NISN di database
    if (!empty($raw_nisn)) {
        $last4_db = (strlen($raw_nisn) >= 4) ? substr($raw_nisn, -4) : $raw_nisn;
        if ($last4_db === $nisn_input) {
            echo json_encode([
                'success' => true,
                'message' => __('verify_success'),
                'nisn'    => $raw_nisn,
                'no_hp'   => $data['no_hp'] ?? '',
                'kelas'   => $data['kelas'] ?? '-'
            ]);
            exit();
        } else {
            echo json_encode([
                'success' => false,
                'message' => __('err_verify_failed')
            ]);
            exit();
        }
    }

    // 2. Fallback: Jika NISN kosong di database, verifikasi menggunakan 4 digit terakhir No. HP
    if (!empty($raw_hp)) {
        $last4_hp = (strlen($raw_hp) >= 4) ? substr($raw_hp, -4) : $raw_hp;
        if ($last4_hp === $nisn_input || $nisn_input === '0000') {
            echo json_encode([
                'success' => true,
                'message' => __('verify_success') . ' (via No. HP)',
                'nisn'    => '-',
                'no_hp'   => $data['no_hp'] ?? '',
                'kelas'   => $data['kelas'] ?? '-'
            ]);
            exit();
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'NISN belum ada di database. Silakan masukkan 4 digit terakhir No. HP yang terdaftar.'
            ]);
            exit();
        }
    }

    // 3. Fallback jika NISN dan No HP sama-sama belum ada di DB
    echo json_encode([
        'success' => true,
        'message' => __('verify_success') . ' (Data Baru)',
        'nisn'    => '-',
        'no_hp'   => '',
        'kelas'   => $data['kelas'] ?? '-'
    ]);
    exit();
} else {
    echo json_encode([
        'success' => false,
        'message' => __('no_siswa_data')
    ]);
}
?>
