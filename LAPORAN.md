# Laporan Praktikum — REST API Booking Lapangan Futsal

Nama: Lucky Dwi Darmawan
NIM: 362558302010
Kelas: TRPL 2E
Mata Kuliah: Interoperabilitas
Dosen Pengampu: Bapak Ahmad Ripaldi, S.Kom.

## 1. Ringkasan

Project ini merupakan REST API untuk sistem booking lapangan futsal yang dibangun dengan Laravel, Laravel Sanctum, dan database SQLite. API mendukung dua peran pengguna, yaitu `admin` dan `customer`, dengan pembatasan akses menggunakan middleware role dan `BookingPolicy`.

Fitur utama:

- Registrasi dan login dengan token Sanctum.
- CRUD lapangan futsal khusus admin.
- Customer dapat membuat booking dan melihat booking miliknya sendiri.
- Admin dapat melihat dan membatalkan semua booking.
- Validasi tanggal, durasi, dan bentrok jadwal.
- Perhitungan harga otomatis dengan diskon 10% untuk durasi minimal 3 jam.
- Response JSON yang konsisten.

## 2. Arsitektur Aplikasi

Alur request:

```text
Request HTTP
    │
    ├── Middleware auth:sanctum  → memvalidasi token
    ├── Middleware role:admin    → khusus endpoint admin
    │
    ├── Form Request             → validasi input + cek bentrok jadwal
    │
    ├── Controller
    │     ├── BookingPriceService → menghitung total harga
    │     └── Eloquent Model      → query database
    │
    ├── BookingPolicy            → otorisasi kepemilikan booking
    │
    └── API Resource             → format response JSON
```

### Struktur file penting

| Path | Fungsi |
|------|--------|
| `routes/api.php` | Definisi seluruh endpoint API |
| `bootstrap/app.php` | Registrasi middleware alias `role` dan format error JSON |
| `app/Http/Middleware/EnsureUserHasRole.php` | Middleware pembatas akses berdasarkan role |
| `app/Http/Controllers/Api/AuthController.php` | Register, login, logout |
| `app/Http/Controllers/Api/FieldController.php` | CRUD lapangan |
| `app/Http/Controllers/Api/BookingController.php` | CRUD dan pembatalan booking |
| `app/Http/Requests/` | Form Request validation |
| `app/Http/Requests/Concerns/ValidatesBookingSchedule.php` | Logika pengecekan bentrok jadwal |
| `app/Services/BookingPriceService.php` | Perhitungan harga dan diskon |
| `app/Policies/BookingPolicy.php` | Otorisasi booking |
| `app/Http/Resources/` | Format response JSON |
| `database/seeders/DatabaseSeeder.php` | Data awal admin, customer, dan lapangan |
| `tests/Unit/BookingPriceServiceTest.php` | Unit test perhitungan harga |
| `tests/Feature/BookingApiTest.php` | Integration test alur API |

### Format response

Response sukses:

```json
{
  "success": true,
  "message": "Pesan keberhasilan.",
  "data": {}
}
```

Response error validasi:

```json
{
  "success": false,
  "message": "Data yang diberikan tidak valid.",
  "errors": {
    "field": ["Pesan error."]
  }
}
```

Response error lainnya (401, 403, 404, 409) tetap menggunakan `success` dan `message`.

## 3. Struktur Database

### Tabel `users`

| Kolom | Tipe | Keterangan |
|-------|------|------------|
| `id` | bigint unsigned | Primary key |
| `name` | string | Nama pengguna |
| `email` | string | Unique |
| `email_verified_at` | timestamp nullable | Bawaan Laravel |
| `password` | string | Hash password |
| `role` | string | `admin` atau `customer`, default `customer`, indexed |
| `remember_token` | string nullable | Bawaan Laravel |
| `created_at`, `updated_at` | timestamp | Bawaan Laravel |

Relasi: satu `user` memiliki banyak `bookings`.

### Tabel `fields`

| Kolom | Tipe | Keterangan |
|-------|------|------------|
| `id` | bigint unsigned | Primary key |
| `name` | string | Nama lapangan |
| `type` | string | Jenis lapangan |
| `price_per_hour` | integer unsigned | Harga per jam (rupiah) |
| `is_active` | boolean | Status aktif, default `true` |
| `created_at`, `updated_at` | timestamp | Bawaan Laravel |

