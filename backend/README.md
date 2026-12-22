# Backend SiKandang (PHP Native)

Backend API SiKandang untuk pencatatan pakan dan panen telur ayam.
Dibuat dengan PHP murni tanpa framework, memakai MongoDB.
Sebelumnya MariaDB, migrasi dan alasan desainnya ada di
`db/mongodb/README.md` dan `db/mongodb/MIGRASI.md`.

## Teknologi

- PHP 8.1+ dengan ekstensi mongodb
- Library resmi mongodb/mongodb (Composer)
- MongoDB (lokal atau Atlas)
- PHP Built-in Server

## Struktur Folder

```text
backend/
├── public/index.php           entry point + routing
├── public/router.php          router untuk php -S
├── src/bootstrap.php          load semua class
├── src/config/config.php      baca file .env
├── src/core/                  Mongo, Response, Validator
├── src/controller/            Pakan, CatatanHarian, RiwayatStok
├── src/repository/            seluruh akses koleksi MongoDB
└── db/mongodb/                setup.php, README desain, MIGRASI panduan
    db/*.sql                  legacy MariaDB, referensi saja
```

## Konfigurasi

File `.env` ada di folder `backend/`.

```env
MONGO_URI=mongodb://127.0.0.1:27017
MONGO_DB=sikandang
PORT=8000
```

Dibaca oleh `src/config/config.php`:

```php
loadEnv(dirname(__DIR__, 2) . '/.env');
```

`.env` masuk `.gitignore`; yang di-commit hanya `.env.example`.

## Setup Database

```bash
cd backend
composer install
php db/mongodb/setup.php
```

Script itu membuat koleksi, validator `$jsonSchema`, indeks, dan seed
3 jenis pakan. Idempotent, aman dijalankan ulang.

## Menjalankan Server

```bash
php -S 0.0.0.0:8000 -t backend/public backend/public/router.php
```

Base URL: `http://localhost:8000/sikandang/api`

## Daftar Endpoint

| Method | Endpoint | Deskripsi | Status |
| --- | --- | --- | --- |
| GET | `/pakan` | semua data pakan | 200 |
| POST | `/pakan` | tambah pakan baru | 201, 400, 422 |
| GET | `/pakan/{id}` | detail pakan | 200, 404 |
| PUT | `/pakan/{id}` | ubah nama / tambah stok | 200, 400, 404 |
| DELETE | `/pakan/{id}` | hapus pakan | 200, 404, 422 |
| GET | `/catatan-harian` | semua catatan | 200 |
| POST | `/catatan-harian` | simpan catatan | 201, 400, 404, 422 |
| GET | `/riwayat-stok` | riwayat mutasi stok | 200 |

Body `PUT /pakan/{id}`:

```json
{"nama_pakan":"Bekatul Halus","stok_kg":10}
```

Nilai `stok_kg` adalah jumlah tambahan, jadi stok baru = stok lama + `stok_kg`.

Body `POST /catatan-harian`:

```json
{"kandang":"A1","id_pakan":1,"jumlah_pakan_kg":5,"jumlah_telur":120,"berat_telur_kg":7.2,"tanggal":"2026-10-27"}
```

## Status Code

| Code | Arti |
| --- | --- |
| 200 | berhasil |
| 201 | data berhasil dibuat |
| 204 | preflight OPTIONS |
| 400 | validasi gagal |
| 404 | data atau endpoint tidak ditemukan |
| 422 | stok kurang, atau pakan masih dipakai catatan |
| 500 | error server atau database |

## Logika Database

Logika yang dulu trigger dan stored procedure sekarang di repository:

| Dulu (MariaDB) | Sekarang (MongoDB) |
| --- | --- |
| `trg_cek_pakan` | Filter `stok_kg >= jumlah` pada `findOneAndUpdate` atomik |
| `trg_mutasi_pakan` | `$inc` stok dalam operasi yang sama, lalu insert log |
| `sp_catatan_harian` | Pemberian + panen satu dokumen, kompensasi bila gagal |

Stok kurang membalas 422. Pakan yang sudah dipakai catatan tidak bisa
dihapus, juga 422, dicek manual pengganti foreign key. Penambahan stok
dan stok awal sekarang ikut tercatat di riwayat.

## Hasil Pengujian Endpoint

Diuji dengan `curl` pada `http://localhost:8000/sikandang/api`.

| No | Method | Endpoint | Skenario | Status |
| --- | --- | --- | --- | --- |
| 1 | OPTIONS | `/pakan` | preflight CORS | 204 |
| 2 | GET | `/pakan` | semua data | 200 |
| 3 | GET | `/pakan/1` | data ada | 200 |
| 4 | GET | `/pakan/999` | data tidak ada | 404 |
| 5 | PUT | `/pakan/2` | tambah stok 10 | 200 |
| 6 | PUT | `/pakan/2` | ganti nama | 200 |
| 7 | PUT | `/pakan/2` | body kosong | 400 |
| 8 | PUT | `/pakan/999` | id tidak ada | 404 |
| 9 | POST | `/catatan-harian` | data valid | 201 |
| 10 | GET | `/riwayat-stok` | ambil log stok | 200 |
| 11 | DELETE | `/pakan/1` | pakan dipakai catatan | 422 |
| 12 | DELETE | `/pakan/3` | pakan tidak dipakai | 200 |
| 13 | POST | `/catatan-harian` | stok kurang | 422 |
| 14 | GET | `/ngawur` | endpoint salah | 404 |

## Catatan

- Semua akses database lewat library resmi MongoDB, tidak ada query string yang disambung dari input user.
- Prefix `/sikandang/api` dipotong di `public/index.php`.
- Routing memakai `if/elseif` di `index.php`, tanpa class Router.
- `tesDb.php` hanya dipakai untuk debug koneksi