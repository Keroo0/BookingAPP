# [IF-07] Batasi akses berdasarkan peran

## Tujuan
Setiap pengguna hanya dapat membuka data dan menjalankan tindakan yang diizinkan.

## Pekerjaan
- Terapkan pemeriksaan peran dan kepemilikan data di server.
- Sesuaikan navigasi serta sediakan halaman akses ditolak.

## Acceptance Criteria
- [ ] Tamu diarahkan ke halaman masuk saat membuka halaman privat.
- [ ] Pelanggan menerima HTTP 403 saat membuka halaman admin secara langsung.
- [ ] Uji izin menolak akses data pelanggan lain dan unggah bukti oleh admin.

## Dependensi
IF-06

## Label
`feature`, `security`

## Referensi
PRD.md §2.3, 3.1 · TASKS.md — FEAT-19
