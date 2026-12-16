# [IF-16] Lepaskan slot yang kedaluwarsa

## Tujuan
Slot kembali tersedia ketika batas unggah bukti habis.

## Pekerjaan
- Jalankan pemeriksaan setiap menit di server dan saat transaksi booking baru.
- Kunci baris terkait sebelum mengubah status agar aman saat dua proses bersamaan.

## Acceptance Criteria
- [ ] Booking `pending_payment` yang mencapai 10 menit menjadi `expired` meski browser ditutup.
- [ ] Permintaan baru dapat mengambil slot kedaluwarsa tanpa menunggu scheduler berikutnya.
- [ ] Bukti yang diterima tepat waktu menjaga slot selama verifikasi. Pemeriksaan ulang tidak menggandakan perubahan.

## Dependensi
IF-15

## Label
`feature`, `booking`

## Referensi
PRD.md §3.5, 6.4 · TASKS.md — FEAT-06, FEAT-07
