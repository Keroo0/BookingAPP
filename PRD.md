# Product Requirements Document (PRD)
# Icon Futsal – Sistem Booking Lapangan Futsal

**Versi:** 1.0  
**Status:** Final – MVP  
**Target Pengembangan:** 1 Bulan  
**Platform:** Web Application  
**Pengembang:** Solo Developer

---

## 1. Tujuan Produk

### 1.1 Latar Belakang

Icon Futsal merupakan tempat penyewaan lapangan futsal yang memiliki tiga lapangan. Proses pemesanan lapangan membutuhkan sistem yang dapat membantu pelanggan melakukan booking secara online serta mempermudah pengelola dalam mengatur jadwal, pembayaran, dan aktivitas operasional.

Pengelolaan pemesanan secara manual berpotensi menimbulkan permasalahan seperti bentrok jadwal, kesalahan pencatatan transaksi, kesulitan memantau ketersediaan lapangan, dan kurangnya transparansi informasi pemesanan.

Oleh karena itu, diperlukan aplikasi booking lapangan futsal berbasis web yang memungkinkan pelanggan melakukan pemesanan secara mandiri dan admin mengelola seluruh aktivitas operasional melalui satu sistem terpusat.

### 1.2 Tujuan Utama

1. Mempermudah pelanggan melakukan pemesanan lapangan secara online.
2. Menampilkan informasi ketersediaan tiga lapangan secara aktual.
3. Mencegah terjadinya pemesanan jadwal yang bertabrakan (double booking).
4. Mengintegrasikan proses pembayaran DP sebagai persyaratan konfirmasi booking.
5. Mempermudah admin mengelola jadwal, harga, pelanggan, dan transaksi.
6. Menyediakan laporan booking dan pendapatan untuk memantau operasional bisnis.

### 1.3 Informasi Bisnis

| Informasi | Ketentuan |
|---|---|
| Nama tempat | Icon Futsal |
| Jumlah lapangan | 3 lapangan |
| Jam operasional | 07.00–23.00 WIB |
| Durasi minimum | 1 jam |
| Durasi booking | Kelipatan 1 jam |
| Harga weekday | Rp80.000/jam |
| Harga weekend | Rp100.000/jam |
| Pembayaran awal | DP 30% |
| Pelunasan | Dibayar di lokasi |
| Batas pembayaran | 10 menit |
| Keterlambatan | Lebih dari 30 menit, DP hangus |

### 1.4 Kriteria Keberhasilan Produk

Produk dinyatakan berhasil apabila:

- Pelanggan dapat melakukan booking secara mandiri.
- Sistem dapat mengelola tiga lapangan secara bersamaan.
- Tidak terjadi double booking.
- Pembayaran DP dapat diverifikasi oleh admin.
- Admin dapat mengelola seluruh aktivitas operasional.
- Laporan transaksi dapat diakses melalui dashboard.

---

## 2. Pengguna

MVP memiliki dua jenis pengguna utama.

### 2.1 Pelanggan (Customer)

Pelanggan merupakan pengguna yang ingin menyewa lapangan futsal.

**Kebutuhan:**
- Membuat akun dan login.
- Melihat informasi lapangan.
- Melihat jadwal ketersediaan.
- Mengetahui harga sewa.
- Melakukan booking secara online.
- Melakukan pembayaran DP.
- Mengunggah bukti pembayaran.
- Melihat status dan riwayat booking.
- Mengajukan reschedule.

### 2.2 Admin

Admin merupakan pengelola operasional Icon Futsal.

**Kebutuhan:**
- Melihat seluruh pemesanan.
- Memverifikasi pembayaran DP.
- Mengelola jadwal lapangan.
- Mengatur harga sewa.
- Mengelola data pelanggan.
- Mengelola status booking.
- Memproses permintaan reschedule.
- Melihat laporan transaksi dan pendapatan.

### 2.3 Hak Akses Pengguna

