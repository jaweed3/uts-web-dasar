# Panduan Migrasi dan Menjalankan SiKandang (MongoDB)

Dokumen ini pasangan `README.md` di folder yang sama. README menjelaskan
keputusan desainnya, dokumen ini menjelaskan cara menjalankan dan bahan
presentasi UAS Basis Data 2.

## Prasyarat

- PHP 8.1+ dengan ekstensi `mongodb` (`pecl install mongodb`, atau paket
  `php-mongodb` di Ubuntu/Debian, aktifkan di `php.ini` bila perlu)
- Composer
- MongoDB lokal, atau cluster MongoDB Atlas (free tier cukup)

## Menjalankan lokal

```bash
cd backend
composer install
cp .env.example .env        # sesuaikan MONGO_URI bila perlu
php db/mongodb/setup.php    # koleksi + validator + indeks + seed
php -S 127.0.0.1:8000 -t public public/router.php
```

Base URL tetap sama seperti versi MariaDB:
`http://localhost:8000/sikandang/api`. Frontend tidak perlu diubah karena
kontrak API dipertahankan, termasuk ID integer dan bentuk respons.

Cek cepat:

```bash
curl http://localhost:8000/sikandang/api/pakan
curl -X POST http://localhost:8000/sikandang/api/catatan-harian \
  -H 'Content-Type: application/json' \
  -d '{"kandang":"A1","id_pakan":1,"jumlah_pakan_kg":5,"jumlah_telur":120,"berat_telur_kg":7.2,"tanggal":"2026-10-27"}'
curl http://localhost:8000/sikandang/api/riwayat-stok
```

## Endpoint

| Method | Endpoint | Deskripsi | Status |
| --- | --- | --- | --- |
| GET | `/pakan` | semua data pakan | 200 |
| POST | `/pakan` | tambah pakan baru | 201, 400, 422 nama ganda |
| GET | `/pakan/{id}` | detail pakan | 200, 404 |
| PUT | `/pakan/{id}` | ubah nama / tambah stok | 200, 400, 404, 422 |
| DELETE | `/pakan/{id}` | hapus pakan | 200, 404, 422 masih dipakai |
| GET | `/catatan-harian` | semua catatan | 200 |
| POST | `/catatan-harian` | simpan catatan | 201, 400, 404, 422 stok kurang |
| GET | `/riwayat-stok` | riwayat mutasi stok | 200 |

`POST /pakan` ini baru. Frontend sudah lama memanggilnya, tapi backend
MariaDB belum punya route-nya, jadi tambah pakan di mode API dulu selalu
gagal. Sekarang beres sekalian migrasi.

## Bahan presentasi UAS Basis Data 2

Poin yang bisa diangkat, urut dari yang paling kuat:

1. **Embed vs reference.** `panen_telur` di-embed ke `catatan_harian`
   karena one-to-one dan selalu dibaca bersama. `pakan` tetap reference
   karena master data yang berubah dan dipakai banyak dokumen.
   `log_stok_pakan` tetap terpisah karena append-only dan tumbuh tanpa
   batas.
2. **Atomisitas satu dokumen.** Cek stok dan potong stok yang dulu butuh
   trigger sekarang satu `findOneAndUpdate` dengan filter
   `stok_kg >= jumlah`. Tidak ada race condition.
3. **Aggregation pipeline.** JOIN tiga tabel diganti `$lookup` +
   `$addFields`. Nama pakan tidak diduplikasi ke dokumen catatan.
4. **Counter pattern.** Pengganti `AUTO_INCREMENT` dengan `$inc` atomik
   di koleksi `counters`, demi kontrak API yang memakai ID integer.
5. **Schema validation.** `$jsonSchema` validator sebagai pengganti
   `NOT NULL` dan `CHECK`, dipasang oleh `setup.php`.
6. **Trade-off konsistensi.** Tanpa replica set tidak ada transaksi
   multi-dokumen, jadi konsistensi dijaga urutan operasi plus kompensasi
   di aplikasi. Ini jujur disebut sebagai kelemahan dibanding transaksi
   MariaDB, dan alasan Atlas (replica set) lebih disarankan untuk deploy.

## Deploy

Yang perlu disiapkan sebelum deploy, di luar kode:

1. Cluster MongoDB Atlas, buat user database khusus aplikasi, whitelist
   IP server atau `0.0.0.0/0` bila IP hosting tidak tetap.
2. Environment variable di server: `MONGO_URI` (connection string Atlas)
   dan `MONGO_DB`. Kode membaca environment asli lebih dulu daripada
   file `.env`, jadi `.env` tidak wajib ikut terdeploy.
3. Server PHP dengan ekstensi `mongodb` dan `composer install` saat build.
4. Jalankan `php db/mongodb/setup.php` sekali terhadap database tujuan
   untuk koleksi, validator, indeks, dan seed.
5. Arahkan `API_BASE_URL` di `frontend/assets/js/config.js` ke URL API
   hasil deploy.
