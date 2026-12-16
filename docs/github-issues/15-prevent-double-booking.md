# [IF-15] Cegah booking yang bertabrakan

## Tujuan
Hanya satu pemesanan aktif dapat menempati waktu yang sama di satu lapangan.

## Pekerjaan
- Gunakan transaksi, penguncian baris lapangan dan exclusion constraint PostgreSQL dengan `btree_gist` serta `tsrange` dalam WIB.
- Tangani konflik di halaman pemilihan jam.

## Acceptance Criteria
- [ ] Dua klien berebut rentang yang tumpang tindih menghasilkan satu sukses dan satu HTTP 409 dengan pilihan jadwal lain.
- [ ] Database menolak bentrok langsung untuk `pending_payment`, `pending_verification`, `confirmed` dan `reschedule_requested`.
- [ ] Rentang bersebelahan dan waktu sama di lapangan berbeda tetap diizinkan.

## Dependensi
IF-14

## Label
`feature`, `database`

## Referensi
PRD.md §3.3, 6.4 · TASKS.md — FEAT-05, FEAT-06