| Fitur | Pelanggan | Admin |
|---|:---:|:---:|
| Registrasi dan login | Ya | Ya |
| Melihat jadwal | Ya | Ya |
| Melakukan booking | Ya | Ya |
| Upload bukti pembayaran | Ya | Tidak |
| Verifikasi pembayaran | Tidak | Ya |
| Melihat status booking | Ya | Ya |
| Mengajukan reschedule | Ya | Tidak |
| Memproses reschedule | Tidak | Ya |
| Mengelola jadwal | Tidak | Ya |
| Mengatur harga | Tidak | Ya |
| Mengelola pelanggan | Tidak | Ya |
| Melihat laporan | Tidak | Ya |

---

## 3. Fitur Utama (MVP)

### 3.1 Autentikasi Pengguna

Sistem menyediakan autentikasi untuk membedakan hak akses pelanggan dan admin.

**Fitur:**
- Registrasi akun pelanggan.
- Login dan logout.
- Pengelolaan profil pelanggan.
- Role-based access control.
- Proteksi halaman berdasarkan hak akses.

**Data pelanggan:**
- Nama lengkap.
- Nomor telepon.
- Email.
- Password.

### 3.2 Informasi Lapangan

Menampilkan informasi tiga lapangan yang tersedia di Icon Futsal.

**Fitur:**
- Menampilkan Lapangan 1, Lapangan 2, dan Lapangan 3.
- Menampilkan harga sewa.
- Menampilkan jam operasional.
- Menampilkan status ketersediaan lapangan.

### 3.3 Kalender dan Jadwal Booking

Pelanggan dapat melihat ketersediaan lapangan sebelum melakukan pemesanan.

**Fitur:**
- Memilih tanggal booking.
- Memilih lapangan.
- Melihat slot waktu yang tersedia.
- Menampilkan slot yang telah dipesan.
- Memblokir slot yang tidak tersedia.

**Aturan:**
- Jam operasional dimulai pukul 07.00 dan berakhir pukul 23.00 WIB.
- Setiap slot memiliki durasi satu jam.
- Durasi booking merupakan kelipatan satu jam.
- Booking tidak boleh melewati jam operasional.
- Satu lapangan hanya boleh memiliki satu booking aktif pada waktu yang sama.
- Ketiga lapangan dapat dipesan secara bersamaan selama slot masing-masing tersedia.

### 3.4 Sistem Pemesanan Online

Pelanggan dapat melakukan pemesanan melalui aplikasi dengan alur berikut:

1. Pelanggan login.
2. Memilih tanggal booking.
3. Memilih lapangan.
4. Memilih jam mulai dan durasi sewa.
5. Sistem memeriksa ketersediaan jadwal.
6. Sistem menghitung total biaya dan DP.
7. Sistem membuat booking sementara.
8. Pelanggan melakukan transfer dan mengunggah bukti pembayaran.
9. Admin memverifikasi pembayaran.
10. Booking berubah menjadi terkonfirmasi setelah DP disetujui.

**Informasi booking yang disimpan:**
- Kode booking.
- Identitas pelanggan.
- Lapangan yang dipilih.
- Tanggal booking.
- Jam mulai dan selesai.
- Durasi sewa.
- Total biaya.
- Nominal DP.
- Status pembayaran.
- Status booking.

### 3.5 Sistem Pembayaran DP

Pelanggan diwajibkan membayar DP sebesar 30% dari total biaya booking.

**Rumus perhitungan:**

DP = Total Biaya × 30%

**Contoh perhitungan:**

| Skenario | Total Biaya | DP 30% | Pelunasan |
|---|---:|---:|---:|
| Weekday 1 jam | Rp80.000 | Rp24.000 | Rp56.000 |
| Weekday 2 jam | Rp160.000 | Rp48.000 | Rp112.000 |
| Weekend 1 jam | Rp100.000 | Rp30.000 | Rp70.000 |
| Weekend 2 jam | Rp200.000 | Rp60.000 | Rp140.000 |

**Fitur:**
- Menampilkan nominal DP.
- Menampilkan informasi rekening tujuan.
- Upload bukti transfer.
- Verifikasi pembayaran oleh admin.
- Menampilkan status pembayaran.
- Menampilkan sisa pembayaran.