Relasi: satu `field` memiliki banyak `bookings`.

### Tabel `bookings`

| Kolom | Tipe | Keterangan |
|-------|------|------------|
| `id` | bigint unsigned | Primary key |
| `user_id` | foreign key | Mengarah ke `users.id`, cascade delete |
| `field_id` | foreign key | Mengarah ke `fields.id`, restrict delete |
| `booking_date` | date | Tanggal booking |
| `start_hour` | tinyint unsigned | Jam mulai format 24 jam, contoh `18` |
| `duration_hours` | tinyint unsigned | Durasi dalam jam |
| `total_price` | integer unsigned | Total harga setelah diskon |
| `status` | string | `confirmed` (default) atau `cancelled` |
| `created_at`, `updated_at` | timestamp | Bawaan Laravel |

Index tambahan: `(field_id, booking_date, status, start_hour)` untuk mempercepat pengecekan bentrok jadwal.

### Relasi Eloquent

- `User` hasMany `Booking`
- `Field` hasMany `Booking`
- `Booking` belongsTo `User`
- `Booking` belongsTo `Field`

## 4. Data Awal (Seeder)

Jalankan:

```bash
php artisan migrate:fresh --seed
```

Akun yang tersedia:

| Role | Email | Password |
|------|-------|----------|
| `admin` | `admin@futsal.test` | `password` |
| `customer` | `customer@futsal.test` | `password` |

Tiga lapangan awal:

| Nama | Tipe | Harga per Jam |
|------|------|---------------|
| Lapangan Futsal A | Sintetis | Rp100.000 |
| Lapangan Futsal B | Vinyl | Rp150.000 |
| Lapangan Futsal C | Rumput Sintetis | Rp125.000 |

## 5. Daftar Endpoint

Semua request disarankan mengirim header:

```http
Accept: application/json
Content-Type: application/json
```

Endpoint terproteksi juga membutuhkan:

```http
Authorization: Bearer {token}
```

| Method | Endpoint | Akses | Keterangan |
|--------|----------|-------|------------|
| `POST` | `/api/register` | Publik | Registrasi customer baru |
| `POST` | `/api/login` | Publik | Login dan mendapatkan token |
| `GET` | `/api/fields` | Publik | Daftar lapangan |
| `GET` | `/api/fields/{id}` | Publik | Detail lapangan |
| `POST` | `/api/logout` | Semua user login | Menghapus token aktif |
| `POST` | `/api/fields` | Admin | Membuat lapangan |
| `PUT` | `/api/fields/{id}` | Admin | Mengubah lapangan |
| `DELETE` | `/api/fields/{id}` | Admin | Menghapus lapangan |
| `GET` | `/api/bookings` | Semua user login | Customer melihat miliknya, admin melihat semua |
| `POST` | `/api/bookings` | Semua user login | Membuat booking |
| `GET` | `/api/bookings/{id}` | Pemilik atau admin | Detail booking |
| `PUT` | `/api/bookings/{id}` | Admin | Mengubah booking |
| `DELETE` | `/api/bookings/{id}` | Admin | Menghapus booking |
| `PATCH` | `/api/bookings/{id}/cancel` | Pemilik atau admin | Membatalkan booking |

## 6. Contoh Request dan Response untuk Insomnia

### 6.1 Register

**Request** `POST /api/register`

```json
{
  "name": "Budi Customer",
  "email": "budi@example.test",
  "password": "password",
  "password_confirmation": "password"
}
```

**Response** `201 Created`

```json
{
  "success": true,
  "message": "Registrasi berhasil.",
  "data": {
    "user": {
      "id": 3,
      "name": "Budi Customer",
      "email": "budi@example.test",
      "role": "customer"
    },
    "token": "3|contohTokenSanctum",
    "token_type": "Bearer"
  }
}
```

Role pada registrasi selalu dipaksa menjadi `customer`, sehingga pengguna tidak bisa mendaftar sebagai admin.

### 6.2 Login

**Request** `POST /api/login`

```json
{
  "email": "admin@futsal.test",
  "password": "password"
}
```

**Response** `200 OK`

