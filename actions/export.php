<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../auth/login.php");
    exit();
}

include '../config/koneksi.php';

header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=Rekapan_Tracer_Alumni_".date('Ymd_His').".xls");
header("Pragma: no-cache");
header("Expires: 0");

// Output UTF-8 BOM agar terbaca sempurna di Excel
echo "\xEF\xBB\xBF";

// Sanitasi sel untuk mencegah CSV/Excel Formula Injection
function cleanExport($val) {
    if ($val === null || $val === '') return '-';
    $str = trim(strval($val));
    if ($str === '') return '-';
    // Jika diawali simbol formula Excel (=, +, -, @), beri petik satu di depan
    if (in_array($str[0], ['=', '+', '-', '@'])) {
        $str = "'" . $str;
    }
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

$query = "SELECT s.nama, s.nisn, s.kelas, s.angkatan, s.no_hp, s.status_isi, a.*, u.nama_univ 
          FROM siswa s 
          LEFT JOIN alumni_tracker a ON s.id = a.siswa_id 
          LEFT JOIN universitas u ON a.universitas_id = u.id
          ORDER BY s.nama ASC";

$result = $conn->query($query);
$no = 1;
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
            font-family: Arial, sans-serif;
            font-size: 11pt;
        }
        th {
            background-color: #1e3a8a;
            color: #ffffff;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
            border: 1px solid #000000;
            padding: 8px 12px;
        }
        td {
            border: 1px solid #cccccc;
            padding: 6px 10px;
            vertical-align: middle;
        }
        .text-center { text-align: center; }
        .text-str { mso-number-format: "\@"; }
        .badge-sudah { background-color: #dcfce7; color: #166534; font-weight: bold; text-align: center; }
        .badge-belum { background-color: #fee2e2; color: #991b1b; font-weight: bold; text-align: center; }
    </style>
</head>
<body>

<table>
    <thead>
        <tr>
            <th>No</th>
            <th>Nama Siswa</th>
            <th>NISN</th>
            <th>Kelas</th>
            <th>Angkatan</th>
            <th>No HP</th>
            <th>Status Pendataan</th>
            <th>Kategori Status</th>
            <th>Kampus / Perusahaan / Pondok</th>
            <th>Program Studi / Jabatan</th>
            <th>Jenjang</th>
            <th>Jalur Masuk</th>
            <th>Tahun Masuk / Kerja</th>
            <th>Beasiswa</th>
            <th>Nama Beasiswa</th>
            <th>Bekerja Sambil Kuliah</th>
            <th>Negara</th>
            <th>Kota</th>
            <th>Kegiatan Sehari-hari</th>
            <th>Pendidikan Pondok</th>
            <th>Rencana Gapyear</th>
        </tr>
    </thead>
    <tbody>
        <?php
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $lokasi = (!empty($row['nama_univ']) ? $row['nama_univ'] : (!empty($row['nama_kampus_text']) ? $row['nama_kampus_text'] : (!empty($row['nama_kantor']) ? $row['nama_kantor'] : '-')));
                $prodi  = (!empty($row['jurusan']) ? $row['jurusan'] : (!empty($row['bidang_pekerjaan']) ? $row['bidang_pekerjaan'] : (!empty($row['pendidikan_diikuti']) ? $row['pendidikan_diikuti'] : '-')));
                $statusClass = ($row['status_isi'] === 'Sudah') ? 'badge-sudah' : 'badge-belum';
                $angkatanVal = (!empty($row['angkatan']) ? $row['angkatan'] : (!empty($row['tahun_lulus']) ? $row['tahun_lulus'] : '-'));

                echo "<tr>";
                echo "<td class='text-center'>".$no++."</td>";
                echo "<td>".cleanExport($row['nama'])."</td>";
                echo "<td class='text-str text-center'>".cleanExport($row['nisn'])."</td>";
                echo "<td class='text-center'>".cleanExport($row['kelas'])."</td>";
                echo "<td class='text-center'>".cleanExport($angkatanVal)."</td>";
                echo "<td class='text-str text-center'>".cleanExport($row['no_hp'] ?? '-')."</td>";
                echo "<td class='".$statusClass."'>".cleanExport($row['status_isi'])."</td>";
                echo "<td>".cleanExport($row['kategori'])."</td>";
                echo "<td>".cleanExport($lokasi)."</td>";
                echo "<td>".cleanExport($prodi)."</td>";
                echo "<td class='text-center'>".cleanExport($row['jenjang'])."</td>";
                echo "<td class='text-center'>".cleanExport($row['jalur_masuk'])."</td>";
                echo "<td class='text-center'>".cleanExport($row['tahun_masuk'])."</td>";
                echo "<td class='text-center'>".cleanExport($row['penerima_beasiswa'])."</td>";
                echo "<td>".cleanExport($row['nama_beasiswa'])."</td>";
                echo "<td class='text-center'>".cleanExport($row['is_bekerja'])."</td>";
                echo "<td>".cleanExport($row['negara'])."</td>";
                echo "<td>".cleanExport($row['kota'])."</td>";
                echo "<td>".cleanExport($row['kegiatan_harian'])."</td>";
                echo "<td>".cleanExport($row['pendidikan_diikuti'])."</td>";
                echo "<td>".cleanExport($row['rencana_gapyear'])."</td>";
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='21' class='text-center'>Belum ada data alumni</td></tr>";
        }
        ?>
    </tbody>
</table>

</body>
</html>
