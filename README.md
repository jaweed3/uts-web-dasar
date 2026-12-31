# SiKandang

<p align="center">
  <img src="assets/logo.png" alt="SiKandang Logo" width="420">
</p>

<p align="center">
  Aplikasi pencatatan pakan dan panen telur untuk peternakan ayam skala kecil.
</p>

## Features

- Landing page publik untuk tamu, dashboard pribadi setelah login.
- Data terisolasi per pengguna: stok pakan, catatan harian, dan riwayat
  mutasi hanya bisa dilihat dan diubah pemilik akunnya.
- Login dan logout dengan sesi (cookie `HttpOnly`), pendaftaran akun
  baru, dan login Google OAuth opsional bila dikonfigurasi.
- Pencatatan stok dan pemberian pakan, hasil panen telur, validasi
  kecukupan stok sebelum pemberian, dan mutasi stok tercatat otomatis.
- Pemberian pakan dan panen hari itu tersimpan sebagai satu dokumen.
- Cuaca terkini dari API publik Open-Meteo di dashboard.
- Tampilan berwarna dengan tiga warna dasar: hijau (utama), kuning
  keemasan (aksen), dan cokelat tanah.

## Alur Pengguna dan Demo

- Tamu yang membuka beranda melihat landing page (navbar: Beranda,
  Fitur, Masuk, Daftar) tanpa data siapa pun.
- Setelah masuk, navbar berubah menjadi Dashboard, Pakan, Catatan
  Harian, Riwayat Stok, nama pengguna, dan Keluar. Akses langsung
  halaman data tanpa login diarahkan ke halaman login.
- Akun baru mulai dengan dashboard kosong dan diarahkan menambah pakan
  pertama. Data demo lama (Konsentrat 100 kg, Bekatul 40 kg, Jagung
  Giling 75 kg) milik akun admin hasil seed, jadi untuk demo ke dosen
  gunakan akun admin tersebut dan sertakan kredensialnya di teks
  pengumpulan, bukan di repo.
- Backend menyediakan rute publik `POST /login`, `POST /register`,
  `POST /logout`, `GET /me`, `GET /health`, dan login Google
  `GET /auth/google` beserta callback-nya. Endpoint data (`/pakan`,
  `/catatan-harian`, `/riwayat-stok`, `/cuaca`) membalas `401` kalau
  belum login, dan data milik pengguna lain dibalas `404`.
- Sesi disimpan di PHP session dengan cookie `sikandang_session`
  (`HttpOnly`, `SameSite=Lax` di HTTP lokal, `SameSite=None; Secure` di
  HTTPS). Frontend memanggil API dengan `credentials: "include"`, jadi
  frontend dan API sebaiknya disajikan dari origin yang sama (lihat
  `deploy/router.php`).
- Login Google opsional: isi `GOOGLE_CLIENT_ID`,
  `GOOGLE_CLIENT_SECRET`, dan `GOOGLE_REDIRECT_URI` di environment
  server. Belum diisi berarti tombol Google disembunyikan dan login
  lokal tetap jalan. Langkah setup-nya ada di
  [backend/README.md](backend/README.md).
- Data lama sebelum isolasi per pengguna dimigrasi otomatis ke akun
  admin oleh `backend/db/mongodb/setup.php` setiap deploy, atau manual
  lewat `php db/mongodb/migrate-user-id.php` (idempotent).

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
# buka http://127.0.0.1:8080/ (landing page; masuk untuk dashboard)
```

Menjalankan backend saja:

```bash
php -S 0.0.0.0:8000 -t backend/public backend/public/router.php
```

## Project

Developed for the Database Systems II and Web Programming Basic final project at Universitas Darussalam Gontor.
