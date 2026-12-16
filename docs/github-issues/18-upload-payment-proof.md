# [IF-18] Terima unggahan bukti transfer

## Tujuan
Pelanggan dapat mengirim bukti transfer secara privat sebelum tenggat.

## Pekerjaan
- Tampilkan format dan batas ukuran berkas, progres serta pilihan coba lagi.
- Validasi kepemilikan, berkas dan tenggat di server. Simpan bukti secara privat dan catat riwayat pembayaran.

## Acceptance Criteria
- [ ] Bukti valid tepat waktu mengubah status menjadi `pending_verification` dan slot tetap ditahan.
- [ ] Berkas tidak valid, terlambat atau dikirim pengguna lain ditolak tanpa mengonfirmasi booking.
- [ ] Bukti tidak terbuka untuk publik dan unggah gagal dapat diulang sebelum tenggat.

## Dependensi
IF-17

## Label
`feature`, `payment`

## Referensi
PRD.md §2.3, 3.5, 6.4 · TASKS.md — FEAT-07
