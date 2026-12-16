# [IF-12] Tampilkan slot per jam dan pilih durasi

## Tujuan
Pelanggan dapat memilih rentang waktu bermain yang tersedia.

## Pekerjaan
- Buat daftar ketersediaan per lapangan dan tanggal dengan pilihan jam berurutan.
- Gunakan data uji untuk jadwal terisi dan diblokir sampai IF-14 dan IF-23 terhubung.

## Acceptance Criteria
- [ ] Hari kosong menampilkan 16 slot satu jam dari 07.00 hingga 23.00 WIB.
- [ ] Jam lampau, terisi, diblokir dan durasi melewati jam tutup tidak bisa dipilih.
- [ ] Pilihan tidak dapat melompati slot terisi. Saat penuh, pengguna dapat mengganti tanggal.

## Dependensi
IF-11

## Label
`feature`, `booking`

## Referensi
PRD.md §3.3, 6.2 · TASKS.md — FEAT-05
