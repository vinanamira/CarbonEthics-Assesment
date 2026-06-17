# CarbonEthics E-Commerce REST API

REST API sederhana untuk sistem e-commerce yang dibangun di atas
**Laravel 12 + Laravel Sanctum** untuk Backend Intern Business Case.

API ini mendukung **role-based authentication** (`admin` & `user`),
modul `products` (public read, admin write), dan modul `orders`
(public create, admin read) dengan validasi penuh, response JSON yang
konsisten, dan worst-case error handling yang aman.

---

## Daftar Isi
1. [Tech Stack](#tech-stack)
2. [Arsitektur & Prinsip SOLID](#arsitektur--prinsip-solid)
3. [Instalasi & Menjalankan](#instalasi--menjalankan)
4. [Akun Default](#akun-default)
5. [Endpoint](#endpoint)
6. [Response Standard](#response-standard)
7. [Worst-Case & Error Handling](#worst-case--error-handling)
8. [Testing](#testing)
9. [Postman](#postman)

---

## Tech Stack
- PHP 8.2+
- Laravel 12
- Laravel Sanctum 4
- MySQL 8 / MariaDB 10.4+
- PHPUnit 11

---

## Arsitektur & Prinsip SOLID

```
app/
├─ Http/
│  ├─ Controllers/Api/   ← thin controllers, hanya orchestrate HTTP I/O
│  ├─ Requests/          ← validasi input (FormRequest)
│  ├─ Resources/         ← formatter response (API Resource)
│  └─ Middleware/        ← role authorization
├─ Services/             ← business logic
│  ├─ Contracts/         ← abstract interfaces
│  └─ *.php              ← implementasi
├─ Repositories/         ← data access
│  ├─ Contracts/
│  └─ Eloquent*.php
├─ Exceptions/           ← domain exceptions + ApiException contract
├─ Models/
├─ Providers/
│  └─ RepositoryServiceProvider.php  ← container bindings
└─ Traits/ApiResponse.php

database/
├─ migrations/           ← Laravel migration (source of truth)
├─ factories/
├─ seeders/
└─ schema/
   └─ carbonethics_ecommerce.sql  ← bonus: raw SQL untuk import cepat

tests/
├─ Unit/                 ← test isolasi (tanpa boot Laravel)
└─ Feature/              ← HTTP/end-to-end test
```

| Prinsip | Penerapan |
|---|---|
| **S**ingle Responsibility | Controller hanya menangani HTTP, Service menangani business logic, Repository menangani akses data, Resource memformat response, FormRequest memvalidasi input. |
| **O**pen / Closed | Tipe-tipe exception baru cukup mengimplementasikan `App\Exceptions\ApiException` tanpa mengubah `Handler`. Filter baru pada list dapat ditambahkan tanpa mengubah controller. |
| **L**iskov Substitution | Setiap `ProductRepositoryInterface` / `OrderRepositoryInterface` dapat digantikan implementasi lain (mis. fake in-memory untuk test) tanpa memecahkan caller. |
| **I**nterface Segregation | Kontrak repositori dan service dipecah per-domain (`AuthServiceInterface`, `ProductServiceInterface`, `OrderServiceInterface`). Tidak ada "god interface". |
| **D**ependency Inversion | Controller dan Service hanya bergantung pada interface; `RepositoryServiceProvider` melakukan binding ke implementasi konkret. |

---

## Instalasi & Menjalankan

> Pastikan PHP 8.2+, Composer, dan MySQL/MariaDB terpasang.

```bash
# 1. Install dependency
composer install

# 2. Salin .env & generate key
cp .env.example .env
php artisan key:generate

# 3. Sesuaikan kredensial database di .env
# DB_DATABASE=carbonethics_ecommerce
# DB_USERNAME=root
# DB_PASSWORD=

# 4. Migrasi + seed (admin/user + 10 produk dummy)
php artisan migrate --seed

# 5. Jalankan server
php artisan serve
# → http://localhost:8000
```

### Alternatif: setup database via raw SQL

Kalau lebih suka import SQL langsung (tanpa artisan):

```bash
mysql -u root < database/schema/carbonethics_ecommerce.sql
```

File ini sudah include `CREATE DATABASE`, semua tabel, dan seed data
(2 user + 10 produk). Setelah import, skip step #4, langsung ke #5.

---

## Akun Default

| Role  | Email                    | Password |
|-------|--------------------------|----------|
| admin | admin@carbonethics.com   | password |
| user  | user@carbonethics.com    | password |

---

## Endpoint

### Auth
| Method | URL              | Auth          | Deskripsi |
|--------|------------------|---------------|-----------|
| POST   | /api/login       | -             | Login, return access token |
| POST   | /api/logout      | Bearer token  | Revoke token aktif |

**Request login:**
```json
{ "email": "admin@carbonethics.com", "password": "password" }
```

### Products
| Method | URL                  | Auth         | Deskripsi |
|--------|----------------------|--------------|-----------|
| GET    | /api/products        | -            | List products (paginated, filter `status`, `search`) |
| GET    | /api/products/{id}   | -            | Detail product |
| POST   | /api/products        | admin only   | Create product |
| PUT    | /api/products/{id}   | admin only   | Update product |
| DELETE | /api/products/{id}   | admin only   | Delete product |

**Validasi:**
- `name` → required, string, max 255
- `price` → numeric, min 0
- `status` → `active` | `inactive`

### Orders
| Method | URL                | Auth         | Deskripsi |
|--------|--------------------|--------------|-----------|
| POST   | /api/orders        | public       | Create order |
| GET    | /api/orders        | admin only   | List orders |
| GET    | /api/orders/{id}   | admin only   | Detail order |

**Request:**
```json
{
  "customer_name":  "Budi",
  "customer_email": "budi@mail.com",
  "items": [
    { "product_id": 1, "qty": 2 }
  ]
}
```

**Aturan Order:**
- Hanya produk dengan `status = active` yang dapat dipesan
- `price` di-snapshot ke `order_items.price`
- `subtotal = qty × price`
- `total_price` dihitung otomatis (bcmath untuk presisi decimal)
- Seluruh proses dibungkus `DB::transaction` → atomic

---

## Response Standard

Mengikuti requirement Business Case — body hanya berisi `data` (success)
atau `message` + `errors` (error). Indikator sukses cukup lewat HTTP
status code (2xx). `errors` hanya muncul pada validation failure.

### Success
```json
{ "data": { ... } }
```

### Error
```json
{ "message": "Produk tidak aktif atau tidak tersedia (ID: 5)." }
```

### Validation Error
```json
{
  "message": "Validation failed",
  "errors": {
    "email": "Email wajib diisi.",
    "password": "Password wajib diisi."
  }
}
```

> Pesan per field di-flatten jadi string (bukan array), supaya
> client lebih mudah render langsung tanpa loop.

---

## Worst-Case & Error Handling

Seluruh exception diterjemahkan oleh `App\Exceptions\Handler::renderApi`
ke dalam envelope JSON yang konsisten. Status code dibawa di HTTP layer,
tidak di-mirror ke body. `errorCode` internal tetap dicatat di log untuk
keperluan observability.

| Skenario                              | HTTP | Pesan |
|---------------------------------------|------|-------|
| Validasi gagal (FormRequest)          | 422  | Validation failed |
| Email/password salah                  | 401  | Email atau password yang Anda masukkan salah. |
| Tidak ada token / token invalid       | 401  | Anda belum terautentikasi. Silakan login terlebih dahulu. |
| Role tidak diizinkan                  | 403  | Anda tidak memiliki akses ke resource ini. Role yang dibutuhkan: admin. |
| Product ID tidak ditemukan            | 404  | Produk dengan ID {id} tidak ditemukan. |
| Order: product inactive / hilang      | 422  | Produk tidak aktif atau tidak tersedia (ID: …). |
| Order: items kosong                   | 422  | Order harus berisi minimal 1 item produk. |
| Route tidak terdaftar                 | 404  | Endpoint yang Anda akses tidak tersedia. |
| HTTP method salah                     | 405  | HTTP method tidak diizinkan untuk endpoint ini. |
| Rate limit terlampaui                 | 429  | Terlalu banyak request. Silakan coba beberapa saat lagi. |
| Koneksi DB / deadlock                 | 503  | Terjadi gangguan pada database. Silakan coba lagi nanti. |
| Exception tak tertangani              | 500  | Terjadi kesalahan tak terduga pada server… |

Status HTTP untuk tiap domain exception disisipkan via field `$code`
bawaan `RuntimeException` (`parent::__construct($msg, $statusCode)`) —
jadi kontrak `ApiException` tetap minimal (hanya `errorCode()` &
`publicMessage()`), tapi `Handler` tetap bisa baca status via
`$e->getCode()`. Open/Closed principle terjaga: exception baru
tinggal extend tanpa modifikasi Handler.

Catatan worst-case yang ditangani secara eksplisit di `OrderService::place`:
- Body `items` kosong setelah normalisasi → `EmptyOrderException`.
- Duplikasi `product_id` di body → qty di-merge sebelum lookup DB.
- Produk tidak ditemukan **atau** inactive → `InactiveProductException`
  dengan daftar ID yang bermasalah.
- Kegagalan di tengah transaksi (DB drop, query error) →
  `DB::transaction` melakukan rollback, throwable diterjemahkan
  oleh Handler menjadi 503.
- Race condition harga: harga di-`lockForUpdate()` saat lookup dan
  di-snapshot ke `order_items.price` sehingga update produk di tengah
  jalan tidak mempengaruhi order yang sedang berjalan.
- Presisi uang menggunakan `bcmath` (`bcmul` / `bcadd`) untuk menghindari
  floating-point drift.

---

## Testing

Test dijalankan terhadap MySQL pada database terpisah `carbonethics_ecommerce_test`
agar data development tidak tersentuh. Buat dulu DB test-nya:

```sql
CREATE DATABASE carbonethics_ecommerce_test
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;
```

Atau lewat Laragon menu → **MySQL** → **MySQL prompt** → paste query
di atas.

Konfigurasi DB test ada di `phpunit.xml` (`<env name="DB_*">`). Kalau
MySQL root-mu pakai password, edit `DB_PASSWORD` di file itu.

Lalu jalankan:

```bash
# Seluruh test (Unit + Feature)
php artisan test

# Per testsuite
php artisan test --testsuite=Unit
php artisan test --testsuite=Feature
```

Setiap test feature dibungkus DB transaction (via `RefreshDatabase` trait)
yang otomatis rollback di akhir test → DB selalu bersih antar test.

### Cakupan test

**Unit** (`tests/Unit/`)
- `ExceptionStatusTest` → verifikasi tiap domain exception
  punya HTTP status, `errorCode`, dan `publicMessage` yang benar.

**Feature** (`tests/Feature/`)
- `AuthTest` → login sukses, login gagal (401), validasi (422),
  logout, akses tanpa token (401).
- `ProductTest` → public list/show, 404 saat product missing,
  role check (user 403 / admin 201), create/update/delete admin,
  validasi gagal dengan field error per-string.
- `OrderTest` → create order sukses, tolak inactive product,
  tolak items kosong (validation), tolak unknown product_id,
  list orders unauthenticated (401), list orders sebagai non-admin (403),
  list orders sebagai admin (200), duplikasi product_id di-merge.

---

## Postman

Import file `postman_collection.json` di root project.
Variabel `{{base_url}}`, `{{token}}`, dan `{{admin_token}}` otomatis
terisi setelah memanggil request "Login (admin)" dan "Login (user)"
— scripted di tab Tests masing-masing request login.
