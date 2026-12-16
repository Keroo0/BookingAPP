# Icon Futsal Day 1 — Core Booking Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Siapkan fondasi Laravel monolith dan buat inti booking yang mustahil double booking, siap diuji hari ini.

**Architecture:** Laravel di `src/` karena root sudah berisi docs. PostgreSQL jadi satu-satunya penjaga overlap lewat `btree_gist` + `tsrange`. Semua reservasi lewat satu application service `ReserveSlot` yang membuka transaksi, mengunci baris `courts`, melepas booking basi, lalu menyisipkan `pending_payment`.

**Tech Stack:** Laravel, Inertia React, Tailwind, shadcn/ui, PostgreSQL, PHPUnit.

**Spec:** `D:/BookingApp/TASKS.md`, `D:/BookingApp/PRD.md`, `D:/BookingApp/icon-futsal-design-system.md`.

## Global Constraints

- Jam operasional `07.00–23.00 WIB`.
- Durasi minimum `1 jam`, kelipatan `1 jam`.
- DP = `30%` dari total biaya.
- Batas unggah bukti = `10 menit`.
- Status penahan slot: `pending_payment`, `pending_verification`, `confirmed`, `reschedule_requested`.
- Pengecekan bentrok wajib di database, bukan frontend saja.
- Booking dan reschedule berjalan dalam transaksi database.
- Slot basi dilepas di transaksi booking, plus scheduler tiap menit.
- Waktu disimpan konsisten WIB via `tsrange`.

## Review Focus

- Dua reservasi overlap rebut slot sama → `ReserveSlotTest::test_overlapping_reservation_throws_SlotUnavailable`; constraint DB yang sama menolak request paralel.
- Booking basi belum dilepas sebelum reservasi baru → `ReserveSlotTest::test_expired_pending_booking_releases_slot`.
- Booking lewat jam tutup `23.00` → `ReserveSlotTest::test_booking_past_23_is_rejected`.
- Durasi bukan kelipatan 1 jam atau di bawah 1 jam → `ReserveSlotTest::test_invalid_duration_is_rejected`.
- Harga weekday/weekend dan DP 30% → `ReserveSlotTest::test_weekday_price_and_dp` dan `test_weekend_price_and_dp`.

---

### Task 1: Scaffold Laravel monolith di `src/`

**Files:**
- Create: `src/composer.json`
- Create: `src/package.json`
- Create: `src/vite.config.ts`
- Create: `src/tailwind.config.js`
- Create: `src/resources/js/app.tsx`
- Create: `src/.env.example`
- Modify: `src/config/database.php`

**Interfaces:**
- Consumes: tidak ada.
- Produces: `php artisan` dan `npm run build` jalan dari `src/`. Koneksi `pgsql` tersedia lewat `DB_CONNECTION=pgsql`.

- [ ] **Step 1: Buat project Laravel**

```bash
cd D:/BookingApp
composer create-project laravel/laravel src --no-interaction
```

Expected: folder `src/` berisi `artisan`, `composer.json`, `config/`.

- [ ] **Step 2: Pasang Inertia React dan Tailwind**

```bash
cd D:/BookingApp/src
composer require inertiajs/inertia-laravel
php artisan inertia:middleware
npm install react react-dom @inertiajs/react
npm install -D tailwindcss postcss autoprefixer @types/react @types/react-dom
npx tailwindcss init -p
npx shadcn@latest init
```

Expected: `resources/js/app.tsx` ada dan Vite tidak error.

- [ ] **Step 3: Set koneksi PostgreSQL**

Ubah `src/.env.example`: `DB_CONNECTION=pgsql`, `DB_HOST=127.0.0.1`, `DB_PORT=5432`, `DB_DATABASE=icon_futsal`, `DB_USERNAME=icon_futsal`, `DB_PASSWORD=icon_futsal`. Lalu:

```bash
cd D:/BookingApp/src
cp .env.example .env
php artisan key:generate
```

