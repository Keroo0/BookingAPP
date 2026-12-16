# Icon Futsal – Design System v1

Design system sederhana untuk MVP booking lapangan futsal. Pengguna utama: pelanggan umum yang booking lewat HP.

## 1. Prinsip

- **Mobile first.** Desain dulu untuk lebar 360–390px, baru dilebarkan.
- **Maksimal 2 warna utama.** Hijau dan Oranye. Sisanya netral dan satu warna error.
- **Kontras WCAG AA.** Teks normal min 4,5:1. Garis kontrol (input, slot) min 3:1.
- **Status tidak hanya lewat warna.** Selalu ada teks atau ikon.
- **Target sentuh min 44×44px.**

---

## 2. Token warna

### Warna utama 1: Hijau (aksi utama, tersedia, terpilih)

| Token | Hex | Pemakaian | Kontras |
|---|---|---|---|
| `color-primary-600` | `#0F6B3F` | Tombol utama, link, slot dipilih | Putih di atasnya: 6,6:1 |
| `color-primary-700` | `#0A4F2E` | Hover/pressed, teks hijau | Putih: 9,7:1 |
| `color-primary-50` | `#E7F3EC` | Latar badge, hover secondary | Teks primary-700: 8,6:1 |

### Warna utama 2: Oranye (perhatian: DP, batas waktu, menunggu)

| Token | Hex | Pemakaian | Kontras |
|---|---|---|---|
| `color-accent-700` | `#C2410C` | Ikon dan penanda | Putih: 5,2:1 |
| `color-accent-800` | `#9A3412` | Teks di atas accent-50 | Putih: 7,3:1 |
| `color-accent-50` | `#FFEDD5` | Banner hitung mundur, badge menunggu | Teks accent-800: 6,4:1 |

### Netral dan error (pendukung, bukan warna utama)

| Token | Hex | Pemakaian | Kontras |
|---|---|---|---|
| `color-ink` | `#1A1F1C` | Teks utama | Di putih: 16,6:1 |
| `color-ink-muted` | `#4B5563` | Teks sekunder, caption | Di putih: 7,6:1; di surface: 7,0:1 |
| `color-border` | `#6B7280` | Garis input, slot tersedia, placeholder | Di putih: 4,8:1 |
| `color-line` | `#E5E7EB` | Pemisah, border kartu, slot terisi | Dekoratif |
| `color-surface` | `#F6F8F6` | Latar halaman | |
| `color-card` | `#FFFFFF` | Latar kartu dan input | |
| `color-danger-700` | `#B42318` | Error, no-show | Putih: 6,6:1 |
| `color-danger-50` | `#FEE4E2` | Latar error | Teks danger-700: 5,4:1 |

> Rasio kontras dihitung manual. Cek ulang dengan WebAIM Contrast Checker sebelum rilis.

### Aturan pakai warna

- Hijau untuk aksi utama dan status tersedia/terkonfirmasi.
- Oranye hanya untuk hal yang butuh perhatian: DP, hitung mundur 10 menit, menunggu pembayaran.
- Satu tombol Primary per layar.

---

## 3. Skala font

Font: **Inter**, cadangan `system-ui, -apple-system, "Segoe UI", sans-serif`. Bobot: 400, 500, 600, 700.

| Token | Ukuran / tinggi baris | Bobot | Pemakaian |
|---|---|---|---|
| `text-3xl` | 30 / 36 | 700 | Total harga, angka besar |
| `text-2xl` | 24 / 32 | 700 | Judul halaman |
| `text-xl` | 20 / 28 | 600 | Judul bagian |
| `text-lg` | 18 / 28 | 600 | Judul kartu |
| `text-base` | 16 / 24 | 400 | Isi teks dan input |
| `text-sm` | 14 / 20 | 500 | Label, teks bantu |
| `text-xs` | 12 / 16 | 500 | Caption, badge (jangan lebih kecil) |

Catatan: input wajib `text-base` (16px) supaya iOS Safari tidak zoom otomatis saat fokus.

