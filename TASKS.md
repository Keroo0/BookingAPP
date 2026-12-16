# Daftar Tugas UI & Implementasi — Icon Futsal MVP

Sumber: `PRD.md` v1.0, `icon-futsal-design-system.md` v1, arsitektur Laravel monolith + Inertia React + Tailwind + shadcn/ui + PostgreSQL.

## Aturan state UI

- Loading konten: `Skeleton` mengikuti layout konten, bukan spinner. Pakai `aria-busy`.
- Submit: Tombol disabled + spinner + teks "Memproses" (design system §6.1).
- Kosong: pesan bantu + satu aksi. Jangan halaman putih.
- Error: `FieldError` dekat field. Error global: banner `danger-50` + ikon + tombol "Coba lagi".
- Status: Badge selalu disertai teks. Jangan hanya warna.
- Target sentuh minimal 44×44px. Fokus outline 3px `primary-600`, offset 2px.

Komponen design system: **Tombol**, **Input**, **Slot jam**, **Kartu booking**, **Banner hitung mundur**, **Badge status**.
Primitif shadcn/ui: `Skeleton`, `FieldError`, `Dialog`, `Table`, `Select`, `Calendar`.

Legenda state: `K` kosong · `L` loading · `E` error.

## Pelanggan

| Kode | Nama halaman | Komponen | State penting |
|---|---|---|---|
| FEAT-01 | Registrasi | Input Nama/Telepon/Email/Password, Tombol Primary, `FieldError` | `K`: field kosong, label tetap tampil. `L`: tombol "Memproses" + spinner. `E`: error per field + banner `danger-50`. |
| FEAT-02 | Login | Input Email/Password, Tombol Primary | `K`: field kosong. `L`: tombol "Memproses". `E`: "Email atau password salah" dekat field. |
| FEAT-03 | Profil pelanggan | Input, Tombol Secondary "Simpan" | `K`: data belum diisi. `L`: Skeleton kartu profil. `E`: `FieldError` + toast gagal simpan. |
| FEAT-04 | Informasi lapangan | 3 kartu lapangan (`radius-lg`, `shadow-sm`), Badge status, teks harga | `K`: "Belum ada lapangan aktif" + Tombol "Muat ulang". `L`: Skeleton 3 kartu. `E`: banner "Gagal memuat lapangan" + Secondary "Coba lagi". |
| FEAT-05 | Kalender & jadwal | Slot jam 3 kolom/56px, `Calendar`/`Select` tanggal, Badge harga | `K`: "Tidak ada slot tersedia" + "Pilih tanggal lain". `L`: Skeleton grid slot. `E`: "Jadwal gagal dimuat" + Coba lagi. Slot terisi/lewat 23.00 `disabled`. |
| FEAT-06 | Konfirmasi booking | Kartu booking ringkas, Slot jam dipilih, Tombol Primary "Lanjut bayar", Banner aturan `accent-50` | `K`: slot belum dipilih, tombol disabled + teks bantu. `L`: Skeleton ringkasan total/DP. `E`: "Slot baru saja diambil orang lain" + kembali ke FEAT-05. |
| FEAT-07 | Pembayaran DP | Banner hitung mundur (`accent-50` + ikon jam), Input file bukti, Tombol Primary "Kirim bukti", Badge "Menunggu bayar" | `K`: area upload + format/ukuran file. `L`: tombol "Memproses" + progress. `E`: "Unggahan gagal" atau "Waktu habis, booking kedaluwarsa" + "Booking ulang". |
| FEAT-08 | Riwayat & status booking | Kartu booking + 8 Badge status, tombol aksi per status | `K`: "Belum ada booking" + Primary "Cari lapangan". `L`: Skeleton 3 kartu. `E`: "Gagal memuat riwayat" + Coba lagi. |
| FEAT-09 | Ajukan reschedule | Slot jam pengganti, Input tanggal, Tombol Secondary "Ajukan", Badge "Reschedule diproses" | `K`: "Tidak ada slot pengganti" + pilih tanggal lain. `L`: Skeleton slot. `E`: "Jadwal bentrok" atau "Reschedule sudah pernah diajukan". |
| FEAT-10 | Aturan batal & terlambat | Banner `accent-50`, `Dialog` konfirmasi, Badge `no_show` (`danger-50`/`danger-700`) | `K`: tidak relevan. `L`: tidak relevan. `E`: konfirmasi "DP hangus" sebelum lanjut. |
| FEAT-19 | Akses berbasis role (lintas halaman) | `AuthGate`, redirect login, halaman 403, Badge role | `K`: tidak relevan. `L`: Skeleton saat cek sesi. `E`: "Akses ditolak" + Ghost "Kembali ke dashboard". |

## Admin