**Aturan pembayaran:**
- DP wajib dibayarkan sebelum booking dikonfirmasi.
- Pelanggan memiliki waktu maksimal 10 menit untuk mengunggah bukti pembayaran.
- Slot ditahan selama periode pembayaran.
- Jika melewati batas waktu, booking otomatis kedaluwarsa.
- Jika bukti pembayaran telah diunggah tepat waktu, slot tetap ditahan selama proses verifikasi admin.
- Admin dapat menerima atau menolak bukti pembayaran.
- Booking hanya dikonfirmasi setelah pembayaran DP diverifikasi.
- Sisa pembayaran dilunasi di lokasi.

### 3.6 Dashboard Admin

Dashboard digunakan untuk memantau dan mengelola aktivitas operasional.

**Informasi dashboard:**
- Jumlah booking hari ini.
- Jumlah booking menunggu pembayaran.
- Jumlah booking menunggu verifikasi.
- Jumlah booking terkonfirmasi.
- Total pendapatan.
- Jadwal penggunaan ketiga lapangan.

**Fitur pengelolaan:**

| Fitur | Deskripsi |
|---|---|
| Booking | Melihat, mengonfirmasi, menolak, dan memperbarui status booking |
| Jadwal | Mengelola ketersediaan dan memblokir jadwal |
| Harga | Mengatur harga weekday dan weekend |
| Pelanggan | Melihat data pelanggan dan riwayat booking |
| Reschedule | Memeriksa dan memproses permintaan perubahan jadwal |
| Laporan | Melihat transaksi dan pendapatan berdasarkan periode |

### 3.7 Kebijakan Pembatalan dan Reschedule

DP yang telah dibayarkan tidak dapat dikembalikan apabila pelanggan membatalkan booking yang sudah dikonfirmasi.

Sebagai alternatif, pelanggan dapat mengajukan perubahan jadwal (reschedule) dengan ketentuan berikut:

1. Reschedule hanya dapat dilakukan sebelum jadwal bermain dimulai.
2. Setiap booking hanya dapat melakukan reschedule maksimal satu kali.
3. Jadwal pengganti harus tersedia.
4. Reschedule harus disetujui admin.
5. DP sebelumnya tetap berlaku untuk jadwal pengganti.
6. Jika harga jadwal baru lebih mahal, pelanggan wajib membayar selisihnya.
7. Jika harga jadwal baru lebih murah, tidak ada pengembalian selisih pembayaran.

**Alur reschedule:**

1. Pelanggan memilih booking yang ingin diubah.
2. Pelanggan mengajukan tanggal dan jam pengganti.
3. Sistem memeriksa ketersediaan lapangan.
4. Admin memeriksa permintaan.
5. Jika disetujui, sistem memperbarui jadwal booking.
6. Sistem memperbarui informasi biaya apabila terdapat selisih harga.

### 3.8 Aturan Keterlambatan

- Pelanggan wajib datang sesuai waktu booking.
- Keterlambatan lebih dari 30 menit menyebabkan DP hangus.
- Admin dapat mengubah status booking menjadi no-show.
- Ketentuan keterlambatan harus ditampilkan sebelum pelanggan menyelesaikan booking.

### 3.9 Laporan Transaksi

Admin dapat melihat laporan transaksi berdasarkan periode tertentu.

**Informasi laporan:**
- Kode booking.
- Nama pelanggan.
- Lapangan.
- Tanggal booking.
- Durasi sewa.
- Total biaya.
- Nominal DP.
- Sisa pembayaran.
- Status pembayaran.
- Status booking.

Laporan menampilkan jumlah booking dan pendapatan berdasarkan transaksi yang telah dikonfirmasi. Pembayaran DP dan pelunasan harus dicatat secara terpisah untuk menghindari pencatatan ganda.

---

## 4. Di Luar Scope (Tidak Termasuk MVP)

Untuk memastikan aplikasi dapat dirilis dalam satu bulan oleh solo developer, fitur berikut tidak menjadi prioritas versi pertama.

