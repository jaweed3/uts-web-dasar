# SiKandang

<p align="center">
  <img src="assets/logo.png" alt="SiKandang Logo" width="420">
</p>

<p align="center">
  Aplikasi pencatatan pakan dan panen telur untuk peternakan ayam skala kecil.
</p>

## Features

- Pencatatan stok dan pemberian pakan.
- Pencatatan hasil panen telur.
- Validasi kecukupan stok sebelum pemberian.
- Pencatatan mutasi stok.
- Pemberian pakan dan panen hari itu tersimpan sebagai satu dokumen.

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
| `laporan-uts/` | laporan dan diagram |

## Database

Koleksi MongoDB: `pakan`, `catatan_harian`, `log_stok_pakan`, `users`,
`counters`. Desain koleksi, indeks, dan alasan keputusannya ada di
[backend/db/mongodb/README.md](backend/db/mongodb/README.md).

## Getting Started

[backend/README.md](backend/README.md)

## Project

Developed for the Database Systems II and Web Programming Basic midterm project at Universitas Darussalam Gontor.
