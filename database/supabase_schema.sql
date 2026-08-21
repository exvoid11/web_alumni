-- ==============================================================================
-- SKEMA DATABASE PORTAL TRACER STUDY ALUMNI (SUPABASE / POSTGRESQL)
-- ==============================================================================
-- Jalankan skrip ini di "SQL Editor" pada Dashboard Supabase Anda jika ingin
-- menginisialisasi tabel secara manual. Sistem juga akan melakukan auto-migration
-- otomatis jika tabel belum ada saat aplikasi diakses.
-- ==============================================================================

-- 1. Tabel Siswa
CREATE TABLE IF NOT EXISTS siswa (
    id SERIAL PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    nisn VARCHAR(20) NULL UNIQUE,
    kelas VARCHAR(30) NULL,
    angkatan VARCHAR(10) NULL,
    no_hp VARCHAR(20) NULL,
    status_isi VARCHAR(10) DEFAULT 'Belum',
    terakhir_followup TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Tabel Universitas
CREATE TABLE IF NOT EXISTS universitas (
    id SERIAL PRIMARY KEY,
    nama_univ VARCHAR(150) NOT NULL UNIQUE
);

-- 3. Tabel Jurusan
CREATE TABLE IF NOT EXISTS jurusan (
    id SERIAL PRIMARY KEY,
    nama_jurusan VARCHAR(150) NOT NULL UNIQUE
);

-- 4. Tabel Alumni Tracker
CREATE TABLE IF NOT EXISTS alumni_tracker (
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
);

-- 5. Tabel Setting WhatsApp Gateway
CREATE TABLE IF NOT EXISTS setting_wa (
    id SERIAL PRIMARY KEY,
    api_token VARCHAR(255) NULL,
    api_url VARCHAR(255) DEFAULT 'https://api.fonnte.com/send',
    template_pesan TEXT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 6. Tabel Admin
CREATE TABLE IF NOT EXISTS admin (
    id SERIAL PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NULL,
    role VARCHAR(20) DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 7. Tabel Sessions (Penyimpanan Sesi Serverless)
CREATE TABLE IF NOT EXISTS sessions (
    id VARCHAR(128) NOT NULL PRIMARY KEY,
    data TEXT NOT NULL,
    last_access TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ==============================================================================
-- DATA AWAL / SEEDER DEFAULT
-- ==============================================================================

-- Setting WA Default (jika belum ada)
INSERT INTO setting_wa (id, api_token, api_url, template_pesan)
SELECT 1, '', 'https://api.fonnte.com/send', 'Halo {nama}, kami dari almamater mengingatkan untuk segera mengisi Form Pendataan Alumni melalui link berikut: {link_form}. Terima kasih!'
WHERE NOT EXISTS (SELECT 1 FROM setting_wa WHERE id = 1);

-- Akun Admin Default: Username 'admin' | Password 'admin123'
INSERT INTO admin (username, password, nama_lengkap, role)
SELECT 'admin', '$2y$10$Qj2z5vD6o8k.qFwI9bXlO.uFkLdZ0Y4f2K7tXj8m5r6N.9Z0x1Y2e', 'Koordinator Utama', 'koordinator'
WHERE NOT EXISTS (SELECT 1 FROM admin WHERE username = 'admin');

-- Master Universitas Contoh
INSERT INTO universitas (nama_univ) VALUES 
('Universitas Gadjah Mada (UGM)'),
('Institut Teknologi Bandung (ITB)'),
('Universitas Indonesia (UI)'),
('Universitas Diponegoro (UNDIP)'),
('Universitas Sebelas Maret (UNS)'),
('Universitas Negeri Semarang (UNNES)'),
('Institut Pertanian Bogor (IPB)'),
('Institut Teknologi Sepuluh Nopember (ITS)'),
('Universitas Brawijaya (UB)'),
('Universitas Padjadjaran (UNPAD)'),
('Universitas Airlangga (UNAIR)'),
('Universitas Jenderal Soedirman (UNSOED)')
ON CONFLICT (nama_univ) DO NOTHING;

-- Master Jurusan Contoh
INSERT INTO jurusan (nama_jurusan) VALUES 
('Teknik Informatika'),
('Sistem Informasi'),
('Kedokteran'),
('Farmasi'),
('Hukum'),
('Manajemen'),
('Akuntansi'),
('Teknik Sipil'),
('Teknik Elektro'),
('Teknik Mesin'),
('Psikologi'),
('Hubungan Internasional'),
('Ilmu Komunikasi')
ON CONFLICT (nama_jurusan) DO NOTHING;