---

## 4. Spacing

Basis 4px.

| Token | Nilai |
|---|---|
| `space-1` | 4px |
| `space-2` | 8px |
| `space-3` | 12px |
| `space-4` | 16px |
| `space-5` | 20px |
| `space-6` | 24px |
| `space-8` | 32px |
| `space-10` | 40px |
| `space-12` | 48px |

Pemakaian umum:

- Padding halaman: `space-4` (16)
- Padding kartu: `space-4` (16)
- Jarak antar kartu: `space-3` (12)
- Jarak label ke input: `space-2` (8)

## 5. Radius dan bayangan

| Token | Nilai | Dipakai untuk |
|---|---|---|
| `radius-sm` | 8px | Elemen kecil |
| `radius-md` | 12px | Tombol, input, slot, banner |
| `radius-lg` | 16px | Kartu |
| `radius-full` | 999px | Badge |
| `shadow-sm` | `0 1px 2px rgba(26,31,28,.06)` | Satu-satunya bayangan, untuk kartu |

---

## 6. Komponen

### 6.1 Tombol

| Properti | Nilai |
|---|---|
| Tinggi | 48px (varian `sm`: 44px) |
| Padding horizontal | 20px (`sm`: 16px) |
| Radius | `radius-md` |
| Font | `text-base`, 600 (`sm`: `text-sm`) |
| Lebar di HP | Penuh untuk aksi utama |
| Fokus | outline 3px `color-primary-600`, offset 2px |

| Varian | Default | Hover/pressed | Nonaktif |
|---|---|---|---|
| **Primary** | bg `primary-600`, teks putih | bg `primary-700` | bg `line`, teks `#6B7280` |
| **Secondary** | bg putih, border 2px `primary-600`, teks `primary-700` | bg `primary-50` | bg `line`, teks `#6B7280` |
| **Ghost** | transparan, teks `primary-700` | bg `primary-50` | bg `line`, teks `#6B7280` |

- **Loading:** tampilkan spinner + teks "Memproses". Tombol tetap terlihat, klik diabaikan.
- Pakai elemen `<button>` asli, bukan `div`.

### 6.2 Input

| Properti | Nilai |
|---|---|
| Tinggi | 48px |
| Padding horizontal | 16px |
| Radius | `radius-md` |
| Font | `text-base` (16px) |
| Garis | 1px `color-border` |
| Placeholder | `color-border` |
| Label | Di atas input, `text-sm` 600, jarak 8px |

| State | Tampilan |
|---|---|
| Default | Garis 1px `border`, latar putih |
| Fokus | Outline 3px `primary-600`, offset 2px |
| Error | Garis 2px `danger-700` + ikon + pesan teks `danger-700` di bawah input |
| Nonaktif | Latar `line`, teks `ink-muted` |

Aturan:

- Label selalu terlihat, jangan hanya placeholder.
- Hubungkan `<label for>` dengan `id` input.
- Pesan error berupa teks, bukan hanya warna merah. Contoh: "Nomor telepon minimal 10 digit".

### 6.3 Slot jam

| Properti | Nilai |
|---|---|
| Tinggi | 56px |
| Radius | `radius-md` |
| Layout | 3 kolom di HP, gap 8px |
| Isi | Jam (`text-base` 600) + sub-teks (`text-xs`) |

| State | Tampilan | Sub-teks |
|---|---|---|
| Tersedia | Latar putih, garis 1px `border`, teks `ink` | Harga, contoh "Rp100rb" |
| Dipilih | Latar `primary-600`, teks putih | "Dipilih" |
| Terisi | Latar `line`, teks `ink-muted`, jam dicoret, `disabled` | "Terisi" |

Slot yang membuat booking melewati 23.00 ikut dinonaktifkan.

### 6.4 Kartu booking (kartu jadwal)

