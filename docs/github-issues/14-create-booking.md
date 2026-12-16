# [IF-14] Simpan booking sementara

## Tujuan
Pilihan yang valid menghasilkan satu booking sementara dengan kode unik.

## Pekerjaan
- Simpan identitas pelanggan, lapangan, rentang waktu, biaya dan status dalam transaksi.
- Hubungkan ketersediaan ke booking aktif. Lengkapi proteksi bersamaan di IF-15 sebelum rilis.

## Acceptance Criteria
- [ ] Pelanggan dapat memesan untuk diri sendiri dan admin dapat mencatat pesanan untuk pelanggan.
- [ ] Server menolak jam tidak valid dan menghitung ulang harga tanpa memercayai nilai dari browser.
- [ ] Booking berstatus `pending_payment`, memiliki batas 10 menit dan menahan slot yang dipilih.

## Dependensi
IF-07, IF-13

## Label
`feature`, `booking`

## Referensi
PRD.md §2.3, 3.4, 6.4 · TASKS.md — FEAT-06, FEAT-12