| Fitur | Alasan |
|---|---|
| Payment Gateway (Midtrans/Xendit) | Pembayaran menggunakan transfer manual |
| Aplikasi Android/iOS | Web responsif sudah mencukupi |
| Booking berulang | Bukan kebutuhan utama |
| Sistem membership | Dapat dikembangkan setelah MVP |
| Voucher dan promo | Tidak krusial untuk operasional awal |
| Loyalty points | Membutuhkan sistem tambahan |
| Notifikasi WhatsApp otomatis | Dapat ditambahkan pada versi berikutnya |
| Multi-cabang | Icon Futsal hanya memiliki satu lokasi |
| Live chat | Komunikasi dapat dilakukan di luar aplikasi |
| Rating dan ulasan | Belum diperlukan untuk operasional awal |
| Integrasi akuntansi | Laporan transaksi sederhana sudah mencukupi |

---

## 5. Kriteria Sukses (Success Criteria)

Aplikasi dianggap berhasil memenuhi kebutuhan MVP apabila kriteria berikut tercapai.

### 5.1 Kriteria Fungsional

| ID | Kriteria | Target |
|---|---|---|
| SC-01 | Pelanggan dapat registrasi dan login | Berhasil |
| SC-02 | Pelanggan dapat melihat tiga lapangan | Berhasil |
| SC-03 | Pelanggan dapat melihat ketersediaan jadwal | Berhasil |
| SC-04 | Pelanggan dapat melakukan booking online | Berhasil |
| SC-05 | Sistem menghitung harga otomatis | Akurat |
| SC-06 | Sistem menghitung DP 30% | Akurat |
| SC-07 | Pelanggan dapat mengunggah bukti pembayaran | Berhasil |
| SC-08 | Admin dapat memverifikasi DP | Berhasil |
| SC-09 | Sistem mencegah double booking | 0 konflik |
| SC-10 | Sistem menerapkan batas pembayaran 10 menit | Berhasil |
| SC-11 | Pelanggan dapat mengajukan reschedule | Berhasil |
| SC-12 | Admin dapat mengelola jadwal dan harga | Berhasil |
| SC-13 | Admin dapat melihat laporan transaksi | Berhasil |

### 5.2 Kriteria Operasional

- Ketiga lapangan dapat menerima booking secara bersamaan.
- Jadwal yang sudah dikonfirmasi tidak dapat dipesan oleh pelanggan lain.
- Harga weekday dan weekend diterapkan secara otomatis.
- Admin dapat mengetahui booking yang belum membayar DP.
- Admin dapat mengetahui booking yang menunggu verifikasi.
- Booking yang melewati batas pembayaran otomatis kedaluwarsa.
- Pelanggan dapat mengajukan reschedule maksimal satu kali.
- Sistem menolak reschedule apabila jadwal pengganti tidak tersedia.
- Informasi DP dan aturan keterlambatan dapat dilihat pelanggan.

### 5.3 Kriteria Kualitas

| Indikator | Target MVP |
|---|---|
| Ketersediaan aplikasi | Target 99% selama jam operasional |
| Pencegahan double booking | 100% pada pengujian skenario bersamaan |
| Akurasi perhitungan harga | 100% pada skenario pengujian |
| Akurasi perhitungan DP | 100% pada skenario pengujian |
| Respons halaman utama | Maksimal 3 detik pada kondisi pengujian normal |
| Pengujian alur booking | Seluruh skenario kritis lulus |

---

## 6. Business Rules (Aturan Bisnis)

Bagian ini menjadi dasar implementasi backend dan database.

### 6.1 Aturan Harga

| Hari | Harga per Jam |
|---|---:|
| Senin–Jumat | Rp80.000 |
| Sabtu–Minggu | Rp100.000 |

Harga dihitung berdasarkan tanggal penggunaan lapangan, bukan tanggal pelanggan melakukan pemesanan.

Jika booking melewati pergantian hari dengan kategori harga berbeda, setiap jam dihitung berdasarkan kategori harga pada tanggal penggunaannya.

