# 🚀 Panduan Lengkap Deploy: Vercel + Supabase (PostgreSQL)

Dokumen ini adalah panduan langkah demi langkah untuk mengunggah dan menjalankan website **Portal Tracer Study Alumni** secara online menggunakan **Vercel** (Hosting Web Serverless) dan **Supabase** (Database Cloud PostgreSQL).

---

## 📋 Ringkasan Akun yang Diperlukan

1. **[GitHub](https://github.com/)** – Untuk menyimpan source code proyek.
2. **[Supabase](https://supabase.com/)** – Penyedia database PostgreSQL gratis (Cloud Database).
3. **[Vercel](https://vercel.com/)** – Platform hosting web serverless gratis.

---

## 🛠️ LANGKAH 1: Setup Database di Supabase

1. Buka [https://supabase.com](https://supabase.com) dan klik **Sign Up** / **Sign In** (bisa login dengan akun GitHub).
2. Klik **New Project** (atau **Create Project**).
3. Isi data proyek baru:
   - **Name**: `db-portal-alumni` (atau nama pilihan Anda)
   - **Database Password**: Buat password yang kuat dan **CATAT/SIMPAN** password ini (jangan sampai lupa).
   - **Region**: Pilih yang terdekat, contoh: `Singapore (ap-southeast-1)`.
   - **Pricing Plan**: Pilih **Free Plan**.
   - Klik **Create new project** dan tunggu proses pembuatan database selama ~1-2 menit hingga statusnya aktif.

### Mengambil Connection String (URI Database):
1. Di dashboard Supabase, buka menu **Project Settings** (ikon gerigi di kiri bawah) ➜ pilih **Database**.
2. Gulir ke bawah ke bagian **Connection string**.
3. Pilih tab **URI**.
4. Salin (Copy) teks URI tersebut. Formatnya seperti ini:
   ```text
   postgresql://postgres.[PROJECT-REF]:[YOUR-PASSWORD]@aws-0-ap-southeast-1.pooler.supabase.com:6543/postgres
   ```
   > ⚠️ **PENTING**: Ganti teks `[YOUR-PASSWORD]` dengan password database yang Anda buat pada saat membuat project Supabase tadi.

### (Opsional) Menjalankan Skema SQL Awal:
Aplikasi sudah dilengkapi **Auto-Migration Otomatis**, namun jika Anda ingin membuat tabelnya secara instan:
1. Di menu kiri dashboard Supabase, klik **SQL Editor**.
2. Klik **New Query**.
3. Buka file `database/supabase_schema.sql` di proyek Anda, salin seluruh isinya dan tempel (paste) di SQL Editor Supabase.
4. Klik tombol **Run** (Ctrl + Enter). Semua tabel dan data awal berhasil dibuat!

---

## 🐙 LANGKAH 2: Upload Source Code ke GitHub

1. Buka [https://github.com](https://github.com) dan buat repository baru:
   - Klik tombol **+** di pojok kanan atas ➜ **New repository**.
   - Beri nama repository, misalnya: `web_alumni`.
   - Pilih **Public** atau **Private**.
   - Klik **Create repository**.

2. Buka Terminal / Command Prompt / Git Bash di folder proyek Anda (`c:\xampp\htdocs\web_alumni`), lalu jalankan perintah:
   ```bash
   git init
   git add .
   git commit -m "feat: konfigurasi dual-mode vercel dan supabase"
   git branch -M main
   git remote add origin https://github.com/USERNAME_GITHUB_ANDA/web_alumni.git
   git push -u origin main
   ```
   *(Ganti `USERNAME_GITHUB_ANDA` dengan username GitHub Anda).*

---

## ⚡ LANGKAH 3: Deploy ke Vercel

1. Buka [https://vercel.com](https://vercel.com) dan login menggunakan akun GitHub Anda.
2. Pada dashboard Vercel, klik tombol **Add New...** ➜ pilih **Project**.
3. Cari repository `web_alumni` yang baru saja Anda push, lalu klik tombol **Import**.
4. Pada halaman konfigurasi project:
   - **Project Name**: Biarkan default atau sesuaikan.
   - **Framework Preset**: `Other`.
   - **Root Directory**: `./`.
5. Buka dropdown **Environment Variables**, lalu tambahkan:
   - **Key / Name**: `DATABASE_URL`
   - **Value**: Tempel (Paste) Connection String URI dari Supabase yang sudah diisi password Anda pada Langkah 1 tadi.
     Contoh:
     `postgresql://postgres.abcdefgh:PasswordSaya123@aws-0-ap-southeast-1.pooler.supabase.com:6543/postgres`
   - Klik tombol **Add**.
6. Klik tombol **Deploy** dan tunggu proses build selesai (~1 menit).
7. Setelah selesai, klik **Continue to Dashboard** atau klik tautan domain yang diberikan oleh Vercel (misal: `https://web-alumni-xxxx.vercel.app`).

---

## 🌐 LANGKAH 4: Verifikasi & Penggunaan Website Online

Website Anda sekarang sudah aktif dan dapat diakses dari mana saja melalui HP, laptop, maupun tablet!

### 1. Akses Formulir Alumni (Halaman Utama):
- Buka URL: `https://nama-projek-anda.vercel.app/`
- Alumni dapat memilih nama, verifikasi 4 digit NISN/No HP, mengisi status lulusan, dan submit data.

### 2. Akses Dashboard Admin:
- Buka URL: `https://nama-projek-anda.vercel.app/admin.php` atau `https://nama-projek-anda.vercel.app/auth/login.php`
- **Kredensial Default:**
  - **Username**: `admin`
  - **Password**: `admin123`
- *Disarankan segera ubah password Anda di menu Edit Profil setelah login pertama kali demi keamanan.*

### 3. Pengaturan WhatsApp Gateway (Fonnte):
- Masuk ke Dashboard Admin ➜ Buka tab **WhatsApp Gateway**.
- Masukkan API Token dari [Fonnte.com](https://fonnte.com) untuk mengaktifkan fitur kirim pesan WhatsApp otomatis ke siswa/alumni.

---

## 💡 Fitur Dual-Mode (Lokal & Online)

Aplikasi ini sudah dirancang dengan **Dual-Mode Database Bridge**:
- **Saat di Vercel (Online)**: Otomatis mendeteksi `DATABASE_URL` dan menggunakan **Supabase PostgreSQL**.
- **Saat di XAMPP (Localhost)**: Otomatis fallback dan berjalan normal di **MySQL** lokal tanpa perlu mengubah file apa pun!
