<?php
// ==============================================================================
// KONFIGURASI DATABASE MULTI-DRIVER (SUPABASE POSTGRESQL & LOCAL XAMPP MYSQL)
// ==============================================================================
// Mendukung:
// 1. Supabase PostgreSQL di Vercel / Cloud (via DATABASE_URL / SUPABASE_DB_URL / DB_HOST)
// 2. MySQL Localhost XAMPP & Live cPanel / Hostinger secara otomatis tanpa ubah kode
// ==============================================================================

// Helper untuk membaca environment variable dari berbagai sumber
function getEnvVar($key, $default = null) {
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') return $_ENV[$key];
    if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') return $_SERVER[$key];
    $val = getenv($key);
    if ($val !== false && $val !== '') return $val;
    return $default;
}

// ------------------------------------------------------------------------------
// 1. PDO & MySQLi Compatibility Bridge Class
// ------------------------------------------------------------------------------
class PDOResultBridge {
    private $rows = [];
    private $cursor = 0;
    public $num_rows = 0;
    public $field_count = 0;

    public function __construct(array $rows, int $field_count = 0) {
        $this->rows = $rows;
        $this->num_rows = count($rows);
        $this->field_count = $field_count;
        $this->cursor = 0;
    }

    public function fetch_assoc() {
        if ($this->cursor < $this->num_rows) {
            $row = $this->rows[$this->cursor++];
            // Pastikan format array asosiatif murni
            $assoc = [];
            foreach ($row as $k => $v) {
                if (!is_int($k)) {
                    $assoc[$k] = $v;
                }
            }
            return !empty($assoc) ? $assoc : $row;
        }
        return null;
    }

    public function fetch_row() {
        if ($this->cursor < $this->num_rows) {
            $row = $this->rows[$this->cursor++];
            return array_values($row);
        }
        return null;
    }

    public function fetch_array($resulttype = 1) { // 1 = MYSQLI_BOTH/ASSOC
        if ($this->cursor < $this->num_rows) {
            $row = $this->rows[$this->cursor++];
            return $row;
        }
        return null;
    }

    public function data_seek($offset) {
        if ($offset >= 0 && $offset < $this->num_rows) {
            $this->cursor = $offset;
            return true;
        }
        return false;
    }
}

class PDOStatementBridge {
    private $pdo;
    private $sql;
    private $driver;
    private $stmt = null;
    private $params = [];
    public $insert_id = 0;
    public $error = '';
    public $num_rows = 0;
    public $affected_rows = 0;

    public function __construct(PDO $pdo, string $sql, string $driver = 'pgsql') {
        $this->pdo = $pdo;
        $this->driver = $driver;
        $this->sql = $this->translateSql($sql);
    }

    private function translateSql(string $sql): string {
        if ($this->driver === 'pgsql') {
            // Translate MySQL specific ON DUPLICATE KEY UPDATE for PostgreSQL
            if (stripos($sql, 'ON DUPLICATE KEY UPDATE') !== false) {
                if (stripos($sql, 'universitas') !== false) {
                    $sql = preg_replace('/ON DUPLICATE KEY UPDATE.*$/i', 'ON CONFLICT (nama_univ) DO NOTHING', $sql);
                } elseif (stripos($sql, 'jurusan') !== false) {
                    $sql = preg_replace('/ON DUPLICATE KEY UPDATE.*$/i', 'ON CONFLICT (nama_jurusan) DO NOTHING', $sql);
                }
            }
        }
        return $sql;
    }

    public function bind_param(string $types, &...$vars): bool {
        $this->params = [];
        foreach ($vars as &$v) {
            $this->params[] = &$v;
        }
        return true;
    }

    public function execute(?array $params = null): bool {
        try {
            $execParams = $params !== null ? $params : $this->params;
            $this->stmt = $this->pdo->prepare($this->sql);
            
            $values = [];
            foreach ($execParams as $p) {
                $values[] = $p;
            }

            $success = $this->stmt->execute($values);
            $this->affected_rows = $this->stmt->rowCount();

            try {
                $this->insert_id = intval($this->pdo->lastInsertId() ?? 0);
            } catch (Exception $e) {
                $this->insert_id = 0;
            }

            return $success;
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            return false;
        }
    }

    public function get_result() {
        if (!$this->stmt) {
            $this->execute();
        }
        if (!$this->stmt) {
            return new PDOResultBridge([]);
        }

        try {
            $rows = $this->stmt->fetchAll(PDO::FETCH_ASSOC);
            $colCount = $this->stmt->columnCount();
            $bridge = new PDOResultBridge($rows, $colCount);
            $this->num_rows = $bridge->num_rows;
            return $bridge;
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            return new PDOResultBridge([]);
        }
    }