```json
{
  "success": true,
  "message": "Login berhasil.",
  "data": {
    "user": {
      "id": 1,
      "name": "Admin Futsal",
      "email": "admin@futsal.test",
      "role": "admin"
    },
    "token": "1|contohTokenSanctum",
    "token_type": "Bearer"
  }
}
```

Gunakan nilai `data.token` sebagai Bearer token untuk request berikutnya.

### 6.3 Logout

**Request** `POST /api/logout` dengan header Bearer token.

**Response** `200 OK`

```json
{
  "success": true,
  "message": "Logout berhasil.",
  "data": null
}
```

### 6.4 Daftar Lapangan

**Request** `GET /api/fields`

**Response** `200 OK`

```json
{
  "success": true,
  "message": "Daftar lapangan berhasil diambil.",
  "data": [
    {
      "id": 1,
      "name": "Lapangan Futsal A",
      "type": "Sintetis",
      "price_per_hour": 100000,
      "is_active": true,
      "created_at": "2026-12-02T15:24:54.000000Z",
      "updated_at": "2026-12-02T15:24:54.000000Z"
    }
  ]
}
```

### 6.5 Detail Lapangan

**Request** `GET /api/fields/1`

**Response** `200 OK`

```json
{
  "success": true,
  "message": "Detail lapangan berhasil diambil.",
  "data": {
    "id": 1,
    "name": "Lapangan Futsal A",
    "type": "Sintetis",
    "price_per_hour": 100000,
    "is_active": true,
    "created_at": "2026-12-02T15:24:54.000000Z",
    "updated_at": "2026-12-02T15:24:54.000000Z"
  }
}
```

### 6.6 Admin Membuat Lapangan

**Request** `POST /api/fields` dengan Bearer token admin.

```json
{
  "name": "Lapangan Futsal D",
  "type": "Sintetis",
  "price_per_hour": 100000,
  "is_active": true
}
```

**Response** `201 Created`

```json
{
  "success": true,
  "message": "Lapangan berhasil dibuat.",
  "data": {
    "id": 4,
    "name": "Lapangan Futsal D",
    "type": "Sintetis",
    "price_per_hour": 100000,
    "is_active": true,
    "created_at": "2026-12-02T15:25:20.000000Z",
    "updated_at": "2026-12-02T15:25:20.000000Z"
  }
}
```

### 6.7 Customer Gagal Membuat Lapangan

**Request** `POST /api/fields` dengan Bearer token customer.

```json
{
  "name": "Lapangan Ilegal",
  "type": "Sintetis",
  "price_per_hour": 100000
}
```

**Response** `403 Forbidden`

```json
{
  "success": false,
  "message": "Akses ditolak. Anda tidak memiliki role yang dibutuhkan."
}
```

### 6.8 Admin Mengubah Lapangan

**Request** `PUT /api/fields/4` dengan Bearer token admin.

```json
{
  "price_per_hour": 110000,
  "is_active": false
}
```

**Response** `200 OK`

```json
{
  "success": true,
  "message": "Lapangan berhasil diperbarui.",
  "data": {
    "id": 4,
    "name": "Lapangan Futsal D",
    "type": "Sintetis",
    "price_per_hour": 110000,
    "is_active": false,
    "created_at": "2026-12-02T15:25:20.000000Z",
    "updated_at": "2026-12-02T15:30:00.000000Z"
  }
}
```

### 6.9 Admin Menghapus Lapangan

**Request** `DELETE /api/fields/4` dengan Bearer token admin.

**Response** `200 OK`

```json
{
  "success": true,
  "message": "Lapangan berhasil dihapus.",
  "data": null
}
```

Jika lapangan masih memiliki booking, response menjadi `409 Conflict`:

```json
{
  "success": false,
  "message": "Lapangan tidak dapat dihapus karena masih memiliki data booking."
}
```

### 6.10 Customer Membuat Booking

**Request** `POST /api/bookings` dengan Bearer token customer.

```json
{
  "field_id": 1,
  "booking_date": "2026-12-03",
  "start_hour": 18,
  "duration_hours": 3
}
```

**Response** `201 Created`