Expected: `php artisan db:show` terhubung ke database lokal.

- [ ] **Step 4: Verifikasi scaffold**

Run: `cd D:/BookingApp/src && php artisan --version && npm run build`

Expected: versi Laravel tampil dan build Vite sukses.

- [ ] **Step 5: Commit**

```bash
git add src
git commit -m "chore: scaffold laravel inertia react and postgres"
```

### Task 2: Schema `courts`, `bookings`, dan exclusion constraint

**Files:**
- Create: `src/database/migrations/2026_11_26_000001_create_courts_table.php`
- Create: `src/database/migrations/2026_11_26_000002_create_bookings_table.php`
- Create: `src/app/Models/Court.php`
- Create: `src/app/Models/Booking.php`
- Create: `src/app/Enums/BookingStatus.php`
- Create: `src/database/factories/CourtFactory.php`
- Test: `src/tests/Feature/BookingSchemaTest.php`

**Interfaces:**
- Consumes: koneksi `pgsql` dari Task 1.
- Produces: tabel `courts` dengan `id`, `name`, `price_weekday`, `price_weekend`. Tabel `bookings` dengan `id`, `court_id`, `customer_id`, `status`, `period` (`tsrange`), `expires_at`, `total_amount`, `dp_amount`, `booking_code`, `timestamps`. Enum `BookingStatus` dengan value persis: `pending_payment`, `pending_verification`, `confirmed`, `reschedule_requested`, `completed`, `cancelled`, `expired`, `no_show`.

- [ ] **Step 1: Tulis test schema yang gagal**

`src/tests/Feature/BookingSchemaTest.php`:

```php
test('bookings has exclusion constraint on court and period', function () {
    $rows = DB::select("SELECT conname FROM pg_constraint WHERE conname = 'bookings_court_period_excl'");

    expect($rows)->toHaveCount(1);
});
```

- [ ] **Step 2: Jalankan test sampai gagal**

Run: `cd D:/BookingApp/src && php artisan test --filter=BookingSchemaTest`

Expected: FAIL karena constraint belum ada.

- [ ] **Step 3: Buat migration**

Migration `courts`: `id`, `name` unik, `price_weekday` default `80000`, `price_weekend` default `100000`, `timestamps`.

Migration `bookings`: buat kolom biasa lewat Schema, lalu:

```php
DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');
DB::statement('ALTER TABLE bookings ADD COLUMN period tsrange NOT NULL');
DB::statement(<<<'SQL'
ALTER TABLE bookings
ADD CONSTRAINT bookings_court_period_excl
EXCLUDE USING gist (court_id WITH =, period WITH &&)
WHERE (status IN ('pending_payment','pending_verification','confirmed','reschedule_requested'))
SQL);
```

- [ ] **Step 4: Buat enum dan model**

`BookingStatus` sebagai PHP string enum. `Court` pakai `HasFactory`, `$fillable = ['name','price_weekday','price_weekend']`. `CourtFactory` isi `name => 'Lapangan 1'`, `price_weekday => 80000`, `price_weekend => 100000`. `Booking` dengan `$fillable = ['court_id','customer_id','status','period','expires_at','total_amount','dp_amount','booking_code']`.

- [ ] **Step 5: Jalankan test sampai lolos**