    public function close(): bool {
        $this->stmt = null;
        return true;
    }
}

class DatabaseBridge {
    public $pdo;
    public $driver;
    public $insert_id = 0;
    public $error = '';
    public $connect_error = null;
    public $affected_rows = 0;

    public function __construct(PDO $pdo, string $driver = 'pgsql') {
        $this->pdo = $pdo;
        $this->driver = $driver;
    }

    private function translateSql(string $sql): string {
        if ($this->driver === 'pgsql') {
            // CAST(... AS CHAR) -> CAST(... AS VARCHAR)
            $sql = preg_replace('/CAST\((.*?)\s+AS\s+CHAR\)/i', 'CAST($1 AS VARCHAR)', $sql);

            // MySQL SHOW TABLES -> Postgres information_schema query
            if (trim(strtoupper($sql)) === 'SHOW TABLES') {
                return "SELECT table_name FROM information_schema.tables WHERE table_schema = 'public' AND table_type = 'BASE TABLE' ORDER BY table_name ASC";
            }
        }
        return $sql;
    }

    public function query(string $sql) {
        $translated = $this->translateSql($sql);
        try {
            $trimmed = strtoupper(trim($translated));
            $isSelectOrShow = (strpos($trimmed, 'SELECT') === 0 || strpos($trimmed, 'SHOW') === 0 || strpos($trimmed, 'WITH') === 0);

            if ($isSelectOrShow) {
                $stmt = $this->pdo->query($translated);
                if (!$stmt) return false;
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                return new PDOResultBridge($rows, $stmt->columnCount());
            } else {
                $count = $this->pdo->exec($translated);
                $this->affected_rows = $count !== false ? $count : 0;
                try {
                    $this->insert_id = intval($this->pdo->lastInsertId() ?? 0);
                } catch (Exception $e) {
                    $this->insert_id = 0;
                }
                return true;
            }
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            return false;
        }
    }

    public function prepare(string $sql): PDOStatementBridge {
        return new PDOStatementBridge($this->pdo, $sql, $this->driver);
    }

    public function real_escape_string(string $string): string {
        $quoted = $this->pdo->quote($string);
        if (substr($quoted, 0, 1) === "'" && substr($quoted, -1) === "'") {
            return substr($quoted, 1, -1);
        }
        return addslashes($string);
    }

    public function escape_string(string $string): string {
        return $this->real_escape_string($string);
    }

    public function select_db(string $dbname): bool {
        return true;
    }

    public function close(): bool {
        $this->pdo = null;
        return true;
    }
}

// ------------------------------------------------------------------------------
// 2. Deteksi Konfigurasi & Inisialisasi Koneksi
// ------------------------------------------------------------------------------
$databaseUrl = getEnvVar('DATABASE_URL') ?: getEnvVar('SUPABASE_DB_URL') ?: getEnvVar('POSTGRES_URL') ?: getEnvVar('POSTGRES_PRISMA_URL');
$dbDriver    = strtolower(getEnvVar('DB_DRIVER', ''));
$dbHost      = getEnvVar('DB_HOST', '');
$dbPort      = getEnvVar('DB_PORT', '');
$dbUser      = getEnvVar('DB_USER', '');
$dbPass      = getEnvVar('DB_PASS') ?: getEnvVar('DB_PASSWORD', '');
$dbName      = getEnvVar('DB_NAME', '');

$conn = null;

