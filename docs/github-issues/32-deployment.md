# [IF-32] Rilis aplikasi ke VPS

## Tujuan
Aplikasi dapat diakses melalui HTTPS dan layanan pendukung berjalan setelah rilis.

## Pekerjaan
- Verifikasi persetujuan rilis, konfigurasi produksi, rekening tujuan, akun admin, penyimpanan privat dan backup.
- Siapkan deployment, migrasi, scheduler per menit, pemantauan dan langkah kembali ke versi sebelumnya.

## Acceptance Criteria
- [ ] Hasil uji kritis lulus dan backup terbaru dapat dipulihkan sebelum rilis.
- [ ] Setelah rilis, HTTPS, login, jadwal dan akses admin berfungsi tanpa mengekspos mode debug atau data privat.
- [ ] Pengelola dapat memeriksa kegagalan aplikasi, scheduler dan backup serta menjalankan panduan pemulihan.

## Dependensi
IF-30, IF-31

## Label
`task`, `operations`

## Referensi
PRD.md §5, 9, 10 · TASKS.md — Rilis
