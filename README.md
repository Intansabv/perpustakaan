# Perpustakaan API (Backend Laravel)

Backend untuk Sistem Manajemen Perpustakaan — Laravel 11 + Sanctum (token auth) + MySQL.
Skema database diturunkan dari `mockData.ts` pada prototype React yang kamu kirim.

## Setup di Laragon

1. **Buat folder project** di `C:\laragon\www\perpustakaan-api` lalu salin semua isi folder ini ke sana.

2. **Install dependency PHP** (buka Terminal Laragon di folder project):
   ```bash
   composer install
   ```

3. **Generate app key**:
   ```bash
   php artisan key:generate
   ```

4. **Buat database** lewat HeidiSQL/phpMyAdmin bawaan Laragon:
   - Nama database: `perpustakaan_db` (samakan dgn `.env`, atau ubah `.env` sesuai nama yang kamu pakai)

5. **Cek file `.env`** — default sudah cocok dengan Laragon (`DB_HOST=127.0.0.1`, `DB_USERNAME=root`, `DB_PASSWORD=` kosong). Sesuaikan bila konfigurasi MySQL Laragon-mu berbeda.

6. **Migrate + seed data contoh** (data sama seperti di prototype: admin, pemimpin, 8 anggota, 10 buku, 10 transaksi peminjaman):
   ```bash
   php artisan migrate --seed
   ```

7. **Buat symlink storage** (untuk cover buku yang diupload):
   ```bash
   php artisan storage:link
   ```

8. **Jalankan server**:
   ```bash
   php artisan serve
   ```
   API berjalan di `http://localhost:8000`. Pastikan `FRONTEND_URL` di `.env` sesuai alamat React (default Vite: `http://localhost:5173`).

## Akun contoh (hasil seeder)

| Role     | Login (email/NIM)        | Password      |
|----------|---------------------------|---------------|
| Admin    | admin@perpustakaan.id     | admin123      |
| Pemimpin | pemimpin@perpustakaan.id  | pemimpin123   |
| Anggota  | budi@mahasiswa.id / 2021001234 | anggota123 |

## Daftar Endpoint Utama

Auth:
- `POST /api/auth/login` — body: `{ login, password, remember? }`
- `POST /api/auth/register` — registrasi anggota baru
- `GET /api/auth/me`, `POST /api/auth/logout`

Buku:
- `GET /api/books?search=&category=&availability=`
- `GET /api/books/categories`
- `POST /api/books`, `POST /api/books/{id}` (update, admin), `DELETE /api/books/{id}` (admin)

Anggota (admin):
- `GET /api/members`, `POST /api/members`, `PUT /api/members/{id}`, `DELETE /api/members/{id}`

Peminjaman:
- `GET /api/borrowings` (admin: semua, anggota: miliknya saja)
- `POST /api/borrowings` — anggota mengajukan / admin input langsung
- `PATCH /api/borrowings/{id}/approve` (admin)
- `PATCH /api/borrowings/{id}/reject` (admin, wajib `rejection_reason`)

Pengembalian:
- `POST /api/returns` — body: `{ borrowing_id }`, denda dihitung otomatis (Rp 2.500/hari telat)

Denda:
- `GET /api/fines`, `GET /api/fines/history`, `POST /api/fines/pay` (admin)

Dashboard:
- `GET /api/dashboard/admin`, `GET /api/dashboard/member`, `GET /api/dashboard/pemimpin`

Laporan (pemimpin & admin, read-only):
- `GET /api/reports/books`, `/borrowings`, `/returns`, `/fines`, `/members`

Semua endpoint (kecuali login/register) butuh header:
```
Authorization: Bearer <token>
Accept: application/json
```

## Catatan penting

- **Denda per hari** di-set Rp 2.500 (lihat `ReturnController::FINE_PER_DAY`) — ubah sesuai ketentuan kampusmu.
- **Auto-tandai terlambat**: jalankan `php artisan borrowings:mark-overdue` manual, atau aktifkan Windows Task Scheduler untuk menjalankan `php artisan schedule:run` tiap menit agar berjalan otomatis tiap hari.
- Export **PDF/Excel** untuk laporan Pemimpin belum diimplementasi di tahap ini (butuh package tambahan `barryvdh/laravel-dompdf` & `maatwebsite/excel`) — bisa ditambahkan setelah frontend selesai, kalau kamu masih butuh fitur itu.
- Tahap berikutnya: mengganti `mockData` di React dengan pemanggilan endpoint-endpoint di atas.
