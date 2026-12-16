# [IF-20] Verifikasi DP oleh admin

## Tujuan
Admin dapat meninjau bukti dan mencatat keputusan pembayaran.

## Pekerjaan
- Tampilkan antrean verifikasi, bukti privat serta rincian booking.
- Catat keputusan admin dan riwayat status. Ikuti asumsi penolakan pada README.

## Acceptance Criteria
- [ ] Hanya admin dapat memutuskan hasil verifikasi.
- [ ] Persetujuan mengubah status menjadi `confirmed` dan mencatat DP satu kali.
- [ ] Penolakan membatalkan booking dan melepas slot. Keputusan berulang tidak mengubah hasil.

## Dependensi
IF-18

## Label
`feature`, `payment`

## Referensi
PRD.md §3.5, 6.4 · TASKS.md — FEAT-13
