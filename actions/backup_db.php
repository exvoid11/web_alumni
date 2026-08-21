<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../auth/login.php");
    exit();
}

$userRole = $_SESSION['admin_role'] ?? 'admin';
$isKoordinator = in_array($userRole, ['koordinator', 'superadmin']);
if (!$isKoordinator) {
    $_SESSION['swal_error'] = 'Akses Ditolak! Hanya Koordinator yang dapat mendownload backup database.';
    header("Location: ../admin.php");
    exit();
}

include '../config/koneksi.php';

$isPg = ($conn instanceof DatabaseBridge && $conn->driver === 'pgsql');

$sqlScript = "-- ==============================================================\n";
$sqlScript .= "-- BACKUP DATABASE PORTAL ALUMNI TRACER STUDY\n";
$sqlScript .= "-- Tanggal Backup: " . date('Y-m-d H:i:s') . "\n";
$sqlScript .= "-- Engine Database: " . ($isPg ? "PostgreSQL / Supabase" : "MySQL") . "\n";
$sqlScript .= "-- ==============================================================\n\n";

if ($isPg) {
    // Backup untuk PostgreSQL / Supabase
    $tables = ['siswa', 'universitas', 'jurusan', 'alumni_tracker', 'setting_wa', 'admin'];

    foreach ($tables as $table) {
        $result = $conn->query("SELECT * FROM $table");
        if (!$result) continue;

        $sqlScript .= "-- Tabel: $table\n";
        while ($row = $result->fetch_assoc()) {
            $keys = array_keys($row);
            $cols = implode(', ', $keys);
            $values = [];
            foreach ($row as $val) {
                if ($val === null) {
                    $values[] = "NULL";
                } else {
                    $escaped = str_replace("'", "''", $val);
                    $values[] = "'$escaped'";
                }
            }
            $valStr = implode(', ', $values);
            $sqlScript .= "INSERT INTO $table ($cols) VALUES ($valStr) ON CONFLICT DO NOTHING;\n";
        }
        $sqlScript .= "\n";
    }
} else {
    // Backup untuk MySQL / XAMPP
    $tables = array();
    $result = $conn->query("SHOW TABLES");
    if ($result) {
        while ($row = $result->fetch_row()) {
            $tables[] = $row[0];
        }
    }

    $sqlScript .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

    foreach ($tables as $table) {
        $result = $conn->query("SELECT * FROM `$table`");
        if (!$result) continue;
        $numFields = $result->field_count;

        $sqlScript .= "DROP TABLE IF EXISTS `$table`;\n";
        $row2 = $conn->query("SHOW CREATE TABLE `$table`")->fetch_row();
        if ($row2 && isset($row2[1])) {
            $sqlScript .= $row2[1] . ";\n\n";
        }

        while ($row = $result->fetch_row()) {
            $sqlScript .= "INSERT INTO `$table` VALUES(";
            for ($j = 0; $j < $numFields; $j++) {
                if (isset($row[$j])) {
                    $row[$j] = $conn->real_escape_string($row[$j]);
                    $sqlScript .= '"' . $row[$j] . '"';
                } else {
                    $sqlScript .= 'NULL';
                }
                if ($j < ($numFields - 1)) {
                    $sqlScript .= ', ';
                }
            }
            $sqlScript .= ");\n";
        }
        $sqlScript .= "\n";
    }

    $sqlScript .= "SET FOREIGN_KEY_CHECKS=1;\n";
}

$filename = "Backup_DB_Alumni_" . date('Y-m-d_His') . ".sql";

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . strlen($sqlScript));

echo $sqlScript;
exit();
?>