// Skenario A: Koneksi via Cloud URL (Supabase / Postgres / MySQL Cloud)
if (!empty($databaseUrl)) {
    $parsed = parse_url($databaseUrl);
    $scheme = strtolower($parsed['scheme'] ?? 'pgsql');
    $isPg = ($scheme === 'postgres' || $scheme === 'postgresql' || $scheme === 'pgsql');

    $host = $parsed['host'] ?? 'localhost';
    $port = $parsed['port'] ?? ($isPg ? 5432 : 3306);
    $user = isset($parsed['user']) ? urldecode($parsed['user']) : '';
    $pass = isset($parsed['pass']) ? urldecode($parsed['pass']) : '';
    $db   = isset($parsed['path']) ? ltrim($parsed['path'], '/') : ($isPg ? 'postgres' : 'db_alumni');

    if ($isPg) {
        $dsn = "pgsql:host={$host};port={$port};dbname={$db};sslmode=require";
        try {
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT            => 10
            ]);
            $conn = new DatabaseBridge($pdo, 'pgsql');
        } catch (PDOException $e) {
            die("Koneksi Supabase PostgreSQL Gagal: " . $e->getMessage());
        }
    } else {
        $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
        try {
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            $conn = new DatabaseBridge($pdo, 'mysql');
        } catch (PDOException $e) {
            die("Koneksi MySQL Cloud Gagal: " . $e->getMessage());
        }
    }
}
// Skenario B: Koneksi via Param Individual (PostgreSQL / Cloud DB)
elseif (!empty($dbHost) && ($dbDriver === 'pgsql' || $dbDriver === 'postgres' || strpos($dbHost, 'supabase') !== false)) {
    $port = !empty($dbPort) ? $dbPort : '5432';
    $dsn = "pgsql:host={$dbHost};port={$port};dbname={$dbName};sslmode=require";
    try {
        $pdo = new PDO($dsn, $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 10
        ]);
        $conn = new DatabaseBridge($pdo, 'pgsql');
    } catch (PDOException $e) {
        die("Koneksi Supabase PostgreSQL Gagal: " . $e->getMessage());
    }
}
// Skenario C: Fallback Standar Localhost XAMPP (MySQLi)
else {
    $host = !empty($dbHost) ? $dbHost : "localhost";
    $user = !empty($dbUser) ? $dbUser : "root";
    $pass = $dbPass !== '' ? $dbPass : "";
    $db   = !empty($dbName) ? $dbName : "db_alumni";

    if (extension_loaded('mysqli')) {
        $conn = @new mysqli($host, $user, $pass, $db);
        if ($conn->connect_error) {
            // Fallback: Jika database belum ada di XAMPP lokal, buat otomatis
            $conn = @new mysqli($host, $user, $pass);
            if ($conn->connect_error) {
                die("Koneksi ke MySQL Server Gagal: " . $conn->connect_error);
            }
            @$conn->query("CREATE DATABASE IF NOT EXISTS `$db`");
            @$conn->select_db($db);
        }
    } elseif (extension_loaded('pdo_mysql')) {
        $dsn = "mysql:host={$host};dbname={$db};charset=utf8mb4";
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        $conn = new DatabaseBridge($pdo, 'mysql');
    } else {
        die("Ekstensi database PHP (mysqli / pdo_mysql / pdo_pgsql) tidak ditemukan.");
    }
}

// ------------------------------------------------------------------------------
// 3. Auto Migration Engine (Kompatibel PostgreSQL Supabase & MySQL XAMPP)
// ------------------------------------------------------------------------------
$isPgDriver = ($conn instanceof DatabaseBridge && $conn->driver === 'pgsql');