```json
{
  "success": true,
  "message": "Booking berhasil dibuat.",
  "data": {
    "id": 1,
    "user_id": 2,
    "field_id": 1,
    "booking_date": "2026-12-03",
    "start_hour": 18,
    "duration_hours": 3,
    "total_price": 270000,
    "status": "confirmed",
    "field": {
      "id": 1,
      "name": "Lapangan Futsal A",
      "type": "Sintetis",
      "price_per_hour": 100000,
      "is_active": true,
      "created_at": "2026-12-02T15:24:54.000000Z",
      "updated_at": "2026-12-02T15:24:54.000000Z"
    },
    "user": {
      "id": 2,
      "name": "Customer Futsal",
      "email": "customer@futsal.test",
      "role": "customer"
    },
    "created_at": "2026-12-02T15:25:20.000000Z",
    "updated_at": "2026-12-02T15:25:20.000000Z"
  }
}
```

Harga: `100.000 × 3 = 300.000`, lalu diskon 10% menjadi `270.000`.

### 6.11 Booking Gagal karena Jadwal Bentrok

**Request** `POST /api/bookings` dengan Bearer token customer.

```json
{
  "field_id": 1,
  "booking_date": "2026-12-03",
  "start_hour": 20,
  "duration_hours": 1
}
```

**Response** `422 Unprocessable Entity`

```json
{
  "success": false,
  "message": "Data yang diberikan tidak valid.",
  "errors": {
    "start_hour": [
      "Jadwal lapangan pada tanggal dan jam tersebut sudah dibooking."
    ]
  }
}
```

### 6.12 Daftar Booking

**Request** `GET /api/bookings` dengan Bearer token customer.

**Response** `200 OK`

```json
{
  "success": true,
  "message": "Daftar booking berhasil diambil.",
  "data": [
    {
      "id": 1,
      "user_id": 2,
      "field_id": 1,
      "booking_date": "2026-12-03",
      "start_hour": 18,
      "duration_hours": 3,
      "total_price": 270000,
      "status": "confirmed",
      "field": {},
      "user": {},
      "created_at": "2026-12-02T15:25:20.000000Z",
      "updated_at": "2026-12-02T15:25:20.000000Z"
    }
  ]
}
```

Objek `field` dan `user` mengikuti format resource yang sama seperti contoh create booking. Customer hanya menerima booking miliknya sendiri, sedangkan admin menerima seluruh booking.

### 6.13 Detail Booking

**Request** `GET /api/bookings/1` dengan Bearer token pemilik atau admin.

**Response** `200 OK` dengan struktur `data` yang sama seperti create booking.

Jika customer mencoba melihat booking milik customer lain:

```json
{
  "success": false,
  "message": "Anda tidak memiliki izin untuk melakukan aksi ini."
}
```

Status: `403 Forbidden`.

### 6.14 Membatalkan Booking

**Request** `PATCH /api/bookings/1/cancel` dengan Bearer token pemilik atau admin.

**Response** `200 OK`

```json
{
  "success": true,
  "message": "Booking berhasil dibatalkan.",
  "data": {
    "id": 1,
    "user_id": 2,
    "field_id": 1,
    "booking_date": "2026-12-03",
    "start_hour": 18,
    "duration_hours": 3,
    "total_price": 270000,
    "status": "cancelled",
    "field": {},
    "user": {},
    "created_at": "2026-12-02T15:25:20.000000Z",
    "updated_at": "2026-12-02T15:25:20.000000Z"
  }
}
```

### 6.15 Admin Mengubah Booking

**Request** `PUT /api/bookings/1` dengan Bearer token admin.

```json
{
  "booking_date": "2026-12-04",
  "start_hour": 19,
  "duration_hours": 2
}
```

**Response** `200 OK`. Total harga dihitung ulang berdasarkan lapangan dan durasi terbaru.

### 6.16 Admin Menghapus Booking

**Request** `DELETE /api/bookings/1` dengan Bearer token admin.

**Response** `200 OK`

```json
{
  "success": true,
  "message": "Booking berhasil dihapus.",
  "data": null
}
```

### 6.17 Error Umum

Belum login atau token tidak valid:

```json
{
  "success": false,
  "message": "Anda belum terautentikasi."
}
```

Data tidak ditemukan:

```json
{
  "success": false,
  "message": "Data tidak ditemukan."
}
```

## 7. Business Logic

