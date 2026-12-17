# FutsalMedan — Sistem Direktori & Rekomendasi Lapangan Futsal Kota Medan

Aplikasi web berbasis **CodeIgniter 4.7 (PHP 8.2+)** dan **PostgreSQL 16/17 (Supabase)** untuk mencari rekomendasi lapangan futsal di Kota Medan berdasarkan kategori harga per jam, melihat informasi lengkap GOR/lapangan, serta memantau peta sebaran dan cuaca terkini di Kota Medan.

---

## Fitur Utama

- **Rekomendasi & Kategori Harga Per Jam**: Filter cepat kategori *Ekonomis (`< Rp100rb/jam`)*, *Standar (`Rp100rb - Rp150rb/jam`)*, dan *Premium (`> Rp150rb/jam`)*, plus filter kecamatan di Medan, jenis lantai (Rumput Sintetis, Vinyl/Taraflex, Interlock, Semen), dan pengurutan harga/rating.
- **Widget Cuaca Real-Time (App Cuaca)**: Menampilkan suhu, curah hujan, dan rekomendasi lapangan untuk Kota Medan serta wilayah sekitar dari REST API App B.
- **Sistem Blur Kontak (Login Gate)**: Nomor HP/WhatsApp pengelola lapangan dan aksi kontak dikunci dengan efek blur sebelum pengguna login (`penyewa`, `pengelola`, atau `admin`).
- **Peta Interaktif Medan (Leaflet.js)**: Marker warna-warni sesuai kategori harga lapangan di 14 kecamatan Kota Medan.
- **Portal Admin (`/admin`)**: Kelola daftar lapangan futsal dan verifikasi pengguna.

---

## Skema Database (11 Tabel 3NF PostgreSQL)

1. `users` (`admin`, `penyewa`, `pengelola`)
2. `price_categories` (kategori harga per jam)
3. `districts` (14 kecamatan Kota Medan)
4. `surface_types` (jenis lantai/rumput)
5. `facilities` (fasilitas GOR)
6. `courts` (data lapangan futsal Medan)
7. `court_facilities` (relasi M:N lapangan ↔ fasilitas)
8. `bookings` (reservasi per jam + exclusion constraint anti bentrok)
9. `booking_contacts` (komunikasi & konfirmasi booking)
10. `reviews` (ulasan setelah booking berstatus `completed`)
11. `audit_logs` (jejak perubahan JSONB)

---

## Ringkasan Endpoint RESTful API v1 (`/api/v1`)

| Kategori | Method & Endpoint | Akses |
| :--- | :--- | :--- |
| **Auth** | `POST /api/v1/auth/register`, `POST /api/v1/auth/login` | Publik (Rate Limit) |
| | `GET /api/v1/auth/me`, `POST /api/v1/auth/logout` | JWT |
| **Master** | `GET /api/v1/master/all`, `GET /api/v1/master/{resource}` | JWT |
| | `POST/PUT/DELETE /api/v1/master/{resource}` | JWT + `admin` |
| **Courts** | `GET /api/v1/courts`, `GET /api/v1/courts/{id_or_code}` | JWT |
| | `POST/PUT/DELETE /api/v1/courts` | JWT + `admin` |
| **Users** | `GET /api/v1/users`, `PATCH /api/v1/users/{id}/verify` | JWT + `admin` |
| **Reviews** | `GET /api/v1/reviews`, `POST /api/v1/reviews` | JWT / `penyewa` |
| **Analytics** | `GET /api/v1/stats`, `GET /api/v1/audit-logs` | JWT / `admin` |
| **Weather** | `GET /api/v1/weather`, `GET /api/v1/weather/medan` | Publik (Rate Limit) |

---

## Setup Lokal & Database

1. Jalankan `composer install` dan isi `JWT_SECRET`, kredensial PostgreSQL/Supabase, serta `APP_CUACA_BASE_URL` dan `APP_CUACA_KEY` (untuk widget cuaca App B) di `.env`.
2. Jalankan SQL berurutan di PostgreSQL/Supabase:
   - `database/sql/01_schema_ddl.sql`
   - `database/sql/02_seed_data.sql`
   - `database/sql/03_db_objects_k2.sql`
3. Verifikasi via Spark CLI:
   ```bash
   php spark db:check-supabase
   php spark serve
   ```
4. Akun Demo Seed (password `Password123!`):
   - **Admin**: `admin@futsalmedan.id`
   - **Penyewa**: `andi@penyewa.id`, `rizky@penyewa.id`
   - **Pengelola**: `mata.futsal@pengelola.id`, `terminal.futsal@pengelola.id`
