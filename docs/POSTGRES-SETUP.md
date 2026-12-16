# Setup PostgreSQL — Icon Futsal

Panduan ini untuk menyiapkan koneksi PostgreSQL sebelum Task 2. Jalankan sendiri di mesin Windows. Project Laravel belum di-scaffold karena PHP dan Composer belum terpasang di PATH saat panduan ini dibuat.

## 1. Pasang PHP dan Composer

Lewati bagian ini kalau `php --version` dan `composer --version` sudah berhasil.

### PHP 8.2 atau lebih baru

Disarankan memakai XAMPP atau PHP resmi.

```powershell
php --version
```

Expected: `PHP 8.2.x` atau lebih baru.

Tambahkan folder PHP ke `PATH` agar perintah `php` dikenali di PowerShell baru.

### Composer

```powershell
composer --version
```

Expected: `Composer version 2.x`.

Kalau belum ada, unduh installer dari `https://getcomposer.org/download/` lalu pasang dengan PHP yang sama.

## 2. Pasang dan nyalakan PostgreSQL

Disarankan PostgreSQL 16. Saat instalasi, simpan password user `postgres`.

Cek service:

```powershell
Get-Service *postgres*
```

Nyalakan service, ganti nama service sesuai hasil perintah di atas:

```powershell
net start postgresql-x64-16
```

Cek koneksi:

```powershell
psql -U postgres -c "SELECT version();"
```

Expected: baris versi PostgreSQL tampil.

## 3. Buat role dan database

Buka psql:

```powershell
psql -U postgres
```

Jalankan SQL ini:

```sql
CREATE ROLE icon_futsal LOGIN PASSWORD 'icon_futsal';
CREATE DATABASE icon_futsal OWNER icon_futsal;
\c icon_futsal
CREATE EXTENSION IF NOT EXISTS btree_gist;
\q
```

Catatan: ekstensi `btree_gist` juga dibuat ulang oleh migration di Task 2. Menjalankan perintah di atas tidak masalah.

## 4. Scaffold Laravel di folder `src`

Jalankan dari `D:\BookingApp`:

```powershell
cd D:\BookingApp
composer create-project laravel/laravel src --no-interaction
cd src
composer require inertiajs/inertia-laravel
php artisan inertia:middleware
npm install react react-dom @inertiajs/react
npm install -D tailwindcss postcss autoprefixer @types/react @types/react-dom
npx tailwindcss init -p
npx shadcn@latest init
```

## 5. Set koneksi database

Salin file environment:

```powershell
cd D:\BookingApp\src
Copy-Item .env.example .env
php artisan key:generate
```

Ubah isi `.env` menjadi:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=icon_futsal
DB_USERNAME=icon_futsal
DB_PASSWORD=icon_futsal
```

Pastikan `APP_KEY` sudah terisi oleh `php artisan key:generate`.

## 6. Verifikasi koneksi

```powershell
cd D:\BookingApp\src
php artisan db:show
```

Expected: tabel database `icon_futsal` tampil tanpa error koneksi.

Jangan jalankan `php artisan migrate` dulu. Migration `courts`, `bookings`, dan exclusion constraint dibuat di Task 2.

## 7. Verifikasi frontend

```powershell
cd D:\BookingApp\src
npm run build
```

Expected: build Vite sukses.

## Masalah umum

**`php` tidak dikenali.** Folder PHP belum masuk `PATH`. Tambahkan, lalu buka PowerShell baru.

**`psql` tidak dikenali.** Folder `bin` PostgreSQL belum masuk `PATH`. Tambahkan, lalu buka PowerShell baru.

**`password authentication failed`.** Password role `icon_futsal` beda dengan `.env`. Sesuaikan salah satu.

**`database "icon_futsal" does not exist`.** Ulangi langkah `CREATE DATABASE`.

**`connection refused`.** Service PostgreSQL belum jalan. Jalankan `net start postgresql-x64-16` atau nama service hasil `Get-Service *postgres*`.
