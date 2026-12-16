# [IF-30] Uji alur MVP lintas peran

## Tujuan
Tim dapat memutuskan kesiapan rilis berdasarkan hasil uji yang dapat diulang.

## Pekerjaan
- Uji perjalanan pelanggan dan admin dari registrasi hingga pelunasan dan laporan di lingkungan uji.
- Periksa hak akses, bentrok serentak, tenggat DP, blokir, perubahan harga, reschedule dan pembatalan.

## Acceptance Criteria
- [ ] Dua klien pada slot yang sama menghasilkan satu booking. Tiga lapangan dapat dipesan bersamaan.
- [ ] Alur pembayaran tepat waktu, kedaluwarsa dan penolakan menghasilkan status, slot dan laporan yang sesuai.
- [ ] Catat hasil pada HP dan desktop, waktu respons halaman utama dengan target maksimal 3 detik, serta temuan yang menghambat rilis.

## Dependensi
IF-08, IF-21, IF-24, IF-25, IF-29

## Label
`task`, `testing`

## Referensi
PRD.md §5, 9 · TASKS.md — FEAT-01–19
