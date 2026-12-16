# [IF-31] Siapkan backup harian dan uji pemulihan

## Tujuan
Data booking dan bukti transfer dapat dipulihkan saat terjadi gangguan.

## Pekerjaan
- Siapkan backup harian PostgreSQL dengan `pg_dump` dan salinan penyimpanan unggahan di luar server aplikasi.
- Dokumentasikan pemeriksaan kegagalan serta pemulihan ke lingkungan terpisah. Gunakan berkas uji sebelum IF-18 tersedia.

## Acceptance Criteria
- [ ] Jadwal harian menghasilkan salinan privat di luar server dan kegagalan dapat diketahui pengelola.
- [ ] Uji pemulihan mengembalikan data contoh beserta berkasnya tanpa menimpa data aktif.
- [ ] Lokasi backup dan panduan pemulihan tercatat tanpa membagikan kredensial.

## Dependensi
IF-02

## Label
`task`, `operations`

## Referensi
PRD.md §6.4, 10 · TASKS.md — Backup
