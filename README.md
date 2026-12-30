# SPPK — Sistem Pemantauan Performa Karyawan

SPPK adalah aplikasi web untuk mengelola target KPI, progres karyawan, self-assessment, penilaian kinerja, feedback, periode penilaian, serta laporan performa.

## Fitur Utama

- Autentikasi pengguna dan pengelolaan sesi
- Tiga peran pengguna: Employee, HR, dan Super Admin
- Pengelolaan divisi, karyawan, KPI, periode, dan target karyawan
- Update progres KPI oleh karyawan
- Self-assessment karyawan
- Alur penilaian: draft → submitted → finalized
- Feedback karyawan
- Riwayat dan laporan penilaian
- Ekspor laporan ke CSV
- Profil, perubahan password, akun pengguna, dan log aktivitas
- Proteksi CSRF dan pembatasan percobaan login

## Tech Stack

- **Frontend:** HTML, CSS, JavaScript
- **Backend:** PHP 8.1+
- **Database:** MySQL/MariaDB
- **Dependency:** Composer
- **Sesi autentikasi:** PHP Session
- **API:** REST JSON

## Persiapan dan Instalasi

### 1. Prasyarat

Pastikan tersedia:

- PHP 8.1 atau lebih baru
- Composer
- MySQL atau MariaDB
- Browser web

### 2. Konfigurasi Environment

Masuk ke folder backend:

```bash
cd backend
```

Salin file environment contoh:

```bash
cp .env.example .env
```

Sesuaikan nilai database dan aplikasi sesuai kebutuhan:

```env
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
CORS_ORIGIN=http://localhost:5500,http://127.0.0.1:5500

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=sppk
DB_USERNAME=root
DB_PASSWORD=
```

Pada development lokal, frontend dan backend dapat menggunakan konfigurasi bawaan tanpa perubahan tambahan.

### 3. Install Dependency

```bash
cd backend
composer install
```

### 4. Migrasi dan Data Awal

```bash
cd backend
php database/migrate.php
php database/seed.php
```

> `seed.php` hanya dijalankan untuk environment lokal/development. Seeder akan ditolak jika `APP_ENV=production`.

Akun demo development:

| Peran | Email | Password |
|---|---|---|
| Super Admin | admin@sppk.id | password123 |
| HR | hr@sppk.id | password123 |
| Employee | budi@sppk.id | password123 |
| Employee | siti@sppk.id | password123 |

### 5. Menjalankan Backend

Jalankan dari folder `backend`:

```bash
php -S 127.0.0.1:8000 -t public
```

API tersedia di:

```text
http://127.0.0.1:8000/api
```

### 6. Menjalankan Frontend

Jalankan folder project dengan Live Server atau static server pada port `5500`, lalu buka salah satu alamat berikut:

```text
http://localhost:5500
http://127.0.0.1:5500
```

Frontend akan otomatis memakai backend lokal saat hostname adalah `localhost` atau `127.0.0.1`. Untuk deployment, URL API production dapat diatur pada `js/config.js`.

## Struktur Folder

```text
Project_SPPK/
├── index.html                 # Halaman utama frontend
├── css/
│   └── style.css              # Styling aplikasi
├── js/
│   ├── api.js                 # Client REST API dan CSRF
│   ├\auth.js                  # Alur login, sesi, dan logout
│   ├── config.js              # Konfigurasi URL API production
│   └── script.js              # UI, rendering, dan aksi aplikasi
└── backend/
    ├── .env.example           # Contoh konfigurasi environment
    ├── composer.json          # Dependency dan autoload PHP
    ├── config/
    │   └── database.php       # Konfigurasi koneksi database
    ├── database/
    │   ├── migrate.php        # Menjalankan migrasi
    │   ├── seed.php           # Data awal development
    │   └── migrations/        # File SQL migrasi database
    ├── public/
    │   └── index.php          # Front controller API
    ├── routes/
    │   └── api.php            # Routing dan middleware API
    └── src/
        ├── Contracts/         # Interface repository
        ├── Controllers/       # Handler request API
        ├── Middleware/        # Autentikasi dan otorisasi
        ├── Repositories/      # Akses database
        ├── Services/          # Logika bisnis dan validasi
        ├── Cors.php           # Konfigurasi CORS
        ├── Database.php       # Koneksi PDO
        └── Env.php            # Loader environment terpusat
```

## Keterangan Production

- Gunakan `APP_ENV=production` untuk mode aman.
- `APP_DEBUG` akan diabaikan di production dan debug response dimatikan.
- Cookie sesi menggunakan `Secure` hanya di production.
- CORS production memakai origin yang ditentukan oleh `CORS_ORIGIN`.
- Sebelum deployment, ganti `productionApiBaseUrl` di `js/config.js` dengan URL API production.