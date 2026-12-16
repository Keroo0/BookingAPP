# [IF-28] Tangani pembatalan dan keterlambatan

## Tujuan
Pelanggan memahami konsekuensi pembatalan dan admin dapat mencatat ketidakhadiran.

## Pekerjaan
- Tampilkan dialog pembatalan dengan peringatan DP hangus.
- Sediakan aksi admin untuk mencatat ketidakhadiran menurut waktu server.

## Acceptance Criteria
- [ ] Menutup dialog tanpa konfirmasi mempertahankan booking.
- [ ] Pembatalan terkonfirmasi berstatus `cancelled`, melepas slot dan tidak mengembalikan DP.
- [ ] Admin hanya dapat menandai `no_show` setelah lewat 30 menit dari jam mulai. Tepat 30 menit belum memenuhi syarat.

## Dependensi
IF-19, IF-22

## Label
`feature`, `booking`

## Referensi
PRD.md §3.7, 3.8 · TASKS.md — FEAT-10, FEAT-12
