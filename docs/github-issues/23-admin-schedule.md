# [IF-23] Blokir dan buka kembali jadwal

## Tujuan
Admin dapat menutup sementara jam tertentu tanpa mengganggu pesanan aktif.

## Pekerjaan
- Buat tampilan jadwal per tanggal untuk tiga lapangan.
- Hubungkan blokir dan pembukaan kembali dengan pengecekan ketersediaan di server.

## Acceptance Criteria
- [ ] Jam diblokir tidak dapat dipesan dari tampilan pelanggan maupun permintaan langsung.
- [ ] Blokir tidak menimpa booking aktif, termasuk saat dua permintaan bersamaan.
- [ ] Membuka blokir hanya memulihkan slot yang dipilih.

## Dependensi
IF-16

## Label
`feature`, `admin`

## Referensi
PRD.md §3.3, 3.6 · TASKS.md — FEAT-05, FEAT-14
