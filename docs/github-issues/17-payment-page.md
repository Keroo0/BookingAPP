# [IF-17] Tampilkan instruksi pembayaran DP

## Tujuan
Pelanggan dapat melihat tujuan transfer, nominal dan waktu yang tersisa.

## Pekerjaan
- Tampilkan rekening dari konfigurasi, kode booking, DP dan pelunasan di lokasi.
- Gunakan tenggat dari server untuk hitung mundur dan arahkan ke booking ulang saat habis.

## Acceptance Criteria
- [ ] Nominal cocok dengan booking milik pelanggan yang masuk.
- [ ] Memuat ulang halaman tidak mengulang waktu 10 menit.
- [ ] Booking kedaluwarsa tidak menerima pembayaran. Rekening yang belum diatur menampilkan peringatan.

## Dependensi
IF-16

## Label
`feature`, `payment`

## Referensi
PRD.md §3.5 · TASKS.md — FEAT-07
