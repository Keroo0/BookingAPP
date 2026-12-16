# Icon Futsal

Laravel 13, Inertia React 3, TypeScript, Vite, Tailwind CSS 4 dan shadcn/ui. Halaman awal menampilkan jam buka dan tarif awal dari PRD. Fitur booking menyusul di issue berikutnya.

## Prasyarat

- PHP 8.4 dengan ekstensi standar Laravel termasuk curl, DOM, fileinfo, mbstring, openssl, PDO, XML dan zip.
- Composer 2, Node.js 22.13 atau lebih baru dari seri 22, npm 11.
- PostgreSQL dan pdo_pgsql untuk migrasi dan tes database. Halaman awal menggunakan sesi dan cache berbasis berkas.

## Instalasi dari salinan baru

Jalankan dari folder utama repositori. Di Windows, gunakan PowerShell dan ganti `npm` dengan `npm.cmd` jika skrip PowerShell dibatasi.

```sh
cd src
composer install
php -r "copy('.env.example', '.env');"
php artisan key:generate
npm ci
npm run build
php artisan serve
```

Buka http://127.0.0.1:8000 dan klik **Lihat tarif**. Untuk perubahan frontend langsung, jalankan `npm run dev` di terminal kedua dari folder `src` selama server PHP aktif.

Salin contoh konfigurasi hanya pada instalasi baru. Simpan kunci aplikasi dan kredensial di `.env` lokal. Jangan commit file tersebut. Tidak perlu menjalankan migrasi untuk halaman ini.

## Pemeriksaan

Siapkan [database lokal dan pengujian](../docs/POSTGRES-SETUP.md) sebelum menjalankan seluruh tes. Untuk menguji halaman awal tanpa database, gunakan `php artisan test --filter=HomeTest`.

```sh
php artisan test
npx tsc --noEmit
npm run build
```

Gunakan `npx shadcn@latest add nama-komponen` dari folder ini untuk menambah komponen. Alias `@/` mengarah ke `resources/js/`. Periksa perubahan sebelum menimpa komponen yang telah disesuaikan.

## Pratinjau UI lokal

Buka `/preview/components` pada lingkungan local atau testing. Coba nomor telepon yang belum lengkap, pilih jam, lalu simulasikan waktu habis. Seluruh data di halaman ini hanya contoh.

Buka `/preview/layout` untuk mencoba navigasi pengunjung, pelanggan dan admin. Pilih kondisi memuat, kosong atau gagal untuk memeriksa tampilan dan pemulihan. Pemilih peran hanya mengubah pratinjau lokal. Otorisasi server ditangani di issue #7.
