# Icon Futsal — Draf GitHub Issues

32 tugas untuk programmer junior atau agen AI. Setiap berkas bernomor mewakili satu issue. Dokumen ini belum membuat issue di GitHub.

## Cara menggunakan

1. Gunakan judul pertama sebagai judul issue. Salin isi setelah judul ke deskripsi, lalu tetapkan label dan milestone dari indeks.
2. Pertahankan ID `IF-xx` untuk pelacakan. Setelah issue terbit, tambahkan nomor GitHub sebenarnya pada dependensi. Nomor berkas tidak menentukan nomor GitHub.
3. Kerjakan satu issue setelah dependensinya selesai. Cantumkan ID di pull request dan sertakan hasil uji tiap kriteria. Untuk perubahan tampilan, sertakan tangkapan layar HP.
4. Tugas **Ringan** cocok untuk pemula. Tugas **Sedang** mencakup integrasi. Tugas **Kritis** wajib ditinjau pengembang berpengalaman sebelum digabung. Berlakukan review yang sama untuk semua perubahan keamanan dan pembayaran.

## Urutan dan pekerjaan paralel

- Setelah IF-01, kerjakan database dan desain secara paralel. Setelah IF-02, data lapangan dan persiapan backup bisa dimulai sejak minggu pertama.
- Setelah IF-02 dan IF-04, registrasi dan login dapat berjalan bersamaan. Informasi lapangan dapat dikembangkan tanpa menunggu autentikasi.
- Setelah IF-16, halaman pembayaran dan pengelolaan blokir bisa berjalan bersamaan. Setelah IF-18, bagi riwayat pelanggan dan verifikasi admin ke dua pelaksana.
- Setelah IF-20, dashboard dan pengelolaan booking bisa paralel. IF-30 menguji integrasi seluruh cabang fitur. IF-32 menunggu hasil uji dan backup.
- Ikuti dependensi di tabel, bukan urutan nomor semata. Jangan rilis alur booking sebelum proteksi bentrok dan kedaluwarsa aktif.

## Acuan bersama

- [PRD](../../PRD.md) untuk aturan bisnis dan [TASKS](../../TASKS.md) untuk cakupan FEAT-01 sampai FEAT-19. Draf ini mengelompokkan [rincian tugas](../../JIRA-TASKS.csv) berdasarkan hasil yang dapat diuji.
- Ikuti arsitektur TASKS dengan Laravel, Inertia React, Tailwind CSS, shadcn/ui, PostgreSQL dan VPS. Lihat [panduan PostgreSQL](../POSTGRES-SETUP.md).
- Ikuti [sistem desain](../../icon-futsal-design-system.md) untuk semua layar. Uji kondisi memuat, kosong, gagal dan berhasil. Cegah pengiriman ganda selama proses.
- Gunakan WIB. Periksa peran, kepemilikan dan aturan bisnis di server. Gunakan data uji tanpa identitas atau bukti transfer asli.

**Keputusan sebelum IF-20.** PRD belum mengatur tindak lanjut bukti DP yang ditolak. Draf mengusulkan pembatalan dan pelepasan slot. Konfirmasikan dengan pengelola sebelum mengerjakan IF-20 dan sesuaikan skenario IF-30 bila keputusan berubah.

## M1 — Fondasi

| ID | Tugas | Tingkat | Dependensi | Acuan TASKS |
|---|---|---|---|---|
| [IF-01](01-setup-project.md) | Siapkan proyek Icon Futsal | Sedang | — | Fondasi |
| [IF-02](02-setup-database.md) | Siapkan PostgreSQL dan data dasar | Sedang | IF-01 | FEAT-19 |
| [IF-03](03-setup-design-system.md) | Siapkan komponen antarmuka bersama | Sedang | IF-01 | FEAT-04, FEAT-05, FEAT-06, FEAT-07, FEAT-08 |
| [IF-04](04-setup-layout.md) | Buat kerangka halaman responsif | Ringan | IF-03 | FEAT-19 |

## M2 — Autentikasi

| ID | Tugas | Tingkat | Dependensi | Acuan TASKS |
|---|---|---|---|---|
| [IF-05](05-register.md) | Buat registrasi pelanggan | Sedang | IF-02, IF-04 | FEAT-01 |
| [IF-06](06-login-logout.md) | Buat login dan logout | Sedang | IF-02, IF-04 | FEAT-02 |
| [IF-07](07-role-permission.md) | Batasi akses berdasarkan peran | Kritis | IF-06 | FEAT-19 |
| [IF-08](08-user-profile.md) | Buat profil pelanggan | Ringan | IF-05, IF-07 | FEAT-03 |

