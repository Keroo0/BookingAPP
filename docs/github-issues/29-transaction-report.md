# [IF-29] Buat laporan transaksi per periode

## Tujuan
Admin dapat memeriksa jumlah booking dan pendapatan tanpa menghitung pembayaran dua kali.

## Pekerjaan
- Tampilkan filter periode, kode booking, pelanggan, lapangan, tanggal, durasi, biaya serta status booking dan pembayaran.
- Pisahkan ringkasan DP terverifikasi, pelunasan dan sisa tagihan.

## Acceptance Criteria
- [ ] Filter periode menampilkan transaksi sesuai tanggal dan pesan ketika kosong.
- [ ] DP belum diverifikasi dan sisa yang belum dibayar tidak menambah pendapatan.
- [ ] Booking Rp200.000 dengan DP Rp60.000 dan pelunasan Rp140.000 menghasilkan pendapatan Rp200.000 setelah lunas.

## Dependensi
IF-22, IF-27, IF-28

## Label
`feature`, `admin`

## Referensi
PRD.md §3.9 · TASKS.md — FEAT-18
