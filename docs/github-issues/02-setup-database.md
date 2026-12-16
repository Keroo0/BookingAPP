# [IF-02] Siapkan PostgreSQL dan data dasar

## Tujuan
Tim memiliki database lokal yang bisa dibuat ulang untuk pengembangan dan pengujian.

## Pekerjaan
- Siapkan koneksi PostgreSQL, migrasi akun dan peran, serta dukungan `btree_gist`.
- Pisahkan data uji dari data operasional. Tabel lapangan dan booking menyusul di IF-09 dan IF-14.

## Acceptance Criteria
- [ ] Migrasi berjalan pada database kosong.
- [ ] Akun uji pelanggan dan admin tersedia di lingkungan lokal.
- [ ] Database pengujian terpisah dan mendukung constraint rentang waktu.

## Dependensi
IF-01

## Label
`feature`, `database`

## Referensi
PRD.md §6.4, 10 · TASKS.md — FEAT-19