| Kode | Nama halaman | Komponen | State penting |
|---|---|---|---|
| FEAT-11 | Dashboard admin | 4 kartu metrik (`text-3xl`), jadwal 3 lapangan, Badge status | `K`: "Belum ada booking hari ini", angka 0. `L`: Skeleton metrik + jadwal. `E`: "Gagal memuat dashboard" + Coba lagi. |
| FEAT-12 | Kelola booking | `Table`, 8 Badge status, Tombol Secondary sm "Detail", pilihan status | `K`: "Belum ada booking" + filter kosong. `L`: Skeleton baris tabel. `E`: "Gagal memperbarui status" + toast `danger`. |
| FEAT-13 | Verifikasi DP | Kartu booking, Badge "Menunggu verifikasi", `Dialog` gambar bukti, Tombol Primary "Terima" + Ghost "Tolak", riwayat status | `K`: "Tidak ada bukti menunggu verifikasi". `L`: Skeleton daftar + gambar. `E`: "Bukti gagal dibuka" / "Verifikasi gagal" + Coba lagi. |
| FEAT-14 | Kelola jadwal | Slot jam 3 lapangan, Tombol Secondary "Blokir", Badge "Terisi"/"Diblokir" | `K`: "Tidak ada jadwal diblokir" + tombol Blokir. `L`: Skeleton grid. `E`: "Gagal menyimpan blokir", tombol disabled saat proses. |
| FEAT-15 | Atur harga | Input weekday/weekend, Tombol Primary "Simpan", Badge harga | `K`: default Rp80.000/Rp100.000 terisi. `L`: tombol "Memproses". `E`: `FieldError` "Harga harus kelipatan Rp1.000". |
| FEAT-16 | Kelola pelanggan | `Table`, Input pencarian, Tombol Ghost "Lihat riwayat" | `K`: "Belum ada pelanggan". `L`: Skeleton tabel. `E`: "Pencarian gagal" + Coba lagi. |
| FEAT-17 | Proses reschedule | Kartu booking, Badge "Reschedule diproses", slot pengganti, Tombol Primary "Setujui" + Ghost "Tolak", info selisih harga | `K`: "Tidak ada permintaan reschedule". `L`: Skeleton kartu. `E`: "Jadwal pengganti sudah terisi" + Tombol "Tolak". |
| FEAT-18 | Laporan transaksi | `Table`, `Select` periode, ringkasan DP dan pelunasan terpisah | `K`: "Tidak ada transaksi pada periode ini" + ganti periode. `L`: Skeleton tabel + ringkasan. `E`: "Gagal memuat laporan" + Coba lagi. |

## Urutan kerja

1. **Minggu 1 — Fondasi + inti booking.** FEAT-01, FEAT-02, FEAT-03, FEAT-04, FEAT-05, FEAT-06, FEAT-19. Backend: transaksi, `btree_gist` + `tsrange`, expiry lock baris, scheduler per menit, tes dua klien rebut slot sama. Backup harian `pg_dump` + folder upload disiapkan di minggu ini.
2. **Minggu 2 — Pembayaran.** FEAT-07, FEAT-08, FEAT-12, FEAT-13. DP 30%, upload bukti, verifikasi admin, riwayat status pembayaran.
3. **Minggu 3 — Operasional admin.** FEAT-11, FEAT-14, FEAT-15, FEAT-16. Dashboard, blokir jadwal, harga weekday/weekend, data pelanggan.
4. **Minggu 4 — Reschedule, laporan, rilis.** FEAT-09, FEAT-10, FEAT-17, FEAT-18. Testing skenario kritis, perbaikan bug, deploy VPS.

## Checklist

### Pelanggan

- [ ] FEAT-01 Registrasi pelanggan
- [ ] FEAT-02 Login dan logout
- [ ] FEAT-03 Profil pelanggan
- [ ] FEAT-04 Informasi tiga lapangan
- [ ] FEAT-05 Kalender dan jadwal booking
- [ ] FEAT-06 Konfirmasi booking + hitung total/DP
- [ ] FEAT-07 Pembayaran DP + upload bukti + hitung mundur 10 menit
- [ ] FEAT-08 Riwayat dan status booking
- [ ] FEAT-09 Ajukan reschedule
- [ ] FEAT-10 Aturan batal dan keterlambatan

### Admin

- [ ] FEAT-11 Dashboard admin
- [ ] FEAT-12 Kelola booking
- [ ] FEAT-13 Verifikasi pembayaran DP
- [ ] FEAT-14 Kelola jadwal lapangan
- [ ] FEAT-15 Atur harga weekday/weekend
- [ ] FEAT-16 Kelola pelanggan
- [ ] FEAT-17 Proses reschedule
- [ ] FEAT-18 Laporan transaksi dan pendapatan

### Lintas

- [ ] FEAT-19 Role-based access control dan proteksi halaman
- [ ] Constraint database anti-double booking aktif
- [ ] Scheduler expiry per menit aktif
- [ ] Backup harian ke luar server aktif

## Catatan risiko

- Pesan "slot baru saja diambil orang lain" harus berasal dari HTTP 409 backend, bukan hitung mundur lokal.
- Expiry di transaksi booking butuh lock baris agar dua transaksi tidak melepas slot basi yang sama.
- Semua waktu konsisten WIB, atau pakai `tstzrange` dengan UTC.
- Jika ada jalur tulis langsung ke `bookings`, constraint database tetap menjadi penolak overlap terakhir.
