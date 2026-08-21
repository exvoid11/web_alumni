<?php
include '../config/koneksi.php';

header('Content-Type: application/json');

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT nisn, no_hp, kelas FROM siswa WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $data = $result->fetch_assoc();
        $raw_nisn = trim($data['nisn'] ?? '');
        $raw_hp   = trim($data['no_hp'] ?? '');
        
        // Sensor penuh NISN (seluruh digit disembunyikan agar 4 digit terakhir tidak bocor)
        $nisn_masked = !empty($raw_nisn) ? str_repeat('•', max(strlen($raw_nisn), 10)) : 'NISN Belum Terdaftar';

        // Sensor penuh No HP
        $hp_masked = !empty($raw_hp) ? '08••••••••••' : '-';

        echo json_encode([
            'success'     => true,
            'kelas'       => $data['kelas'] ?: '-',
            'nisn_masked' => (!empty($raw_nisn) ? '🔒 ' : 'ℹ️ ') . $nisn_masked,
            'hp_masked'   => '🔒 ' . $hp_masked,
            'has_nisn'    => !empty($raw_nisn),
            'has_hp'      => !empty($raw_hp)
        ]);
    } else {
        echo json_encode([
            'success'     => false,
            'kelas'       => '-',
            'nisn_masked' => '-',
            'hp_masked'   => '-',
            'has_nisn'    => false,
            'has_hp'      => false
        ]);
    }
}
?>