## M3 — Booking

| ID | Tugas | Tingkat | Dependensi | Acuan TASKS |
|---|---|---|---|---|
| [IF-09](09-court-management.md) | Siapkan data tiga lapangan | Ringan | IF-02 | FEAT-04 |
| [IF-10](10-court-information.md) | Tampilkan pilihan lapangan | Ringan | IF-04, IF-09 | FEAT-04 |
| [IF-11](11-booking-calendar.md) | Buat pemilihan tanggal bermain | Ringan | IF-10 | FEAT-05 |
| [IF-12](12-time-slot.md) | Tampilkan slot per jam dan pilih durasi | Sedang | IF-11 | FEAT-05 |
| [IF-13](13-booking-calculation.md) | Hitung biaya dan tampilkan konfirmasi booking | Sedang | IF-12 | FEAT-06, FEAT-10 |
| [IF-14](14-create-booking.md) | Simpan booking sementara | Kritis | IF-07, IF-13 | FEAT-06, FEAT-12 |
| [IF-15](15-prevent-double-booking.md) | Cegah booking yang bertabrakan | Kritis | IF-14 | FEAT-05, FEAT-06 |
| [IF-16](16-booking-expiration.md) | Lepaskan slot yang kedaluwarsa | Kritis | IF-15 | FEAT-06, FEAT-07 |

## M4 — Pembayaran

| ID | Tugas | Tingkat | Dependensi | Acuan TASKS |
|---|---|---|---|---|
| [IF-17](17-payment-page.md) | Tampilkan instruksi pembayaran DP | Sedang | IF-16 | FEAT-07 |
| [IF-18](18-upload-payment-proof.md) | Terima unggahan bukti transfer | Kritis | IF-17 | FEAT-07 |
| [IF-19](19-booking-history.md) | Tampilkan riwayat booking pelanggan | Ringan | IF-18 | FEAT-08 |
| [IF-20](20-payment-verification.md) | Verifikasi DP oleh admin | Kritis | IF-18 | FEAT-13 |

## M5 — Operasional admin

| ID | Tugas | Tingkat | Dependensi | Acuan TASKS |
|---|---|---|---|---|
| [IF-21](21-admin-dashboard.md) | Buat dashboard operasional admin | Sedang | IF-20 | FEAT-11 |
| [IF-22](22-admin-booking.md) | Kelola booking dan catat pelunasan | Kritis | IF-20 | FEAT-12, FEAT-18 |
| [IF-23](23-admin-schedule.md) | Blokir dan buka kembali jadwal | Kritis | IF-16 | FEAT-05, FEAT-14 |
| [IF-24](24-admin-pricing.md) | Atur tarif hari kerja dan akhir pekan | Sedang | IF-07, IF-13 | FEAT-15 |
| [IF-25](25-admin-customers.md) | Cari pelanggan dan lihat riwayatnya | Ringan | IF-19 | FEAT-16 |

## M6 — Aturan bisnis dan laporan

| ID | Tugas | Tingkat | Dependensi | Acuan TASKS |
|---|---|---|---|---|
| [IF-26](26-request-reschedule.md) | Ajukan perubahan jadwal | Sedang | IF-19, IF-20, IF-23 | FEAT-09 |
| [IF-27](27-approve-reschedule.md) | Proses perubahan jadwal oleh admin | Kritis | IF-26 | FEAT-17 |
| [IF-28](28-cancellation-no-show.md) | Tangani pembatalan dan keterlambatan | Kritis | IF-19, IF-22 | FEAT-10, FEAT-12 |
| [IF-29](29-transaction-report.md) | Buat laporan transaksi per periode | Kritis | IF-22, IF-27, IF-28 | FEAT-18 |

## M7 — Rilis

| ID | Tugas | Tingkat | Dependensi | Acuan TASKS |
|---|---|---|---|---|
| [IF-30](30-integration-testing.md) | Uji alur MVP lintas peran | Kritis | IF-08, IF-21, IF-24, IF-25, IF-29 | FEAT-01–19 |
| [IF-31](31-backup-configuration.md) | Siapkan backup harian dan uji pemulihan | Kritis | IF-02 | Backup |
| [IF-32](32-deployment.md) | Rilis aplikasi ke VPS | Kritis | IF-30, IF-31 | Rilis |