Run: `cd D:/BookingApp/src && php artisan test --filter=BookingSchemaTest`

Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add src/database src/app/Models src/app/Enums src/tests/Feature/BookingSchemaTest.php
git commit -m "feat: add booking schema and overlap constraint"
```

### Task 3: `ReserveSlot` — reservasi, harga, dan konflik

**Files:**
- Create: `src/app/Domain/Booking/SlotUnavailable.php`
- Create: `src/app/Domain/Booking/ReserveSlot.php`
- Modify: `src/app/Models/Court.php`
- Test: `src/tests/Feature/ReserveSlotTest.php`

**Interfaces:**
- Consumes: `Booking`, `Court`, `BookingStatus` dari Task 2.
- Produces: `ReserveSlot::handle(int $courtId, int $customerId, string $date, int $startHour, int $durationHours): Booking`. Melempar `SlotUnavailable` saat SQLSTATE `23P01`. Melempar `InvalidArgumentException` untuk jam/durasi invalid. `Court::priceFor(CarbonImmutable $start, int $hours): int` dan `Court::dpFor(CarbonImmutable $start, int $hours): int` mengembalikan rupiah bulat.

- [ ] **Step 1: Tulis test gagal untuk harga dan konflik**

`src/tests/Feature/ReserveSlotTest.php` berisi:

```php
test('weekday one hour costs 80000 and dp is 24000', function () {
    $court = Court::factory()->create(['price_weekday' => 80000, 'price_weekend' => 100000]);
    $booking = app(ReserveSlot::class)->handle($court->id, 1, '2026-11-26', 19, 1);

    expect($booking->total_amount)->toBe(80000)
        ->and($booking->dp_amount)->toBe(24000)
        ->and($booking->status)->toBe(BookingStatus::PendingPayment);
});

test('weekend one hour costs 100000 and dp is 30000', function () {
    $court = Court::factory()->create(['price_weekday' => 80000, 'price_weekend' => 100000]);
    $booking = app(ReserveSlot::class)->handle($court->id, 1, '2026-11-28', 19, 1);

    expect($booking->total_amount)->toBe(100000)
        ->and($booking->dp_amount)->toBe(30000);
});

test('overlapping reservation throws SlotUnavailable', function () {
    $court = Court::factory()->create();
    app(ReserveSlot::class)->handle($court->id, 1, '2026-11-26', 19, 1);

    app(ReserveSlot::class)->handle($court->id, 2, '2026-11-26', 19, 1);
})->throws(SlotUnavailable::class);
```

- [ ] **Step 2: Jalankan test sampai gagal**

Run: `cd D:/BookingApp/src && php artisan test --filter=ReserveSlotTest`

Expected: FAIL karena class belum ada.

- [ ] **Step 3: Implementasi `priceFor` dan `dpFor` di `Court`**

`priceFor` menjumlahkan per jam: `start->addHours($i)->isWeekend() ? price_weekend : price_weekday`. `dpFor` = `(int) round($priceFor * 0.3)`.

- [ ] **Step 4: Implementasi `ReserveSlot::handle`**

Struktur wajib:
- Validasi `$startHour` antara `7` dan `22`.
- Validasi `$durationHours >= 1`.
- Validasi `$startHour + $durationHours <= 23`.
- `DB::transaction(... attempts: 1)`.
- `Court::query()->lockForUpdate()->findOrFail($courtId)`.
- Hitung `$start = CarbonImmutable::parse($date)->setHour($startHour)->startOfHour()`.
- Sisipkan `booking` dengan `period` = `DB::raw("tsrange('...', '...', '[)')")`, `expires_at` = `now()->addMinutes(10)`, `booking_code` = `IF-{ymd}-{court_id}`.
- Tangkap `QueryException`, jika pesan mengandung `23P01` lempar `SlotUnavailable`.

- [ ] **Step 5: Jalankan test sampai lolos**

Run: `cd D:/BookingApp/src && php artisan test --filter=ReserveSlotTest`

Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add src/app/Domain src/app/Models/Court.php src/tests/Feature/ReserveSlotTest.php
git commit -m "feat: add reserve slot action with conflict mapping"
```

### Task 4: Lepas booking basi di dalam transaksi

**Files:**
- Modify: `src/app/Domain/Booking/ReserveSlot.php`
- Test: `src/tests/Feature/ReserveSlotTest.php`

**Interfaces:**
- Consumes: `ReserveSlot::handle` dari Task 3.
- Produces: perilaku baru — `pending_payment` dengan `expires_at <= now()` diubah jadi `expired` sebelum `insert`.

- [ ] **Step 1: Tulis test gagal**

Tambah ke `ReserveSlotTest`:

