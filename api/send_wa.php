<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Akses ditolak. Silakan login terlebih dahulu.']);
    exit();
}

include '../config/koneksi.php';

header('Content-Type: application/json');

$action = isset($_POST['action']) ? $_POST['action'] : '';

// 1. Simpan Pengaturan WA Gateway API
if ($action === 'save_setting') {
    $api_token      = isset($_POST['api_token']) ? trim($_POST['api_token']) : '';
    $api_url        = isset($_POST['api_url']) ? trim($_POST['api_url']) : 'https://api.fonnte.com/send';
    $template_pesan = isset($_POST['template_pesan']) ? trim($_POST['template_pesan']) : '';

    if (empty($api_url)) {
        $api_url = 'https://api.fonnte.com/send';
    }

    $stmt = $conn->prepare("UPDATE setting_wa SET api_token = ?, api_url = ?, template_pesan = ? WHERE id = 1");
    $stmt->bind_param("sss", $api_token, $api_url, $template_pesan);

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Pengaturan WA Gateway API berhasil disimpan!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan pengaturan: ' . $conn->error]);
    }
    exit();
}

// 2. Helper Fungsi Mengubah Format No HP (08xx / 8xx / +628xx -> 628xx)
function formatNoHp($no_hp) {
    $hp = preg_replace('/[^0-9]/', '', strval($no_hp));
    if (empty($hp)) return '';
    if (substr($hp, 0, 2) === '62') {
        return $hp;
    }
    if (substr($hp, 0, 1) === '0') {
        return '62' . substr($hp, 1);
    }
    if (substr($hp, 0, 1) === '8') {
        return '62' . $hp;
    }
    return $hp;
}

// 3. Helper Fungsi Kirim Pesan cURL
function sendWaCurl($target, $pesan, $api_token, $api_url) {
    $curl = curl_init();

    if (empty($api_url)) {
        $api_url = 'https://api.fonnte.com/send';
    }

    $postData = [
        'target'      => $target,
        'message'     => $pesan,
        'token'       => $api_token,
        'countryCode' => '62',
    ];

    curl_setopt_array($curl, array(
        CURLOPT_URL            => $api_url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING       => '',
        CURLOPT_MAXREDIRS      => 10,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST  => 'POST',
        CURLOPT_POSTFIELDS     => $postData,
        CURLOPT_HTTPHEADER     => array(
            'Authorization: ' . $api_token
        ),
    ));

    $response = curl_exec($curl);
    $err = curl_error($curl);
    curl_close($curl);

    if ($err) {
        return ['status' => false, 'message' => 'cURL Error: ' . $err];
    }

    $json = json_decode($response, true);
    if (is_array($json)) {
        if (isset($json['status']) && ($json['status'] === true || $json['status'] === 'true')) {
            return ['status' => true, 'raw' => $response, 'detail' => $json['detail'] ?? 'Pesan terkirim'];
        } else {
            $reason = $json['reason'] ?? ($json['message'] ?? ($json['detail'] ?? $response));
            return ['status' => false, 'message' => 'Respon Gateway Gagal: ' . $reason, 'raw' => $response];
        }
    }

    return ['status' => true, 'raw' => $response];
}

// 4. Kirim Pesan WA ke 1 Siswa (Single Send)
if ($action === 'send_single') {
    $siswa_id     = isset($_POST['siswa_id']) ? intval($_POST['siswa_id']) : 0;
    $custom_pesan = isset($_POST['custom_pesan']) ? trim($_POST['custom_pesan']) : '';

    if ($siswa_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Siswa ID tidak valid.']);
        exit();
    }

    $setting = $conn->query("SELECT * FROM setting_wa WHERE id = 1")->fetch_assoc();
    $api_token = trim($setting['api_token'] ?? '');
    $api_url   = trim($setting['api_url'] ?? 'https://api.fonnte.com/send');
    $tpl       = !empty($custom_pesan) ? $custom_pesan : ($setting['template_pesan'] ?? '');

    if (empty($api_token)) {
        echo json_encode(['status' => 'error', 'message' => 'API Token WA Gateway belum diisi. Silakan isi API Token pada form pengaturan terlebih dahulu.']);
        exit();
    }

    $stmt_siswa = $conn->prepare("SELECT * FROM siswa WHERE id = ?");
    $stmt_siswa->bind_param("i", $siswa_id);
    $stmt_siswa->execute();
    $q_siswa = $stmt_siswa->get_result();

    if (!$q_siswa || $q_siswa->num_rows == 0) {
        echo json_encode(['status' => 'error', 'message' => 'Data siswa tidak ditemukan.']);
        exit();
    }

    $siswa = $q_siswa->fetch_assoc();
    if (empty($siswa['no_hp'])) {
        echo json_encode(['status' => 'error', 'message' => 'Nomor HP siswa kosong.']);
        exit();
    }

    $targetHp = formatNoHp($siswa['no_hp']);

    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
    $host = $_SERVER['HTTP_HOST'];
    $linkForm = $protocol . "://" . $host . dirname(dirname($_SERVER['PHP_SELF'])) . "/index.php";

    $pesan = str_replace(['{nama}', '{nisn}', '{kelas}', '{angkatan}', '{link_form}'], [$siswa['nama'], $siswa['nisn'] ?? '', $siswa['kelas'] ?? '', $siswa['angkatan'] ?? '', $linkForm], $tpl);

    $res = sendWaCurl($targetHp, $pesan, $api_token, $api_url);

    if ($res['status']) {
        // Catat timestamp terakhir_followup di database menggunakan prepared statement
        $stmt_followup = $conn->prepare("UPDATE siswa SET terakhir_followup = NOW() WHERE id = ?");
        $stmt_followup->bind_param("i", $siswa_id);
        $stmt_followup->execute();

        echo json_encode(['status' => 'success', 'message' => 'Pesan WA berhasil dikirim ke ' . $siswa['nama'] . ' (' . $targetHp . ')', 'api_response' => $res['raw']]);
    } else {
        echo json_encode(['status' => 'error', 'message' => $res['message'], 'api_response' => $res['raw'] ?? '']);
    }
    exit();
}

// 5. Catat Log Kirim WA Direct
if ($action === 'log_direct') {
    $siswa_id = isset($_POST['siswa_id']) ? intval($_POST['siswa_id']) : 0;
    if ($siswa_id > 0) {
        $stmt_followup = $conn->prepare("UPDATE siswa SET terakhir_followup = NOW() WHERE id = ?");
        $stmt_followup->bind_param("i", $siswa_id);
        $stmt_followup->execute();
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error']);
    }
    exit();
}

echo json_encode(['status' => 'error', 'message' => 'Action tidak valid.']);
exit();
?>
