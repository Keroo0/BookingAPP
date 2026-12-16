# [IF-13] Hitung biaya dan tampilkan konfirmasi booking

## Tujuan
Pelanggan mengetahui total, DP dan sisa pembayaran sebelum memesan.

## Pekerjaan
- Hitung tarif di server berdasarkan tanggal bermain dan durasi.
- Tampilkan ringkasan, batas pembayaran, aturan batal dan keterlambatan sebelum lanjut bayar.

## Acceptance Criteria
- [ ] Dua jam pada hari kerja menghasilkan total Rp160.000, DP Rp48.000 dan sisa Rp112.000.
- [ ] Dua jam pada akhir pekan menghasilkan total Rp200.000, DP Rp60.000 dan sisa Rp140.000.
- [ ] Perubahan tanggal atau durasi memperbarui biaya. Tanpa slot, tombol lanjut nonaktif.

## Dependensi
IF-12

## Label
`feature`, `booking`

## Referensi
PRD.md §3.4, 3.5, 3.7, 3.8 · TASKS.md — FEAT-06, FEAT-10
