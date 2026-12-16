# [IF-27] Proses perubahan jadwal oleh admin

## Tujuan
Admin dapat menyetujui atau menolak pengajuan tanpa kehilangan jadwal asli saat terjadi konflik.

## Pekerjaan
- Tampilkan jadwal asli, jadwal pengganti dan selisih harga.
- Periksa ulang ketersediaan dan lakukan pemindahan serta pembaruan biaya dalam satu transaksi.

## Acceptance Criteria
- [ ] Persetujuan memindahkan slot dan mengembalikan status ke `confirmed`. DP lama tetap berlaku.
- [ ] Harga lebih tinggi menambah tagihan, harga lebih rendah tidak menghasilkan pengembalian selisih.
- [ ] Konflik mempertahankan jadwal asli. Penolakan mengembalikan status terkonfirmasi tanpa membuka hak pengajuan kedua.

## Dependensi
IF-26

## Label
`feature`, `admin`

## Referensi
PRD.md §3.7, 6.4 · TASKS.md — FEAT-17
