# SiKandang — Database MongoDB

Desain koleksi dan alasan keputusannya (bahan UAS Basis Data 2). Logika
yang dulu di MariaDB (trigger, stored procedure) sekarang ada di kode
aplikasi.

## Struktur file

| File | Isi |
| --- | --- |
| `setup.php` | orkestrator: koleksi, validator, indeks, seed, migrasi user_id (idempotent) |
| `migrate-user-id.php` | assign dokumen lama tanpa `user_id` ke admin (idempotent) |
| `schema.php` | validator `$jsonSchema` per koleksi |
| `seed.php` | data seed pakan + admin |
| `cli.php` | guard CLI + pemuat kode aplikasi |
| `test-users.php` | uji manual `UserRepository` |
| `verify.js` | verifikasi struktur database lewat `mongo-go` (`just db-verify`) |

## Koleksi

| Koleksi | Isi | Alasan |
| --- | --- | --- |
| `pakan` | master pakan + `stok_kg` | berubah terus, dibaca banyak tempat → referensi, bukan embed |
| `catatan_harian` | pemberian + `panen` ter-embed | one-to-one, selalu dibaca bersama → embed |
| `log_stok_pakan` | audit mutasi, append-only | tumbuh tanpa batas → koleksi terpisah, ditulis `LogStokRepository` |
| `users` | akun login (bcrypt) | — |
| `counters` | nomor urut per koleksi | pengganti `AUTO_INCREMENT`, `$inc` atomik |

Bentuk dokumen `catatan_harian`:

```json
{ "_id": 12, "kandang": "A1", "id_pakan": 1, "jumlah_pakan_kg": 5.0,
  "tanggal": "2026-10-27", "panen": { "jumlah_telur": 120, "berat_telur_kg": 7.2 },
  "created_at": "2026-10-27T01:00:00.000Z" }
```

## ID integer dan `$lookup`

Kontrak API memakai ID angka (`id_pakan`, `id_beri`, `id_log`), jadi `_id`
diambil dari `counters` lewat `findOneAndUpdate` + `$inc` (atomik, pengganti
`AUTO_INCREMENT`). Nama pakan tidak diduplikasi ke catatan: `core/PakanLookup`
menempelkan `nama_pakan` lewat `$lookup`, sama seperti JOIN dulu, jadi ganti
nama pakan langsung tercermin di catatan dan riwayat lama.

## Pengganti trigger dan stored procedure

| Dulu (MariaDB) | Sekarang (MongoDB + PHP) |
| --- | --- |
| `trg_cek_pakan` menolak stok kurang | `findOneAndUpdate` dengan filter `stok_kg >= jumlah` |
| `trg_mutasi_pakan` potong stok + tulis log | potong stok, lalu `LogStokRepository::catat()` |
| `sp_catatan_harian` transaksi atomik | catatan + log dalam satu alur, kompensasi manual kalau gagal |

Cek dan potong stok jadi satu operasi atomik pada satu dokumen (filter
`$gte` + `$set`), jadi tidak ada race condition; kalau stok kurang dokumen
tidak berubah dan API membalas 422. Transaksi multi-dokumen butuh replica
set, jadi untuk MongoDB standalone konsistensi dijaga aplikasi: kalau
penulisan catatan/log gagal, stok dikembalikan. Ini trade-off yang layak
disebut di laporan.

## Indeks (dipasang `setup.php`)

| Koleksi | Indeks | Alasan |
| --- | --- | --- |
| `pakan` | `user_id`, `nama_pakan` unik (partial: `deleted_at: null`) | nama pakan unik per pemilik, dua user boleh nama sama |
| `catatan_harian` | `user_id`, `id_pakan` | cek pakan terpakai sebelum hapus, `$lookup` |
| `catatan_harian` | `user_id`, `tanggal` menurun | daftar catatan terbaru milik user |
| `log_stok_pakan` | `user_id`, `_id` menurun | riwayat stok milik user |
| `log_stok_pakan` | `id_pakan`, `_id` menurun | riwayat per pakan |

## Validasi dan users

- `schema.php` mendefinisikan validator `$jsonSchema` per koleksi (pengganti
  `NOT NULL`/`CHECK`: `stok_kg >= 0`, `jumlah_pakan_kg > 0`, dst). Validasi
  di aplikasi tetap jalan duluan, validator ini pagar terakhir.
- `users`: `username` unik huruf kecil pola `^[a-z0-9_.-]+$`, `password_hash`
  bcrypt (tidak pernah keluar dari repository), `role` `admin`/`petugas`.
- `setup.php` men-seed admin hanya kalau koleksi users kosong, dengan password
  dari env `SIKANDANG_ADMIN_PASSWORD` (wajib diisi; tidak ada password default
  di repo). Password admin bisa diganti lewat `php db/mongodb/change-password.php
  <username> <password_lama> <password_baru>`.
- Layer auth: `verifyPassword()` (null = gagal, balas 401 tanpa membedakan
  sebab), `create()`, `changePassword()`. Dokumen user yang dikembalikan
  `petakan()` hanya `id_user`, `username`, `nama`, `role` (tanpa
  `password_hash`) dan dipakai `AuthController` untuk mengisi sesi PHP.
- Sesi HTTP dikelola `src/core/Auth.php` (PHP session + cookie
  `sikandang_session`), bukan disimpan di MongoDB.
- Uji manual: `php db/mongodb/test-users.php`.

## Isolasi data per user

Setiap dokumen `pakan`, `catatan_harian`, dan `log_stok_pakan` membawa
`user_id` pemiliknya. Semua query repository dibatasi `user_id` dari sesi
login, jadi user lain tidak bisa membaca, mengubah, atau menghapus data
yang bukan miliknya; ID tebakan milik orang lain dibalas `404` sama
seperti data tidak ada. Akun baru mulai dengan data kosong.

Data lama sebelum isolasi tidak punya `user_id`. `setup.php` menjalankan
migrasi idempotent setiap deploy: dokumen tanpa `user_id` di-assign ke
user admin pertama, sehingga data demo tetap tampil di akun admin.
Menjalankannya manual juga bisa:

```bash
php db/mongodb/migrate-user-id.php
```