### 6.2 Aturan Operasional

| Ketentuan | Aturan |
|---|---|
| Jam buka | 07.00 WIB |
| Jam tutup | 23.00 WIB |
| Durasi minimum | 1 jam |
| Durasi booking | Kelipatan 1 jam |
| Jumlah lapangan | 3 |
| DP | 30% |
| Batas pembayaran | 10 menit |
| Pembatalan | DP tidak dapat dikembalikan |
| Reschedule | Maksimal satu kali |
| Keterlambatan | Lebih dari 30 menit |
| Konsekuensi keterlambatan | DP hangus |

### 6.3 Status Booking

Sistem menggunakan status berikut:

| Status | Keterangan |
|---|---|
| `pending_payment` | Menunggu pembayaran DP |
| `pending_verification` | Menunggu verifikasi admin |
| `confirmed` | Booking telah dikonfirmasi |
| `reschedule_requested` | Permintaan reschedule sedang diproses |
| `completed` | Booking telah selesai |
| `cancelled` | Booking dibatalkan |
| `expired` | Batas pembayaran telah berakhir |
| `no_show` | Pelanggan terlambat lebih dari 30 menit |

### 6.4 Aturan Teknis Penting

1. Slot booking yang menunggu pembayaran ditahan selama maksimal 10 menit.
2. Booking yang menunggu verifikasi tetap menahan slot.
3. Booking yang sudah dikonfirmasi tidak boleh ditimpa booking lain.
4. Pengecekan bentrok harus dilakukan di backend/database, bukan hanya frontend.
5. Perubahan status pembayaran harus memiliki riwayat.
6. Reschedule harus menggunakan transaksi database agar perubahan jadwal berlangsung secara konsisten.
7. Booking yang kedaluwarsa harus melepaskan slot secara otomatis.
8. Proses kedaluwarsa harus tetap berjalan meskipun pelanggan menutup browser.

---

## 7. Rencana Pengembangan

Target pengembangan adalah empat minggu dengan pembagian pekerjaan berikut.

### Minggu 1 – Fondasi Sistem

- Setup project dan database.
- Implementasi autentikasi pelanggan dan admin.
- Membuat struktur database.
- Membuat dashboard dasar.
- Membuat pengelolaan tiga lapangan.
- Membuat halaman profil pelanggan.

### Minggu 2 – Sistem Booking

- Membuat kalender ketersediaan.
- Membuat pemilihan tanggal dan jam.
- Membuat kalkulasi harga otomatis.
- Implementasi validasi double booking.
- Implementasi penyimpanan data booking.
- Implementasi status booking.

### Minggu 3 – Pembayaran dan Admin

- Implementasi perhitungan DP 30%.
- Membuat upload bukti transfer.
- Membuat verifikasi pembayaran.
- Implementasi batas pembayaran 10 menit.
- Membuat pengelolaan status booking.
- Membuat fitur reschedule.
- Membuat pengaturan harga dan jadwal.
- Membuat laporan transaksi.

### Minggu 4 – Testing dan Deployment

- Pengujian seluruh alur booking.
- Pengujian double booking secara bersamaan.
- Pengujian batas pembayaran.
- Pengujian perhitungan harga dan DP.
- Pengujian pembatalan dan reschedule.
- Perbaikan bug.
- Deployment ke server.
- Uji coba dengan pelanggan dan admin.

---

## 8. Prioritas Pengembangan

Menggunakan metode MoSCoW untuk menjaga ruang lingkup tetap terkendali.

| Prioritas | Fitur |
|---|---|
| Must Have | Autentikasi, jadwal, booking, DP, verifikasi, anti-double booking |
| Should Have | Dashboard admin, pengaturan harga, data pelanggan, laporan, reschedule |
| Could Have | Ekspor laporan, riwayat aktivitas admin |
| Won't Have | Payment gateway, membership, voucher, aplikasi mobile |