| Properti | Nilai |
|---|---|
| Latar | `color-card` |
| Border | 1px `color-line` |
| Radius | `radius-lg` |
| Padding | 16px |
| Bayangan | `shadow-sm` |
| Jarak isi | 12px |

Anatomi dari atas ke bawah:

1. **Header:** nama lapangan (`text-lg` 600) + tanggal, jam, durasi (`text-sm`, `ink-muted`). Badge status di kanan.
2. **Banner (opsional):** hitung mundur pembayaran, latar `accent-50`, teks `accent-800`, ikon jam.
3. **Rincian:** Total, DP 30%, Bayar di lokasi. Label `ink-muted`, nilai 600.
4. **Kode booking:** `text-xs`, `ink-muted`.
5. **Aksi:** satu tombol, sesuai status.

Pemetaan status ke badge:

| Status | Teks badge | Gaya badge | Aksi di kartu |
|---|---|---|---|
| `pending_payment` | Menunggu bayar | `accent-50` / `accent-800` | Primary: Upload bukti transfer |
| `pending_verification` | Menunggu verifikasi | `line` / `ink` | Tanpa tombol, atau Secondary: Lihat bukti |
| `confirmed` | Terkonfirmasi | `primary-50` / `primary-700` | Secondary sm: Ajukan reschedule |
| `reschedule_requested` | Reschedule diproses | `accent-50` / `accent-800` | Tanpa tombol |
| `completed` | Selesai | `line` / `ink` | Tanpa tombol |
| `cancelled` | Dibatalkan | `line` / `ink` | Tanpa tombol |
| `expired` | Kedaluwarsa | `line` / `ink` | Booking ulang |
| `no_show` | Tidak hadir | `danger-50` / `danger-700` | Tanpa tombol |

Badge: `radius-full`, padding 4px 10px, `text-xs` 600.

Contoh isi kartu (weekend 2 jam, sesuai PRD):

```
Lapangan 2                        [Terkonfirmasi]
Sabtu, 28 Nov 2026 · 19.00–21.00 (2 jam)
──────────────────────────────────────────
Total                              Rp200.000
DP 30% (sudah dibayar)              Rp60.000
Bayar di lokasi                    Rp140.000
Kode booking IF-281126-014
[ Ajukan reschedule ]
```

---

## 7. Token dalam CSS

```css
:root {
  /* Warna utama 1: hijau */
  --color-primary-600: #0F6B3F;
  --color-primary-700: #0A4F2E;
  --color-primary-50:  #E7F3EC;

  /* Warna utama 2: oranye */
  --color-accent-700: #C2410C;
  --color-accent-800: #9A3412;
  --color-accent-50:  #FFEDD5;

  /* Netral */
  --color-ink:       #1A1F1C;
  --color-ink-muted: #4B5563;
  --color-border:    #6B7280;
  --color-line:      #E5E7EB;
  --color-surface:   #F6F8F6;
  --color-card:      #FFFFFF;

  /* Error */
  --color-danger-700: #B42318;
  --color-danger-50:  #FEE4E2;

  /* Font */
  --font-sans: Inter, system-ui, -apple-system, "Segoe UI", sans-serif;
  --text-xs: 12px;  --leading-xs: 16px;
  --text-sm: 14px;  --leading-sm: 20px;
  --text-base: 16px; --leading-base: 24px;
  --text-lg: 18px;  --leading-lg: 28px;
  --text-xl: 20px;  --leading-xl: 28px;
  --text-2xl: 24px; --leading-2xl: 32px;
  --text-3xl: 30px; --leading-3xl: 36px;

  /* Spacing */
  --space-1: 4px;  --space-2: 8px;  --space-3: 12px; --space-4: 16px;
  --space-5: 20px; --space-6: 24px; --space-8: 32px;
  --space-10: 40px; --space-12: 48px;

  /* Radius dan bayangan */
  --radius-sm: 8px;
  --radius-md: 12px;
  --radius-lg: 16px;
  --radius-full: 999px;
  --shadow-sm: 0 1px 2px rgba(26, 31, 28, .06);
}
```
