# PostgreSQL untuk Icon Futsal

Laravel berada di `src/`. Pasang dependensi mengikuti [panduan aplikasi](../src/README.md). Pastikan PHP CLI memuat `pdo_pgsql` dan instalasi PostgreSQL menyediakan `btree_gist`.

## Database baru

Gunakan instance pengembangan lokal. Masuk ke psql sebagai administrator pada database postgres, lalu jalankan sekali. Perintah \password meminta kata sandi secara interaktif. Gunakan sandi berbeda untuk tiap akun.

```sql
CREATE ROLE icon_futsal LOGIN;
\password icon_futsal
CREATE ROLE icon_futsal_test LOGIN;
\password icon_futsal_test
CREATE DATABASE icon_futsal OWNER icon_futsal;
CREATE DATABASE icon_futsal_test OWNER icon_futsal_test;
REVOKE CONNECT ON DATABASE icon_futsal FROM PUBLIC;
REVOKE CONNECT ON DATABASE icon_futsal_test FROM PUBLIC;
ALTER DATABASE icon_futsal SET timezone TO 'Asia/Jakarta';
ALTER DATABASE icon_futsal_test SET timezone TO 'Asia/Jakarta';
```

## Konfigurasi Laravel

Dari `src/`, gunakan `.env` untuk pengembangan dan salin `.env.testing.example` menjadi `.env.testing` jika belum ada. Isi DB_HOST, DB_PORT, DB_USERNAME, DB_PASSWORD dan DB_DATABASE sesuai lingkungan. Contoh memakai port 5432. Jangan menyimpan DB_URL yang menimpa pengaturan ini atau memasukkan kredensial ke Git.

- Lokal memakai database dan role `icon_futsal`.
- Pengujian memakai database dan role `icon_futsal_test`. PHPUnit menetapkan nama database ini. Pastikan konfigurasi testing tersedia sebelum menjalankan migrasi.

```sh
php artisan config:clear
php artisan key:generate --env=testing
php artisan migrate --seed
php artisan migrate --env=testing
php artisan test
```

Buat APP_KEY testing hanya sekali. Migrasi memasang btree_gist di setiap database. Jika akses dibatasi, minta administrator memasang ekstensi di kedua database sebelum menjalankan migrasi. Rollback mempertahankan ekstensi agar constraint lain tetap berfungsi.

## Akun demo

Seeder hanya aktif di local dan testing. Akun `customer@example.test` dan `admin@example.test` memakai kata sandi awal `password`. Jalankan `php artisan db:seed` untuk menambahkan akun yang belum ada. Jangan gunakan akun demo di produksi. Halaman login menyusul di issue #6.

## Instance portabel Windows di mesin pengembangan ini

Cluster terpisah menggunakan 127.0.0.1 port 55432. Jika server berhenti setelah restart, gunakan PowerShell berikut dari direktori proyek. Lewati bagian ini untuk instalasi PostgreSQL lain.

```powershell
$base = "$env:LOCALAPPDATA\IconFutsalTools"
$env:Path = "$base;D:\Aplikasi Pemrograman\bin;$env:Path"
pg_ctl status -D "$base\pgdata"
# Hanya jika belum berjalan
pg_ctl start -D "$base\pgdata" -l "$base\postgres.log"
```