Must Have dan Should Have merupakan target MVP. Fitur Could Have dapat dikerjakan apabila masih tersedia waktu setelah seluruh kebutuhan utama selesai.

---

## 9. Definisi MVP Siap Dirilis

MVP Icon Futsal dinyatakan siap dirilis apabila seluruh checklist berikut terpenuhi.

### Pelanggan
- [ ] Pelanggan dapat membuat akun dan login.
- [ ] Pelanggan dapat melihat informasi tiga lapangan.
- [ ] Pelanggan dapat melihat jadwal ketersediaan.
- [ ] Pelanggan dapat melakukan booking.
- [ ] Sistem dapat menghitung harga weekday dan weekend.
- [ ] Sistem dapat menghitung DP 30%.
- [ ] Pelanggan dapat mengunggah bukti pembayaran.
- [ ] Pelanggan dapat melihat status booking.
- [ ] Pelanggan dapat mengajukan reschedule sesuai ketentuan.

### Admin
- [ ] Admin dapat login ke dashboard.
- [ ] Admin dapat mengelola booking.
- [ ] Admin dapat memverifikasi pembayaran DP.
- [ ] Admin dapat mengelola jadwal lapangan.
- [ ] Admin dapat mengatur harga.
- [ ] Admin dapat mengelola data pelanggan.
- [ ] Admin dapat memproses reschedule.
- [ ] Admin dapat melihat laporan transaksi.

### Sistem
- [ ] Sistem dapat mencegah double booking.
- [ ] Sistem dapat menerapkan batas pembayaran 10 menit.
- [ ] Sistem dapat melepaskan slot booking yang kedaluwarsa.
- [ ] Sistem dapat menerapkan aturan pembatalan dan keterlambatan.
- [ ] Sistem dapat menghitung selisih harga reschedule.
- [ ] Sistem telah melewati pengujian skenario kritis.
- [ ] Aplikasi sudah dapat diakses secara online.

---

## 10. Rekomendasi Teknologi

Untuk pengembangan oleh solo developer dengan target rilis satu bulan, disarankan menggunakan arsitektur sederhana dengan satu codebase.

| Komponen | Teknologi |
|---|---|
| Frontend | Next.js |
| Backend | Next.js API Routes / Server Actions |
| Database | PostgreSQL |
| ORM | Prisma |
| Authentication | Auth.js |
| UI Framework | Tailwind CSS |
| UI Components | shadcn/ui |
| Storage | Supabase Storage |
| Deployment | Vercel |
| Database Hosting | Supabase / Neon |

### Catatan Arsitektur

1. Gunakan satu codebase untuk frontend dan backend.
2. Gunakan PostgreSQL sebagai sumber utama data booking.
3. Terapkan transaksi database untuk proses booking dan reschedule.
4. Gunakan validasi server-side untuk seluruh proses penting.
5. Simpan bukti transfer pada object storage, bukan langsung sebagai file binary di database.
6. Terapkan pembatasan akses berdasarkan role.
7. Gunakan mekanisme background job atau scheduled task untuk menangani booking yang kedaluwarsa.

**Catatan:** Pencegahan double booking wajib diterapkan pada level database, misalnya melalui constraint rentang waktu atau mekanisme transaksi dan locking yang tepat. Validasi frontend saja tidak cukup.

---

## 11. Penutup

Icon Futsal MVP merupakan aplikasi booking lapangan futsal berbasis web yang berfokus pada digitalisasi proses pemesanan, pembayaran DP, pengelolaan jadwal, dan pelaporan transaksi untuk satu lokasi dengan tiga lapangan.

Pengembangan versi pertama diprioritaskan pada fungsionalitas inti yang benar-benar dibutuhkan dalam operasional bisnis. Fitur tambahan akan dipertimbangkan pada pengembangan versi berikutnya setelah MVP digunakan dan dievaluasi.

Target utama bukan membangun aplikasi dengan fitur sebanyak mungkin, melainkan menghasilkan sistem yang stabil, mudah digunakan, aman dari bentrok jadwal, dan mampu membantu pelanggan serta admin menjalankan proses booking secara efisien.