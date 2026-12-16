# [IF-26] Ajukan perubahan jadwal

## Tujuan
Pelanggan dapat mengajukan satu jadwal pengganti sebelum waktu bermain.

## Pekerjaan
- Tambahkan pemilihan tanggal dan jam pengganti pada riwayat booking terkonfirmasi.
- Periksa ketersediaan dan tampilkan dampak biaya sebelum pengajuan.

## Acceptance Criteria
- [ ] Pengajuan valid mengubah status menjadi `reschedule_requested` dan mempertahankan slot asli.
- [ ] Server menolak jadwal bentrok, booking yang sudah mulai dan pengajuan kedua.
- [ ] Pelanggan melihat jadwal yang diajukan dan status menunggu keputusan.

## Dependensi
IF-19, IF-20, IF-23

## Label
`feature`, `booking`

## Referensi
PRD.md §3.7 · TASKS.md — FEAT-09
