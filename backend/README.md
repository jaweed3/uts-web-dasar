# Backend SiKandang

API PHP native tanpa framework, database MongoDB. Desain koleksi ada
di [db/mongodb/README.md](db/mongodb/README.md).

## Setup

Butuh PHP 8.1+ dengan ekstensi `mongodb` dan MongoDB berjalan.
Konfigurasi dibaca dari `backend/.env` (contoh di `.env.example`,
jangan commit `.env` asli):

```env
MONGO_URI=mongodb://127.0.0.1:27017
MONGO_DB=sikandang
SIKANDANG_ADMIN_PASSWORD=diisi-saat-seed-admin-pertama
```

```bash
cd backend
composer install
php db/mongodb/setup.php
```

`setup.php` membuat koleksi, validator, indeks, seed 3 pakan dan
admin, serta memigrasi data lama tanpa `user_id` ke admin. Idempotent,
aman dijalankan ulang, dan dijalankan otomatis setiap deploy.

## Menjalankan

```bash
# frontend + API satu origin (disarankan, cookie sesi langsung bekerja)
php -S 127.0.0.1:8080 -t frontend deploy/router.php

# backend saja, base URL http://localhost:8000/sikandang/api
php -S 0.0.0.0:8000 -t backend/public backend/public/router.php
```

## Endpoint

Publik:

| Method | Endpoint | Keterangan |
| --- | --- | --- |
| GET | `/health` | cek MongoDB, 200 atau 503 |
| POST | `/login` | login, set cookie sesi |
| POST | `/register` | daftar akun baru, langsung login |
| POST | `/logout` | hapus sesi |
| GET | `/me` | user yang sedang login, 401 bila belum |
| GET | `/auth/google` | mulai login Google, 503 bila belum dikonfigurasi |
| GET | `/auth/google/callback` | callback Google, set sesi |
| GET | `/auth/google/status` | apakah login Google aktif |

Wajib login (tanpa sesi 401, data milik user lain 404):

| Method | Endpoint | Keterangan |
| --- | --- | --- |
| GET, POST | `/pakan` | daftar dan tambah pakan |
| GET, PUT, DELETE | `/pakan/{id}` | detail, ubah nama/tambah stok, hapus |
| GET, POST | `/catatan-harian` | daftar dan simpan catatan |
| PUT, DELETE | `/catatan-harian/{id}` | ubah dan hapus catatan |
| GET | `/riwayat-stok` | riwayat mutasi stok |
| GET | `/cuaca` | cuaca Open-Meteo |

Catatan: `stok_kg` pada `PUT /pakan/{id}` adalah jumlah tambahan,
bukan stok akhir. Stok kurang dan pakan yang masih dipakai catatan
dibalas 422.

## Autentikasi

Sesi PHP dengan cookie `sikandang_session` (`HttpOnly`, `SameSite=Lax`
di HTTP, `SameSite=None; Secure` di HTTPS). Login meregenerasi ID sesi;
username salah dan password salah dibalas pesan yang sama. Semua query
data dibatasi `user_id` dari sesi, jadi data antar pengguna terisolasi.

Login Google opsional, aktif hanya bila tiga variabel ini terisi di
environment server:

```env
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=https://pemweb.wedjaw.my.id/sikandang/api/auth/google/callback
```

Setup di Google Cloud Console: OAuth consent screen tipe External,
scope `openid email profile`, buat OAuth client ID tipe Web
application, isi Authorized redirect URIs persis seperti
`GOOGLE_REDIRECT_URI` di atas. Selama consent screen masih Testing,
hanya test user yang bisa login; publish agar semua akun Google bisa.
Secret hanya di `.env` server, tidak pernah masuk repo. Akun Google
dengan email sama seperti akun lokal dihubungkan ke akun itu; email
baru membuat akun dengan data kosong.

## Logika Stok

Tidak ada trigger atau stored procedure; semua di repository:

- Potong stok atomik dengan filter `stok_kg >= jumlah` pada
  `findOneAndUpdate`, jadi stok tidak bisa minus.
- Setiap mutasi (seed, tambah stok, pemberian pakan) dicatat
  `LogStokRepository` ke `log_stok_pakan`.
- Pemberian pakan dan panen telur satu dokumen `catatan_harian`;
  edit dan hapus catatan mengoreksi stok secara kompensasi.

Deploy produksi: [../deploy/README.md](../deploy/README.md).
