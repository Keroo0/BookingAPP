# [IF-24] Atur tarif hari kerja dan akhir pekan

## Tujuan
Admin dapat memperbarui harga per jam yang digunakan untuk booking baru.

## Pekerjaan
- Tampilkan tarif yang berlaku dan formulir perubahan harga.
- Hubungkan tarif tersimpan dengan informasi lapangan dan perhitungan biaya.

## Acceptance Criteria
- [ ] Tarif awal Rp80.000 dan Rp100.000 tampil sesuai kategori hari.
- [ ] Nilai nol, negatif dan bukan kelipatan Rp1.000 ditolak.
- [ ] Booking baru memakai tarif yang diperbarui tanpa mengubah biaya booking tersimpan.

## Dependensi
IF-07, IF-13

## Label
`feature`, `admin`

## Referensi
PRD.md §3.6, 6.1 · TASKS.md — FEAT-15