```php
test('expired pending booking releases slot', function () {
    $court = Court::factory()->create();
    app(ReserveSlot::class)->handle($court->id, 1, '2026-11-26', 19, 1);

    DB::table('bookings')->update(['expires_at' => now()->subMinute()]);

    $booking = app(ReserveSlot::class)->handle($court->id, 2, '2026-11-26', 19, 1);

    expect($booking->status)->toBe(BookingStatus::PendingPayment)
        ->and(DB::table('bookings')->where('status', 'expired')->count())->toBe(1);
});
```

- [ ] **Step 2: Jalankan test sampai gagal**

Run: `cd D:/BookingApp/src && php artisan test --filter=expired_pending_booking_releases_slot`

Expected: FAIL dengan `SlotUnavailable`.

- [ ] **Step 3: Tambah expiry release di `ReserveSlot`**

Setelah `lockForUpdate`, sebelum `insert`:

```php
Booking::query()
    ->where('court_id', $court->id)
    ->where('status', BookingStatus::PendingPayment)
    ->where('expires_at', '<=', now())
    ->update(['status' => BookingStatus::Expired]);
```

- [ ] **Step 4: Jalankan test sampai lolos**

Run: `cd D:/BookingApp/src && php artisan test --filter=ReserveSlotTest`

Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add src/app/Domain/Booking/ReserveSlot.php src/tests/Feature/ReserveSlotTest.php
git commit -m "feat: release expired bookings inside reservation transaction"
```

### Task 5: Scheduler penyapu expiry

**Files:**
- Create: `src/app/Console/Commands/SweepExpiredBookings.php`
- Modify: `src/routes/console.php`
- Test: `src/tests/Feature/SweepExpiredBookingsTest.php`

**Interfaces:**
- Consumes: tabel `bookings` dari Task 2.
- Produces: command `bookings:sweep-expired` yang mengubah `pending_payment` lewat `expires_at` jadi `expired`. Schedule `everyMinute()`.

- [ ] **Step 1: Tulis test gagal**

```php
test('sweep command expires stale pending bookings', function () {
    $court = Court::factory()->create();
    $id = DB::table('bookings')->insertGetId([
        'court_id' => $court->id,
        'customer_id' => 1,
        'status' => 'pending_payment',
        'period' => DB::raw("tsrange('2026-11-26 19:00:00','2026-11-26 20:00:00','[)')"),
        'expires_at' => now()->subMinute(),
        'total_amount' => 80000,
        'dp_amount' => 24000,
        'booking_code' => 'IF-261126-01',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->artisan('bookings:sweep-expired')->assertSuccessful();

    expect(DB::table('bookings')->where('id', $id)->value('status'))->toBe('expired');
});
```

- [ ] **Step 2: Jalankan test sampai gagal**

Run: `cd D:/BookingApp/src && php artisan test --filter=SweepExpiredBookingsTest`

Expected: FAIL karena command belum ada.

- [ ] **Step 3: Buat command dan daftarkan schedule**

Command `SweepExpiredBookings` dengan `$signature = 'bookings:sweep-expired'`. `handle()` update status seperti di Task 4 tanpa `court_id`. Di `routes/console.php`: `Schedule::command('bookings:sweep-expired')->everyMinute();`

- [ ] **Step 4: Jalankan test sampai lolos**

Run: `cd D:/BookingApp/src && php artisan test --filter=SweepExpiredBookingsTest`

Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add src/app/Console src/routes/console.php src/tests/Feature/SweepExpiredBookingsTest.php
git commit -m "feat: add per minute expiry sweep scheduler"
```

## Tidak dikerjakan hari ini

- FEAT-01 sampai FEAT-05 UI: registrasi, login, profil, kartu lapangan, grid slot.
- FEAT-07 sampai FEAT-19: pembayaran, verifikasi, dashboard, reschedule, laporan.
- Deploy VPS dan backup harian. Backup masuk Task 1 minggu ini, bukan hari ini.
