# SiKandang

<p align="center">
  <img src="assets/logo.png" alt="SiKandang Logo" width="420">
</p>

<p align="center">
  Aplikasi pencatatan pakan dan panen telur untuk peternakan ayam skala kecil.
</p>

## Features

- Login dan logout dengan sesi (cookie `HttpOnly`) yang melindungi seluruh data.
- Pencatatan stok dan pemberian pakan.
- Pencatatan hasil panen telur.
- Validasi kecukupan stok sebelum pemberian.
- Pencatatan mutasi stok.
- Pemberian pakan dan panen hari itu tersimpan sebagai satu dokumen.
- Tampilan berwarna dengan tiga warna dasar: hijau (utama), kuning keemasan
  (aksen), dan cokelat tanah.
- Mode demo otomatis: bila backend tidak terjangkau, frontend memakai
  `localStorage` browser supaya UI tetap bisa dicoba tanpa server.

## Autentikasi

- Halaman login ada di `frontend/login.html`. Halaman beranda, pakan, catatan
  harian, dan riwayat stok memeriksa sesi lewat `assets/js/auth.js` dan
  mengarahkan ke `login.html?next=...` bila belum login.
- Backend menyediakan rute publik `POST /login`, `POST /logout`, `GET /me`,
  dan `GET /health`. Endpoint data (`/pakan`, `/catatan-harian`,
  `/riwayat-stok`, `/cuaca`) membalas `401` kalau belum login.
- Sesi disimpan di PHP session dengan cookie `sikandang_session` (`HttpOnly`,
  `SameSite=Lax` di HTTP lokal, `SameSite=None; Secure` di HTTPS).
- Frontend memanggil API dengan `credentials: "include"` agar cookie sesi ikut
  terkirim. Karena itu frontend dan API sebaiknya disajikan dari origin yang
  sama (lihat `deploy/router.php`).
- Di mode demo, login menerima username minimal 3 karakter dan password minimal
  4 karakter. Tombol **Isi akun demo** mengisi `admin` / `demo1234`.

## Palet Warna

Didefinisikan di `frontend/assets/js/tailwind-config.js`:

| Nama | Warna dasar | Contoh hex | Pemakaian |
| --- | --- | --- | --- |
| `brand` | Hijau | `#15803d` | navigasi, tombol utama, fokus, status stok aman |
| `accent` | Kuning keemasan | `#fbbf24` | aksen panen telur, badge, tombol CTA, stok menipis |
| `earth` | Cokelat tanah | `#855633` | aksen hangat, inisial user, statistik stok masuk |

## Tech Stack

- **Frontend:** HTML, Tailwind CSS
- **Backend:** PHP (tanpa framework)
- **Database:** MongoDB

## Struktur

| Folder | Isi |
| --- | --- |
| `frontend/` | halaman dan script frontend |
| `backend/` | API PHP dan seluruh akses database, lihat [backend/README.md](backend/README.md) |
| `deploy/` | skrip deploy dan unit systemd |

## Database

Koleksi MongoDB: `pakan`, `catatan_harian`, `log_stok_pakan`, `users`,
`counters`. Desain koleksi, indeks, dan alasan keputusannya ada di
[backend/db/mongodb/README.md](backend/db/mongodb/README.md).

## Getting Started

Panduan backend lengkap ada di [backend/README.md](backend/README.md).

Menjalankan frontend dan API dari satu origin (disarankan supaya cookie sesi
langsung bekerja):

```bash
php -S 127.0.0.1:8080 -t frontend deploy/router.php
# buka http://127.0.0.1:8080/ (diarahkan ke login.html)
```

Menjalankan backend saja:

```bash
php -S 0.0.0.0:8000 -t backend/public backend/public/router.php
```

## Project

Developed for the Database Systems II and Web Programming Basic midterm project at Universitas Darussalam Gontor.
