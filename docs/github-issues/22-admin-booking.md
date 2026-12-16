# [IF-22] Kelola booking dan catat pelunasan

## Tujuan
Admin dapat mengelola pesanan dan mencatat sisa pembayaran di lokasi.

## Pekerjaan
- Buat daftar, filter, detail dan akses pemesanan atas nama pelanggan melalui alur IF-14.
- Sediakan pencatatan pelunasan terpisah dari DP dan penyelesaian booking.

## Acceptance Criteria
- [ ] Filter dan detail menampilkan data pelanggan serta status yang sesuai.
- [ ] Admin tidak bisa melewati verifikasi DP melalui perubahan status manual.
- [ ] Pelunasan tercatat satu kali dan booking yang sudah lunas dapat ditandai `completed`.

## Dependensi
IF-20

## Label
`feature`, `admin`

## Referensi
PRD.md §2.3, 3.6, 3.9 · TASKS.md — FEAT-12, FEAT-18