if ($isPgDriver) {
    // === MIGRATION POSTGRESQL / SUPABASE ===

    // 1. Tabel siswa
    $conn->query("CREATE TABLE IF NOT EXISTS siswa (
        id SERIAL PRIMARY KEY,
        nama VARCHAR(100) NOT NULL,
        nisn VARCHAR(20) NULL UNIQUE,
        kelas VARCHAR(30) NULL,
        angkatan VARCHAR(10) NULL,
        no_hp VARCHAR(20) NULL,
        status_isi VARCHAR(10) DEFAULT 'Belum',
        terakhir_followup TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 2. Tabel universitas
    $conn->query("CREATE TABLE IF NOT EXISTS universitas (
        id SERIAL PRIMARY KEY,
        nama_univ VARCHAR(150) NOT NULL UNIQUE
    )");

    // 3. Tabel jurusan
    $conn->query("CREATE TABLE IF NOT EXISTS jurusan (
        id SERIAL PRIMARY KEY,
        nama_jurusan VARCHAR(150) NOT NULL UNIQUE
    )");

    // 4. Tabel alumni_tracker
    $conn->query("CREATE TABLE IF NOT EXISTS alumni_tracker (
        id SERIAL PRIMARY KEY,
        siswa_id INT NOT NULL REFERENCES siswa(id) ON DELETE CASCADE,
        universitas_id INT NULL,
        jurusan VARCHAR(100) NULL,
        tahun_lulus VARCHAR(10) NOT NULL,
        kategori VARCHAR(100) NOT NULL,
        jenjang VARCHAR(20) NULL,
        jalur_masuk VARCHAR(50) NULL,
        tahun_masuk VARCHAR(10) NULL,
        penerima_beasiswa VARCHAR(10) DEFAULT 'Tidak',
        nama_beasiswa VARCHAR(100) NULL,
        is_bekerja VARCHAR(10) DEFAULT 'Tidak',
        nama_kantor VARCHAR(100) NULL,
        bidang_pekerjaan VARCHAR(100) NULL,
        negara VARCHAR(50) NULL,
        kota VARCHAR(50) NULL,
        kegiatan_harian TEXT NULL,
        pendidikan_diikuti VARCHAR(100) NULL,
        rencana_gapyear TEXT NULL,
        nama_kampus_text VARCHAR(150) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 5. Tabel setting_wa
    $conn->query("CREATE TABLE IF NOT EXISTS setting_wa (
        id SERIAL PRIMARY KEY,
        api_token VARCHAR(255) NULL,
        api_url VARCHAR(255) DEFAULT 'https://api.fonnte.com/send',
        template_pesan TEXT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $checkSetting = $conn->query("SELECT * FROM setting_wa WHERE id = 1");
    if ($checkSetting && $checkSetting->num_rows == 0) {
        $defaultTpl = $conn->real_escape_string("Halo {nama}, kami dari almamater mengingatkan untuk segera mengisi Form Pendataan Alumni melalui link berikut: {link_form}. Terima kasih!");
        $conn->query("INSERT INTO setting_wa (id, api_token, api_url, template_pesan) VALUES (1, '', 'https://api.fonnte.com/send', '$defaultTpl')");
    }

    // 6. Tabel admin
    $conn->query("CREATE TABLE IF NOT EXISTS admin (
        id SERIAL PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        nama_lengkap VARCHAR(100) NULL,
        role VARCHAR(20) DEFAULT 'admin',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 7. Tabel sessions (Serverless session persistence)
    $conn->query("CREATE TABLE IF NOT EXISTS sessions (
        id VARCHAR(128) NOT NULL PRIMARY KEY,
        data TEXT NOT NULL,
        last_access TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Seeder Akun Admin Default jika belum ada
    $checkAnyAdmin = $conn->query("SELECT id FROM admin LIMIT 1");
    if ($checkAnyAdmin && $checkAnyAdmin->num_rows === 0) {
        $defaultPass = password_hash('admin123', PASSWORD_DEFAULT);
        $conn->query("INSERT INTO admin (username, password, nama_lengkap, role) VALUES ('admin', '$defaultPass', 'Koordinator Utama', 'koordinator')");
    }

} else {
    // === MIGRATION MYSQL / XAMPP ===

    // Tabel siswa
    $conn->query("CREATE TABLE IF NOT EXISTS siswa (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama VARCHAR(100) NOT NULL,
        nisn VARCHAR(20) NULL UNIQUE,
        kelas VARCHAR(30) NULL,
        angkatan VARCHAR(10) NULL,
        no_hp VARCHAR(20) NULL,
        status_isi ENUM('Sudah', 'Belum') DEFAULT 'Belum',
        terakhir_followup DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Migration Tambahan Kolom jika tabel siswa sudah ada dari struktur lama
    $checkKelasCol = $conn->query("SHOW COLUMNS FROM siswa LIKE 'kelas'");
    if ($checkKelasCol && $checkKelasCol->num_rows == 0) {
        @$conn->query("ALTER TABLE siswa ADD COLUMN kelas VARCHAR(30) NULL AFTER nisn");
    }
    $checkAngkatanCol = $conn->query("SHOW COLUMNS FROM siswa LIKE 'angkatan'");
    if ($checkAngkatanCol && $checkAngkatanCol->num_rows == 0) {
        @$conn->query("ALTER TABLE siswa ADD COLUMN angkatan VARCHAR(10) NULL AFTER kelas");
    }
    $checkFollowupCol = $conn->query("SHOW COLUMNS FROM siswa LIKE 'terakhir_followup'");
    if ($checkFollowupCol && $checkFollowupCol->num_rows == 0) {
        @$conn->query("ALTER TABLE siswa ADD COLUMN terakhir_followup DATETIME NULL AFTER status_isi");
    }

    // Auto-sync angkatan di tabel siswa dari alumni_tracker yang sudah ada
    @$conn->query("UPDATE siswa s JOIN alumni_tracker a ON s.id = a.siswa_id SET s.angkatan = a.tahun_lulus WHERE (s.angkatan IS NULL OR s.angkatan = '') AND a.tahun_lulus IS NOT NULL");

    // Tabel universitas
    $conn->query("CREATE TABLE IF NOT EXISTS universitas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama_univ VARCHAR(150) NOT NULL UNIQUE
    )");

    // Tabel jurusan
    $conn->query("CREATE TABLE IF NOT EXISTS jurusan (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama_jurusan VARCHAR(150) NOT NULL UNIQUE
    )");

    // Tabel alumni_tracker
    $conn->query("CREATE TABLE IF NOT EXISTS alumni_tracker (
        id INT AUTO_INCREMENT PRIMARY KEY,
        siswa_id INT NOT NULL,
        universitas_id INT NULL,
        jurusan VARCHAR(100) NULL,
        tahun_lulus YEAR NOT NULL,
        kategori VARCHAR(100) NOT NULL,
        jenjang VARCHAR(20) NULL,
        jalur_masuk VARCHAR(50) NULL,
        tahun_masuk YEAR NULL,
        penerima_beasiswa ENUM('Ya', 'Tidak') DEFAULT 'Tidak',
        nama_beasiswa VARCHAR(100) NULL,
        is_bekerja ENUM('Ya', 'Tidak') DEFAULT 'Tidak',
        nama_kantor VARCHAR(100) NULL,
        bidang_pekerjaan VARCHAR(100) NULL,
        negara VARCHAR(50) NULL,
        kota VARCHAR(50) NULL,
        kegiatan_harian TEXT NULL,
        pendidikan_diikuti VARCHAR(100) NULL,
        rencana_gapyear TEXT NULL,
        nama_kampus_text VARCHAR(150) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE
    )");

    // Migration Tambahan Kolom alumni_tracker jika belum lengkap
    $columns_to_add = [
        'jenjang'            => "VARCHAR(20) NULL",
        'jalur_masuk'        => "VARCHAR(50) NULL",
        'tahun_masuk'        => "YEAR NULL",
        'penerima_beasiswa'  => "ENUM('Ya', 'Tidak') DEFAULT 'Tidak'",
        'nama_beasiswa'      => "VARCHAR(100) NULL",
        'is_bekerja'         => "ENUM('Ya', 'Tidak') DEFAULT 'Tidak'",
        'nama_kantor'        => "VARCHAR(100) NULL",
        'bidang_pekerjaan'   => "VARCHAR(100) NULL",
        'negara'             => "VARCHAR(50) NULL",
        'kota'               => "VARCHAR(50) NULL",
        'kegiatan_harian'    => "TEXT NULL",
        'pendidikan_diikuti' => "VARCHAR(100) NULL",
        'rencana_gapyear'    => "TEXT NULL",
        'nama_kampus_text'   => "VARCHAR(150) NULL"
    ];

    foreach ($columns_to_add as $col => $type) {
        $checkCol = $conn->query("SHOW COLUMNS FROM alumni_tracker LIKE '$col'");
        if ($checkCol && $checkCol->num_rows == 0) {
            @$conn->query("ALTER TABLE alumni_tracker ADD COLUMN $col $type");
        }
    }

    // Tabel setting_wa
    $conn->query("CREATE TABLE IF NOT EXISTS setting_wa (
        id INT AUTO_INCREMENT PRIMARY KEY,
        api_token VARCHAR(255) NULL,
        api_url VARCHAR(255) DEFAULT 'https://api.fonnte.com/send',
        template_pesan TEXT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    $checkSetting = $conn->query("SELECT * FROM setting_wa WHERE id = 1");
    if ($checkSetting && $checkSetting->num_rows == 0) {
        $defaultTpl = $conn->real_escape_string("Halo {nama}, kami dari almamater mengingatkan untuk segera mengisi Form Pendataan Alumni melalui link berikut: {link_form}. Terima kasih!");
        $conn->query("INSERT INTO setting_wa (id, api_token, api_url, template_pesan) VALUES (1, '', 'https://api.fonnte.com/send', '$defaultTpl')");
    }

    // Tabel admin
    $conn->query("CREATE TABLE IF NOT EXISTS admin (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        nama_lengkap VARCHAR(100) NULL,
        role VARCHAR(20) DEFAULT 'admin',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $checkRoleCol = $conn->query("SHOW COLUMNS FROM admin LIKE 'role'");
    if ($checkRoleCol && $checkRoleCol->num_rows == 0) {
        @$conn->query("ALTER TABLE admin ADD COLUMN role VARCHAR(20) DEFAULT 'admin'");
    }
    $checkNamaCol = $conn->query("SHOW COLUMNS FROM admin LIKE 'nama_lengkap'");
    if ($checkNamaCol && $checkNamaCol->num_rows == 0) {
        @$conn->query("ALTER TABLE admin ADD COLUMN nama_lengkap VARCHAR(100) NULL");
    }

    // Initial Seeder admin
    $checkAnyAdmin = $conn->query("SELECT id FROM admin LIMIT 1");
    if ($checkAnyAdmin && $checkAnyAdmin->num_rows === 0) {
        $defaultPass = password_hash('admin123', PASSWORD_DEFAULT);
        $conn->query("INSERT INTO admin (username, password, nama_lengkap, role) VALUES ('admin', '$defaultPass', 'Koordinator Utama', 'koordinator')");
    }
}
?>