### 7.1 Perhitungan Harga

`BookingPriceService` menerima `price_per_hour` dan `duration_hours`:

```text
subtotal = price_per_hour × duration_hours
jika duration_hours >= 3:
    total = subtotal × 90%
selain itu:
    total = subtotal
```

Contoh:

| Harga per Jam | Durasi | Subtotal | Diskon | Total |
|---------------|--------|----------|--------|-------|
| Rp100.000 | 2 jam | Rp200.000 | 0% | Rp200.000 |
| Rp100.000 | 3 jam | Rp300.000 | 10% | Rp270.000 |
| Rp100.000 | 4 jam | Rp400.000 | 10% | Rp360.000 |
| Rp150.000 | 3 jam | Rp450.000 | 10% | Rp405.000 |

### 7.2 Validasi Booking

- `booking_date` wajib format `Y-m-d` dan tidak boleh sebelum hari ini.
- `duration_hours` minimal 1 jam.
- `start_hour` berada pada rentang 0–23.
- Jam selesai (`start_hour + duration_hours`) tidak boleh melewati 24.
- `field_id` harus ada di tabel `fields`.
- Jadwal dianggap bentrok jika memenuhi dua kondisi berikut pada lapangan dan tanggal yang sama:

```text
booking_lama.start_hour < booking_baru.start_hour + booking_baru.duration_hours
DAN
booking_lama.start_hour + booking_lama.duration_hours > booking_baru.start_hour
```

Pengecekan hanya melibatkan booking dengan status `confirmed`. Booking yang sudah `cancelled` tidak menghalangi pembuatan booking baru.

### 7.3 Otorisasi

`BookingPolicy`:

- `view`: admin atau pemilik booking.
- `cancel`: admin atau pemilik booking.
- `update`: hanya admin.
- `delete`: hanya admin.
- Customer tidak memiliki akses ke endpoint update dan delete booking.

Middleware `role:admin` digunakan pada endpoint create, update, dan delete lapangan. Jika role tidak sesuai, API mengembalikan `403 Forbidden`.

## 8. Hasil Testing

Perintah:

```bash
php artisan test
```

Hasil akhir:

```text
Tests:    7 passed (43 assertions)
```

Terdiri dari 2 unit test, 3 integration test, dan 2 test contoh bawaan Laravel.

### 8.1 Unit Test — `tests/Unit/BookingPriceServiceTest.php`

| Skenario | Input | Expected | Hasil |
|----------|-------|----------|-------|
| Harga normal 1 jam | 100.000 × 1 | 100.000 | Lulus |
| Harga normal 2 jam | 100.000 × 2 | 200.000 | Lulus |
| Diskon tepat 3 jam | 100.000 × 3 | 270.000 | Lulus |
| Diskon 4 jam | 100.000 × 4 | 360.000 | Lulus |
| Diskon harga berbeda | 150.000 × 3 | 405.000 | Lulus |

Unit test tidak melakukan boot aplikasi Laravel dan tidak menyentuh database.

### 8.2 Integration Test — `tests/Feature/BookingApiTest.php`

| Skenario | Expected | Hasil |
|----------|----------|-------|
| Register customer baru | `201`, role `customer` | Lulus |
| Login admin | `200`, role `admin` | Lulus |
| Admin membuat lapangan | `201` | Lulus |
| Customer membuat lapangan | `403` | Lulus |
| Customer membuat booking 3 jam | `201`, total `270000` | Lulus |
| Booking dengan jadwal bentrok | `422`, error `start_hour` | Lulus |
| Customer membatalkan booking | `200`, status `cancelled` | Lulus |
| Booking ulang setelah dibatalkan | `201` | Lulus |
| Customer melihat booking orang lain | `403` | Lulus |
| Customer membatalkan booking orang lain | `403` | Lulus |
| Admin melihat booking customer | `200` | Lulus |
| Admin membatalkan booking customer | `200` | Lulus |
| Akses booking tanpa token | `401` | Lulus |
| Booking dengan tanggal lampau | `422` | Lulus |
| Booking dengan durasi 0 jam | `422` | Lulus |

Integration test menggunakan `RefreshDatabase` sehingga setiap test berjalan pada database SQLite in-memory yang bersih.


